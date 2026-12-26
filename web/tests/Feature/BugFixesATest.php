<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Enums\UserRole;
use App\Filament\Resources\Events\Pages\EditEvent;
use App\Filament\Resources\Events\RelationManagers\TicketTypesRelationManager;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Models\Event;
use App\Models\Order;
use App\Models\TicketType;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\TestCase;

class BugFixesATest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_a1_delete_event_with_ticket_types_but_no_orders_succeeds(): void
    {
        $admin = User::factory()->admin()->create();
        $event = Event::factory()->draft()->create();
        TicketType::factory()->for($event)->create();

        Livewire::actingAs($admin)
            ->test(EditEvent::class, ['record' => $event->id])
            ->callAction('delete');

        $this->assertDatabaseMissing('events', ['id' => $event->id]);
        $this->assertSame(0, TicketType::where('event_id', $event->id)->count());
    }

    public function test_a2_eo_with_events_cannot_be_deleted(): void
    {
        $admin = User::factory()->admin()->create();
        $eo = User::factory()->eo()->create();
        Event::factory()->for($eo)->create();

        $this->assertFalse(Gate::forUser($admin)->allows('delete', $eo));
        $this->assertDatabaseHas('users', ['id' => $eo->id]);
    }

    public function test_a3_admin_cannot_demote_self_and_at_least_one_admin_must_remain(): void
    {
        $admin = User::factory()->admin()->create();

        Livewire::actingAs($admin)
            ->test(EditUser::class, ['record' => $admin->id])
            ->fillForm(['role' => UserRole::Eo->value])
            ->call('save')
            ->assertHasFormErrors(['role']);

        $this->assertSame(UserRole::Admin, $admin->refresh()->role);
    }

    public function test_a4_admin_can_edit_already_published_past_event_without_rechecking_publish_rules(): void
    {
        $admin = User::factory()->admin()->create();
        $event = Event::factory()->published()->create([
            'title' => 'Event Selesai Lama',
            'start_time' => now('UTC')->subDays(3),
            'end_time' => now('UTC')->subDay(),
        ]);
        TicketType::factory()->for($event)->create();

        Livewire::actingAs($admin)
            ->test(EditEvent::class, ['record' => $event->id])
            ->fillForm([
                'title' => 'Event Selesai Diperbaiki',
                'status' => EventStatus::Published->value,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Event Selesai Diperbaiki', $event->refresh()->title);
        $this->assertSame(EventStatus::Published, $event->status);
    }

    public function test_a5_publish_validation_error_maps_to_form_status_field(): void
    {
        $admin = User::factory()->admin()->create();
        $event = Event::factory()->draft()->create([
            'start_time' => now('UTC')->addDays(2),
            'end_time' => now('UTC')->addDays(2)->addHours(2),
        ]);

        Livewire::actingAs($admin)
            ->test(EditEvent::class, ['record' => $event->id])
            ->fillForm(['status' => EventStatus::Published->value])
            ->call('save')
            ->assertHasFormErrors(['status']);
    }

    public function test_a6_published_event_cannot_delete_its_last_ticket_type(): void
    {
        $admin = User::factory()->admin()->create();
        $event = Event::factory()->published()->create([
            'start_time' => now('UTC')->addDays(2),
            'end_time' => now('UTC')->addDays(2)->addHours(2),
        ]);
        $ticket = TicketType::factory()->for($event)->create();

        $this->assertFalse(Gate::forUser($admin)->allows('delete', $ticket));

        Livewire::actingAs($admin)
            ->test(TicketTypesRelationManager::class, [
                'ownerRecord' => $event,
                'pageClass' => EditEvent::class,
            ])
            ->assertTableActionHidden('delete', $ticket);

        $this->assertDatabaseHas('ticket_types', ['id' => $ticket->id]);
    }

    public function test_a7_huge_price_or_quota_is_rejected_with_validation_error_not_db_error(): void
    {
        $admin = User::factory()->admin()->create();
        $event = Event::factory()->draft()->create();

        Livewire::actingAs($admin)
            ->test(TicketTypesRelationManager::class, [
                'ownerRecord' => $event,
                'pageClass' => EditEvent::class,
            ])
            ->callTableAction('create', data: [
                'name' => 'Sultan',
                'price' => 9999999999999,
                'quota' => 9999999999999,
            ])
            ->assertHasTableActionErrors(['price', 'quota']);

        $this->assertSame(0, TicketType::where('event_id', $event->id)->count());
    }
}
