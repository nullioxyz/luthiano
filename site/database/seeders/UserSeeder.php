<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

/** Pode rodar de novo sem risco: conta que já existe não é alterada, nem a senha. */
class UserSeeder extends Seeder
{
    private const LOCAL_PASSWORD = 'password';

    private const MIN_LENGTH = 12;

    public function run(): void
    {
        $local = app()->environment('local', 'testing');
        $new = [];

        // Confere todas antes de gravar, para não parar no meio.
        foreach (UserRole::cases() as $role) {
            $account = config("accounts.{$role->value}");
            $email = $account['email'];

            if (User::where('email', $email)->exists()) {
                $this->command?->line("Conta {$email} já existe e não foi alterada.");
            } else {
                $password = $account['password'] ?: ($local ? self::LOCAL_PASSWORD : '');

                if (! $local && strlen($password) < self::MIN_LENGTH) {
                    $variable = strtoupper($role->value).'_PASSWORD';
                    throw new RuntimeException("Defina {$variable} com pelo menos ".self::MIN_LENGTH.' caracteres antes de criar as contas.');
                }

                $new[] = ['name' => $account['name'], 'email' => $email, 'password' => $password, 'role' => $role];
            }
        }

        foreach ($new as $attributes) {
            (new User)->forceFill([...$attributes, 'email_verified_at' => now()])->save();
            $this->command?->info("Conta {$attributes['role']->value} criada: {$attributes['email']}");
        }
    }
}
