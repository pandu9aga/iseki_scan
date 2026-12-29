<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('urgents', 'Area_Urgent')) {
            Schema::table('urgents', function (Blueprint $table) {
                $table->string('Area_Urgent', 10)->nullable()->index()->after('Code_Rack');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('urgents', 'Area_Urgent')) {
            Schema::table('urgents', function (Blueprint $table) {
                $table->dropColumn('Area_Urgent');
            });
        }
    }
};
