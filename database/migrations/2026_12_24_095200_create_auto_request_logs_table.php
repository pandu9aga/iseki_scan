<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('auto_request_logs', function (Blueprint $table) {
            $table->id();
            $table->date('log_date')->index();
            $table->time('log_time');
            $table->string('code_rack', 100)->index();
            $table->string('item_code', 100)->nullable();
            $table->string('part_name')->nullable();
            $table->string('area', 50)->index();
            $table->string('location', 10)->index();
            $table->string('type_tractor', 100)->index();
            $table->integer('current_qty')->default(0);
            $table->integer('max_qty')->default(0);
            $table->integer('qty_per_pack')->default(0);
            $table->integer('suggested_sum_request')->default(0);
            $table->string('status', 30)->index(); // requested, skipped
            $table->string('reason')->nullable();
            $table->integer('id_request')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('auto_request_logs');
    }
};
