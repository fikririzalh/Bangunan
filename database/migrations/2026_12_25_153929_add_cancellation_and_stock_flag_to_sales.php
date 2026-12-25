<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->dateTime('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('cancel_reason')->nullable();
        });

        Schema::table('sale_items', function (Blueprint $table) {
            $table->boolean('stock_deducted')->default(true);
        });

        // Baris nota yang sudah ada: stok hanya terpotong untuk barang yang stoknya dihitung.
        DB::statement('UPDATE sale_items SET stock_deducted = (SELECT track_stock FROM products WHERE products.id = sale_items.product_id)');
    }

    public function down(): void
    {
        Schema::table('sale_items', function (Blueprint $table) {
            $table->dropColumn('stock_deducted');
        });

        Schema::table('sales', function (Blueprint $table) {
            $table->dropConstrainedForeignId('cancelled_by');
            $table->dropColumn(['cancelled_at', 'cancel_reason']);
        });
    }
};
