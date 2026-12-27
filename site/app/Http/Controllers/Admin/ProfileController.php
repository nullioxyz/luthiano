<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\ProfileUpdateRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(): Response
    {
        return Inertia::render('Profile/Edit');
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->update($request->validated());

        return Redirect::route('profile.edit');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): HttpResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        // Sem suporte técnico, ninguém mais criaria contas nem senhas provisórias.
        $last = User::count() === 1 || ($request->user()->isSuperAdmin() && User::where('role', UserRole::SuperAdmin)->count() === 1);

        if ($last) {
            throw ValidationException::withMessages([
                'password' => 'Sem esta conta, ninguém mais cuidaria dos acessos ao painel. Crie outra antes de excluir esta.',
            ]);
        }

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        // Recarrega a página: o site público tem CSS próprio.
        return Inertia::location('/');
    }
}
