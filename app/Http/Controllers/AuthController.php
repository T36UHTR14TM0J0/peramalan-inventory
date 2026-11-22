<?php

namespace App\Http\Controllers;

use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    // Menampilkan halaman form login
    public function showLoginForm()
    {
        if (Auth::check()) {
            return $this->redirectBasedOnRole(Auth::user());
        }

        return view('login');
    }

    // Memproses autentikasi login pengguna
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'login' => 'required|string',
            'password' => 'required|string',
        ], [
            'login.required' => 'Email atau Nomor Karyawan wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $loginInput = trim($credentials['login']);
        $password = $credentials['password'];

        // Cek login via email atau no_karyawan
        $fieldType = filter_var($loginInput, FILTER_VALIDATE_EMAIL) ? 'email' : 'no_karyawan';

        $attemptCredentials = [
            $fieldType => $loginInput,
            'password' => $password,
        ];

        if (Auth::attempt($attemptCredentials, $request->boolean('remember'))) {
            $request->session()->regenerate();
            $user = Auth::user();

            ActivityLogger::log(
                modul: 'Auth',
                aksi: 'LOGIN',
                deskripsi: "Pengguna {$user->name} ({$user->role?->nama_role}) berhasil masuk ke sistem.",
                perubahan: ['ip' => $request->ip(), 'field' => $fieldType]
            );

            return $this->redirectBasedOnRole($user)
                ->with('success', "Selamat datang kembali, {$user->name}!");
        }

        return back()
            ->withInput($request->only('login'))
            ->withErrors(['login' => 'Kombinasi identitas akun atau password tidak cocok.'])
            ->with('error', 'Kombinasi identitas akun dan password tidak cocok.');
    }

    // Memproses logout pengguna
    public function logout(Request $request)
    {
        $user = Auth::user();

        if ($user) {
            ActivityLogger::log(
                modul: 'Auth',
                aksi: 'LOGOUT',
                deskripsi: "Pengguna {$user->name} keluar dari sistem."
            );
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('success', 'Anda telah berhasil keluar dari sistem.');
    }

    // Mengarahkan pengguna ke dashboard yang sesuai dengan perannya
    private function redirectBasedOnRole($user)
    {
        $role = $user->role?->nama_role;

        return match ($role) {
            'Karyawan Cabang' => redirect()->route('karyawan.dashboard'),
            'Owner' => redirect()->route('owner.dashboard'),
            default => redirect('/Admin'),
        };
    }
}
