<?php

namespace Tests\Feature;

use App\Filament\Resources\Appointments\AppointmentResource;
use App\Filament\Resources\Owners\OwnerResource;
use App\Filament\Resources\Pets\PetResource;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Http\Middleware\Authenticate;
use Livewire\Livewire;
use Tests\TestCase;

class FilamentPanelAccessTest extends TestCase
{
    public function test_guest_is_redirected_to_the_admin_login(): void
    {
        $this->get('/admin')->assertRedirect(route('filament.admin.auth.login'));
        $this->get('/admin/login')->assertOk();
    }

    public function test_staff_must_remain_active_to_access_the_panel(): void
    {
        $staff = User::factory()->make(['id' => 1]);

        $this->actingAs($staff)->get('/admin')->assertOk();

        $staff->is_active = false;

        $this->get('/admin')->assertForbidden();
    }

    public function test_admin_authentication_middleware_is_registered_for_livewire_updates(): void
    {
        $panel = Filament::getPanel('admin');

        $this->assertSame('admin', $panel->getPath());
        $this->assertContains(Authenticate::class, $panel->getAuthMiddleware());
        $this->assertContains(Authenticate::class, Livewire::getPersistentMiddleware());
        $this->assertCount(4, $panel->getResources());
        $this->assertEqualsCanonicalizing([
            AppointmentResource::class,
            OwnerResource::class,
            PetResource::class,
            UserResource::class,
        ], array_values($panel->getResources()));
    }
}
