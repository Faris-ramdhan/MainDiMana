<?php

namespace Tests\Feature;

use App\Enums\Genre;
use App\Enums\UserRole;
use App\Filament\Resources\Events\Pages\CreateEvent;
use App\Filament\Resources\Events\Pages\EditEvent;
use App\Filament\Resources\Events\RelationManagers\TicketTypesRelationManager;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Models\Event;
use App\Models\Order;
use App\Models\TicketType;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class PanelValidationBTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_event_validation_rules_for_trim_coords_time_and_duration(): void
    {
        $eo = User::factory()->eo()->create();

        // Whitespace-only title, out-of-Bandung coords, past start_time, >7d duration
        Livewire::actingAs($eo)
            ->test(CreateEvent::class)
            ->fillForm([
                'title' => '     ',
                'genre' => Genre::Indie->value,
                'venue_name' => 'Venue',
                'address' => 'pendek',
                'latitude' => -6.2000, // Jakarta, outside Bandung Raya!
                'longitude' => 106.8167,
                'start_time' => now('Asia/Jakarta')->subHour()->format('Y-m-d H:i:s'),
                'end_time' => now('Asia/Jakarta')->addDays(10)->format('Y-m-d H:i:s'),
            ])
            ->call('create')
            ->assertHasFormErrors(['title', 'address', 'latitude', 'longitude', 'start_time', 'end_time']);

        // Valid boundary values inside Bandung Raya & exactly 7 days
        $startCarbon = now('Asia/Jakarta')->addDays(2)->startOfMinute();
        $start = $startCarbon->format('Y-m-d H:i:s');
        $end = $startCarbon->copy()->addDays(7)->format('Y-m-d H:i:s');
        Livewire::actingAs($eo)
            ->test(CreateEvent::class)
            ->fillForm([
                'title' => '  ABCDE  ',
                'genre' => Genre::Indie->value,
                'venue_name' => '  Gedung A  ',
                'address' => '  1234567890  ',
                'latitude' => -7.30,
                'longitude' => 107.95,
                'start_time' => $start,
                'end_time' => $end,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $event = Event::firstOrFail();
        $this->assertSame('ABCDE', $event->title);
        $this->assertSame('Gedung A', $event->venue_name);
        $this->assertSame('1234567890', $event->address);
    }

    public function test_event_poster_deleted_when_event_without_orders_is_deleted(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('posters/old.jpg', 'img');

        $event = Event::factory()->draft()->create(['poster_path' => 'posters/old.jpg']);
        $this->assertTrue($event->deleteIfNoOrders());

        Storage::disk('public')->assertMissing('posters/old.jpg');
    }

    public function test_eo_cannot_modify_schedule_or_venue_on_event_with_orders(): void
    {
        $eo = User::factory()->eo()->create();
        $event = Event::factory()->published()->for($eo)->create([
            'venue_name' => 'Venue Asli',
            'latitude' => -6.9175,
            'longitude' => 107.6191,
        ]);
        Order::factory()->for($event)->create();

        Livewire::actingAs($eo)
            ->test(EditEvent::class, ['record' => $event->id])
            ->fillForm([
                'venue_name' => 'Venue Palsu',
                'latitude' => -6.9000,
                'longitude' => 107.6000,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $event->refresh();
        $this->assertSame('Venue Asli', $event->venue_name);
        $this->assertSame(-6.9175, $event->latitude);
        $this->assertSame(107.6191, $event->longitude);
    }

    public function test_ticket_type_name_length_and_uniqueness_per_event(): void
    {
        $admin = User::factory()->admin()->create();
        $event = Event::factory()->draft()->create();
        TicketType::factory()->for($event)->create(['name' => 'Regular']);

        Livewire::actingAs($admin)
            ->test(TicketTypesRelationManager::class, [
                'ownerRecord' => $event,
                'pageClass' => EditEvent::class,
            ])
            ->callTableAction('create', data: [
                'name' => 'Regular',
                'price' => 50000,
                'quota' => 10,
            ])
            ->assertHasTableActionErrors(['name']);

        Livewire::actingAs($admin)
            ->test(TicketTypesRelationManager::class, [
                'ownerRecord' => $event,
                'pageClass' => EditEvent::class,
            ])
            ->callTableAction('create', data: [
                'name' => 'A',
                'price' => 50000,
                'quota' => 10,
            ])
            ->assertHasTableActionErrors(['name']);

        $this->assertSame(1, TicketType::where('event_id', $event->id)->count());
    }

    public function test_user_form_lowercases_email_trims_name_and_limits_bank_details(): void
    {
        $admin = User::factory()->admin()->create();

        Livewire::actingAs($admin)
            ->test(CreateUser::class)
            ->fillForm([
                'name' => '  EO Baru  ',
                'email' => '  EO.BARU@Example.COM  ',
                'role' => UserRole::Eo->value,
                'password' => 'password123',
                'bank_details' => ['k1' => 'v1', 'k2' => 'v2', 'k3' => 'v3', 'k4' => 'v4', 'k5' => 'v5'],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $eo = User::where('email', 'eo.baru@example.com')->firstOrFail();
        $this->assertSame('EO Baru', $eo->name);
        $this->assertSame(UserRole::Eo, $eo->role);

        // 6 pairs rejected
        Livewire::actingAs($admin)
            ->test(EditUser::class, ['record' => $eo->id])
            ->fillForm([
                'bank_details' => ['k1' => 'v1', 'k2' => 'v2', 'k3' => 'v3', 'k4' => 'v4', 'k5' => 'v5', 'k6' => 'v6'],
            ])
            ->call('save')
            ->assertHasFormErrors(['bank_details']);
    }
}
