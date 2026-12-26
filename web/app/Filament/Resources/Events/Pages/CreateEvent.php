<?php

namespace App\Filament\Resources\Events\Pages;

use App\Enums\EventStatus;
use App\Enums\Genre;
use App\Enums\UserRole;
use App\Filament\Resources\Events\EventResource;
use App\Models\Event;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class CreateEvent extends CreateRecord
{
    protected static string $resource = EventResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        /** @var User $user */
        $user = Auth::user();
        unset($data['status'], $data['gate_token_hash'], $data['slug']);

        $data['title'] = trim((string) ($data['title'] ?? ''));
        $data['venue_name'] = trim((string) ($data['venue_name'] ?? ''));
        $data['address'] = trim((string) ($data['address'] ?? ''));

        $this->validateEventPayload($data, isCreate: true);

        $ownerId = $user->isAdmin()
            ? (int) ($data['user_id'] ?? $user->id)
            : $user->id;
        unset($data['user_id']);

        $owner = User::query()->find($ownerId);
        if (! $owner || ! in_array($owner->role, [UserRole::Eo, UserRole::Admin], true)) {
            throw ValidationException::withMessages(['data.user_id' => 'Pemilik event harus berupa akun EO atau admin.']);
        }

        for ($attempt = 1; $attempt <= 3; $attempt++) {
            try {
                $data['slug'] = Event::generateUniqueSlug($data['title']);

                $event = new Event($data);
                $event->user_id = $owner->id;
                $event->status = EventStatus::Draft;
                $event->save();

                return $event;
            } catch (QueryException $e) {
                $isDup = ($e->errorInfo[0] ?? null) === '23000' && (int) ($e->errorInfo[1] ?? 0) === 1062;
                if (! $isDup || $attempt === 3) {
                    throw $e;
                }
            }
        }

        throw new \RuntimeException('Gagal membuat slug unik untuk event.');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function validateEventPayload(array $data, bool $isCreate): void
    {
        $errors = [];

        $titleLen = mb_strlen($data['title']);
        if ($titleLen < 5 || $titleLen > 150) {
            $errors['data.title'] = 'Judul event harus 5–150 karakter.';
        }

        if (Genre::tryFrom((string) ($data['genre'] ?? '')) === null) {
            $errors['data.genre'] = 'Genre tidak valid.';
        }

        $venueLen = mb_strlen($data['venue_name']);
        if ($venueLen < 1 || $venueLen > 150) {
            $errors['data.venue_name'] = 'Nama venue wajib diisi dan maksimal 150 karakter.';
        }

        $addrLen = mb_strlen($data['address']);
        if ($addrLen < 10 || $addrLen > 500) {
            $errors['data.address'] = 'Alamat wajib diisi dan harus 10–500 karakter.';
        }

        $lat = $data['latitude'] ?? null;
        if (! is_numeric($lat) || (float) $lat < -7.30 || (float) $lat > -6.60) {
            $errors['data.latitude'] = 'Latitude wajib di area Bandung Raya (-7.30 sampai -6.60).';
        }

        $lng = $data['longitude'] ?? null;
        if (! is_numeric($lng) || (float) $lng < 107.25 || (float) $lng > 107.95) {
            $errors['data.longitude'] = 'Longitude wajib di area Bandung Raya (107.25 sampai 107.95).';
        }

        $start = isset($data['start_time']) ? Carbon::parse($data['start_time'], 'UTC') : null;
        $end = isset($data['end_time']) ? Carbon::parse($data['end_time'], 'UTC') : null;

        if (! $start) {
            $errors['data.start_time'] = 'Waktu mulai wajib diisi.';
        } elseif ($isCreate && $start->lte(now('UTC'))) {
            $errors['data.start_time'] = 'Waktu mulai event baru harus di masa depan.';
        }

        if (! $end) {
            $errors['data.end_time'] = 'Waktu selesai wajib diisi.';
        } elseif ($start) {
            if ($end->lte($start)) {
                $errors['data.end_time'] = 'Waktu selesai harus setelah waktu mulai.';
            } elseif ($start->diffInSeconds($end) > 7 * 86400) {
                $errors['data.end_time'] = 'Durasi event maksimal 7 hari.';
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }
}
