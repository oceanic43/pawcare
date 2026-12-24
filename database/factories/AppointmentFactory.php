<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\Pet;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Appointment>
 */
class AppointmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'pet_id' => Pet::factory(),
            'veterinarian_id' => User::factory()->role(UserRole::Veterinarian),
            'scheduled_at' => now()->addDay(),
            'service' => 'Checkup',
        ];
    }
}
