<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('evaluation_periods', function (Blueprint $table) {
            $table->unsignedSmallInteger('year')->default(2026)->after('id')->index();
            $table->boolean('restrict_mitras')->default(false)->after('status');
        });

        // Backfill kolom year dari start_date periode yang sudah ada
        DB::table('evaluation_periods')
            ->select(['id', 'start_date'])
            ->get()
            ->each(function ($row) {
                if ($row->start_date) {
                    DB::table('evaluation_periods')
                        ->where('id', $row->id)
                        ->update(['year' => Carbon::parse($row->start_date)->year]);
                }
            });

        Schema::create('evaluation_period_mitra', function (Blueprint $table) {
            $table->id();
            $table->foreignId('evaluation_period_id')->constrained('evaluation_periods')->cascadeOnDelete();
            $table->foreignId('mitra_id')->constrained('mitras')->cascadeOnDelete();
            $table->boolean('is_assigned')->default(true)->index();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['evaluation_period_id', 'mitra_id'], 'period_mitra_unique');
        });

        Schema::table('saw_results', function (Blueprint $table) {
            $table->text('notes')->nullable()->after('failed_criteria_notes');
        });
    }

    public function down(): void
    {
        Schema::table('saw_results', function (Blueprint $table) {
            $table->dropColumn('notes');
        });

        Schema::dropIfExists('evaluation_period_mitra');

        Schema::table('evaluation_periods', function (Blueprint $table) {
            $table->dropIndex(['year']);
            $table->dropColumn(['year', 'restrict_mitras']);
        });
    }
};
