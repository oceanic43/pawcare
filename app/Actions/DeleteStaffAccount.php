<?php

namespace App\Actions;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class DeleteStaffAccount
{
    public function __invoke(User $actor, User $staff): void
    {
        DB::transaction(function () use ($actor, $staff): void {
            $administratorIds = User::query()->activeAdministrators()->orderBy('id')->lockForUpdate()->pluck('id');
            $actor = User::query()->lockForUpdate()->find($actor->getKey()) ?? throw new AuthorizationException;
            $staff = User::query()->lockForUpdate()->findOrFail($staff->getKey());

            Gate::forUser($actor)->authorize('delete', $staff);

            if ($administratorIds->count() === 1 && $administratorIds->containsStrict($staff->getKey())) {
                throw new AuthorizationException('The last active administrator cannot be deleted.');
            }

            $staff->delete();
        });
    }
}
