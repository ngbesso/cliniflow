<?php

namespace App\Actions\Accounts;

use App\Enums\Role;
use App\Models\User;
use App\Notifications\SetPasswordNotification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

final class CreateAccount
{
    public function __invoke(string $name, string $email, Role $role): User
    {
        $user = User::query()->create([
            'name' => $name,
            'email' => $email,
            'role' => $role,
            // Mot de passe aléatoire jamais communiqué : la personne
            // choisit le sien grâce au lien reçu par courriel.
            'password' => Str::password(64),
            'is_active' => true,
        ]);

        $token = Password::broker('accounts')->createToken($user);
        $user->notify(new SetPasswordNotification($token));

        return $user;
    }
}
