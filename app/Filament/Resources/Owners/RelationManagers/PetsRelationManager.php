<?php

namespace App\Filament\Resources\Owners\RelationManagers;

use App\Filament\Actions\DeleteRecord;
use App\Filament\Resources\Pets\PetResource;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class PetsRelationManager extends RelationManager
{
    protected static string $relationship = 'pets';

    public function form(Schema $schema): Schema
    {
        return $schema->components(PetResource::formFields(includeOwner: false));
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns(PetResource::columns())
            ->headerActions([CreateAction::make()])
            ->recordActions([EditAction::make(), DeleteRecord::make()])
            ->emptyStateHeading('No pets on file for this owner')
            ->emptyStateDescription('Register a pet to link appointments to this owner.')
            ->emptyStateIcon(Heroicon::OutlinedHeart);
    }
}
