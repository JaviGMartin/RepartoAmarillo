<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fees', function (Blueprint $table): void {
            $table->id();
            $table->string('key', 32)->unique();
            $table->string('name');
            $table->decimal('total_amount', 12, 2);
            $table->decimal('driver_base_share', 12, 2);
            $table->decimal('company_base_share', 12, 2);
            $table->decimal('driver_plus_share', 12, 2);
            $table->decimal('company_plus_share', 12, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fees');
    }
};
