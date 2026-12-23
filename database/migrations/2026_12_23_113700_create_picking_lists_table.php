<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('picking_lists', function (Blueprint $table) {
            $table->id();
            $table->string('code_rack', 100)->index();
            $table->string('item_code', 100)->nullable()->index();
            $table->string('part_name')->nullable();
            $table->string('area', 50)->index();
            $table->string('location', 10)->index();
            $table->string('type_tractor', 100)->index();
            $table->integer('qty_pick')->default(0);
            $table->timestamps();

            $table->index(['area', 'type_tractor'], 'picking_lists_area_tractor_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('picking_lists');
    }
};
