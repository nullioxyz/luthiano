<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use RuntimeException;
use Tests\TestCase;

class UserSeederTest extends TestCase
{
    use RefreshDatabase;

    private const ADMIN = 'admin@luthianoluthieria.com.br';

    private const SUPER_ADMIN = 'dev@luthianoluthieria.com.br';

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'accounts.super_admin.email' => self::SUPER_ADMIN,
            'accounts.super_admin.password' => null,
            'accounts.admin.email' => self::ADMIN,
            'accounts.admin.password' => null,
        ]);
    }

    public function test_both_accounts_can_log_in(): void
    {
        $this->seed(UserSeeder::class);

        foreach ([self::ADMIN => UserRole::Admin, self::SUPER_ADMIN => UserRole::SuperAdmin] as $email => $role) {
            $this->post(route('login'), ['email' => $email, 'password' => 'password'])->assertRedirect(route('dashboard'));
            $this->assertAuthenticated();
            $this->assertSame($role, auth()->user()->role);
            $this->post(route('logout'));
        }
    }

    public function test_running_again_keeps_the_existing_accounts(): void
    {
        $this->seed(UserSeeder::class);
        User::firstWhere('email', self::ADMIN)->update(['name' => 'Outro nome', 'password' => 'senha-trocada']);

        $this->seed(UserSeeder::class);

        $this->assertDatabaseCount('users', 2);
        $admin = User::firstWhere('email', self::ADMIN);
        $this->assertSame('Outro nome', $admin->name);
        $this->assertTrue(Hash::check('senha-trocada', $admin->password));
    }

    public function test_production_refuses_the_default_password(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        foreach ([null, 'password'] as $password) {
            config(['accounts.super_admin.password' => 'uma-senha-bem-longa', 'accounts.admin.password' => $password]);

            try {
                $this->app->make(UserSeeder::class)->run();
                $this->fail('Deveria ter recusado.');
            } catch (RuntimeException $exception) {
                $this->assertStringContainsString('ADMIN_PASSWORD', $exception->getMessage());
            }
        }

        $this->assertDatabaseCount('users', 0);

        config(['accounts.admin.password' => 'outra-senha-bem-longa']);
        $this->app->make(UserSeeder::class)->run();
        $this->assertDatabaseCount('users', 2);
    }

    public function test_technical_screens_are_only_for_the_super_admin(): void
    {
        $routes = ['user.index', 'user.create', 'queue-monitor.index', 'queue-monitor.data', 'meta-deliveries.index', 'meta-deliveries.data'];

        $this->actingAs(User::factory()->create());
        foreach ($routes as $name) {
            $this->get(route($name))->assertForbidden()->assertSee('Você não tem acesso a esta página.');
        }
        $this->get(route('product.index'))->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('auth.user.role', 'admin'));

        $this->actingAs(User::factory()->superAdmin()->create());
        foreach ($routes as $name) {
            $this->get(route($name))->assertOk();
        }
    }

    public function test_the_profile_form_cannot_change_the_role(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->patch(route('profile.update'), [
            'name' => 'Nome', 'email' => $user->email, 'role' => 'super_admin',
        ]);

        $this->assertSame(UserRole::Admin, $user->fresh()->role);
    }
}
