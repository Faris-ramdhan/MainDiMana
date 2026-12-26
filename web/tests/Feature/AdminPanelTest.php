<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Enums\Genre;
use App\Enums\UserRole;
use App\Filament\Resources\Events\Pages\CreateEvent;
use App\Filament\Resources\Events\Pages\EditEvent;
use App\Filament\Resources\Events\Pages\ListEvents;
use App\Filament\Resources\Events\RelationManagers\TicketTypesRelationManager;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\Event;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\TicketType;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_guest_cannot_access_admin_panel(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/events')->assertRedirect('/admin/login');
    }

    public function test_admin_and_eo_can_access_panel(): void
    {
        $panel = Filament::getPanel('admin');
        $admin = User::factory()->admin()->create();
        $eo = User::factory()->eo()->create();

        $this->assertTrue($admin->canAccessPanel($panel));
        $this->assertTrue($eo->canAccessPanel($panel));
    }

    public function test_user_resource_is_admin_only_and_admin_cannot_delete_self(): void
    {
        $admin = User::factory()->admin()->create();
        $other = User::factory()->eo()->create();
        $eo = User::factory()->eo()->create();

        $this->actingAs($eo)->get('/admin/users')->assertForbidden();
        $this->actingAs($admin)->get('/admin/users')->assertOk();

        $this->assertFalse(Gate::forUser($admin)->allows('delete', $admin));
        $this->assertTrue(Gate::forUser($admin)->allows('delete', $other));

        Livewire::actingAs($admin)
            ->test(ListUsers::class)
            ->assertCanSeeTableRecords([$admin, $other, $eo]);
    }

    public function test_eo_cannot_access_other_eo_event_or_ticket_type(): void
    {
        $eoA = User::factory()->eo()->create();
        $eoB = User::factory()->eo()->create();
        $eventA = Event::factory()->for($eoA)->create();
        $eventB = Event::factory()->for($eoB)->create();
        $ticketB = TicketType::factory()->for($eventB)->create();

        $this->actingAs($eoA)
            ->get("/admin/events/{$eventB->id}/edit")
            ->assertNotFound();

        Livewire::actingAs($eoA)
            ->test(ListEvents::class)
            ->assertCanSeeTableRecords([$eventA])
            ->assertCanNotSeeTableRecords([$eventB]);

        $this->assertFalse(Gate::forUser($eoA)->allows('view', $eventB));
        $this->assertFalse(Gate::forUser($eoA)->allows('update', $eventB));
        $this->assertFalse(Gate::forUser($eoA)->allows('delete', $eventB));
        $this->assertFalse(Gate::forUser($eoA)->allows('generateGateToken', $eventB));
        $this->assertFalse(Gate::forUser($eoA)->allows('view', $ticketB));
        $this->assertFalse(Gate::forUser($eoA)->allows('update', $ticketB));
        $this->assertFalse(Gate::forUser($eoA)->allows('delete', $ticketB));
    }

    public function test_eo_creating_event_forces_draft_own_user_id_and_unique_slug(): void
    {
        $eo = User::factory()->eo()->create();
        $other = User::factory()->eo()->create();

        $payload = [
            'user_id' => $other->id,
            'title' => 'Konser Bandung Malam',
            'genre' => Genre::Indie->value,
            'venue_name' => 'Gudang Selatan',
            'address' => 'Jl. Gudang Selatan No. 22, Bandung',
            'latitude' => -6.9147,
            'longitude' => 107.6261,
            'start_time' => now('Asia/Jakarta')->addDays(5)->format('Y-m-d H:i:s'),
            'end_time' => now('Asia/Jakarta')->addDays(5)->addHours(3)->format('Y-m-d H:i:s'),
            'status' => EventStatus::Published->value,
        ];

        Livewire::actingAs($eo)
            ->test(CreateEvent::class)
            ->fillForm($payload)
            ->call('create')
            ->assertHasNoFormErrors();

        $first = Event::firstOrFail();
        $this->assertSame($eo->id, $first->user_id);
        $this->assertSame(EventStatus::Draft, $first->status);
        $this->assertSame('konser-bandung-malam', $first->slug);

        Livewire::actingAs($eo)
            ->test(CreateEvent::class)
            ->fillForm($payload)
            ->call('create')
            ->assertHasNoFormErrors();

        $second = Event::whereKeyNot($first->id)->firstOrFail();
        $this->assertSame('konser-bandung-malam-2', $second->slug);
    }

    public function test_eo_cannot_publish_and_edit_reverts_status_to_draft_keeping_slug(): void
    {
        $eo = User::factory()->eo()->create();
        $event = Event::factory()->published()->for($eo)->create([
            'slug' => 'slug-tetap',
            'start_time' => now()->addDays(3),
            'end_time' => now()->addDays(3)->addHours(2),
        ]);
        TicketType::factory()->for($event)->create();

        Livewire::actingAs($eo)
            ->test(EditEvent::class, ['record' => $event->id])
            ->fillForm([
                'title' => 'Judul Baru Sekali',
                'status' => EventStatus::Published->value,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $event->refresh();
        $this->assertSame('Judul Baru Sekali', $event->title);
        $this->assertSame('slug-tetap', $event->slug);
        $this->assertSame(EventStatus::Draft, $event->status);
    }

    public function test_eo_editing_ticket_type_reverts_published_event_to_draft(): void
    {
        $eo = User::factory()->eo()->create();
        $event = Event::factory()->published()->for($eo)->create([
            'start_time' => now()->addDays(3),
            'end_time' => now()->addDays(3)->addHours(2),
        ]);
        $ticket = TicketType::factory()->for($event)->create(['quota' => 50, 'price' => 50000]);

        Livewire::actingAs($eo)
            ->test(TicketTypesRelationManager::class, [
                'ownerRecord' => $event,
                'pageClass' => EditEvent::class,
            ])
            ->callTableAction('edit', $ticket, [
                'name' => 'Presale Update',
                'price' => 60000,
                'quota' => 50,
            ])
            ->assertHasNoTableActionErrors();

        $this->assertSame(EventStatus::Draft, $event->refresh()->status);
        $this->assertSame(60000, $ticket->refresh()->price);
    }

    public function test_admin_publish_rules_require_ticket_type_and_future_end_time(): void
    {
        $admin = User::factory()->admin()->create();
        $eventWithoutTickets = Event::factory()->draft()->create([
            'start_time' => now()->addDays(3),
            'end_time' => now()->addDays(3)->addHours(2),
        ]);

        Livewire::actingAs($admin)
            ->test(EditEvent::class, ['record' => $eventWithoutTickets->id])
            ->fillForm(['status' => EventStatus::Published->value])
            ->call('save')
            ->assertHasFormErrors(['status']);

        $this->assertSame(EventStatus::Draft, $eventWithoutTickets->refresh()->status);

        $pastEvent = Event::factory()->draft()->create([
            'start_time' => now()->subDays(2),
            'end_time' => now()->subDay(),
        ]);
        TicketType::factory()->for($pastEvent)->create();

        Livewire::actingAs($admin)
            ->test(EditEvent::class, ['record' => $pastEvent->id])
            ->fillForm(['status' => EventStatus::Published->value])
            ->call('save')
            ->assertHasFormErrors(['status']);

        $this->assertSame(EventStatus::Draft, $pastEvent->refresh()->status);

        $validEvent = Event::factory()->draft()->create([
            'start_time' => now()->addDays(3),
            'end_time' => now()->addDays(3)->addHours(2),
        ]);
        TicketType::factory()->for($validEvent)->create();

        Livewire::actingAs($admin)
            ->test(EditEvent::class, ['record' => $validEvent->id])
            ->fillForm(['status' => EventStatus::Published->value])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(EventStatus::Published, $validEvent->refresh()->status);
    }

    public function test_ticket_type_quota_cannot_be_less_than_sold_plus_reserved(): void
    {
        $admin = User::factory()->admin()->create();
        $event = Event::factory()->create();
        $ticket = TicketType::factory()->for($event)->create([
            'quota' => 20,
            'sold_count' => 8,
            'reserved_count' => 4,
        ]);

        Livewire::actingAs($admin)
            ->test(TicketTypesRelationManager::class, [
                'ownerRecord' => $event,
                'pageClass' => EditEvent::class,
            ])
            ->callTableAction('edit', $ticket, [
                'name' => $ticket->name,
                'price' => $ticket->price,
                'quota' => 11,
            ])
            ->assertHasErrors(['quota']);

        $this->assertSame(20, $ticket->refresh()->quota);
    }

    public function test_event_and_ticket_type_with_orders_cannot_be_deleted(): void
    {
        $admin = User::factory()->admin()->create();
        $item = OrderItem::factory()->create();
        $order = $item->order;
        $event = $order->event;
        $ticketType = $item->ticketType;

        $this->assertFalse(Gate::forUser($admin)->allows('delete', $event));
        $this->assertFalse(Gate::forUser($admin)->allows('delete', $ticketType));
    }

    public function test_generate_gate_token_stores_sha256_and_invalidates_old_token(): void
    {
        $eo = User::factory()->eo()->create();
        $admin = User::factory()->admin()->create();
        $otherEo = User::factory()->eo()->create();
        $event = Event::factory()->for($eo)->create();

        $this->assertTrue(Gate::forUser($eo)->allows('generateGateToken', $event));
        $this->assertTrue(Gate::forUser($admin)->allows('generateGateToken', $event));
        $this->assertFalse(Gate::forUser($otherEo)->allows('generateGateToken', $event));

        $token1 = $event->generateGateToken();
        $this->assertGreaterThanOrEqual(32, strlen($token1));
        $this->assertSame(hash('sha256', $token1), $event->refresh()->gate_token_hash);

        $token2 = $event->generateGateToken();
        $this->assertNotSame($token1, $token2);
        $this->assertSame(hash('sha256', $token2), $event->refresh()->gate_token_hash);
        $this->assertNotSame(hash('sha256', $token1), $event->gate_token_hash);
    }
}
