<?php

namespace Database\Seeders;

use App\Enums\EventStatus;
use App\Enums\Genre;
use App\Models\Event;
use App\Models\TicketType;
use App\Models\User;
use App\Services\CreateOrder;
use App\Services\MarkOrderPaid;
use Carbon\CarbonInterface;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            throw new RuntimeException('DatabaseSeeder hanya boleh dijalankan di environment local.');
        }

        $admin = User::factory()->admin()->create([
            'name' => 'Admin MainDiMana',
            'email' => 'admin@maindimana.local',
            'password' => 'password123',
        ]);

        $eo1 = User::factory()->eo()->create([
            'name' => 'Bandung Gig Collective',
            'email' => 'eo1@maindimana.local',
            'password' => 'password123',
            'bank_details' => ['bank' => 'BCA', 'account' => '1234567890'],
        ]);

        $eo2 = User::factory()->eo()->create([
            'name' => 'Parahyangan Sound Lab',
            'email' => 'eo2@maindimana.local',
            'password' => 'password123',
            'bank_details' => ['bank' => 'Mandiri', 'account' => '9876543210'],
        ]);

        $tz = config('app.display_timezone', 'Asia/Jakarta');
        $nowJkt = now($tz);
        $weekendSat = $nowJkt->isSaturday()
            ? $nowJkt->copy()->startOfDay()
            : ($nowJkt->isSunday() ? $nowJkt->copy()->subDay()->startOfDay() : $nowJkt->copy()->next(CarbonInterface::SATURDAY)->startOfDay());

        $defs = [
            // Event 1: Gate currently OPEN for live scanner demo!
            ['eo' => $eo1, 'title' => 'Dago Acoustic Live (Gate Buka)', 'venue' => 'Kopi Dago Atas', 'addr' => 'Jl. Ir. H. Juanda No. 120, Bandung', 'lat' => -6.8721, 'lng' => 107.6199, 'genre' => Genre::Indie, 'status' => EventStatus::Published, 'start' => now('UTC')->subMinutes(30), 'end' => now('UTC')->addHours(3), 'tickets' => [['Gratis Masuk', 0, 100], ['Meet & Greet', 50000, 30]]],
            // Nearest weekend events
            ['eo' => $eo1, 'title' => 'Braga Jazz Night', 'venue' => 'Gedung Majestic', 'addr' => 'Jl. Braga No. 1, Bandung', 'lat' => -6.9175, 'lng' => 107.6095, 'genre' => Genre::Jazz, 'status' => EventStatus::Published, 'start' => $weekendSat->copy()->setHour(19)->utc(), 'end' => $weekendSat->copy()->setHour(22)->utc(), 'tickets' => [['Regular', 75000, 120], ['VIP', 150000, 40]]],
            ['eo' => $eo2, 'title' => 'Pasar Seni Pop Session', 'venue' => 'Lapangan Gasibu', 'addr' => 'Jl. Diponegoro, Bandung', 'lat' => -6.9003, 'lng' => 107.6187, 'genre' => Genre::Pop, 'status' => EventStatus::Published, 'start' => $weekendSat->copy()->addDay()->setHour(15)->utc(), 'end' => $weekendSat->copy()->addDay()->setHour(19)->utc(), 'tickets' => [['Festival Gratis', 0, 300]]],
            ['eo' => $eo1, 'title' => 'Gudang Selatan Rock Fest', 'venue' => 'Gudang Selatan', 'addr' => 'Jl. Gudang Selatan No. 22, Bandung', 'lat' => -6.9147, 'lng' => 107.6261, 'genre' => Genre::Rock, 'status' => EventStatus::Published, 'start' => $weekendSat->copy()->setHour(18)->utc(), 'end' => $weekendSat->copy()->setHour(23)->utc(), 'tickets' => [['Presale', 60000, 80], ['On The Spot', 90000, 60], ['VIP', 175000, 20]]],
            // Upcoming events across Bandung Raya
            ['eo' => $eo2, 'title' => 'Cimahi Metal Underground', 'venue' => 'GOR Sangkuriang', 'addr' => 'Jl. Sangkuriang, Cimahi', 'lat' => -6.8722, 'lng' => 107.5421, 'genre' => Genre::Metal, 'status' => EventStatus::Published, 'start' => now('UTC')->addDays(5)->setHour(12)->utc(), 'end' => now('UTC')->addDays(5)->setHour(16)->utc(), 'tickets' => [['General', 85000, 150]]],
            ['eo' => $eo1, 'title' => 'Lembang Synthwave Sunset', 'venue' => 'Orchid Forest Arena', 'addr' => 'Cikole, Lembang, Bandung Barat', 'lat' => -6.7805, 'lng' => 107.6375, 'genre' => Genre::Elektronik, 'status' => EventStatus::Published, 'start' => now('UTC')->addDays(6)->setHour(10)->utc(), 'end' => now('UTC')->addDays(6)->setHour(15)->utc(), 'tickets' => [['Early Bird', 100000, 50], ['Regular', 150000, 100]]],
            ['eo' => $eo2, 'title' => 'Alun-Alun Dangdut Koplo', 'venue' => 'Taman Alun-Alun Bandung', 'addr' => 'Jl. Asia Afrika, Bandung', 'lat' => -6.9218, 'lng' => 107.6071, 'genre' => Genre::Dangdut, 'status' => EventStatus::Published, 'start' => now('UTC')->addDays(8)->setHour(11)->utc(), 'end' => now('UTC')->addDays(8)->setHour(14)->utc(), 'tickets' => [['Umum Gratis', 0, 500]]],
            ['eo' => $eo1, 'title' => 'Ciumbuleuit Hip Hop Block', 'venue' => 'Rooftop Setiabudi', 'addr' => 'Jl. Dr. Setiabudi No. 88, Bandung', 'lat' => -6.8672, 'lng' => 107.5945, 'genre' => Genre::HipHop, 'status' => EventStatus::Published, 'start' => now('UTC')->addDays(10)->setHour(12)->utc(), 'end' => now('UTC')->addDays(10)->setHour(16)->utc(), 'tickets' => [['Regular', 55000, 90], ['Front Row', 110000, 30]]],
            ['eo' => $eo2, 'title' => 'Jatinangor Indie Showcase', 'venue' => 'Aula Unpad Jatinangor', 'addr' => 'Jl. Raya Bandung-Sumedang Km 21', 'lat' => -6.9261, 'lng' => 107.7747, 'genre' => Genre::Indie, 'status' => EventStatus::Published, 'start' => now('UTC')->addDays(12)->setHour(9)->utc(), 'end' => now('UTC')->addDays(12)->setHour(13)->utc(), 'tickets' => [['Mahasiswa', 0, 150]]],
            ['eo' => $eo1, 'title' => 'Soreang Folk Gathering', 'venue' => 'Gedung Budaya Sabilulungan', 'addr' => 'Jl. Al-Fathu, Soreang', 'lat' => -7.0223, 'lng' => 107.5284, 'genre' => Genre::Lainnya, 'status' => EventStatus::Published, 'start' => now('UTC')->addDays(14)->setHour(8)->utc(), 'end' => now('UTC')->addDays(14)->setHour(12)->utc(), 'tickets' => [['Regular', 40000, 200]]],
            // Draft & Rejected events
            ['eo' => $eo2, 'title' => 'Draft: Kiara Artha Night', 'venue' => 'Kiara Artha Park', 'addr' => 'Jl. Banten, Bandung', 'lat' => -6.9154, 'lng' => 107.6416, 'genre' => Genre::Pop, 'status' => EventStatus::Draft, 'start' => now('UTC')->addDays(9)->setHour(12)->utc(), 'end' => now('UTC')->addDays(9)->setHour(15)->utc(), 'tickets' => [['Regular', 50000, 100]]],
            ['eo' => $eo1, 'title' => 'Rejected: Midnight Noise', 'venue' => 'Area Parkir Pasteur', 'addr' => 'Jl. Dr. Djunjunan, Bandung', 'lat' => -6.8942, 'lng' => 107.5865, 'genre' => Genre::Rock, 'status' => EventStatus::Rejected, 'start' => now('UTC')->addDays(7)->setHour(15)->utc(), 'end' => now('UTC')->addDays(7)->setHour(18)->utc(), 'tickets' => [['Entry', 30000, 50]]],
        ];

        $createOrder = app(CreateOrder::class);
        $markOrderPaid = app(MarkOrderPaid::class);

        $firstPublished = null;
        $secondPublished = null;

        foreach ($defs as $def) {
            /** @var Carbon $start */
            $start = $def['start'];
            /** @var Carbon $end */
            $end = $def['end'];

            $event = Event::factory()->for($def['eo'])->create([
                'title' => $def['title'],
                'slug' => Event::generateUniqueSlug($def['title']),
                'venue_name' => $def['venue'],
                'address' => $def['addr'],
                'latitude' => $def['lat'],
                'longitude' => $def['lng'],
                'genre' => $def['genre'],
                'status' => $def['status'],
                'start_time' => $start,
                'end_time' => $end,
            ]);

            $ticketTypes = [];
            foreach ($def['tickets'] as [$name, $price, $quota]) {
                $ticketTypes[] = TicketType::factory()->for($event)->create([
                    'name' => $name,
                    'price' => $price,
                    'quota' => $quota,
                    'sold_count' => 0,
                    'reserved_count' => 0,
                ]);
            }

            if ($def['status'] === EventStatus::Published) {
                if (! $firstPublished) {
                    $firstPublished = [$event, $ticketTypes];
                } elseif (! $secondPublished) {
                    $secondPublished = [$event, $ticketTypes];
                }
            }
        }

        // Create sample sales strictly via CreateOrder & MarkOrderPaid (keeps stock invariants clean).
        if ($firstPublished) {
            [$ev, $tts] = $firstPublished;
            $order = $createOrder->handle(
                $ev->id,
                (string) Str::uuid(),
                [['ticket_type_id' => $tts[0]->id, 'quantity' => 2]],
                'Raka Pratama',
                'raka@example.com',
                '081234567891',
            )['order'];
            $markOrderPaid->handle($order->id);
        }

        if ($secondPublished) {
            [$ev, $tts] = $secondPublished;
            $paidOrder = $createOrder->handle(
                $ev->id,
                (string) Str::uuid(),
                [['ticket_type_id' => $tts[0]->id, 'quantity' => 2]],
                'Nadia Putri',
                'nadia@example.com',
                '081234567892',
            )['order'];
            $markOrderPaid->handle($paidOrder->id);

            // One pending order to demonstrate reserved_count
            $createOrder->handle(
                $ev->id,
                (string) Str::uuid(),
                [['ticket_type_id' => $tts[0]->id, 'quantity' => 1]],
                'Dimas Wijaya',
                'dimas@example.com',
                '081234567893',
            );
        }

        unset($admin);
    }
}
