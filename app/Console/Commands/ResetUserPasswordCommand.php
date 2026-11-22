<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class ResetUserPasswordCommand extends Command
{
    protected $signature = 'user:reset-password {login? : Email atau No. Karyawan} {password? : Password baru}';

    protected $description = 'Mereset password pengguna atau seluruh akun default (Owner, Admin, Karyawan)';

    public function handle()
    {
        $login = $this->argument('login');
        $password = $this->argument('password');

        // Jika dipanggil tanpa argumen, reset semua akun demo ke password default
        if (! $login) {
            $defaultAccounts = [
                'owner@wijaya.test' => 'owner123',
                'admin@wijaya.test' => 'admin123',
                'karyawan1@wijaya.test' => 'karyawan123',
            ];

            foreach ($defaultAccounts as $email => $pass) {
                $user = User::where('email', $email)->first();
                if ($user) {
                    $user->password = Hash::make($pass);
                    $user->save();
                    $this->info("✓ Akun {$user->name} ({$email}) direset dengan password: {$pass}");
                }
            }

            $this->newLine();
            $this->info('Seluruh akun bawaan berhasil disinkronisasi ulang!');

            return Command::SUCCESS;
        }

        // Cari berdasarkan email atau no_karyawan
        $user = User::where('email', $login)->orWhere('no_karyawan', $login)->first();

        if (! $user) {
            $this->error("Pengguna dengan login '{$login}' tidak ditemukan.");

            return Command::FAILURE;
        }

        $newPassword = $password ?: 'password';
        $user->password = Hash::make($newPassword);
        $user->save();

        $this->info("✓ Password untuk {$user->name} ({$user->email} / {$user->no_karyawan}) berhasil diubah menjadi: {$newPassword}");

        return Command::SUCCESS;
    }
}
