<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Up to 10 photos per publication. portfolio_items.image_path stays as
 * the cover (first photo) for grids and legacy code; every photo also
 * lives in portfolio_item_images, backfilled from the existing cover.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('portfolio_item_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('portfolio_item_id')->constrained()->cascadeOnDelete();
            $table->string('image_path');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['portfolio_item_id', 'sort_order']);
        });

        DB::table('portfolio_items')->orderBy('id')->chunkById(200, function ($items) {
            $now = now();
            $rows = $items
                ->filter(fn ($item) => ! empty($item->image_path))
                ->map(fn ($item) => [
                    'portfolio_item_id' => $item->id,
                    'image_path' => $item->image_path,
                    'sort_order' => 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                ])->all();
            if ($rows) {
                DB::table('portfolio_item_images')->insert($rows);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('portfolio_item_images');
    }
};
