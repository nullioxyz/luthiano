<?php

namespace App\Http\Controllers\Admin\Auth;

use App\Http\Controllers\Controller;
use App\Providers\RouteServiceProvider;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Escolha da senha definitiva por quem entrou com a provisória. */
class NewPasswordController extends Controller
{
    public function edit(Request $request): Response|RedirectResponse
    {
        return $request->user()->must_change_password
            ? Inertia::render('Auth/NewPassword')
            : redirect(RouteServiceProvider::HOME);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->must_change_password, 403);

        $data = $request->validate(['password' => ['required', Password::defaults(), 'confirmed']]);

        if (Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['password' => 'Escolha uma senha diferente da provisória.']);
        }

        $user->forceFill(['password' => $data['password'], 'must_change_password' => false])->save();

        return redirect(RouteServiceProvider::HOME)->with('success', 'Senha definida.');
    }
}
