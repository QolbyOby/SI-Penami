<?php

use App\Models\Criterion;
use App\Models\Evaluation;
use App\Models\EvaluationPeriod;
use App\Models\Mitra;
use App\Services\SawCalculationService;

test('benchmark: saw calculation for 1000 mitras completes under 3 seconds', function () {
    // 1. Buat 4 Kriteria Aktif
    $c1 = Criterion::create(['name' => 'Kualitas Data', 'priority_rank' => 1, 'attribute' => 'benefit', 'is_active' => true]);
    $c2 = Criterion::create(['name' => 'Kapabilitas', 'priority_rank' => 2, 'attribute' => 'benefit', 'is_active' => true]);
    $c3 = Criterion::create(['name' => 'Kedisiplinan', 'priority_rank' => 3, 'attribute' => 'benefit', 'is_active' => true]);
    $c4 = Criterion::create(['name' => 'Error Rate', 'priority_rank' => 4, 'attribute' => 'cost', 'is_active' => true]);

    $period = EvaluationPeriod::create([
        'survey_name' => 'Benchmark 1000 Mitra',
        'start_date' => now(),
        'end_date' => now()->addMonth(),
        'status' => 'open',
    ]);

    // 2. Siapkan 1.000 Mitra dan Nilai Evaluasi
    $mitrasData = [];
    $evaluationsData = [];
    $now = now();

    for ($i = 1; $i <= 1000; $i++) {
        $nik = sprintf('320101%010d', $i);
        $mitrasData[] = [
            'id' => $i,
            'nik' => $nik,
            'name' => 'Mitra Statistik '.$i,
            'district' => 'Kecamatan '.($i % 10),
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ];

        // 4 nilai per mitra
        $evaluationsData[] = ['evaluation_period_id' => $period->id, 'mitra_id' => $i, 'criterion_id' => $c1->id, 'score' => rand(50, 100), 'created_at' => $now, 'updated_at' => $now];
        $evaluationsData[] = ['evaluation_period_id' => $period->id, 'mitra_id' => $i, 'criterion_id' => $c2->id, 'score' => rand(50, 100), 'created_at' => $now, 'updated_at' => $now];
        $evaluationsData[] = ['evaluation_period_id' => $period->id, 'mitra_id' => $i, 'criterion_id' => $c3->id, 'score' => rand(50, 100), 'created_at' => $now, 'updated_at' => $now];
        $evaluationsData[] = ['evaluation_period_id' => $period->id, 'mitra_id' => $i, 'criterion_id' => $c4->id, 'score' => rand(1, 20), 'created_at' => $now, 'updated_at' => $now];
    }

    foreach (array_chunk($mitrasData, 500) as $chunk) {
        Mitra::insert($chunk);
    }
    foreach (array_chunk($evaluationsData, 1000) as $chunk) {
        Evaluation::insert($chunk);
    }

    // 3. Jalankan Perhitungan dan Catat Waktu
    $startTime = microtime(true);
    $service = app(SawCalculationService::class);
    $output = $service->calculateForPeriod($period);
    $duration = microtime(true) - $startTime;

    expect(count($output['results']))->toBe(1000);
    // Syarat NFR PRD: Selesai di bawah 3 detik
    expect($duration)->toBeLessThan(3.0);
});
