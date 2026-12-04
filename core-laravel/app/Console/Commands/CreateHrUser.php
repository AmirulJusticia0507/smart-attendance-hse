<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

#[Signature('app:create-hr-user {name} {email}')]
#[Description('Create an HR account for the VisioGuard API')]
class CreateHrUser extends Command
{
    public function handle(): int
    {
        $name = (string) $this->argument('name');
        $email = Str::lower((string) $this->argument('email'));

        if (User::query()->where('email', $email)->exists()) {
            $this->components->error('Email tersebut sudah digunakan.');

            return self::FAILURE;
        }

        $password = $this->secret('Kata sandi HR (minimal 12 karakter)');
        $confirmation = $this->secret('Ulangi kata sandi HR');

        if (! is_string($password) || strlen($password) < 12 || $password !== $confirmation) {
            $this->components->error('Kata sandi tidak cocok atau kurang dari 12 karakter.');

            return self::FAILURE;
        }

        DB::transaction(function () use ($name, $email, $password): void {
            $user = User::query()->create([
                'name' => $name,
                'email' => $email,
                'password' => $password,
            ]);

            $user->forceFill(['role' => 'hr'])->save();
        });

        $this->components->info('Akun HR berhasil dibuat.');

        return self::SUCCESS;
    }
}
