<?php

namespace App\Console\Commands;

use App\Models\Hold;
use App\Models\Product;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ReleaseExpiredHolds extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'holds:release';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Release stock from expired holds';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        // We use a transaction to ensure stock is returned safely
        DB::transaction(function () {
            
            // 1. Find holds that are expired AND have NOT been turned into orders
            // We use "lockForUpdate" to prevent someone from trying to buy 
            // these specific holds while we are deleting them.
            $expiredHolds = Hold::where('expires_at', '<', now())
                ->whereNull('converted_to_order_at')
                ->lockForUpdate()
                ->get();

            foreach ($expiredHolds as $hold) {
                // 2. Add the stock back to the product
                Product::where('id', $hold->product_id)->increment('stock', $hold->qty);
                
                // 3. Delete the hold (mark it as expired)
                $hold->delete();

                $this->info("Released Hold ID: {$hold->id} (Qty: {$hold->qty})");
            }
        });

        $this->info('Expired holds processing complete.');
    }
}