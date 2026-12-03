<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class MakeAdmin extends Command
{
    protected $signature = 'playfield:make-admin {--name=} {--email=} {--password=}';

    protected $description = 'Buat akun admin (dipakai saat pertama kali deploy)';

    public function handle(): int
    {
        $data = [
            'name' => $this->option('name') ?: $this->ask('Nama'),
            'email' => $this->option('email') ?: $this->ask('Email'),
            'password' => $this->option('password') ?: $this->secret('Kata sandi (min. 10 karakter)'),
        ];

        $validator = Validator::make($data, [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', Password::min(10)->letters()->numbers()],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = new User($data + ['role' => 'admin']);
        $user->email_verified_at = now();
        $user->save();

        $this->info("Admin {$user->email} dibuat. Masuk di /login lalu buka /admin.");

        return self::SUCCESS;
    }
}
