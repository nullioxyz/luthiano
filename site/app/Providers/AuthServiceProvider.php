<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        //
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        // Sessão derrubada pela troca de senha volta para o login.
        AuthenticateSession::redirectUsing(fn () => route('login'));

        // Contas do painel e telas técnicas: fila de envios e eventos do Facebook.
        Gate::define('super-admin', fn (User $user) => $user->isSuperAdmin());
    }
}
