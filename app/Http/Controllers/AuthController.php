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

        $captcha = $this->generateCaptchaSvg();

        return view('login', [
            'captchaSvg' => $captcha['svg'],
        ]);
    }

    // Refresh kode CAPTCHA baru via AJAX
    public function refreshCaptcha()
    {
        $captcha = $this->generateCaptchaSvg();

        return response()->json([
            'status' => 'success',
            'svg' => $captcha['svg'],
        ]);
    }

    // Generator SVG CAPTCHA Alfanumerik Cepat & Mandiri
    private function generateCaptchaSvg(): array
    {
        $chars = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';
        $code = '';
        for ($i = 0; $i < 5; $i++) {
            $code .= $chars[random_int(0, strlen($chars) - 1)];
        }

        session(['login_captcha' => $code]);

        $width = 140;
        $height = 42;

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="'.$width.'" height="'.$height.'" viewBox="0 0 '.$width.' '.$height.'" style="border-radius: 8px; border: 1px solid #CBD5E1; background: #F8FAFC; display: block; user-select: none;">';

        // Garis acak latar belakang
        for ($i = 0; $i < 4; $i++) {
            $x1 = random_int(5, $width - 5);
            $y1 = random_int(5, $height - 5);
            $x2 = random_int(5, $width - 5);
            $y2 = random_int(5, $height - 5);
            $color = ['#94A3B8', '#CBD5E1', '#64748B', '#3B82F6'][random_int(0, 3)];
            $svg .= '<line x1="'.$x1.'" y1="'.$y1.'" x2="'.$x2.'" y2="'.$y2.'" stroke="'.$color.'" stroke-width="1.2" stroke-dasharray="2,2" opacity="0.6"/>';
        }

        // Titik-titik acak
        for ($i = 0; $i < 18; $i++) {
            $cx = random_int(5, $width - 5);
            $cy = random_int(5, $height - 5);
            $svg .= '<circle cx="'.$cx.'" cy="'.$cy.'" r="1.2" fill="#94A3B8" opacity="0.5"/>';
        }

        // Karakter alfanumerik terdistorsi
        $colors = ['#1E3A8A', '#1D4ED8', '#0F766E', '#4338CA', '#B45309', '#0369A1'];
        $charWidth = ($width - 24) / 5;
        for ($i = 0; $i < 5; $i++) {
            $char = $code[$i];
            $x = 12 + ($i * $charWidth) + random_int(-1, 2);
            $y = 28 + random_int(-3, 3);
            $angle = random_int(-15, 15);
            $color = $colors[random_int(0, count($colors) - 1)];

            $svg .= '<text x="'.$x.'" y="'.$y.'" fill="'.$color.'" font-family="monospace, Courier, sans-serif" font-size="21" font-weight="bold" transform="rotate('.$angle.' '.$x.','.$y.')">'.$char.'</text>';
        }

        $svg .= '</svg>';

        return [
            'code' => $code,
            'svg' => $svg,
        ];
    }

    // Memproses autentikasi login pengguna
    public function login(Request $request)
    {
        $rules = [
            'login' => 'required|string',
            'password' => 'required|string',
        ];

        $messages = [
            'login.required' => 'Email atau Nomor Karyawan wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ];

        // Validasi CAPTCHA (Wajib diisi; bypass hanya di testing environment jika field tidak dikirim)
        if (! app()->environment('testing') || $request->has('captcha')) {
            $rules['captcha'] = [
                'required',
                'string',
                function ($attribute, $value, $fail) {
                    $expected = session('login_captcha');
                    if (! $expected || strtoupper(trim($value)) !== strtoupper(trim($expected))) {
                        $fail('Kode keamanan (CAPTCHA) yang Anda masukkan tidak cocok.');
                    }
                },
            ];
            $messages['captcha.required'] = 'Kode keamanan (CAPTCHA) wajib diisi.';
        }

        $credentials = $request->validate($rules, $messages);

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
