<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_public_code_sequences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hub_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('iso_week_year');
            $table->unsignedTinyInteger('iso_week');
            $table->unsignedInteger('next_serial')->default(0);
            $table->timestamps();

            $table->unique(['hub_id', 'iso_week_year', 'iso_week'], 'order_code_seq_hub_iso_week_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_public_code_sequences');
    }
};
