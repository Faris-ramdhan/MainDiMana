<?php

namespace App\Filament\Resources\Events\Pages;

use App\Enums\EventStatus;
use App\Filament\Resources\Events\EventResource;
use App\Models\Event;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class EditEvent extends EditRecord
{
    protected static string $resource = EventResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('generateGateToken')
                ->label('Buat token gate')
                ->requiresConfirmation()
                ->visible(fn (): bool => Gate::allows('generateGateToken', $this->record))
                ->action(function (): void {
                    Gate::authorize('generateGateToken', $this->record);
                    $token = $this->record->generateGateToken();

                    Notification::make()
                        ->title('Token gate dibuat (tampil sekali)')
                        ->body("Simpan token ini sekarang: {$token}")
                        ->success()
                        ->persistent()
                        ->send();
                }),
            DeleteAction::make(),
        ];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var Event $record */
        /** @var User $user */
        $user = Auth::user();

        // Keep slug immutable after creation so a published event's URL never breaks.
        unset($data['slug'], $data['gate_token_hash']);

        $requestedStatus = $data['status'] ?? null;
        unset($data['status']);

        $requestedUserId = $data['user_id'] ?? null;
        unset($data['user_id']);

        return DB::transaction(function () use ($record, $user, $data, $requestedStatus, $requestedUserId) {
            /** @var Event $locked */
            $locked = Event::query()->whereKey($record->id)->lockForUpdate()->firstOrFail();

            if ($user->isAdmin() && $requestedUserId !== null) {
                if (! User::query()->whereKey((int) $requestedUserId)->exists()) {
                    throw ValidationException::withMessages(['user_id' => 'Pemilik event tidak valid.']);
                }
                $locked->user_id = (int) $requestedUserId;
            }

            $locked->fill($data);

            if ($user->isAdmin() && $requestedStatus !== null) {
                $newStatus = EventStatus::from($requestedStatus);

                if ($newStatus === EventStatus::Published) {
                    $endTime = $locked->end_time instanceof Carbon
                        ? $locked->end_time
                        : Carbon::parse($locked->end_time, 'UTC');

                    if (! $locked->ticketTypes()->exists()) {
                        throw ValidationException::withMessages([
                            'status' => 'Event harus memiliki minimal satu jenis tiket sebelum dipublikasikan.',
                        ]);
                    }

                    if ($endTime->isPast()) {
                        throw ValidationException::withMessages([
                            'status' => 'Event yang sudah lewat tidak dapat dipublikasikan.',
                        ]);
                    }
                }

                $locked->status = $newStatus;
            } elseif ($user->isEo() && in_array($locked->status, [EventStatus::Published, EventStatus::Rejected], true)) {
                $locked->status = EventStatus::Draft;
            }

            $locked->save();

            return $locked;
        }, 3);
    }
}
