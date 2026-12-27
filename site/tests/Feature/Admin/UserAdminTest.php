<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $support;

    protected function setUp(): void
    {
        parent::setUp();
        $this->support = User::factory()->superAdmin()->create();
    }

    public function test_only_the_super_admin_manages_accounts(): void
    {
        $user = User::factory()->create();
        $data = ['name' => 'Ana', 'email' => 'ana@example.com', 'role' => 'super_admin'];

        $this->actingAs(User::factory()->create());
        $this->get(route('user.edit', $user))->assertForbidden();
        $this->post(route('user.store'), $data)->assertForbidden();
        $this->post(route('user.update', $user), $data)->assertForbidden();
        $this->post(route('user.reset-password', $user))->assertForbidden();
        $this->delete(route('user.delete', $user))->assertForbidden();
        $this->assertDatabaseCount('users', 3);
    }

    public function test_new_account_chooses_its_password_on_the_first_login(): void
    {
        $this->actingAs($this->support)
            ->post(route('user.store'), ['name' => 'Ana', 'email' => 'ana@example.com', 'role' => 'admin'])
            ->assertSessionHasNoErrors();
        $temporary = session('temporary_password');
        $user = User::firstWhere('email', 'ana@example.com');

        $this->assertMatchesRegularExpression('/^[a-z2-9]{4}-[a-z2-9]{4}-[a-z2-9]{4}$/', $temporary);
        $this->assertSame(UserRole::Admin, $user->role);
        $this->assertTrue($user->must_change_password);

        $this->post(route('logout'));
        $this->post(route('login'), ['email' => 'ana@example.com', 'password' => $temporary]);
        $this->assertAuthenticatedAs($user);
        $this->get(route('dashboard'))->assertRedirect(route('password.new'));
        $this->get(route('product.index'))->assertRedirect(route('password.new'));
        $this->get(route('password.new'))->assertOk();

        $this->put(route('password.define'), ['password' => $temporary, 'password_confirmation' => $temporary])->assertSessionHasErrors('password');
        $this->put(route('password.define'), ['password' => 'minha-senha-nova', 'password_confirmation' => 'minha-senha-nova'])
            ->assertRedirect(route('dashboard'));

        $this->get(route('dashboard'))->assertOk();
        $this->assertFalse($user->fresh()->must_change_password);
        $this->assertTrue(Hash::check('minha-senha-nova', $user->fresh()->password));
        $this->get(route('password.new'))->assertRedirect(route('dashboard'));
    }

    public function test_temporary_password_replaces_the_old_one_and_ends_open_sessions(): void
    {
        $user = User::factory()->create();
        $this->post(route('login'), ['email' => $user->email, 'password' => 'password']);
        $this->get(route('dashboard'))->assertOk();

        $user->fresh()->setTemporaryPassword();
        $this->app['auth']->forgetGuards();

        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
    }

    public function test_password_can_only_be_defined_without_the_current_one_after_a_reset(): void
    {
        $this->actingAs(User::factory()->create())
            ->put(route('password.define'), ['password' => 'outra-senha', 'password_confirmation' => 'outra-senha'])
            ->assertForbidden();
    }

    public function test_the_super_admin_cannot_lose_the_own_access(): void
    {
        $this->actingAs($this->support);

        $this->post(route('user.update', $this->support), ['name' => 'Eu', 'email' => $this->support->email, 'role' => 'admin']);
        $this->post(route('user.reset-password', $this->support));
        $this->delete(route('user.delete', $this->support));

        $this->support->refresh();
        $this->assertSame('Eu', $this->support->name);
        $this->assertTrue($this->support->isSuperAdmin());
        $this->assertFalse($this->support->must_change_password);

        $this->delete(route('profile.destroy'), ['password' => 'password'])->assertSessionHasErrors('password');
    }

    public function test_the_forgotten_password_pages_are_gone(): void
    {
        $this->get('/gestao/forgot-password')->assertNotFound();
        $this->get('/gestao/reset-password/token')->assertNotFound();
    }
}
