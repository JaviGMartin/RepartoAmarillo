<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fees', function (Blueprint $table) {
            $table->dropColumn(['driver_plus_share', 'company_plus_share']);
        });
    }

    public function down(): void
    {
        Schema::table('fees', function (Blueprint $table) {
            $table->decimal('driver_plus_share', 12, 2)->default(0)->after('company_base_share');
            $table->decimal('company_plus_share', 12, 2)->default(0)->after('driver_plus_share');
        });
    }
};
