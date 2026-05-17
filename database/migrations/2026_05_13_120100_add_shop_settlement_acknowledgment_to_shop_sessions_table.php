<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shop_sessions', function (Blueprint $table) {
            if (! Schema::hasColumn('shop_sessions', 'shop_settlement_acknowledged_at')) {
                $table->timestamp('shop_settlement_acknowledged_at')->nullable()->after('admin_settled_by_id');
            }
            if (! Schema::hasColumn('shop_sessions', 'shop_settlement_acknowledged_by_id')) {
                $table->foreignId('shop_settlement_acknowledged_by_id')
                    ->nullable()
                    ->after('shop_settlement_acknowledged_at')
                    ->constrained('users')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('shop_sessions', function (Blueprint $table) {
            if (Schema::hasColumn('shop_sessions', 'shop_settlement_acknowledged_by_id')) {
                $table->dropConstrainedForeignId('shop_settlement_acknowledged_by_id');
            }
            if (Schema::hasColumn('shop_sessions', 'shop_settlement_acknowledged_at')) {
                $table->dropColumn('shop_settlement_acknowledged_at');
            }
        });
    }
};
