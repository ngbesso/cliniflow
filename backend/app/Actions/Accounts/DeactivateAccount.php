<?php

namespace App\Actions\Accounts;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class DeactivateAccount
{
    /**
     * @throws LastActiveAdmin
     */
    public function __invoke(User $user): void
    {
        DB::transaction(function () use ($user) {
            if ($user->role === Role::Admin && $user->is_active) {
                // Verrou sur les administrateurs actifs : deux désactivations
                // simultanées ne peuvent pas laisser l'application sans admin.
                $activeAdmins = User::query()
                    ->where('role', Role::Admin)
                    ->where('is_active', true)
                    ->lockForUpdate()
                    ->count();

                if ($activeAdmins <= 1) {
                    throw new LastActiveAdmin;
                }
            }

            $user->forceFill(['is_active' => false, 'remember_token' => null])->save();

            $this->closeSessions($user);
        });
    }

    /**
     * Les sessions sont stockées en base : supprimer celles du compte
     * le déconnecte immédiatement, sur tous ses appareils.
     */
    private function closeSessions(User $user): void
    {
        if (config('session.driver') !== 'database') {
            return;
        }

        DB::table((string) config('session.table', 'sessions'))
            ->where('user_id', $user->getKey())
            ->delete();
    }
}
