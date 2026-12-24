<?php

namespace App\Filament\Resources\Users;

use App\Actions\SaveStaffAccount;
use App\Enums\UserRole;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\User;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use UnitEnum;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|UnitEnum|null $navigationGroup = 'Administration';

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Staff Account Details')
                ->description('Manage clinic staff login credentials, assigned role, and active panel access.')
                ->columnSpanFull()
                ->columns(2)
                ->schema([
                    TextInput::make('name')->required()->maxLength(255),
                    TextInput::make('email')->email()->required()->maxLength(255),
                    TextInput::make('password')
                        ->password()
                        ->helperText(fn (string $operation): ?string => $operation === 'edit' ? 'Leave blank to keep the current password.' : null)
                        ->required(fn (string $operation): bool => $operation === 'create')
                        ->saved(fn (?string $state): bool => filled($state)),
                    Select::make('role')
                        ->options(collect(UserRole::cases())->mapWithKeys(fn (UserRole $role): array => [$role->value => Str::headline($role->value)])->all())
                        ->default(UserRole::Receptionist->value)
                        ->required(),
                    Toggle::make('is_active')
                        ->label('Active account')
                        ->helperText('Inactive staff cannot sign in or access the PawCare panel.')
                        ->default(true)
                        ->columnSpanFull(),
                ]),
        ]);
    }

    /** @param array<string, mixed> $data */
    public static function saveStaff(array $data, ?User $record = null, string $statePath = 'data'): User
    {
        try {
            return app(SaveStaffAccount::class)(Filament::auth()->user(), $data, $record);
        } catch (ValidationException $exception) {
            throw ValidationException::withMessages(
                collect($exception->errors())
                    ->mapWithKeys(fn (array $messages, string $key): array => ["{$statePath}.{$key}" => $messages])
                    ->all(),
            );
        }
    }

    public static function columns(): array
    {
        return [
            TextColumn::make('name')->searchable()->sortable(),
            TextColumn::make('email')->searchable(),
            TextColumn::make('role')
                ->badge()
                ->formatStateUsing(fn (UserRole $state): string => Str::headline($state->value))
                ->color(fn (UserRole $state): string => match ($state) {
                    UserRole::Admin => 'primary',
                    UserRole::Veterinarian => 'success',
                    UserRole::Receptionist => 'warning',
                }),
            IconColumn::make('is_active')->label('Active')->boolean(),
            TextColumn::make('created_at')->label('Created')->dateTime(timezone: config('pawcare.clinic_timezone'))->sortable(),
        ];
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns(static::columns())
            ->filters([
                SelectFilter::make('role')
                    ->options(collect(UserRole::cases())->mapWithKeys(fn (UserRole $role): array => [$role->value => Str::headline($role->value)])->all()),
                TernaryFilter::make('is_active')
                    ->label('Active status'),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->emptyStateHeading('No staff accounts yet')
            ->emptyStateDescription('Create clinic administrator, veterinarian, or receptionist accounts here.')
            ->emptyStateIcon(Heroicon::OutlinedUsers);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUsers::route('/'),
            'create' => CreateUser::route('/create'),
            'edit' => EditUser::route('/{record}/edit'),
        ];
    }
}
