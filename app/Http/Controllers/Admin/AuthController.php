<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (session('admin_logged_in')) {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'username' => 'required|string|max:255',
            'password' => 'required|string|max:255',
        ]);

        // Batasi percobaan login: maks. 5 kali gagal per username + IP, lalu kunci 60 detik
        $throttleKey = 'admin-login:' . Str::lower($request->username) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()
                ->withInput(['username' => $request->username])
                ->withErrors(['password' => "Terlalu banyak percobaan login. Coba lagi dalam {$seconds} detik."]);
        }

        $admin = \App\Models\Admin::where('username', $request->username)->first();

        if ($admin && \Illuminate\Support\Facades\Hash::check($request->password, $admin->password)) {
            RateLimiter::clear($throttleKey);

            if (!$admin->is_active) {
                return back()
                    ->withInput(['username' => $request->username])
                    ->withErrors(['username' => 'Akun Anda telah dinonaktifkan.']);
            }

            $request->session()->put('admin_logged_in', true);
            $request->session()->put('admin_id', $admin->id);
            $request->session()->put('admin_username', $admin->username);
            $request->session()->put('admin_name', $admin->name);
            $request->session()->put('admin_role', $admin->role);
            $request->session()->regenerate();

            return redirect()->route('admin.dashboard')
                ->with('success', 'Selamat datang kembali, ' . $admin->name . '!');
        }

        RateLimiter::hit($throttleKey, 60);

        return back()
            ->withInput(['username' => $request->username])
            ->withErrors(['password' => 'Username atau password salah.']);
    }

    public function logout(Request $request)
    {
        // Hapus seluruh data session & ganti token CSRF
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login')
            ->with('success', 'Anda telah berhasil logout.');
    }
}
