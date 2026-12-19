<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TapLoopCreateSuperAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_provisions_verified_super_admin_with_hidden_password_prompt_and_works_in_production_login(): void
    {
        $password = 'Str0ng#VaultPass99';

        $this->artisan('taploop:create-super-admin')
            ->expectsQuestion('Super Admin full name', 'Prajwal Admin')
            ->expectsQuestion('Super Admin email address', 'owner-admin@taploop-client.in')
            ->expectsQuestion('Enter Super Admin password (min 12 chars, upper/lowercase, number, symbol)', $password)
            ->expectsQuestion('Confirm Super Admin password', $password)
            ->assertExitCode(0);

        $user = User::where('email', 'owner-admin@taploop-client.in')->firstOrFail();

        $this->assertSame('Prajwal Admin', $user->name);
        $this->assertSame(UserRole::SuperAdmin, $user->role);
        $this->assertNull($user->tenant_id);
        $this->assertNull($user->branch_id);
        $this->assertTrue($user->is_active);
        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue(Hash::check($password, $user->password));

        $audit = AuditLog::latest('id')->first();
        $this->assertNotNull($audit);
        $this->assertSame('admin.super_admin_created', $audit->action);
        $this->assertStringNotContainsString($password, (string) $audit->description);

        // Verify login works cleanly with real CSRF + production environment checks
        $originalEnv = app()['env'];
        app()['env'] = 'production';
        try {
            $res = $this->withSession(['_token' => 'prod-test-csrf'])
                ->post('/login', [
                    '_token' => 'prod-test-csrf',
                    'email' => 'owner-admin@taploop-client.in',
                    'password' => $password,
                ]);
            $res->assertRedirect('/admin');
            $this->assertAuthenticatedAs($user);
        } finally {
            Auth::logout();
            app()['env'] = $originalEnv;
        }
    }

    public function test_command_rejects_weak_mismatched_demo_and_duplicate_accounts(): void
    {
        // 1. Rejects reserved demo emails even before password prompt
        $this->artisan('taploop:create-super-admin', [
            '--name' => 'Demo Block',
            '--email' => 'admin@taploop.app',
        ])->assertExitCode(1);

        $this->assertDatabaseMissing('users', ['email' => 'admin@taploop.app']);

        // 2. Rejects mismatched password confirmation
        $this->artisan('taploop:create-super-admin', [
            '--name' => 'Mismatch Admin',
            '--email' => 'mismatch@taploop-client.in',
        ])
            ->expectsQuestion('Enter Super Admin password (min 12 chars, upper/lowercase, number, symbol)', 'Valid#Pass1234')
            ->expectsQuestion('Confirm Super Admin password', 'Different#Pass1234')
            ->assertExitCode(1);

        $this->assertDatabaseMissing('users', ['email' => 'mismatch@taploop-client.in']);

        // 3. Rejects weak password
        $this->artisan('taploop:create-super-admin', [
            '--name' => 'Weak Admin',
            '--email' => 'weak@taploop-client.in',
        ])
            ->expectsQuestion('Enter Super Admin password (min 12 chars, upper/lowercase, number, symbol)', 'weakpass')
            ->expectsQuestion('Confirm Super Admin password', 'weakpass')
            ->assertExitCode(1);

        // 4. Rejects password containing email local part
        $this->artisan('taploop:create-super-admin', [
            '--name' => 'Local Part Test',
            '--email' => 'prajwal@taploop-client.in',
        ])
            ->expectsQuestion('Enter Super Admin password (min 12 chars, upper/lowercase, number, symbol)', 'Prajwal#Secret99')
            ->expectsQuestion('Confirm Super Admin password', 'Prajwal#Secret99')
            ->assertExitCode(1);

        // 5. Prevents duplicate account creation cleanly
        User::factory()->create(['email' => 'existing@taploop-client.in']);

        $this->artisan('taploop:create-super-admin', [
            '--name' => 'Duplicate Check',
            '--email' => 'existing@taploop-client.in',
        ])->assertExitCode(1);
    }
}
