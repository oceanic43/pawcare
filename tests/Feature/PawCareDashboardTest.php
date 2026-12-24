<?php

namespace Tests\Feature;

use App\Enums\AppointmentStatus;
use App\Enums\UserRole;
use App\Filament\Pages\Dashboard;
use App\Filament\Resources\Appointments\AppointmentResource;
use App\Filament\Resources\Appointments\Pages\EditAppointment;
use App\Filament\Resources\Appointments\Pages\ViewAppointment;
use App\Filament\Resources\Owners\OwnerResource;
use App\Filament\Resources\Pets\PetResource;
use App\Filament\Resources\Users\UserResource;
use App\Filament\Widgets\AppointmentStatusOverviewWidget;
use App\Filament\Widgets\ClinicStatsWidget;
use App\Filament\Widgets\PawCareWelcomeWidget;
use App\Filament\Widgets\UpcomingAppointmentsWidget;
use App\Models\Appointment;
use App\Models\Owner;
use App\Models\Pet;
use App\Models\User;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Filament\FontProviders\LocalFontProvider;
use Filament\Widgets\FilamentInfoWidget;
use Livewire\Livewire;
use Tests\TestCase;

class PawCareDashboardTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate')->assertSuccessful();
        $this->travelTo(CarbonImmutable::parse('2027-01-08 01:00:00 UTC'));
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_panel_branding_local_fonts_navigation_groups_and_widgets_are_configured(): void
    {
        $panel = Filament::getPanel('admin');

        $this->assertSame('PawCare', $panel->getBrandName());
        $this->assertSame(LocalFontProvider::class, $panel->getFontProvider());
        $this->assertSame('Nunito', $panel->getFontFamily());
        $this->assertStringEndsWith('/fonts/pawcare/index.css', (string) $panel->getFontUrl());
        $this->assertStringEndsWith('/images/pawcare/favicon.svg', (string) $panel->getFavicon());

        $this->assertNotContains(FilamentInfoWidget::class, $panel->getWidgets());
        $this->assertSame([
            PawCareWelcomeWidget::class,
            ClinicStatsWidget::class,
            UpcomingAppointmentsWidget::class,
            AppointmentStatusOverviewWidget::class,
        ], $panel->getWidgets());

        $this->assertSame(['default' => 1, 'lg' => 12], app(Dashboard::class)->getColumns());
        $this->assertSame('Overview', Dashboard::getNavigationGroup());
        $this->assertSame('Clinic Management', OwnerResource::getNavigationGroup());
        $this->assertSame('Clinic Management', PetResource::getNavigationGroup());
        $this->assertSame('Clinic Management', AppointmentResource::getNavigationGroup());
        $this->assertSame('Administration', UserResource::getNavigationGroup());
    }

    public function test_login_page_displays_pawcare_branding_banner_and_local_fonts_without_external_font_cdns(): void
    {
        $response = $this->get('/admin/login')->assertOk();

        $response
            ->assertSee('PawCare')
            ->assertSee('images/pawcare/dashboard-banner-final.png', false)
            ->assertSee('images/pawcare/favicon.svg', false)
            ->assertSee('fonts/pawcare/index.css', false)
            ->assertDontSee('fonts.bunny.net', false)
            ->assertDontSee('fonts.googleapis.com', false);

        $this->assertFileExists(public_path('images/pawcare/dashboard-banner.png'));
        $this->assertFileExists(public_path('images/pawcare/dashboard-banner-final.png'));
        $this->assertFileExists(public_path('images/pawcare/sidebar-sleeping-cat.svg'));
    }

    public function test_dashboard_renders_for_admin_receptionist_and_veterinarian_with_authorized_controls(): void
    {
        $admin = User::factory()->role(UserRole::Admin)->create(['name' => 'Admin Staff']);
        $receptionist = User::factory()->role(UserRole::Receptionist)->create(['name' => 'Front Desk']);
        $veterinarian = User::factory()->role(UserRole::Veterinarian)->create(['name' => 'Clinic Vet']);

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('images/pawcare/dashboard-banner-final.png', false)
            ->assertSee('images/pawcare/sidebar-sleeping-cat.svg', false)
            ->assertSee('Good morning,')
            ->assertSee('Admin Staff')
            ->assertSee('Book Appointment')
            ->assertSee('Register Owner')
            ->assertSee('Manage Staff')
            ->assertSee('Administration');

        $this->actingAs($receptionist)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Good morning,')
            ->assertSee('Front Desk')
            ->assertSee('Book Appointment')
            ->assertSee('Register Owner')
            ->assertDontSee('Manage Staff');

        $this->actingAs($veterinarian)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Good morning,')
            ->assertSee('Clinic Vet')
            ->assertDontSee('Book Appointment')
            ->assertDontSee('Register Owner')
            ->assertDontSee('Manage Staff');
    }

    public function test_dashboard_widgets_respect_appointment_visibility_and_render_accurate_chart_totals(): void
    {
        $admin = User::factory()->role(UserRole::Admin)->create();
        $veterinarian = User::factory()->role(UserRole::Veterinarian)->create();
        $otherVeterinarian = User::factory()->role(UserRole::Veterinarian)->create();
        $owner = Owner::factory()->create();
        $pet = Pet::factory()->for($owner)->create(['name' => 'Bantay']);

        $ownUpcoming = Appointment::factory()->for($pet)->for($veterinarian, 'veterinarian')->create([
            'scheduled_at' => '2027-01-09 02:00:00',
            'service' => 'Own Wellness Check',
            'status' => AppointmentStatus::Confirmed,
        ]);
        $otherUpcoming = Appointment::factory()->for($pet)->for($otherVeterinarian, 'veterinarian')->create([
            'scheduled_at' => '2027-01-09 03:00:00',
            'service' => 'Confidential Other Vet Visit',
            'status' => AppointmentStatus::Scheduled,
        ]);
        $otherCompleted = Appointment::factory()->for($pet)->for($otherVeterinarian, 'veterinarian')->create([
            'scheduled_at' => '2027-01-07 02:00:00',
            'service' => 'Other Completed Visit',
            'status' => AppointmentStatus::Completed,
        ]);

        $this->actingAs($veterinarian);

        Livewire::test(ClinicStatsWidget::class)
            ->assertOk()
            ->assertSee('My Appointments')
            ->assertSee('My Upcoming Visits');

        Livewire::test(AppointmentStatusOverviewWidget::class)
            ->assertOk()
            ->assertSee('Breakdown of appointments assigned to you.')
            ->assertSee('100%')
            ->assertSee('Visit')
            ->assertSee('#6F9281', false);

        Livewire::test(UpcomingAppointmentsWidget::class)
            ->assertOk()
            ->assertSee('View All')
            ->assertSee('Bantay')
            ->assertSee($ownUpcoming->service)
            ->assertSee('Jan 9, 2027 · 10:00 AM')
            ->assertDontSee($otherUpcoming->service)
            ->assertDontSee($otherCompleted->service);

        $this->actingAs($admin);

        Livewire::test(AppointmentStatusOverviewWidget::class)
            ->assertOk()
            ->assertSee('Breakdown across all clinic appointments.')
            ->assertSee('33%')
            ->assertSee('Visits')
            ->assertSee('#9EB58E', false)
            ->assertSee('#6F9281', false)
            ->assertSee('#C4A8A1', false);

        Livewire::test(UpcomingAppointmentsWidget::class)
            ->assertOk()
            ->assertSee($ownUpcoming->service)
            ->assertSee($otherUpcoming->service)
            ->assertSee($otherCompleted->service);
    }

    public function test_dashboard_widgets_handle_empty_appointments_safely(): void
    {
        $admin = User::factory()->role(UserRole::Admin)->create();
        $this->actingAs($admin);

        Livewire::test(AppointmentStatusOverviewWidget::class)
            ->assertOk()
            ->assertSee('0')
            ->assertSee('0%')
            ->assertSee('Visits');

        Livewire::test(UpcomingAppointmentsWidget::class)
            ->assertOk()
            ->assertSee('No appointments scheduled yet');
    }

    public function test_inactive_staff_cannot_view_dashboard_widgets(): void
    {
        $inactiveAdmin = User::factory()->role(UserRole::Admin)->inactive()->create();
        $this->actingAs($inactiveAdmin);

        $this->assertFalse(PawCareWelcomeWidget::canView());
        $this->assertFalse(ClinicStatsWidget::canView());
        $this->assertFalse(AppointmentStatusOverviewWidget::canView());
        $this->assertFalse(UpcomingAppointmentsWidget::canView());
    }

    public function test_appointment_detail_and_edit_pages_display_descriptive_headings(): void
    {
        $admin = User::factory()->role(UserRole::Admin)->create();
        $veterinarian = User::factory()->role(UserRole::Veterinarian)->create(['name' => 'Dr. Miguel Santos']);
        $pet = Pet::factory()->create(['name' => 'Bantay']);
        $appointment = Appointment::factory()->for($pet)->for($veterinarian, 'veterinarian')->create([
            'scheduled_at' => '2027-01-08 01:30:00',
            'service' => 'Annual Rabies Vaccination',
        ]);

        $this->actingAs($admin);

        $this->get(ViewAppointment::getUrl(['record' => $appointment]))
            ->assertOk()
            ->assertSee('Bantay — Annual Rabies Vaccination')
            ->assertSee('Scheduled for Jan 8, 2027, 9:30 AM (Asia/Manila) · Dr. Miguel Santos');

        $this->get(EditAppointment::getUrl(['record' => $appointment]))
            ->assertOk()
            ->assertSee('Edit Appointment: Bantay — Annual Rabies Vaccination')
            ->assertSee('Scheduled for Jan 8, 2027, 9:30 AM (Asia/Manila) · Dr. Miguel Santos');
    }
}
