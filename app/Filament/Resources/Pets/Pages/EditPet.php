<?php

namespace App\Filament\Resources\Pets\Pages;

use App\Filament\Actions\DeleteRecord;
use App\Filament\Resources\Pets\PetResource;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditPet extends EditRecord
{
    protected static string $resource = PetResource::class;

    protected function getHeaderActions(): array
    {
        return [ViewAction::make(), DeleteRecord::make()];
    }
}
