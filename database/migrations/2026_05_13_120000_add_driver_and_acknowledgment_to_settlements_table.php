<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settlements', function (Blueprint $table) {
            if (! Schema::hasColumn('settlements', 'driver_id')) {
                $table->foreignId('driver_id')
                    ->nullable()
                    ->after('id')
                    ->constrained('users')
                    ->nullOnDelete();
            }
            if (! Schema::hasColumn('settlements', 'acknowledged_at')) {
                $table->timestamp('acknowledged_at')->nullable()->after('notes');
            }
            if (! Schema::hasColumn('settlements', 'acknowledged_by_user_id')) {
                $table->foreignId('acknowledged_by_user_id')
                    ->nullable()
                    ->after('acknowledged_at')
                    ->constrained('users')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('settlements', function (Blueprint $table) {
            if (Schema::hasColumn('settlements', 'acknowledged_by_user_id')) {
                $table->dropConstrainedForeignId('acknowledged_by_user_id');
            }
            if (Schema::hasColumn('settlements', 'acknowledged_at')) {
                $table->dropColumn('acknowledged_at');
            }
            if (Schema::hasColumn('settlements', 'driver_id')) {
                $table->dropConstrainedForeignId('driver_id');
            }
        });
    }
};
