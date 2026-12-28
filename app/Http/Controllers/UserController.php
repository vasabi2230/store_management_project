<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->input('search'));

        $query = User::with('branch')->when($search !== '', function ($q) use ($search) {
            $q->where(function ($q) use ($search) {
                $q->where('name', 'ilike', "%{$search}%")
                  ->orWhere('email', 'ilike', "%{$search}%")
                  ->orWhere('phone', 'ilike', "%{$search}%");
            });
        });

        $count   = (clone $query)->count();
        $perPage = $request->input('per_page', 10);
        $perPage = $perPage === 'all'
            ? max($count, 1)
            : (in_array((int) $perPage, [10, 25, 50, 100], true) ? (int) $perPage : 10);

        $users = $query->orderBy('name')->paginate($perPage)->withQueryString();

        return view('users.index', compact('users'));
    }

    // public function create()
    // {
    //     $user = new User(['role' => 'staff', 'is_active' => true, 'permissions' => []]);

    //     return view('users.form', compact('user'));
    // }

    // public function store(Request $request)
    // {
    //     $data = $this->validated($request);

    //     User::create($data);

    //     return redirect()->route('users.index')->with('success', 'User created.');
    // }

   public function create()
{
    $user = new User(['role' => 'staff', 'is_active' => true, 'permissions' => []]);
    $branches = Branch::orderBy('name')->get();

    return view('users.form', compact('user', 'branches'));
}

public function store(Request $request)
{
    $data = $this->validated($request);

    User::create($data);

    return redirect()->route('users.index')->with('success', 'User created.');
}
    public function edit(Request $request, User $user)
    {
        $this->guardAdminAccount($request, $user);
        $branches = Branch::orderBy('name')->get();

        return view('users.form', compact('user', 'branches'));
    }

    public function update(Request $request, User $user)
    {
        $this->guardAdminAccount($request, $user);

        $data = $this->validated($request, $user);

        if ($user->isAdmin() && ($data['role'] !== 'admin' || !$data['is_active']) && $this->otherAdmins($user) === 0) {
            return back()->withInput()->with('error', 'This is the only active admin, so it cannot be changed to staff or switched off.');
        }

        if ($user->id === $request->user()->id && !$data['is_active']) {
            return back()->withInput()->with('error', 'You cannot switch off your own account.');
        }

        $user->update($data);

        return redirect()->route('users.index')->with('success', 'User saved.');
    }

    /** Switch an account on or off (an account that is off cannot log in). */
    public function toggle(Request $request, User $user)
    {
        $this->guardAdminAccount($request, $user);

        if ($user->id === $request->user()->id) {
            return back()->with('error', 'You cannot switch off your own account.');
        }

        if ($user->is_active && $user->isAdmin() && $this->otherAdmins($user) === 0) {
            return back()->with('error', 'This is the only active admin.');
        }

        $user->forceFill(['is_active' => !$user->is_active])->save();

        return back()->with('success', $user->name . ($user->is_active ? ' is switched on.' : ' is switched off.'));
    }

    public function destroy(Request $request, User $user)
    {
        $this->guardAdminAccount($request, $user);

        if ($user->id === $request->user()->id) {
            return back()->with('error', 'You cannot delete your own account.');
        }

        if ($user->isAdmin() && $this->otherAdmins($user) === 0) {
            return back()->with('error', 'This is the only active admin.');
        }

        if (DB::table('tbl_sales')->where('user_id', $user->id)->exists()) {
            return back()->with('error', 'This user has sales. Switch the account off instead of deleting it.');
        }

        if ($user->avatar) {
            File::delete(public_path('uploads/avatars/' . $user->avatar));
        }

        DB::table('tbl_user_logins')->where('user_id', $user->id)->delete();
        $user->delete();

        return redirect()->route('users.index')->with('success', 'User deleted.');
    }

    // ------------------------------------------------------------------
    // helpers
    // ------------------------------------------------------------------

    private function validated(Request $request, ?User $user = null): array
    {
        // name without extra spaces, email in small letters, phone as digits only
        $request->merge([
            'name'  => trim((string) $request->name),
            'email' => strtolower(trim((string) $request->email)),
            'phone' => User::cleanPhone($request->phone),
        ]);

        $data = $request->validate([
            'name'     => ['required', 'string', 'min:2', 'max:100', Rule::unique('users', 'name')->ignore($user?->id)],
            'email'    => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user?->id)],
            'phone'    => ['nullable', 'string', 'max:30', Rule::unique('users', 'phone')->ignore($user?->id)],
            'role'     => 'required|in:admin,staff',
            // staff sell only the stock of this branch; only an admin can set or change it
            'branch_id' => [
                'nullable',
                'exists:tbl_branches,id',
                Rule::requiredIf(fn () => $request->user()->isAdmin() && $request->input('role') === 'staff'),
            ],
            'password' => [$user ? 'nullable' : 'required', 'string', 'min:8', 'confirmed'],
        ], [
            'name.unique'  => 'This name is already used by another user. Choose another name.',
            'email.unique' => 'This email is already used by another user.',
            'phone.unique' => 'This phone number is already used by another user.',
            'branch_id.required' => 'Choose the branch of this staff member (he can sell only its stock).',
        ]);

        $data['is_active']   = $request->boolean('is_active');
        $data['permissions'] = array_values(array_intersect((array) $request->input('permissions', []), $this->allowedKeys()));

        // a person who is not an admin cannot make admins and cannot give more than he has himself
        if (!$request->user()->isAdmin()) {
            $data['role']        = $user?->role ?? 'staff';
            $data['branch_id']   = $user?->branch_id;   // only an admin changes the branch
            $data['permissions'] = array_values(array_intersect($data['permissions'], $request->user()->permissions ?? []));
        }

        if (empty($data['password'])) {
            unset($data['password']);
        }

        return $data;
    }

    /** Every "module.action" that exists in config/permissions.php */
    private function allowedKeys(): array
    {
        $keys = [];

        foreach (config('permissions.modules', []) as $module => $info) {
            foreach ($info['actions'] as $action) {
                $keys[] = $module . '.' . $action;
            }
        }

        return $keys;
    }

    private function guardAdminAccount(Request $request, User $user): void
    {
        abort_if($user->isAdmin() && !$request->user()->isAdmin(), 403, 'Only an admin can change an admin account.');
    }

    private function otherAdmins(User $user): int
    {
        return User::where('role', 'admin')->where('is_active', true)->where('id', '!=', $user->id)->count();
    }
}