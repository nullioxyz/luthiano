<?php

namespace Tests\Feature\Admin;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortugueseTest extends TestCase
{
    use RefreshDatabase;

    public function test_old_admin_address_is_gone(): void
    {
        $this->get('/hall-of-justice/login')->assertNotFound();
        $this->get('/gestao/login')->assertOk()->assertSee('noindex,nofollow', false);
    }

    public function test_login_errors_are_in_portuguese(): void
    {
        $this->post(route('login'), ['email' => 'x@example.com', 'password' => 'errada'])
            ->assertSessionHasErrors(['email' => 'E-mail ou senha incorretos.']);
        $this->post(route('login'), [])
            ->assertSessionHasErrors(['password' => 'O campo senha é obrigatório.']);
    }
}
