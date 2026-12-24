<?php

namespace App\Filament\Resources\Appointments\Pages;

use App\Filament\Resources\Appointments\AppointmentResource;
use App\Models\Appointment;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Contracts\Support\Htmlable;

class ViewAppointment extends ViewRecord
{
    protected static string $resource = AppointmentResource::class;

    public function getHeading(): string|Htmlable
    {
        /** @var Appointment $record */
        $record = $this->getRecord();
        $petName = $record->pet?->name;

        return $petName ? "{$petName} — {$record->service}" : $record->service;
    }

    public function getSubheading(): string|Htmlable|null
    {
        /** @var Appointment $record */
        $record = $this->getRecord();
        $clinicTimezone = config('pawcare.clinic_timezone');
        $scheduled = $record->scheduled_at->setTimezone($clinicTimezone)->format('M j, Y, g:i A');
        $veterinarian = $record->veterinarian?->name;

        return $veterinarian
            ? "Scheduled for {$scheduled} ({$clinicTimezone}) · {$veterinarian}"
            : "Scheduled for {$scheduled} ({$clinicTimezone})";
    }

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
