<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('delivery_schedules', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('delivery_schedule_slots', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('delivery_schedule_id')->constrained('delivery_schedules')->cascadeOnDelete();
            $table->unsignedTinyInteger('day_of_week')->comment('0=domingo … 6=sábado');
            $table->time('cutoff_time');
            $table->unsignedSmallInteger('max_window_minutes')->default(30);
            $table->string('fee_key', 32);
            $table->timestamps();

            $table->index(['delivery_schedule_id', 'day_of_week']);
        });

        Schema::table('shops', function (Blueprint $table): void {
            $table->foreignId('delivery_schedule_id')->nullable()->after('price_group_id')->constrained('delivery_schedules')->nullOnDelete();
        });

        Schema::create('batches', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('shop_id')->constrained('shops')->cascadeOnDelete();
            $table->foreignId('hub_id')->constrained('hubs')->cascadeOnDelete();
            $table->string('status', 32);
            $table->timestamp('expires_at');
            $table->timestamps();

            $table->index(['shop_id', 'hub_id', 'status']);
            $table->index(['status', 'expires_at']);
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->boolean('is_vip')->default(false)->after('hub_id');
            $table->foreignId('batch_id')->nullable()->after('is_vip')->constrained('batches')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('batch_id');
            $table->dropColumn('is_vip');
        });

        Schema::dropIfExists('batches');

        Schema::table('shops', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('delivery_schedule_id');
        });

        Schema::dropIfExists('delivery_schedule_slots');
        Schema::dropIfExists('delivery_schedules');
    }
};
