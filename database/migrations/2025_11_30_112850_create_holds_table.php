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
        Schema::create('holds', function (Blueprint $table) 
        {
            $table->id();
            // Link to the product
            $table->foreignId('product_id')->constrained(); 
            $table->integer('qty');
            $table->timestamp('expires_at');
        
            // This is crucial: if this is set, the hold was used. If null, it's unused.
            $table->timestamp('converted_to_order_at')->nullable(); 
        
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('holds');
    }
};
