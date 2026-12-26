<?php

namespace App\Http\Controllers;

use App\Enums\EventStatus;
use App\Enums\OrderStatus;
use App\Models\Event;
use App\Models\Order;
use App\Services\CreateOrder;
use App\Services\MarkOrderPaid;
use App\Services\TicketEngineClient;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Throwable;

class OrderController extends Controller
{
    public function store(
        Request $request,
        string $slug,
        CreateOrder $createOrder,
        MarkOrderPaid $markOrderPaid,
    ): RedirectResponse {
        $event = Event::query()
            ->where('slug', $slug)
            ->where('status', EventStatus::Published->value)
            ->firstOrFail();

        $request->merge([
            'buyer_name' => is_string($request->input('buyer_name')) ? trim($request->input('buyer_name')) : $request->input('buyer_name'),
            'buyer_email' => is_string($request->input('buyer_email')) ? Str::lower(trim($request->input('buyer_email'))) : $request->input('buyer_email'),
            'buyer_whatsapp' => is_string($request->input('buyer_whatsapp')) ? trim($request->input('buyer_whatsapp')) : $request->input('buyer_whatsapp'),
        ]);

        $validated = $request->validate([
            'idempotency_key' => ['required', 'uuid'],
            'buyer_name' => ['required', 'string', 'min:2', 'max:100'],
            'buyer_email' => ['required', 'email', 'max:150'],
            'buyer_whatsapp' => ['required', 'string', 'max:30'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.ticket_type_id' => ['required', 'integer'],
            'items.*.quantity' => ['required', 'integer', 'min:0'],
        ], [
            'idempotency_key.uuid' => 'Kunci pesanan tidak valid. Silakan muat ulang halaman.',
            'buyer_name.min' => 'Nama pembeli minimal 2 karakter.',
            'buyer_name.max' => 'Nama pembeli maksimal 100 karakter.',
            'buyer_email.email' => 'Format email tidak valid.',
            'buyer_email.max' => 'Email maksimal 150 karakter.',
            'items.*.quantity.integer' => 'Jumlah tiket harus bilangan bulat.',
            'items.*.quantity.min' => 'Jumlah tiket tidak boleh negatif.',
        ]);

        try {
            $result = $createOrder->handle(
                eventId: $event->id,
                idempotencyKey: $validated['idempotency_key'],
                items: $validated['items'],
                buyerName: $validated['buyer_name'],
                buyerEmail: $validated['buyer_email'],
                buyerWhatsapp: $validated['buyer_whatsapp'],
            );
        } catch (QueryException $e) {
            $code = (int) ($e->errorInfo[1] ?? 0);
            if (in_array($code, [1213, 1205], true)) {
                return back()->withInput()->withErrors([
                    'items' => 'Server sedang sibuk memproses pesanan lain. Silakan coba kirim ulang.',
                ]);
            }
            throw $e;
        }

        $order = $result['order'];

        if ($result['created'] && $order->total_amount === 0) {
            try {
                $markOrderPaid->handle($order->id);
            } catch (DomainException) {
                // Order stays pending if event became ineligible between commit and payment.
            }
        }

        return redirect()->route('orders.show', $order->order_code);
    }

    public function show(string $orderCode, TicketEngineClient $client): Response
    {
        $order = Order::query()
            ->where('order_code', $orderCode)
            ->with(['event', 'items.ticketType'])
            ->firstOrFail();

        $tickets = null;
        if ($order->status === OrderStatus::Paid) {
            try {
                $tickets = $client->generateTickets($order->id);
            } catch (Throwable) {
                $tickets = null;
            }
        }

        return response()
            ->view('orders.show', [
                'order' => $order,
                'tickets' => $tickets,
                'displayTz' => config('app.display_timezone', 'Asia/Jakarta'),
                'canSimulatePayment' => app()->environment(['local', 'testing']) && $order->status === OrderStatus::Pending,
            ])
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function simulatePay(string $orderCode, MarkOrderPaid $markOrderPaid): RedirectResponse
    {
        $order = Order::query()->where('order_code', $orderCode)->firstOrFail();

        try {
            $markOrderPaid->handle($order->id);
        } catch (DomainException $e) {
            return redirect()
                ->route('orders.show', $order->order_code)
                ->withErrors(['payment' => $e->getMessage()]);
        }

        return redirect()->route('orders.show', $order->order_code);
    }
}
