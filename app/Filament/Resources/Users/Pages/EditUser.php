<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Actions\DeleteRecord;
use App\Filament\Resources\Users\UserResource;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteRecord::make()];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return UserResource::saveStaff($data, $record);
    }
}
