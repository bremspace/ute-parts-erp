<?php

namespace App\Modules\Sync\Observers;

use App\Models\User;
use App\Modules\Sync\Observers\Concerns\SyncsModelEvents;

/**
 * Sinkronisasi direktori user antar node.
 * Hanya field identitas + hash password + role. Field sensitif (2FA,
 * remember_token, token API) sengaja tidak dikirim.
 */
class UserSyncObserver
{
    use SyncsModelEvents;

    public function created(User $user): void
    {
        $this->enqueue($user);
    }

    public function updated(User $user): void
    {
        $this->enqueue($user);
    }

    public function deleted(User $user): void
    {
        // Pakai event user.upsert dengan flag deleted agar node lain menghapus akun.
        $this->enqueueDeletedSnapshot(
            $user,
            'user.upsert',
            [
                'email' => (string) $user->email,
                'name' => (string) $user->name,
            ],
            logLabel: 'UserSyncObserver:delete'
        );
    }

    private function enqueue(User $user): void
    {
        $this->enqueueModelEvent(
            $user,
            'user.upsert',
            static fn (User $model): array => [
                'email' => (string) $model->email,
                'name' => (string) $model->name,
                'password' => (string) $model->password,
                'is_active' => (bool) $model->is_active,
                'email_verified_at' => $model->email_verified_at?->toIso8601String(),
                'roles' => $model->roles()->pluck('name')->all(),
                'updated_at' => $model->updated_at?->toIso8601String(),
            ],
            logLabel: 'UserSyncObserver'
        );
    }
}
