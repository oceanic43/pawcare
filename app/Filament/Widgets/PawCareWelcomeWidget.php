<?php

namespace App\Filament\Widgets;

use App\Enums\UserRole;
use App\Filament\Resources\Appointments\AppointmentResource;
use App\Filament\Resources\Owners\OwnerResource;
use App\Filament\Resources\Users\UserResource;
use App\Models\Appointment;
use App\Models\Owner;
use App\Models\User;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Gate;

class PawCareWelcomeWidget extends Widget
{
    protected string $view = 'filament.widgets.pawcare-welcome-widget';

    protected int|string|array $columnSpan = 'full';

    protected static ?int $sort = 1;

    protected static bool $isLazy = false;

    public static function canView(): bool
    {
        return (bool) Filament::auth()->user()?->is_active;
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        /** @var User $actor */
        $actor = Filament::auth()->user();
        $clinicNow = CarbonImmutable::now(config('pawcare.clinic_timezone'));

        $greeting = match (true) {
            $clinicNow->hour < 12 => 'Good morning',
            $clinicNow->hour < 18 => 'Good afternoon',
            default => 'Good evening',
        };

        $roleLabel = match ($actor->role) {
            UserRole::Admin => 'Administrator',
            UserRole::Veterinarian => 'Veterinarian',
            UserRole::Receptionist => 'Receptionist',
        };

        $gate = Gate::forUser($actor);

        return [
            'greeting' => $greeting,
            'staffName' => $actor->name,
            'roleLabel' => $roleLabel,
            'clinicDate' => $clinicNow->format('l, F j, Y'),
            'clinicTimezone' => config('pawcare.clinic_timezone'),
            'canCreateAppointment' => $gate->allows('create', Appointment::class),
            'createAppointmentUrl' => AppointmentResource::getUrl('create'),
            'canCreateOwner' => $gate->allows('create', Owner::class),
            'createOwnerUrl' => OwnerResource::getUrl('create'),
            'canViewUsers' => $gate->allows('viewAny', User::class),
            'usersUrl' => UserResource::getUrl('index'),
        ];
    }
}
