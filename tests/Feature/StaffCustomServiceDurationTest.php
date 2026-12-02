<?php

namespace Tests\Feature;

use App\Filament\Resources\StaffResource\Pages\EditStaff;
use App\Filament\Resources\StaffResource\RelationManagers\ServicesRelationManager;
use App\Models\Availability;
use App\Models\Booking;
use App\Models\Service;
use App\Models\Staff;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Livewire\Livewire;
use Tests\TestCase;

class StaffCustomServiceDurationTest extends TestCase
{
    use RefreshDatabase;

    private Service $service;
    private Staff $sule;
    private Staff $luciano;
    private User $customer;
    private string $date;

    protected function setUp(): void
    {
        parent::setUp();

        // Prossimo martedÃ¬: pomeriggio 15:00-17:00
        $this->date = Carbon::now()->next(Carbon::TUESDAY)->format('Y-m-d');
        Availability::create(['weekday' => 2, 'slot_type' => 'afternoon', 'start_time' => '15:00:00', 'end_time' => '17:00:00', 'is_active' => true]);

        $this->service = Service::create(['name' => 'Shampoo + Taglio + Barba', 'price' => 20, 'duration' => 45, 'is_active' => true]);
        $this->sule = Staff::create(['first_name' => 'Sule', 'last_name' => 'Sidibe', 'is_active' => true]);
        $this->luciano = Staff::create(['first_name' => 'Luciano', 'last_name' => 'Annibale', 'is_active' => true]);

        $this->sule->services()->attach($this->service->id, ['custom_duration' => 60]);
        $this->luciano->services()->attach($this->service->id);

        $this->customer = User::factory()->create(['surname' => 'Test', 'phone' => '390000000099']);
    }

    // Inserisce la data come 'Y-m-d' (come fa la colonna DATE di MySQL in produzione)
    private function booking(Staff $staff, string $time = '15:00:00'): Booking
    {
        $id = \Illuminate\Support\Facades\DB::table('bookings')->insertGetId([
            'user_id' => $this->customer->id, 'staff_id' => $staff->id, 'service_id' => $this->service->id,
            'date' => $this->date, 'time' => $time, 'status' => 'confirmed', 'created_at' => now(), 'updated_at' => now(),
        ]);

        return Booking::findOrFail($id);
    }

    private function slotsFor(Staff $staff): array
    {
        return $this->actingAs($this->customer, 'sanctum')
            ->getJson("/api/availability/{$staff->id}?date={$this->date}&serviceId={$this->service->id}")
            ->assertOk()
            ->json('slots');
    }

    public function test_slots_use_the_custom_duration_only_for_that_staff(): void
    {
        // Sule: 60 min -> 15:00, 16:00 (17:00 sarebbe oltre la chiusura)
        $this->assertSame(['15:00', '16:00'], $this->slotsFor($this->sule));
        // Luciano: durata standard 45 min -> 15:00, 15:45 (16:30+45 = 17:15 oltre)
        $this->assertSame(['15:00', '15:45'], $this->slotsFor($this->luciano));
    }

    public function test_existing_booking_blocks_the_full_custom_duration(): void
    {
        $this->booking($this->sule);

        // Prenotazione di Sule 15:00-16:00: un nuovo servizio alle 15:45 si sovrappone e va rifiutato
        $this->actingAs($this->customer, 'sanctum')->postJson('/api/bookings', [
            'staff_id' => $this->sule->id,
            'service_id' => $this->service->id,
            'date' => $this->date,
            'time' => '15:45',
        ])->assertStatus(400);

        // Alle 16:00 invece Ã¨ libero
        $this->assertSame(['16:00'], $this->slotsFor($this->sule));
    }

    public function test_complete_expired_uses_the_custom_duration(): void
    {
        Carbon::setTestNow(Carbon::parse($this->date.' 15:50'));

        $sule = $this->booking($this->sule);
        $luciano = $this->booking($this->luciano);

        Artisan::call('bookings:complete-expired');

        // 15:50: Luciano (45 min) ha finito, Sule (60 min) no
        $this->assertSame('completed', $luciano->fresh()->status);
        $this->assertSame('confirmed', $sule->fresh()->status);

        Carbon::setTestNow();
    }

    public function test_admin_can_set_and_clear_the_custom_duration_from_the_panel(): void
    {
        $admin = User::factory()->create(['surname' => 'Admin', 'phone' => '390000000098', 'role' => 'admin']);
        $this->actingAs($admin);

        Livewire::test(ServicesRelationManager::class, ['ownerRecord' => $this->luciano, 'pageClass' => EditStaff::class])
            ->callTableAction('edit', $this->service, data: ['custom_duration' => 50])
            ->assertHasNoTableActionErrors();

        $this->assertSame(50, $this->service->fresh()->durationForStaff($this->luciano->id));

        Livewire::test(ServicesRelationManager::class, ['ownerRecord' => $this->luciano, 'pageClass' => EditStaff::class])
            ->callTableAction('edit', $this->service, data: ['custom_duration' => null])
            ->assertHasNoTableActionErrors();

        $this->assertSame(45, $this->service->fresh()->durationForStaff($this->luciano->id));
    }

    public function test_saving_the_staff_form_keeps_custom_durations(): void
    {
        $other = Service::create(['name' => 'Barba classica', 'price' => 5, 'duration' => 20, 'is_active' => true]);

        // Il form del barbiere sincronizza i servizi: la durata personalizzata deve restare
        $this->sule->services()->sync([$this->service->id, $other->id]);

        $this->assertSame(60, $this->service->fresh()->durationForStaff($this->sule->id));
    }
}
