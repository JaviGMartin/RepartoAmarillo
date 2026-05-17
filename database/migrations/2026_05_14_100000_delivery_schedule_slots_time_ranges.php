<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('delivery_schedule_slots', function (Blueprint $table): void {
            $table->time('starts_at')->nullable()->after('day_of_week');
            $table->time('ends_at')->nullable()->after('starts_at');
        });

        $rows = DB::table('delivery_schedule_slots')->select(['id', 'cutoff_time'])->get();
        foreach ($rows as $row) {
            $cutoff = $row->cutoff_time !== null && $row->cutoff_time !== ''
                ? (string) $row->cutoff_time
                : '23:59:00';
            DB::table('delivery_schedule_slots')->where('id', $row->id)->update([
                'starts_at' => '00:00:00',
                'ends_at' => $cutoff,
            ]);
        }

        Schema::table('delivery_schedule_slots', function (Blueprint $table): void {
            $table->dropColumn('cutoff_time');
        });
    }

    public function down(): void
    {
        Schema::table('delivery_schedule_slots', function (Blueprint $table): void {
            $table->time('cutoff_time')->nullable()->after('day_of_week');
        });

        $rows = DB::table('delivery_schedule_slots')->select(['id', 'ends_at'])->get();
        foreach ($rows as $row) {
            $end = $row->ends_at !== null && $row->ends_at !== ''
                ? (string) $row->ends_at
                : '23:59:00';
            DB::table('delivery_schedule_slots')->where('id', $row->id)->update([
                'cutoff_time' => $end,
            ]);
        }

        Schema::table('delivery_schedule_slots', function (Blueprint $table): void {
            $table->dropColumn(['starts_at', 'ends_at']);
        });
    }
};
