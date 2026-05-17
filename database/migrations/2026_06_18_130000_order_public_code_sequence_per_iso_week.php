<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $aggregates = DB::table('order_public_code_sequences')
            ->selectRaw('hub_id, iso_week_year, iso_week, MAX(next_serial) as next_serial')
            ->groupBy('hub_id', 'iso_week_year', 'iso_week')
            ->get();

        DB::table('order_public_code_sequences')->truncate();

        Schema::table('order_public_code_sequences', function (Blueprint $table) {
            $table->dropUnique('order_code_seq_hub_week_day_unique');
            $table->dropColumn('weekday_iso');
        });

        Schema::table('order_public_code_sequences', function (Blueprint $table) {
            $table->unique(['hub_id', 'iso_week_year', 'iso_week'], 'order_code_seq_hub_iso_week_unique');
        });

        $now = Carbon::now();
        foreach ($aggregates as $row) {
            DB::table('order_public_code_sequences')->insert([
                'hub_id' => $row->hub_id,
                'iso_week_year' => $row->iso_week_year,
                'iso_week' => $row->iso_week,
                'next_serial' => $row->next_serial,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('order_public_code_sequences', function (Blueprint $table) {
            $table->dropUnique('order_code_seq_hub_iso_week_unique');
        });

        Schema::table('order_public_code_sequences', function (Blueprint $table) {
            $table->unsignedTinyInteger('weekday_iso')->default(1)->after('iso_week');
            $table->unique(['hub_id', 'iso_week_year', 'iso_week', 'weekday_iso'], 'order_code_seq_hub_week_day_unique');
        });
    }
};
