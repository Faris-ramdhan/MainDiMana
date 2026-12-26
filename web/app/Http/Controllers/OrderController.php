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
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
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

        $validated = $request->validate([
            'idempotency_key' => ['required', 'uuid'],
            'buyer_name' => ['required', 'string', 'max:255'],
            'buyer_email' => ['required', 'email', 'max:255'],
            'buyer_whatsapp' => ['required', 'string', 'max:30'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.ticket_type_id' => ['required', 'integer'],
            'items.*.quantity' => ['required', 'integer', 'min:0'],
        ]);

        $result = $createOrder->handle(
            eventId: $event->id,
            idempotencyKey: $validated['idempotency_key'],
            items: $validated['items'],
            buyerName: $validated['buyer_name'],
            buyerEmail: $validated['buyer_email'],
            buyerWhatsapp: $validated['buyer_whatsapp'],
        );

        $order = $result['order'];

        // Process free orders through the same payment service after CreateOrder commits.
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
