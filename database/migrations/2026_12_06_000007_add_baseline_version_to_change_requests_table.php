<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// The E-3 baseline a CR analysis was made against (null: no baseline item, or E-3 gave no version).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('change_requests', function (Blueprint $table) {
            $table->string('baseline_id', 64)->nullable()->after('baseline_item_id'); // E-3
            $table->unsignedInteger('baseline_version')->nullable()->after('baseline_id'); // E-3
        });
    }

    public function down(): void
    {
        Schema::table('change_requests', function (Blueprint $table) {
            $table->dropColumn(['baseline_id', 'baseline_version']);
        });
    }
};
