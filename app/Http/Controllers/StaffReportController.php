<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Exports\StaffExport;
use App\Models\User;
use App\Models\UserLogin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
class StaffReportController extends Controller
{
    // ------------------------------------------------------------------
    // ONE ROW PER USER: active time + sales $
    // ------------------------------------------------------------------
    public function index(Request $request)
    {
        $from = $request->filled('start_date') ? $request->start_date : null;
        $to   = $request->filled('end_date') ? $request->end_date : null;
        $only = $request->filled('user_id') ? (int) $request->user_id : null;

        $allUsers = User::orderBy('name')->get(['id', 'name']);
        $users    = User::when($only, fn ($q) => $q->where('id', $only))->orderBy('name')->get();

        // active time = from the login to the logout (or to the last click, when he did not log out)
        $activity = DB::table('tbl_user_logins')
            ->selectRaw('user_id, COUNT(*) as logins, SUM(EXTRACT(EPOCH FROM (COALESCE(logout_at, last_seen_at) - login_at))) as seconds')
            ->when($only, fn ($q) => $q->where('user_id', $only))
            ->when($from, fn ($q) => $q->whereDate('login_at', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('login_at', '<=', $to))
            ->groupBy('user_id')
            ->get()->keyBy('user_id');

        // sales of every user. grand_total is already the NET amount (the returns were taken off it).
        $sales = DB::table('tbl_sales')
            ->selectRaw('user_id, COUNT(*) as invoices, SUM(grand_total) as net, SUM(paid) as paid, SUM(balance) as balance')
            ->whereNotNull('user_id')
            ->when($from, fn ($q) => $q->whereDate('date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('date', '<=', $to))
            ->groupBy('user_id')
            ->get()->keyBy('user_id');

        // what was returned from the sales of every user
        $returns = DB::table('tbl_sale_returns as r')
            ->join('tbl_sales as s', 's.id', '=', 'r.sale_id')
            ->selectRaw('s.user_id, SUM(r.total) as total')
            ->whereNotNull('s.user_id')
            ->when($from, fn ($q) => $q->whereDate('s.date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('s.date', '<=', $to))
            ->groupBy('s.user_id')
            ->get()->keyBy('user_id');

        $rows = $users->map(function ($u) use ($activity, $sales, $returns) {
            $a   = $activity->get($u->id);
            $s   = $sales->get($u->id);
            $net = (float) ($s->net ?? 0);
            $ret = (float) ($returns->get($u->id)->total ?? 0);

            return (object) [
                'user'     => $u,
                'logins'   => (int) ($a->logins ?? 0),
                'seconds'  => (int) ($a->seconds ?? 0),
                'invoices' => (int) ($s->invoices ?? 0),
                'gross'    => $net + $ret,
                'returns'  => $ret,
                'net'      => $net,
                'paid'     => (float) ($s->paid ?? 0),
                'balance'  => (float) ($s->balance ?? 0),
            ];
        });

        // the sales made before the login system existed have no user
        if (!$only) {
            $old = DB::table('tbl_sales')
                ->selectRaw('COUNT(*) as invoices, SUM(grand_total) as net, SUM(paid) as paid, SUM(balance) as balance')
                ->whereNull('user_id')
                ->when($from, fn ($q) => $q->whereDate('date', '>=', $from))
                ->when($to, fn ($q) => $q->whereDate('date', '<=', $to))
                ->first();

            if ($old && (int) $old->invoices > 0) {
                $oldReturns = (float) DB::table('tbl_sale_returns as r')
                    ->join('tbl_sales as s', 's.id', '=', 'r.sale_id')
                    ->whereNull('s.user_id')
                    ->when($from, fn ($q) => $q->whereDate('s.date', '>=', $from))
                    ->when($to, fn ($q) => $q->whereDate('s.date', '<=', $to))
                    ->sum('r.total');

                $rows->push((object) [
                    'user'     => null,
                    'logins'   => 0,
                    'seconds'  => 0,
                    'invoices' => (int) $old->invoices,
                    'gross'    => (float) $old->net + $oldReturns,
                    'returns'  => $oldReturns,
                    'net'      => (float) $old->net,
                    'paid'     => (float) $old->paid,
                    'balance'  => (float) $old->balance,
                ]);
            }
        }

        $totals = [
            'logins'   => $rows->sum('logins'),
            'seconds'  => $rows->sum('seconds'),
            'invoices' => $rows->sum('invoices'),
            'gross'    => $rows->sum('gross'),
            'returns'  => $rows->sum('returns'),
            'net'      => $rows->sum('net'),
            'paid'     => $rows->sum('paid'),
            'balance'  => $rows->sum('balance'),
        ];

        return view('reports.staff', compact('rows', 'totals', 'allUsers'));
    }

    // ------------------------------------------------------------------
    // ONE USER: his logins and his invoices
    // ------------------------------------------------------------------
    public function show(Request $request, $id)
    {
        $user = User::findOrFail($id);
        $from = $request->filled('start_date') ? $request->start_date : null;
        $to   = $request->filled('end_date') ? $request->end_date : null;

        $logins = UserLogin::where('user_id', $user->id)
            ->when($from, fn ($q) => $q->whereDate('login_at', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('login_at', '<=', $to))
            ->orderByDesc('login_at')
            ->limit(100)
            ->get();

        $sales = Sale::with('customer')
            ->where('user_id', $user->id)
            ->when($from, fn ($q) => $q->whereDate('date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('date', '<=', $to))
            ->orderByDesc('id')
            ->limit(100)
            ->get();

        return view('reports.staff-detail', compact('user', 'logins', 'sales'));
    }
    public function exportStaff(Request $request)
{
    // run the screen's own method and take the data it gives to the view
    $data = $this->index($request)->getData();

    return Excel::download(
        new StaffExport($data['rows'], $data['totals']),
        'staff-report-'.now()->format('Ymd-His').'.xlsx'
    );
}
}