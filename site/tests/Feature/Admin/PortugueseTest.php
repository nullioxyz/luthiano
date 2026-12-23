<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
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

    public function test_password_reset_email_is_in_portuguese(): void
    {
        $user = User::factory()->create();
        $mail = (new ResetPassword('token'))->toMail($user);
        $html = html_entity_decode((string) $mail->render(), ENT_QUOTES);

        $this->assertSame('Redefinição de senha', $mail->subject);
        foreach (['Olá!', 'Criar nova senha', 'O link vale por 60 minutos.', 'Atenciosamente', 'não funcionar', 'Todos os direitos reservados.'] as $text) {
            $this->assertStringContainsString($text, $html);
        }
    }
}
