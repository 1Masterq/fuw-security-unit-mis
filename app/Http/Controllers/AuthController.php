<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function showLogin() { return view('auth.login'); }

    public function showRegister() { return view('auth.register'); }

    public function register(Request $request)
    {
        $data=$request->validate([
            'name'=>'required|string|max:150',
            'email'=>'required|email|max:150|unique:users,email',
            'password'=>'required|string|min:8|confirmed',
            'role'=>'required|in:Student,Staff',
            'identifier'=>'required|string|max:80',
        ]);

        $user=User::create([
            'name'=>$data['name'],
            'email'=>$data['email'],
            'password'=>Hash::make($data['password']),
            'phone'=>$data['identifier'],
            'is_active'=>true,
            'email_verified_at'=>now(),
        ]);
        $user->syncRoles([$data['role']]);
        AuditLog::create(['user_id'=>$user->id,'action'=>'account.self_registered','record_type'=>'user','record_id'=>$user->id,'summary'=>$data['role'].' portal account registered','ip_address'=>$request->ip()]);
        Auth::login($user);
        return redirect()->route('portal.index');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $user = Auth::user();
            if (!$user->is_active) {
                Auth::logout();
                return back()->withErrors(['email' => 'This account is inactive.']);
            }
            $request->session()->regenerate();
            AuditLog::create(['user_id' => $user->id, 'action' => 'login', 'summary' => 'User signed in', 'ip_address' => $request->ip()]);
            if ($user->hasAnyRole(['Student', 'Staff'])) {
                return redirect()->intended('/portal');
            }
            return redirect()->intended('/dashboard');
        }

        return back()->withErrors(['email' => 'The credentials do not match our records.'])->onlyInput('email');
    }

    public function logout(Request $request)
    {
        if (Auth::check()) {
            AuditLog::create(['user_id' => Auth::id(), 'action' => 'logout', 'summary' => 'User signed out', 'ip_address' => $request->ip()]);
        }
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/login');
    }

    public function showForgot() { return view('auth.forgot'); }

    public function sendReset(Request $request)
    {
        $request->validate(['email' => ['required', 'email']]);
        if (config('mail.default') === 'smtp' && empty(config('mail.mailers.smtp.password'))) {
            return back()->withErrors(['email' => 'Email reset delivery is not configured. The administrator must set a valid Gmail App Password.']);
        }

        try {
            $status = Password::sendResetLink($request->only('email'));
        } catch (\Throwable $exception) {
            report($exception);
            return back()->withErrors([
                'email' => 'Gmail rejected the SMTP credentials. Use a Google App Password and verify 2-Step Verification is enabled.',
            ]);
        }

        if ($status !== Password::RESET_LINK_SENT) {
            return back()->withErrors(['email' => __($status)]);
        }

        $response = back()->with('status', 'A password reset link has been created.');
        if (config('mail.default') !== 'smtp' && app()->environment(['local', 'testing'])) {
            $user = User::where('email', $request->email)->first();
            if ($user) {
                $token = Password::createToken($user);
                $response = $response->with('reset_url', route('password.reset', ['token' => $token, 'email' => $request->email]))
                    ->with('status', 'Local reset link created. Open it below to set a new password.');
            }
        }

        return $response;
    }

    public function showReset(Request $request, string $token)
    {
        return view('auth.reset', ['token' => $token, 'email' => $request->email]);
    }

    public function reset(Request $request)
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', 'min:12'],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill(['password' => Hash::make($password)])->save();
                $user->setRememberToken(Str::random(60));
                $user->save();
            }
        );

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('status', 'Password reset successfully. Sign in with your new password.')
            : back()->withErrors(['email' => __($status)]);
    }
}
