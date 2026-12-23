<?php

namespace App\Models;

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $attributes = ['role' => 'admin'];

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'role' => UserRole::class,
        'must_change_password' => 'boolean',
    ];

    /**
     * Troca a senha por uma provisória, que só serve para entrar e escolher a definitiva.
     * Sessões abertas em outros aparelhos caem, porque a senha mudou (middleware auth.session).
     */
    public function setTemporaryPassword(): string
    {
        // Sem letras e números que se confundem ao ler ou ditar.
        $characters = 'abcdefghjkmnpqrstuvwxyz23456789';
        $password = collect(range(1, 3))
            ->map(fn () => implode('', array_map(fn () => $characters[random_int(0, strlen($characters) - 1)], range(1, 4))))
            ->implode('-');

        $this->forceFill(['password' => $password, 'must_change_password' => true, 'remember_token' => null])->save();

        return $password;
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === UserRole::SuperAdmin;
    }
}
