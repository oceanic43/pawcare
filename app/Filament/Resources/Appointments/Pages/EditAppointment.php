<?php

namespace App\Filament\Resources\Appointments\Pages;

use App\Filament\Actions\DeleteRecord;
use App\Filament\Resources\Appointments\AppointmentResource;
use App\Models\Appointment;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;

class EditAppointment extends EditRecord
{
    protected static string $resource = AppointmentResource::class;

    public function getHeading(): string|Htmlable
    {
        /** @var Appointment $record */
        $record = $this->getRecord();
        $petName = $record->pet?->name;

        return $petName ? "Edit Appointment: {$petName} — {$record->service}" : "Edit Appointment: {$record->service}";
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
        return [ViewAction::make(), DeleteRecord::make()];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return AppointmentResource::saveBooking($data, $record);
    }
}
