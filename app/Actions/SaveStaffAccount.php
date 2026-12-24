<?php

namespace App\Actions;

use App\Enums\UserRole;
use App\Models\User;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class SaveStaffAccount
{
    /** @param array<string, mixed> $input */
    public function __invoke(User $actor, array $input, ?User $staff = null): User
    {
        return DB::transaction(function () use ($actor, $input, $staff): User {
            $administratorIds = User::query()->activeAdministrators()->orderBy('id')->lockForUpdate()->pluck('id');
            $actor = User::query()->lockForUpdate()->find($actor->getKey()) ?? throw new AuthorizationException;
            $staff = $staff === null ? new User : User::query()->lockForUpdate()->findOrFail($staff->getKey());

            Gate::forUser($actor)->authorize('saveFields', [$staff, $input]);

            $required = $staff->exists ? ['sometimes', 'required'] : ['required'];

            if (is_string($input['email'] ?? null)) {
                $input['email'] = Str::lower(trim($input['email']));
            }

            $data = Validator::make($input, [
                'name' => [...$required, 'string', 'max:255'],
                'email' => [...$required, 'bail', 'email', 'max:255', function (string $attribute, string $value, Closure $fail) use ($staff): void {
                    $accounts = User::query()->select('email');

                    if ($staff->exists) {
                        $accounts->whereKeyNot($staff->getKey());
                    }

                    if ($accounts->cursor()->contains(fn (User $account): bool => Str::lower(trim($account->email)) === $value)) {
                        $fail('The email has already been taken.');
                    }
                }],
                'password' => [...$required, 'string', Password::defaults()],
                'role' => ['sometimes', 'required', Rule::enum(UserRole::class)],
                'is_active' => ['sometimes', 'required', 'boolean'],
            ])->validate();

            $staff->forceFill($data);

            if ($administratorIds->count() === 1 && $administratorIds->containsStrict($staff->getKey())
                && ($staff->role !== UserRole::Admin || ! $staff->is_active)) {
                throw new AuthorizationException('The last active administrator must remain active and retain the administrator role.');
            }

            $staff->save();

            return $staff;
        });
    }
}
