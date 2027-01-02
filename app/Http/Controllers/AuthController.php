<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\UserLogin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AuthController extends Controller
{
    /**
     * true  = a new account must be switched on by the admin before it can log in
     * false = a new account can log in at once (it has no permissions until the admin gives them)
     * The very first account is always the admin and always active.
     */
    private const NEEDS_APPROVAL = true;

    public function showLogin()
    {
        return view('auth.login');
    }

    /** Log in with the NAME and the password (capital or small letters do not matter). */
    public function login(Request $request)
    {
        $data = $request->validate([
            'name'     => 'required|string',
            'password' => 'required|string',
        ]);
        // the demo accounts stop working when the demo time is over
        $demo = config('app.demo');
        $demoUsernames = array_map(
            static fn ($account) => strtolower(trim(is_array($account) ? ($account['name'] ?? '') : (string) $account)),
            $demo['users'] ?? []
        );

        // if (! empty($demo['ends_at'])
        //     && now()->greaterThan($demo['ends_at'])
        //     && in_array(strtolower(trim($data['name'])), $demoUsernames, true)) {
        //     return back()->withErrors(['name' => 'The demo time is over.'])->onlyInput('name');
        // }

        if (!Auth::attempt(['name' => trim($data['name']), 'password' => $data['password']], $request->boolean('remember'))) {
            return back()->withErrors(['name' => 'Wrong name or password.'])->onlyInput('name');
        }


        $request->session()->regenerate();
        $user = $request->user();

        // correct password, but the admin has not switched the account on
        if (!$user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->withErrors(['name' => 'Your account is not switched on. Ask the admin.'])
                ->withInput($request->only('name'));
        }

        $this->openLogin($request, $user);

        return redirect()->route('dashboard')->with('success' , 'Login Successfully');
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $request->merge([
            'name'  => trim((string) $request->name),
            'email' => strtolower(trim((string) $request->email)),
            'phone' => User::cleanPhone($request->phone),
        ]);

        $data = $request->validate([
            'name'     => 'required|string|min:2|max:100|unique:users,name',
            'email'    => 'required|email|max:150|unique:users,email',
            'phone'    => 'nullable|string|max:30|unique:users,phone',
            'password' => 'required|string|min:8|confirmed',
        ], [
            'name.unique'  => 'This name is already used by another user. Choose another name.',
            'email.unique' => 'This email is already used by another user.',
            'phone.unique' => 'This phone number is already used by another user.',
        ]);

        $first = User::count() === 0;

        $user = User::create([
            'name'        => $data['name'],
            'email'       => $data['email'],
            'phone'       => $data['phone'] ?? null,
            'password'    => $data['password'],               // hashed by the model
            'role'        => $first ? 'admin' : 'staff',
            'is_active'   => $first || !self::NEEDS_APPROVAL,
            'permissions' => [],
        ]);

        if (!$user->is_active) {
            return redirect()->route('login')
                ->with('status', 'Account created. The admin must switch it on before you can log in.');
        }

        Auth::login($user);
        $request->session()->regenerate();
        $this->openLogin($request, $user);

        return redirect(url('/'));
    }

    public function logout(Request $request)
    {
        $id = $request->session()->get('login_log_id');

        if ($id) {
            DB::table('tbl_user_logins')->where('id', $id)
                ->update(['logout_at' => now(), 'last_seen_at' => now()]);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    /** One row per login: the staff report adds them up to get the active time. */
    private function openLogin(Request $request, User $user): void
    {
        $login = UserLogin::create([
            'user_id'      => $user->id,
            'login_at'     => now(),
            'last_seen_at' => now(),
            'ip_address'   => $request->ip(),
            'user_agent'   => substr((string) $request->userAgent(), 0, 255),
        ]);

        $user->forceFill(['last_login_at' => now()])->save();

        $request->session()->put(['login_log_id' => $login->id, 'last_touch' => time()]);
    }
}