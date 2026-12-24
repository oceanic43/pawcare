<?php

namespace App\Filament\Resources\Appointments;

use App\Actions\SaveAppointment;
use App\Enums\AppointmentStatus;
use App\Enums\UserRole;
use App\Filament\Resources\Appointments\Pages\CreateAppointment;
use App\Filament\Resources\Appointments\Pages\EditAppointment;
use App\Filament\Resources\Appointments\Pages\ListAppointments;
use App\Filament\Resources\Appointments\Pages\ViewAppointment;
use App\Models\Appointment;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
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
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use UnitEnum;

class AppointmentResource extends Resource
{
    protected static ?string $model = Appointment::class;

    protected static string|UnitEnum|null $navigationGroup = 'Clinic Management';

    protected static ?int $navigationSort = 3;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?string $recordTitleAttribute = 'service';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Appointment Details')
                ->description('All visit times are displayed in clinic time (Asia/Manila) and stored in UTC.')
                ->columnSpanFull()
                ->columns(2)
                ->schema(static::formFields()),
        ]);
    }

    /** @return array<int, Component> */
    public static function formFields(bool $includePet = true): array
    {
        $canEditBooking = fn (): bool => Filament::auth()->user()?->role !== UserRole::Veterinarian;

        return [
            ...($includePet ? [
                Select::make('pet_id')->relationship('pet', 'name')->searchable()->required()
                    ->saveRelationshipsUsing(null)->visible($canEditBooking),
            ] : []),
            Select::make('veterinarian_id')
                ->relationship('veterinarian', 'name', modifyQueryUsing: function (Builder $query, ?Appointment $record): Builder {
                    return $query->where(function (Builder $users) use ($record): void {
                        $users->eligibleVeterinarians();

                        if ($record?->exists) {
                            $users->orWhereKey($record->veterinarian_id);
                        }
                    });
                })
                ->searchable()->required()->saveRelationshipsUsing(null)->visible($canEditBooking),
            DateTimePicker::make('scheduled_at')->label('Scheduled time')
                ->timezone(config('pawcare.clinic_timezone'))->seconds(false)->required()->visible($canEditBooking),
            TextInput::make('service')->required()->maxLength(120)->visible($canEditBooking),
            Select::make('status')->options(function (?Appointment $record): array {
                $actor = Filament::auth()->user();

                return collect(AppointmentStatus::cases())
                    ->filter(fn (AppointmentStatus $status): bool => $record?->status === $status
                        || ($actor && Gate::forUser($actor)->allows('saveFields', [$record ?? new Appointment, ['status' => $status]])))
                    ->mapWithKeys(fn (AppointmentStatus $status): array => [$status->value => Str::headline($status->value)])
                    ->all();
            })->default(AppointmentStatus::Scheduled->value)->required(),
            Textarea::make('notes')->maxLength(2000)->columnSpanFull()
                ->visible(fn (): bool => Filament::auth()->user()?->role !== UserRole::Receptionist),
        ];
    }

    /** @param array<string, mixed> $data */
    public static function saveBooking(array $data, ?Appointment $record = null, string $statePath = 'data'): Appointment
    {
        if (isset($data['scheduled_at'])) {
            $data['scheduled_at'] = CarbonImmutable::parse($data['scheduled_at'], config('app.timezone'))
                ->setTimezone(config('pawcare.clinic_timezone'))->format('Y-m-d H:i');
        }

        try {
            return app(SaveAppointment::class)(Filament::auth()->user(), $data, $record);
        } catch (ValidationException $exception) {
            throw ValidationException::withMessages(
                collect($exception->errors())
                    ->mapWithKeys(fn (array $messages, string $key): array => ["{$statePath}.{$key}" => $messages])
                    ->all(),
            );
        }
    }

    public static function getEloquentQuery(): Builder
    {
        $actor = Filament::auth()->user();

        return $actor
            ? parent::getEloquentQuery()->visibleTo($actor)
            : parent::getEloquentQuery()->whereRaw('1 = 0');
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Appointment Details')
                ->columnSpanFull()
                ->columns(2)
                ->schema([
                    TextEntry::make('pet.name')->label('Pet'),
                    TextEntry::make('veterinarian.name')->label('Veterinarian'),
                    TextEntry::make('scheduled_at')->label('Scheduled time')->dateTime(timezone: config('pawcare.clinic_timezone')),
                    TextEntry::make('service'),
                    TextEntry::make('status')
                        ->badge()
                        ->formatStateUsing(fn (AppointmentStatus $state): string => Str::headline($state->value))
                        ->color(fn (AppointmentStatus $state): string => match ($state) {
                            AppointmentStatus::Scheduled => 'gray',
                            AppointmentStatus::Confirmed => 'info',
                            AppointmentStatus::Completed => 'success',
                            AppointmentStatus::Cancelled => 'danger',
                            AppointmentStatus::NoShow => 'warning',
                        }),
                    TextEntry::make('notes')->placeholder('No clinical notes recorded.')->columnSpanFull(),
                ]),
        ]);
    }

    public static function columns(): array
    {
        return [
            TextColumn::make('pet.name')->label('Pet')->searchable(),
            TextColumn::make('veterinarian.name')->label('Veterinarian')->searchable(),
            TextColumn::make('scheduled_at')->label('Scheduled time')->dateTime(timezone: config('pawcare.clinic_timezone'))->sortable(),
            TextColumn::make('service')->searchable(),
            TextColumn::make('status')->badge()
                ->formatStateUsing(fn (AppointmentStatus $state): string => Str::headline($state->value))
                ->color(fn (AppointmentStatus $state): string => match ($state) {
                    AppointmentStatus::Scheduled => 'gray',
                    AppointmentStatus::Confirmed => 'info',
                    AppointmentStatus::Completed => 'success',
                    AppointmentStatus::Cancelled => 'danger',
                    AppointmentStatus::NoShow => 'warning',
                }),
        ];
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns(static::columns())
            ->defaultSort('scheduled_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->options(collect(AppointmentStatus::cases())->mapWithKeys(fn (AppointmentStatus $status): array => [$status->value => Str::headline($status->value)])->all()),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->emptyStateHeading('No appointments found')
            ->emptyStateDescription('Book an appointment to schedule an upcoming patient visit.')
            ->emptyStateIcon(Heroicon::OutlinedCalendarDays);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAppointments::route('/'),
            'create' => CreateAppointment::route('/create'),
            'view' => ViewAppointment::route('/{record}'),
            'edit' => EditAppointment::route('/{record}/edit'),
        ];
    }
}
