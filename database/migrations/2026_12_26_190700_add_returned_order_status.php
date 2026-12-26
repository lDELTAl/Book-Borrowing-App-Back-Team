<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE orders DROP CONSTRAINT orders_status_check');
        DB::statement('ALTER TABLE orders ADD CONSTRAINT orders_status_check CHECK (status IN (0, 1, 2, 3, 4, 5))');
    }

    public function down(): void
    {
        if (DB::table('orders')->where('status', 5)->exists()) {
            throw new RuntimeException(
                'Cannot remove the returned status while returned orders exist.'
            );
        }

        DB::statement('ALTER TABLE orders DROP CONSTRAINT orders_status_check');
        DB::statement('ALTER TABLE orders ADD CONSTRAINT orders_status_check CHECK (status IN (0, 1, 2, 3, 4))');
    }
};
