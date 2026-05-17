<?php

use App\Models\PriceGroup;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('price_groups', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });

        $now = now();
        $defaultGroupId = (int) DB::table('price_groups')->insertGetId([
            'name' => 'Grupo Estándar',
            'description' => 'Tarifas por defecto (zonas sin grupo específico en Hub/Tienda).',
            'is_default' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        Schema::table('hubs', function (Blueprint $table): void {
            $table->foreignId('price_group_id')
                ->nullable()
                ->after('code')
                ->constrained('price_groups')
                ->nullOnDelete();
        });

        Schema::table('shops', function (Blueprint $table): void {
            $table->foreignId('price_group_id')
                ->nullable()
                ->after('hub_id')
                ->constrained('price_groups')
                ->nullOnDelete();
        });

        Schema::table('fees', function (Blueprint $table): void {
            $table->dropUnique(['key']);
        });

        Schema::table('fees', function (Blueprint $table) use ($defaultGroupId): void {
            $table->foreignId('price_group_id')
                ->after('id')
                ->default($defaultGroupId)
                ->constrained('price_groups')
                ->cascadeOnDelete();
        });

        DB::table('fees')->update(['price_group_id' => $defaultGroupId]);

        Schema::table('fees', function (Blueprint $table): void {
            $table->unique(['price_group_id', 'key']);
        });
    }

    public function down(): void
    {
        Schema::table('fees', function (Blueprint $table): void {
            $table->dropUnique(['price_group_id', 'key']);
        });

        Schema::table('fees', function (Blueprint $table): void {
            $table->dropForeign(['price_group_id']);
            $table->dropColumn('price_group_id');
        });

        Schema::table('fees', function (Blueprint $table): void {
            $table->unique('key');
        });

        Schema::table('shops', function (Blueprint $table): void {
            $table->dropForeign(['price_group_id']);
            $table->dropColumn('price_group_id');
        });

        Schema::table('hubs', function (Blueprint $table): void {
            $table->dropForeign(['price_group_id']);
            $table->dropColumn('price_group_id');
        });

        Schema::dropIfExists('price_groups');
    }
};
