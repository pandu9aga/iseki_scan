<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rack_part_stocks', function (Blueprint $table) {
            $table->id();
            $table->string('rack_no', 100)->index();
            $table->string('item_code', 100)->nullable()->index();
            $table->string('part_name')->nullable();
            $table->string('rack', 100)->default('');
            $table->string('cell', 100)->default('');
            $table->integer('qty_per_pack')->default(0);
            $table->integer('max_qty')->default(0);
            $table->integer('current_qty')->default(0);
            $table->timestamps();

            $table->unique(['rack_no', 'rack', 'cell'], 'rack_part_stocks_unique_slot');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rack_part_stocks');
    }
};
