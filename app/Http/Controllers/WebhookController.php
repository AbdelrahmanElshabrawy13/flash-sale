<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\WebhookEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class WebhookController extends Controller
{
    public function __invoke(Request $request)
    {
        $request->validate([
            'idempotency_key' => 'required|string',
            'hold_id'         => 'required|integer',
            'status'          => 'required|in:success,failed',
        ]);

        $key = $request->input('idempotency_key');
        $holdId = $request->input('hold_id');

        // 1. IDEMPOTENCY CHECK
        // Try to save the event. If key exists, DB throws error -> we catch it.
        try {
            $event = WebhookEvent::create([
                'idempotency_key' => $key,
                'hold_id'         => $holdId,
                'payload'         => $request->all(),
                'status'          => $request->input('status'),
            ]);
        } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
            // Duplicate request? Ignore it, say "OK".
            return response()->json(['message' => 'Already processed'], 200);
        }

        // 2. PROCESS ORDER (If it exists)
        $order = Order::where('hold_id', $holdId)->first();

        if ($order) {
            DB::transaction(function () use ($order, $event) {
                if ($event->status === 'success') {
                    $order->update(['status' => 'paid']);
                } else {
                    $order->update(['status' => 'cancelled']);
                }
                $event->update(['processed_at' => now()]);
            });
        }
        // If order doesn't exist yet, we do nothing. 
        // The OrderController will find this $event when the order is finally created.

        return response()->json(['message' => 'Event received']);
    }
}