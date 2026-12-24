<?php

namespace App\Filament\Widgets;

use App\Enums\AppointmentStatus;
use App\Enums\UserRole;
use App\Filament\Resources\Appointments\AppointmentResource;
use App\Filament\Resources\Owners\OwnerResource;
use App\Filament\Resources\Pets\PetResource;
use App\Models\Appointment;
use App\Models\Owner;
use App\Models\Pet;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Gate;

class ClinicStatsWidget extends Widget
{
    protected string $view = 'filament.widgets.clinic-stats-widget';

    protected int|string|array $columnSpan = 'full';

    protected static ?int $sort = 2;

    public static function canView(): bool
    {
        return (bool) Filament::auth()->user()?->is_active;
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $actor = Filament::auth()->user();

        if (! $actor instanceof User || ! $actor->is_active) {
            return ['cards' => []];
        }

        $gate = Gate::forUser($actor);
        $isVeterinarian = $actor->role === UserRole::Veterinarian;
        $cards = [];

        if ($gate->allows('viewAny', Owner::class)) {
            $cards[] = [
                'label' => 'Registered Owners',
                'value' => Owner::query()->count(),
                'description' => 'Pet families on file',
                'icon' => 'paw',
                'accent' => 'sage',
                'url' => OwnerResource::getUrl('index'),
            ];
        }

        if ($gate->allows('viewAny', Pet::class)) {
            $cards[] = [
                'label' => 'Registered Pets',
                'value' => Pet::query()->count(),
                'description' => 'Patients in clinic care',
                'icon' => 'pet',
                'accent' => 'rose',
                'url' => PetResource::getUrl('index'),
            ];
        }

        if ($gate->allows('viewAny', Appointment::class)) {
            $totalAppointments = Appointment::query()->visibleTo($actor)->count();
            $upcomingAppointments = Appointment::query()
                ->visibleTo($actor)
                ->where('scheduled_at', '>', now())
                ->whereIn('status', [
                    AppointmentStatus::Scheduled->value,
                    AppointmentStatus::Confirmed->value,
                ])
                ->count();

            $cards[] = [
                'label' => $isVeterinarian ? 'My Appointments' : 'Total Appointments',
                'value' => $totalAppointments,
                'description' => $isVeterinarian ? 'Assigned to you' : 'All recorded clinic visits',
                'icon' => 'calendar',
                'accent' => 'slate',
                'url' => AppointmentResource::getUrl('index'),
            ];

            $cards[] = [
                'label' => $isVeterinarian ? 'My Upcoming Visits' : 'Upcoming Appointments',
                'value' => $upcomingAppointments,
                'description' => 'Scheduled & confirmed ahead',
                'icon' => 'clock',
                'accent' => 'ochre',
                'url' => AppointmentResource::getUrl('index'),
            ];
        }

        return ['cards' => $cards];
    }
}
