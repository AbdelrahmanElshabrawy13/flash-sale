<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('webhook_events', function (Blueprint $table) 
        {
            $table->id();

            // The unique index handles the idempotency automatically
            $table->string('idempotency_key')->unique(); 
        
            $table->unsignedBigInteger('hold_id')->index();
            $table->json('payload'); // Store the raw data just in case
            $table->string('status'); // e.g., 'success' or 'failed'
            $table->timestamp('processed_at')->nullable(); // When did we update the order?
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('webhook_events');
    }
};
