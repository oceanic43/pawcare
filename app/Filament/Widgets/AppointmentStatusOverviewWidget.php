<?php

namespace App\Filament\Widgets;

use App\Enums\AppointmentStatus;
use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class AppointmentStatusOverviewWidget extends Widget
{
    protected string $view = 'filament.widgets.appointment-status-overview-widget';

    /** @var int|string|array<string, ?int> */
    protected int|string|array $columnSpan = [
        'default' => 'full',
        'lg' => 5,
    ];

    protected static ?int $sort = 4;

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

        $counts = Appointment::query()
            ->visibleTo($actor)
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $total = (int) $counts->sum();
        $radius = 58.0;
        $circumference = 2 * M_PI * $radius;
        $accumulated = 0.0;

        $statuses = collect(AppointmentStatus::cases())->map(function (AppointmentStatus $status) use ($counts, $total, $circumference, &$accumulated): array {
            $count = (int) ($counts[$status->value] ?? 0);
            $share = $total > 0 ? (int) round(($count / $total) * 100) : 0;
            $segmentLength = $total > 0 ? ($count / $total) * $circumference : 0.0;
            $offset = -$accumulated;
            $accumulated += $segmentLength;

            $color = match ($status) {
                AppointmentStatus::Scheduled => '#9EB58E',
                AppointmentStatus::Confirmed => '#6F9281',
                AppointmentStatus::Completed => '#C4A8A1',
                AppointmentStatus::Cancelled => '#8FA4B5',
                AppointmentStatus::NoShow => '#E5BD8E',
            };

            return [
                'value' => $status->value,
                'label' => Str::headline($status->value),
                'count' => $count,
                'share' => $share,
                'color' => $color,
                'dashArray' => sprintf('%.2f %.2f', $segmentLength, $circumference),
                'dashOffset' => sprintf('%.2f', $offset),
            ];
        })->all();

        return [
            'isVeterinarian' => $actor->role === UserRole::Veterinarian,
            'total' => $total,
            'radius' => $radius,
            'statuses' => $statuses,
        ];
    }
}
