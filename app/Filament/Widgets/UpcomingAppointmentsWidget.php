<?php

namespace App\Filament\Widgets;

use App\Enums\AppointmentStatus;
use App\Enums\UserRole;
use App\Filament\Resources\Appointments\AppointmentResource;
use App\Models\Appointment;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class UpcomingAppointmentsWidget extends Widget
{
    protected string $view = 'filament.widgets.upcoming-appointments-widget';

    /** @var int|string|array<string, ?int> */
    protected int|string|array $columnSpan = [
        'default' => 'full',
        'lg' => 7,
    ];

    protected static ?int $sort = 3;

    public static function canView(): bool
    {
        $actor = Filament::auth()->user();

        return $actor instanceof User
            && $actor->is_active
            && Gate::forUser($actor)->allows('viewAny', Appointment::class);
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        /** @var User $actor */
        $actor = Filament::auth()->user();
        $isVeterinarian = $actor->role === UserRole::Veterinarian;
        $clinicTimezone = config('pawcare.clinic_timezone');
        $gate = Gate::forUser($actor);

        $appointments = Appointment::query()
            ->visibleTo($actor)
            ->with(['pet', 'veterinarian'])
            ->orderByRaw('CASE WHEN scheduled_at >= ? THEN 0 ELSE 1 END', [now()->utc()->toDateTimeString()])
            ->orderBy('scheduled_at')
            ->limit(5)
            ->get()
            ->map(function (Appointment $appointment) use ($clinicTimezone, $gate): array {
                return [
                    'id' => $appointment->getKey(),
                    'petName' => $appointment->pet?->name ?? 'Unknown pet',
                    'service' => $appointment->service,
                    'veterinarianName' => $appointment->veterinarian?->name,
                    'scheduledDisplay' => $appointment->scheduled_at->setTimezone($clinicTimezone)->format('M j, Y · g:i A'),
                    'statusLabel' => Str::headline($appointment->status->value),
                    'badgeClasses' => match ($appointment->status) {
                        AppointmentStatus::Scheduled => 'bg-[#9EB58E]/25 text-[#3B4F30] dark:bg-[#9EB58E]/20 dark:text-[#D4E3C9]',
                        AppointmentStatus::Confirmed => 'bg-[#6F9281]/22 text-[#2A4B3C] dark:bg-[#6F9281]/25 dark:text-[#C5E0D2]',
                        AppointmentStatus::Completed => 'bg-[#C4A8A1]/28 text-[#5E413B] dark:bg-[#C4A8A1]/22 dark:text-[#E8D5D0]',
                        AppointmentStatus::Cancelled => 'bg-[#8FA4B5]/25 text-[#364B5C] dark:bg-[#8FA4B5]/22 dark:text-[#CEDCE7]',
                        AppointmentStatus::NoShow => 'bg-[#E5BD8E]/32 text-[#6B4A1E] dark:bg-[#E5BD8E]/22 dark:text-[#F5DEC0]',
                    },
                    'url' => $gate->allows('view', $appointment)
                        ? AppointmentResource::getUrl('view', ['record' => $appointment])
                        : null,
                ];
            })
            ->all();

        return [
            'heading' => $isVeterinarian ? 'My Upcoming & Recent Appointments' : 'Upcoming & Recent Appointments',
            'description' => $isVeterinarian
                ? 'Your scheduled visits appear first in clinic time (Asia/Manila).'
                : 'Soonest scheduled visits appear first in clinic time (Asia/Manila).',
            'viewAllUrl' => AppointmentResource::getUrl('index'),
            'appointments' => $appointments,
        ];
    }
}
