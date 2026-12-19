<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreateSuperAdminCommand extends Command
{
    protected $signature = 'taploop:create-super-admin
        {--name= : Full name of the Super Admin}
        {--email= : Login email address for the Super Admin}';

    protected $description = 'Securely provision a production Super Admin account with hidden password prompt and validation.';

    public function handle(): int
    {
        $name = trim((string) ($this->option('name') ?: $this->ask('Super Admin full name')));
        $email = strtolower(trim((string) ($this->option('email') ?: $this->ask('Super Admin email address'))));

        $validator = Validator::make(
            ['name' => $name, 'email' => $email],
            [
                'name' => ['required', 'string', 'min:2', 'max:160'],
                'email' => ['required', 'email:rfc', 'max:191'],
            ]
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $demoEmails = array_map('strtolower', (array) config('taploop.demo_emails', []));
        if (in_array($email, $demoEmails, true)) {
            $this->error("Email '{$email}' is a reserved demo address blocked in production. Use a real administrator email.");

            return self::FAILURE;
        }

        if (User::query()->whereRaw('LOWER(email) = ?', [$email])->exists()) {
            $this->error("An account with email '{$email}' already exists. Refusing to create a duplicate account.");

            return self::FAILURE;
        }

        $password = $this->promptSecret('Enter Super Admin password (min 12 chars, upper/lowercase, number, symbol)');
        $confirmation = $this->promptSecret('Confirm Super Admin password');

        if ($password === '' || $password !== $confirmation) {
            $password = '';
            $confirmation = '';
            $this->error('Passwords do not match or cannot be empty.');

            return self::FAILURE;
        }

        $passwordError = $this->validatePasswordStrength($password, $email, $name);
        if ($passwordError !== null) {
            $password = '';
            $confirmation = '';
            $this->error($passwordError);

            return self::FAILURE;
        }

        $hashedPassword = Hash::make($password);
        $password = '';
        $confirmation = '';

        $admin = DB::transaction(function () use ($name, $email, $hashedPassword): User {
            $user = User::create([
                'tenant_id' => null,
                'branch_id' => null,
                'name' => $name,
                'email' => $email,
                'password' => $hashedPassword,
                'role' => UserRole::SuperAdmin,
                'is_active' => true,
                'email_verified_at' => now(),
            ]);

            AuditLog::record(
                'admin.super_admin_created',
                "Super Admin account created via CLI for {$user->email}",
                null,
                $user->id
            );

            return $user;
        });

        $this->info('Super Admin account provisioned successfully.');
        $this->table(
            ['ID', 'Name', 'Email', 'Role', 'Active', 'Verified At'],
            [[
                $admin->id,
                $admin->name,
                $admin->email,
                $admin->role->value,
                $admin->is_active ? 'yes' : 'no',
                $admin->email_verified_at?->toDateTimeString() ?? 'yes',
            ]]
        );

        return self::SUCCESS;
    }

    private function promptSecret(string $label): string
    {
        $isInteractiveTty = function_exists('stream_isatty') && @stream_isatty(STDIN);
        if (app()->runningUnitTests() || $isInteractiveTty) {
            return (string) $this->secret($label);
        }

        $this->line(" {$label}:");
        $line = fgets(STDIN);
        if ($line === false) {
            return '';
        }

        $value = rtrim($line, "\r\n");

        return str_starts_with($value, "\xEF\xBB\xBF") ? substr($value, 3) : $value;
    }

    private function validatePasswordStrength(string $password, string $email, string $name): ?string
    {
        $validator = Validator::make(
            ['password' => $password],
            ['password' => ['required', Password::min(12)->mixedCase()->numbers()->symbols()]]
        );

        if ($validator->fails()) {
            return $validator->errors()->first('password');
        }

        $lowerPass = strtolower($password);
        $localPart = strstr($email, '@', true) ?: '';
        if (strlen($localPart) >= 4 && str_contains($lowerPass, $localPart)) {
            return 'Password must not contain your email address.';
        }

        $cleanName = strtolower(preg_replace('/\s+/', '', $name) ?? '');
        if (strlen($cleanName) >= 4 && str_contains($lowerPass, $cleanName)) {
            return 'Password must not contain your name.';
        }

        $forbiddenPasswords = ['taploopadmin!2026', 'password!2026', 'admin@123456', 'changeme123!'];
        if (in_array($lowerPass, $forbiddenPasswords, true)) {
            return 'Refusing to set a known demo or weak password.';
        }

        return null;
    }
}
