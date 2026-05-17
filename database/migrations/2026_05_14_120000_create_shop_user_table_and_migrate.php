<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shop_user', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'shop_id']);
        });

        if (Schema::hasColumn('users', 'shop_id')) {
            foreach (DB::table('users')->whereNotNull('shop_id')->get(['id', 'shop_id']) as $row) {
                DB::table('shop_user')->insert([
                    'user_id' => $row->id,
                    'shop_id' => $row->shop_id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            Schema::table('users', function (Blueprint $table): void {
                $table->dropForeign(['shop_id']);
                $table->dropColumn('shop_id');
            });
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->foreignId('shop_id')->nullable()->after('role')->constrained()->nullOnDelete();
        });

        foreach (DB::table('shop_user')->get(['user_id', 'shop_id']) as $row) {
            DB::table('users')
                ->where('id', $row->user_id)
                ->whereNull('shop_id')
                ->update(['shop_id' => $row->shop_id]);
        }

        Schema::dropIfExists('shop_user');
    }
};
