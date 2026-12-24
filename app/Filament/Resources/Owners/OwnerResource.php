<?php

namespace App\Filament\Resources\Owners;

use App\Filament\Resources\Owners\Pages\CreateOwner;
use App\Filament\Resources\Owners\Pages\EditOwner;
use App\Filament\Resources\Owners\Pages\ListOwners;
use App\Filament\Resources\Owners\Pages\ViewOwner;
use App\Filament\Resources\Owners\RelationManagers\PetsRelationManager;
use App\Models\Owner;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class OwnerResource extends Resource
{
    protected static ?string $model = Owner::class;

    protected static string|UnitEnum|null $navigationGroup = 'Clinic Management';

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Owner Information')
                ->description('Contact details for pet owners registered at PawCare.')
                ->columnSpanFull()
                ->columns(2)
                ->schema([
                    TextInput::make('name')->required()->maxLength(120),
                    TextInput::make('email')->email()->maxLength(254),
                    TextInput::make('phone')->tel()->required()->maxLength(32),
                    Textarea::make('address')->required()->maxLength(500)->columnSpanFull(),
                ]),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Owner Information')
                ->columnSpanFull()
                ->columns(2)
                ->schema([
                    TextEntry::make('name'),
                    TextEntry::make('email')->placeholder('—'),
                    TextEntry::make('phone'),
                    TextEntry::make('address')->columnSpanFull(),
                ]),
        ]);
    }

    public static function columns(): array
    {
        return [
            TextColumn::make('name')->searchable()->sortable(),
            TextColumn::make('email')->searchable()->placeholder('—'),
            TextColumn::make('phone')->searchable(),
            TextColumn::make('address')->wrap(),
            TextColumn::make('created_at')->label('Registered')->dateTime(timezone: config('pawcare.clinic_timezone'))->sortable(),
        ];
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns(static::columns())
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->emptyStateHeading('No pet owners registered yet')
            ->emptyStateDescription('Add a pet owner to start tracking their pets and appointments.')
            ->emptyStateIcon(Heroicon::OutlinedUserGroup);
    }

    public static function getRelations(): array
    {
        return [PetsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOwners::route('/'),
            'create' => CreateOwner::route('/create'),
            'view' => ViewOwner::route('/{record}'),
            'edit' => EditOwner::route('/{record}/edit'),
        ];
    }
}
