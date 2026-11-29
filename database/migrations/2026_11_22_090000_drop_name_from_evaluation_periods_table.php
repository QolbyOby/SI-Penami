<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('evaluation_periods')
            ->whereNull('survey_name')
            ->orWhere('survey_name', '')
            ->update(['survey_name' => DB::raw('name')]);

        Schema::table('evaluation_periods', function (Blueprint $table) {
            $table->string('survey_name')->nullable(false)->change();
            $table->dropColumn('name');
        });
    }

    public function down(): void
    {
        Schema::table('evaluation_periods', function (Blueprint $table) {
            $table->string('name')->default('')->after('year');
            $table->string('survey_name')->nullable()->change();
        });

        DB::table('evaluation_periods')->update(['name' => DB::raw('survey_name')]);
    }
};
