<?php

use App\Models\Product;
use App\Models\Hold;
use App\Models\Order;
use App\Models\WebhookEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use function Pest\Laravel\postJson;

// Migrate Tables Before Testing 
uses(RefreshDatabase::class);

// 1. Test the "Out of Order" Webhook Scenario
test('it handles webhooks arriving BEFORE the order is created', function () {
    // A. Setup: Create a Product
    $product = Product::create(['name' => 'Test Item', 'price' => 100, 'stock' => 10]);
    
    // B. Create a Hold
    $holdResponse = postJson('/api/holds', [
        'product_id' => $product->id, 
        'qty' => 1
    ]);
    $holdId = $holdResponse->json('hold_id');

    // C. CHAOS: Send the Webhook Payment *FIRST* (Before Order exists)
    postJson('/api/payments/webhook', [
        'idempotency_key' => 'unique_key_999',
        'hold_id'         => $holdId,
        'status'          => 'success'
    ])->assertOk();

    // D. Now, finally create the Order
    // The system should see the waiting payment and auto-complete the order
    $orderResponse = postJson('/api/orders', [
        'hold_id' => $holdId
    ]);

    // E. Assert: The order should be PAID immediately
    expect($orderResponse->json('status'))->toBe('paid');
});

// 2. Test Concurrency (Prevent Overselling)
test('it prevents overselling inventory', function () {
    // Create a product with ONLY 2 items in stock
    $product = Product::create(['name' => 'Rare Item', 'price' => 100, 'stock' => 2]);

    // Try to buy 3 items individually
    $r1 = postJson('/api/holds', ['product_id' => $product->id, 'qty' => 1]);
    $r2 = postJson('/api/holds', ['product_id' => $product->id, 'qty' => 1]);
    $r3 = postJson('/api/holds', ['product_id' => $product->id, 'qty' => 1]);

    // The first two should succeed (201 Created)
    $r1->assertStatus(201);
    $r2->assertStatus(201);
    
    // The third MUST fail (409 Conflict) because stock was 2
    $r3->assertStatus(409);
});