<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('hub_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('driver_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('fee_type');
            $table->decimal('product_price', 10, 2);
            $table->decimal('delivery_fee', 10, 2);
            $table->decimal('repartidor_share', 10, 2)->nullable();
            $table->decimal('empresa_share', 10, 2)->nullable();
            $table->string('status')->default('pending');
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();
        });

        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement("alter table orders add constraint orders_fee_type_check check (fee_type in ('economico', 'estandar', 'vip'))");
            DB::statement("alter table orders add constraint orders_status_check check (status in ('pending', 'assigned', 'delivered', 'cancelled'))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
