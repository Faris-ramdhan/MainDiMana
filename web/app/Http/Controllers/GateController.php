<?php

namespace App\Http\Controllers;

use App\Models\Event;
use Illuminate\Http\Response;

class GateController extends Controller
{
    public function show(Event $event): Response
    {
        $verifyUrl = rtrim((string) config('services.ticket_engine.url'), '/').'/api/gate/verify';

        return response()
            ->view('gate.scanner', [
                'event' => $event,
                'verifyUrl' => $verifyUrl,
                'displayTz' => config('app.display_timezone', 'Asia/Jakarta'),
            ])
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
