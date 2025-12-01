<?php

namespace App\Http\Controllers;

use App\Models\Hold;
use App\Models\Order;
use App\Models\WebhookEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'hold_id' => 'required|integer',
        ]);

        return DB::transaction(function () use ($request) {
            // 1. Lock the Hold row to prevent double-usage
            $hold = Hold::lockForUpdate()->find($request->hold_id);

            // 2. Validations
            if (!$hold) {
                return response()->json(['error' => 'Hold not found'], 404);
            }
            if ($hold->converted_to_order_at) {
                return response()->json(['error' => 'Hold already used'], 409);
            }
            if ($hold->expires_at < now()) {
                return response()->json(['error' => 'Hold expired'], 400);
            }

            // 3. Mark Hold as Used
            $hold->update(['converted_to_order_at' => now()]);

            // 4. Create the Order
            $order = Order::create([
                'hold_id' => $hold->id,
                'status'  => 'pending',
            ]);

            // 5. CRITICAL: Check for "Out-of-Order" Webhooks
            // Did a payment arrive BEFORE this order was created?
            $existingEvent = WebhookEvent::where('hold_id', $hold->id)
                ->whereNull('processed_at')
                ->first();

            if ($existingEvent) {
                // Apply the saved payment status immediately
                if ($existingEvent->status === 'success') {
                    $order->update(['status' => 'paid']);
                } else {
                    $order->update(['status' => 'cancelled']);
                }
                
                // Mark the event as processed
                $existingEvent->update(['processed_at' => now()]);
            }

            return response()->json($order, 201);
        });
    }
}