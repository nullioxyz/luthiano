<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Contas do painel, só para o super admin. Ninguém digita a senha de outra pessoa: o sistema gera uma provisória. */
class UserController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('User/Index', [
            'users' => User::orderBy('name')->paginate(20),
            'roles' => $this->roles(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('User/Create', ['roles' => $this->roles()]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $user = (new User)->forceFill([...$request->validated(), 'email_verified_at' => now()]);

        return $this->showPassword($user, 'Conta criada.');
    }

    public function edit(User $user): Response
    {
        return Inertia::render('User/Edit', [
            'account' => $user,
            'roles' => $this->roles(),
            'temporaryPassword' => session('temporary_password'),
        ]);
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();

        // Sem isso, dava para tirar o próprio acesso a esta tela.
        if ($user->is($request->user())) {
            unset($data['role']);
        }

        $user->forceFill($data)->save();

        return redirect()->route('user.index')->with('success', 'Conta salva.');
    }

    /** A provisória aparece uma vez, para o super admin repassar. */
    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->with('warning', 'Para trocar a sua própria senha, use o Perfil.');
        }

        return $this->showPassword($user, 'Senha provisória criada. A antiga não funciona mais.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return redirect()->route('user.index')->with('warning', 'Você não pode excluir a própria conta por aqui.');
        }

        $user->delete();

        return redirect()->route('user.index')->with('success', 'Conta excluída.');
    }

    private function showPassword(User $user, string $message): RedirectResponse
    {
        $password = $user->setTemporaryPassword();

        return redirect()->route('user.edit', $user)->with('success', $message)->with('temporary_password', $password);
    }

    /** @return array<int, array{label: string, value: string}> */
    private function roles(): array
    {
        return array_map(fn (UserRole $role) => ['label' => $role->label(), 'value' => $role->value], UserRole::cases());
    }
}
