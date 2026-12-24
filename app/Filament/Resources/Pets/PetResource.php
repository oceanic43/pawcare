<?php

namespace App\Filament\Resources\Pets;

use App\Enums\PetSex;
use App\Filament\Resources\Pets\Pages\CreatePet;
use App\Filament\Resources\Pets\Pages\EditPet;
use App\Filament\Resources\Pets\Pages\ListPets;
use App\Filament\Resources\Pets\Pages\ViewPet;
use App\Filament\Resources\Pets\RelationManagers\AppointmentsRelationManager;
use App\Models\Pet;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use UnitEnum;

class PetResource extends Resource
{
    protected static ?string $model = Pet::class;

    protected static string|UnitEnum|null $navigationGroup = 'Clinic Management';

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHeart;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Patient Profile')
                ->description('Basic medical profile details for a pet patient.')
                ->columnSpanFull()
                ->columns(2)
                ->schema(static::formFields()),
        ]);
    }

    /** @return array<int, Component> */
    public static function formFields(bool $includeOwner = true): array
    {
        return [
            TextInput::make('name')->required()->maxLength(120),
            ...($includeOwner ? [
                Select::make('owner_id')->relationship('owner', 'name')->searchable()->required(),
            ] : []),
            TextInput::make('species')->required()->maxLength(60),
            TextInput::make('breed')->maxLength(120),
            Select::make('sex')
                ->options(collect(PetSex::cases())->mapWithKeys(fn (PetSex $sex): array => [$sex->value => Str::headline($sex->value)])->all())
                ->required(),
            DatePicker::make('date_of_birth')
                ->label('Date of birth')
                ->maxDate(fn (): string => now(config('pawcare.clinic_timezone'))->toDateString()),
        ];
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Patient Profile')
                ->columnSpanFull()
                ->columns(2)
                ->schema([
                    TextEntry::make('name'),
                    TextEntry::make('owner.name')->label('Owner'),
                    TextEntry::make('species'),
                    TextEntry::make('breed')->placeholder('—'),
                    TextEntry::make('sex')
                        ->badge()
                        ->formatStateUsing(fn (PetSex $state): string => Str::headline($state->value))
                        ->color(fn (PetSex $state): string => match ($state) {
                            PetSex::Male => 'info',
                            PetSex::Female => 'danger',
                            PetSex::Unknown => 'gray',
                        }),
                    TextEntry::make('date_of_birth')->label('Date of birth')->date()->placeholder('—'),
                ]),
        ]);
    }

    public static function columns(): array
    {
        return [
            TextColumn::make('name')->searchable()->sortable(),
            TextColumn::make('owner.name')->label('Owner')->searchable(),
            TextColumn::make('species')->searchable(),
            TextColumn::make('breed')->placeholder('—'),
            TextColumn::make('sex')
                ->badge()
                ->formatStateUsing(fn (PetSex $state): string => Str::headline($state->value))
                ->color(fn (PetSex $state): string => match ($state) {
                    PetSex::Male => 'info',
                    PetSex::Female => 'danger',
                    PetSex::Unknown => 'gray',
                }),
        ];
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns(static::columns())
            ->filters([
                SelectFilter::make('sex')
                    ->options(collect(PetSex::cases())->mapWithKeys(fn (PetSex $sex): array => [$sex->value => Str::headline($sex->value)])->all()),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->emptyStateHeading('No pets registered yet')
            ->emptyStateDescription('Register a pet profile to keep track of clinic visits and history.')
            ->emptyStateIcon(Heroicon::OutlinedHeart);
    }

    public static function getRelations(): array
    {
        return [AppointmentsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPets::route('/'),
            'create' => CreatePet::route('/create'),
            'view' => ViewPet::route('/{record}'),
            'edit' => EditPet::route('/{record}/edit'),
        ];
    }
}
