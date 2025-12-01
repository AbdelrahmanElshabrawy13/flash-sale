<?php

namespace App\Http\Controllers;

use App\Models\Hold;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class HoldController extends Controller
{
    public function store(Request $request)
    {
        // Validate the input
        $request->validate([
            'product_id' => 'required|integer',
            'qty'        => 'required|integer|min:1',
        ]);

        // 1. Start a Database Transaction
        // This ensures all the following steps happen together or not at all.
        return DB::transaction(function () use ($request) {
            
            // 2. LOCK the product row (Pessimistic Locking).
            // This pauses any other user trying to buy this same product 
            // until this transaction is finished.
            $product = Product::lockForUpdate()->find($request->product_id);

            if (!$product) {
                return response()->json(['error' => 'Product not found'], 404);
            }

            // 3. Check Stock
            if ($product->stock < $request->qty) {
                return response()->json(['error' => 'Sold out'], 409); // 409 Conflict
            }

            // 4. Reduce Stock & Create Hold
            $product->decrement('stock', $request->qty);
            
            $hold = Hold::create([
                'product_id' => $product->id,
                'qty'        => $request->qty,
                'expires_at' => now()->addMinutes(2), // Reserve for 2 mins
            ]);

            return response()->json([
                'hold_id'    => $hold->id,
                'expires_at' => $hold->expires_at
            ], 201);
        });
    }
}