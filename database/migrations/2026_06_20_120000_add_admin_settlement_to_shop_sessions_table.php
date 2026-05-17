<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shop_sessions', function (Blueprint $table) {
            $table->timestampTz('admin_settled_at')->nullable()->after('closed_at');
            $table->foreignId('admin_settled_by_id')->nullable()->after('admin_settled_at')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('shop_sessions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('admin_settled_by_id');
            $table->dropColumn('admin_settled_at');
        });
    }
};
