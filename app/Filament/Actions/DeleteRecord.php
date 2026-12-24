<?php

namespace App\Filament\Actions;

use App\Actions\DeleteStaffAccount;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Gate;

class DeleteRecord
{
    public static function make(): DeleteAction
    {
        return DeleteAction::make()
            ->failureNotificationTitle('This record could not be deleted')
            ->using(function (Model $record): bool {
                $actor = Filament::auth()->user();
                Gate::forUser($actor)->authorize('delete', $record);

                try {
                    if ($record instanceof User) {
                        app(DeleteStaffAccount::class)($actor, $record);

                        return true;
                    }

                    return (bool) $record->delete();
                } catch (QueryException $exception) {
                    if (! str_contains($exception->getMessage(), 'FOREIGN KEY constraint failed')) {
                        throw $exception;
                    }

                    return false;
                }
            })
            ->failureNotification(fn ($notification) => $notification->body('Related records must be kept or resolved before this record can be deleted.'));
    }
}
