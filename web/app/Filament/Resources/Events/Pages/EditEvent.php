<?php

namespace App\Filament\Resources\Events\Pages;

use App\Enums\EventStatus;
use App\Enums\Genre;
use App\Enums\UserRole;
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
use Illuminate\Support\Facades\Storage;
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
            DeleteAction::make()
                ->using(function (Model $record): bool {
                    /** @var Event $record */
                    $deleted = $record->deleteIfNoOrders();
                    if (! $deleted) {
                        Notification::make()
                            ->title('Event tidak dapat dihapus')
                            ->body('Event ini sudah memiliki pesanan sehingga riwayatnya tidak boleh dihapus.')
                            ->danger()
                            ->send();
                    }

                    return $deleted;
                }),
        ];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var Event $record */
        /** @var User $user */
        $user = Auth::user();

        unset($data['slug'], $data['gate_token_hash']);

        $requestedStatus = $data['status'] ?? null;
        unset($data['status']);

        $requestedUserId = $data['user_id'] ?? null;
        unset($data['user_id']);

        foreach (['title', 'venue_name', 'address'] as $textField) {
            if (array_key_exists($textField, $data) && is_string($data[$textField])) {
                $data[$textField] = trim($data[$textField]);
            }
        }

        $oldPoster = null;
        $newPoster = null;

        $saved = DB::transaction(function () use ($record, $user, $data, $requestedStatus, $requestedUserId, &$oldPoster, &$newPoster) {
            /** @var Event $locked */
            $locked = Event::query()->whereKey($record->id)->lockForUpdate()->firstOrFail();
            $hasOrders = $locked->orders()->exists();

            $errors = [];
            if (array_key_exists('title', $data)) {
                $len = mb_strlen((string) $data['title']);
                if ($len < 5 || $len > 150) {
                    $errors['data.title'] = 'Judul event harus 5–150 karakter.';
                }
            }
            if (array_key_exists('genre', $data) && Genre::tryFrom((string) $data['genre']) === null) {
                $errors['data.genre'] = 'Genre tidak valid.';
            }
            if (array_key_exists('venue_name', $data)) {
                $len = mb_strlen((string) $data['venue_name']);
                if ($len < 1 || $len > 150) {
                    $errors['data.venue_name'] = 'Nama venue wajib diisi dan maksimal 150 karakter.';
                }
            }
            if (array_key_exists('address', $data)) {
                $len = mb_strlen((string) $data['address']);
                if ($len < 10 || $len > 500) {
                    $errors['data.address'] = 'Alamat wajib diisi dan harus 10–500 karakter.';
                }
            }
            if (array_key_exists('latitude', $data) && (! is_numeric($data['latitude']) || (float) $data['latitude'] < -7.30 || (float) $data['latitude'] > -6.60)) {
                $errors['data.latitude'] = 'Latitude wajib di area Bandung Raya (-7.30 sampai -6.60).';
            }
            if (array_key_exists('longitude', $data) && (! is_numeric($data['longitude']) || (float) $data['longitude'] < 107.25 || (float) $data['longitude'] > 107.95)) {
                $errors['data.longitude'] = 'Longitude wajib di area Bandung Raya (107.25 sampai 107.95).';
            }

            // Events that already have orders can only have schedule/venue/coords/owner edited by admin.
            if ($hasOrders && ! $user->isAdmin()) {
                foreach (['start_time', 'end_time', 'venue_name', 'latitude', 'longitude'] as $protected) {
                    unset($data[$protected]);
                }
            }

            $nextStart = array_key_exists('start_time', $data) && $data['start_time'] !== null
                ? Carbon::parse($data['start_time'], 'UTC')
                : $locked->start_time;
            $nextEnd = array_key_exists('end_time', $data) && $data['end_time'] !== null
                ? Carbon::parse($data['end_time'], 'UTC')
                : $locked->end_time;

            if ($nextEnd->lte($nextStart)) {
                $errors['data.end_time'] = 'Waktu selesai harus setelah waktu mulai.';
            } elseif ($nextStart->diffInSeconds($nextEnd) > 7 * 86400) {
                $errors['data.end_time'] = 'Durasi event maksimal 7 hari.';
            }

            if ($errors !== []) {
                throw ValidationException::withMessages($errors);
            }

            if ($user->isAdmin() && $requestedUserId !== null) {
                $owner = User::query()->find((int) $requestedUserId);
                if (! $owner || ! in_array($owner->role, [UserRole::Eo, UserRole::Admin], true)) {
                    throw ValidationException::withMessages(['data.user_id' => 'Pemilik event harus berupa akun EO atau admin.']);
                }
                $locked->user_id = $owner->id;
            }

            $oldPoster = $locked->poster_path;
            $locked->fill($data);
            $newPoster = $locked->poster_path;

            if ($user->isAdmin() && $requestedStatus !== null) {
                $newStatus = EventStatus::from($requestedStatus);

                // Check publish requirements ONLY when transitioning into published.
                if ($locked->status !== EventStatus::Published && $newStatus === EventStatus::Published) {
                    if (! $locked->ticketTypes()->exists()) {
                        throw ValidationException::withMessages([
                            'data.status' => 'Event harus memiliki minimal satu jenis tiket sebelum dipublikasikan.',
                        ]);
                    }

                    if ($locked->end_time->isPast()) {
                        throw ValidationException::withMessages([
                            'data.status' => 'Event yang sudah lewat tidak dapat dipublikasikan.',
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

        // Remove old poster file only after DB commit succeeds.
        if ($oldPoster && $oldPoster !== $newPoster) {
            Storage::disk('public')->delete($oldPoster);
        }

        return $saved;
    }
}
