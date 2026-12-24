<?php

namespace App\Filament\Resources\Pets\RelationManagers;

use App\Filament\Actions\DeleteRecord;
use App\Filament\Resources\Appointments\AppointmentResource;
use App\Models\Appointment;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class AppointmentsRelationManager extends RelationManager
{
    protected static string $relationship = 'appointments';

    public function form(Schema $schema): Schema
    {
        return $schema->components(AppointmentResource::formFields(includePet: false));
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('service')
            ->modifyQueryUsing(function (Builder $query): Builder {
                $actor = Filament::auth()->user();

                return $actor ? $query->visibleTo($actor) : $query->whereRaw('1 = 0');
            })
            ->columns(AppointmentResource::columns())
            ->defaultSort('scheduled_at', 'desc')
            ->headerActions([
                CreateAction::make()->using(fn (array $data): Appointment => AppointmentResource::saveBooking([
                    ...$data,
                    'pet_id' => $this->getOwnerRecord()->getKey(),
                ], statePath: $this->getMountedActionSchema()?->getStatePath() ?? 'mountedActions.0.data')),
            ])
            ->recordActions([
                EditAction::make()->using(fn (Appointment $record, array $data): Appointment => AppointmentResource::saveBooking(
                    $data,
                    $record,
                    statePath: $this->getMountedActionSchema()?->getStatePath() ?? 'mountedActions.0.data',
                )),
                DeleteRecord::make(),
            ])
            ->emptyStateHeading('No appointments for this pet yet')
            ->emptyStateDescription('Schedule an appointment to record upcoming or completed visits.')
            ->emptyStateIcon(Heroicon::OutlinedCalendarDays);
    }
}
