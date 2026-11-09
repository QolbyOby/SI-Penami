<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('criteria', function (Blueprint $table) {
            $table->decimal('min_score', 5, 2)->nullable()->default(60.00)->after('weight');
        });

        Schema::table('saw_results', function (Blueprint $table) {
            $table->enum('status', ['passed', 'failed_minimum'])->default('passed')->after('recommendation')->index();
            $table->json('failed_criteria_notes')->nullable()->after('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('criteria', function (Blueprint $table) {
            $table->dropColumn('min_score');
        });

        Schema::table('saw_results', function (Blueprint $table) {
            $table->dropColumn(['status', 'failed_criteria_notes']);
        });
    }
};
