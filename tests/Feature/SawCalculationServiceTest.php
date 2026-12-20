<?php

use App\Models\Criterion;
use App\Models\Evaluation;
use App\Models\EvaluationPeriod;
use App\Models\Mitra;
use App\Models\SawResult;
use App\Models\SpkSetting;
use App\Models\User;
use App\Services\SawCalculationService;

beforeEach(function () {
    $this->service = app(SawCalculationService::class);
});

test('saw calculation computes normalization and preference score accurately', function () {
    // 1. Buat 4 Kriteria dengan prioritas ROC (3 Benefit, 1 Cost)
    $c1 = Criterion::create(['name' => 'Kualitas Data', 'priority_rank' => 1, 'attribute' => 'benefit', 'is_active' => true]);
    $c2 = Criterion::create(['name' => 'Kapabilitas', 'priority_rank' => 2, 'attribute' => 'benefit', 'is_active' => true]);
    $c3 = Criterion::create(['name' => 'Kedisiplinan', 'priority_rank' => 3, 'attribute' => 'benefit', 'is_active' => true]);
    $c4 = Criterion::create(['name' => 'Error Rate', 'priority_rank' => 4, 'attribute' => 'cost', 'is_active' => true]);

    // 2. Buat Periode Penilaian
    $period = EvaluationPeriod::create([
        'survey_name' => 'Evaluasi Uji Coba SAW',
        'start_date' => now()->startOfMonth(),
        'end_date' => now()->endOfMonth(),
        'status' => 'open',
    ]);

    // 3. Buat 3 Alternatif Mitra
    $m1 = Mitra::create(['nik' => '3201010000000001', 'name' => 'Mitra A', 'district' => 'Cibinong']);
    $m2 = Mitra::create(['nik' => '3201010000000002', 'name' => 'Mitra B', 'district' => 'Bogor']);
    $m3 = Mitra::create(['nik' => '3201010000000003', 'name' => 'Mitra C', 'district' => 'Citeureup']);

    // Nilai Kualitas (Benefit - Max adalah 90): M1=90, M2=80, M3=70
    Evaluation::create(['evaluation_period_id' => $period->id, 'mitra_id' => $m1->id, 'criterion_id' => $c1->id, 'score' => 90]);
    Evaluation::create(['evaluation_period_id' => $period->id, 'mitra_id' => $m2->id, 'criterion_id' => $c1->id, 'score' => 80]);
    Evaluation::create(['evaluation_period_id' => $period->id, 'mitra_id' => $m3->id, 'criterion_id' => $c1->id, 'score' => 70]);

    // Nilai Kapabilitas (Benefit - Max adalah 85): M1=80, M2=85, M3=75
    Evaluation::create(['evaluation_period_id' => $period->id, 'mitra_id' => $m1->id, 'criterion_id' => $c2->id, 'score' => 80]);
    Evaluation::create(['evaluation_period_id' => $period->id, 'mitra_id' => $m2->id, 'criterion_id' => $c2->id, 'score' => 85]);
    Evaluation::create(['evaluation_period_id' => $period->id, 'mitra_id' => $m3->id, 'criterion_id' => $c2->id, 'score' => 75]);

    // Nilai Kedisiplinan (Benefit - Max adalah 95): M1=90, M2=75, M3=95
    Evaluation::create(['evaluation_period_id' => $period->id, 'mitra_id' => $m1->id, 'criterion_id' => $c3->id, 'score' => 90]);
    Evaluation::create(['evaluation_period_id' => $period->id, 'mitra_id' => $m2->id, 'criterion_id' => $c3->id, 'score' => 75]);
    Evaluation::create(['evaluation_period_id' => $period->id, 'mitra_id' => $m3->id, 'criterion_id' => $c3->id, 'score' => 95]);

    // Nilai Error Rate (Cost - Min adalah 2): M1=2, M2=5, M3=10
    Evaluation::create(['evaluation_period_id' => $period->id, 'mitra_id' => $m1->id, 'criterion_id' => $c4->id, 'score' => 2]);
    Evaluation::create(['evaluation_period_id' => $period->id, 'mitra_id' => $m2->id, 'criterion_id' => $c4->id, 'score' => 5]);
    Evaluation::create(['evaluation_period_id' => $period->id, 'mitra_id' => $m3->id, 'criterion_id' => $c4->id, 'score' => 10]);

    // 4. Jalankan Service Perhitungan
    $output = $this->service->calculateForPeriod($period);

    expect($output['results'])->toHaveCount(3);
    expect(SawResult::where('evaluation_period_id', $period->id)->count())->toBe(3);

    // Verifikasi Normalisasi Cost untuk Error Rate (Min = 2):
    // Mitra A: 2 / 2 = 1.000
    // Mitra B: 2 / 5 = 0.400
    // Mitra C: 2 / 10 = 0.200
    $resultM1 = SawResult::where('evaluation_period_id', $period->id)->where('mitra_id', $m1->id)->first();
    $resultM2 = SawResult::where('evaluation_period_id', $period->id)->where('mitra_id', $m2->id)->first();
    $resultM3 = SawResult::where('evaluation_period_id', $period->id)->where('mitra_id', $m3->id)->first();

    expect((float) $resultM1->normalized_scores[$c4->id])->toBe(1.0);
    expect((float) $resultM2->normalized_scores[$c4->id])->toBe(0.4);
    expect((float) $resultM3->normalized_scores[$c4->id])->toBe(0.2);

    // Peringkat 1 harus Mitra A karena skor kualitas tertinggi dan error terendah
    expect($resultM1->rank)->toBe(1);
    expect($resultM1->final_score)->toBeGreaterThan($resultM2->final_score);
});

test('tie breaker prioritizes mitra with higher score in highest priority criterion', function () {
    // Kriteria 1 (Prioritas 1) dan Kriteria 2 (Prioritas 2)
    $c1 = Criterion::create(['name' => 'Prioritas Utama', 'priority_rank' => 1, 'attribute' => 'benefit', 'is_active' => true]);
    $c2 = Criterion::create(['name' => 'Prioritas Kedua', 'priority_rank' => 2, 'attribute' => 'benefit', 'is_active' => true]);

    $period = EvaluationPeriod::create([
        'survey_name' => 'Periode Uji Tie-Breaker',
        'start_date' => now(),
        'end_date' => now()->addDays(30),
        'status' => 'open',
    ]);

    $m1 = Mitra::create(['nik' => '3201010000000021', 'name' => 'Mitra X', 'district' => 'Wilayah 1']);
    $m2 = Mitra::create(['nik' => '3201010000000022', 'name' => 'Mitra Y', 'district' => 'Wilayah 2']);

    // Nilai sama persis jika dibalik
    Evaluation::create(['evaluation_period_id' => $period->id, 'mitra_id' => $m1->id, 'criterion_id' => $c1->id, 'score' => 90]);
    Evaluation::create(['evaluation_period_id' => $period->id, 'mitra_id' => $m1->id, 'criterion_id' => $c2->id, 'score' => 70]);

    Evaluation::create(['evaluation_period_id' => $period->id, 'mitra_id' => $m2->id, 'criterion_id' => $c1->id, 'score' => 70]);
    Evaluation::create(['evaluation_period_id' => $period->id, 'mitra_id' => $m2->id, 'criterion_id' => $c2->id, 'score' => 90]);

    $this->service->calculateForPeriod($period);

    $resX = SawResult::where('evaluation_period_id', $period->id)->where('mitra_id', $m1->id)->first();
    $resY = SawResult::where('evaluation_period_id', $period->id)->where('mitra_id', $m2->id)->first();

    // Karena Prioritas 1 punya bobot lebih besar (ROC rank 1 = 0.75, rank 2 = 0.25), Mitra X yang unggul di c1 harus rank 1
    expect($resX->rank)->toBe(1);
    expect($resY->rank)->toBe(2);
});

test('mitra with score below minimum threshold is marked failed_minimum for pembinaan without disqualifying rank and respects dynamic cutoffs', function () {
    // 3 Kriteria: Kualitas (min 65), Kapabilitas (min 60), Attitude (min 70)
    $c1 = Criterion::create(['name' => 'Kualitas Data', 'priority_rank' => 1, 'attribute' => 'benefit', 'min_score' => 65, 'is_active' => true]);
    $c2 = Criterion::create(['name' => 'Kapabilitas', 'priority_rank' => 2, 'attribute' => 'benefit', 'min_score' => 60, 'is_active' => true]);
    $c3 = Criterion::create(['name' => 'Attitude Responden', 'priority_rank' => 3, 'attribute' => 'benefit', 'min_score' => 70, 'is_active' => true]);

    $period = EvaluationPeriod::create([
        'survey_name' => 'Periode Uji Ambang Batas BPS',
        'start_date' => now(),
        'end_date' => now()->addDays(30),
        'status' => 'open',
    ]);

    // Mitra Lolos: Skor stabil memenuhi semua batas minimum
    $mPassing = Mitra::create(['nik' => '3201010000000031', 'name' => 'Mitra Lolos', 'district' => 'Cibinong']);
    Evaluation::create(['evaluation_period_id' => $period->id, 'mitra_id' => $mPassing->id, 'criterion_id' => $c1->id, 'score' => 75]);
    Evaluation::create(['evaluation_period_id' => $period->id, 'mitra_id' => $mPassing->id, 'criterion_id' => $c2->id, 'score' => 70]);
    Evaluation::create(['evaluation_period_id' => $period->id, 'mitra_id' => $mPassing->id, 'criterion_id' => $c3->id, 'score' => 80]);

    // Mitra Unggul Kualitas namun Attitude 55 (< 70): ditandai Perlu Pembinaan tanpa digugurkan rankingnya
    $mAttitudeFail = Mitra::create(['nik' => '3201010000000032', 'name' => 'Mitra Attitude Rendah', 'district' => 'Bogor']);
    Evaluation::create(['evaluation_period_id' => $period->id, 'mitra_id' => $mAttitudeFail->id, 'criterion_id' => $c1->id, 'score' => 95]);
    Evaluation::create(['evaluation_period_id' => $period->id, 'mitra_id' => $mAttitudeFail->id, 'criterion_id' => $c2->id, 'score' => 90]);
    Evaluation::create(['evaluation_period_id' => $period->id, 'mitra_id' => $mAttitudeFail->id, 'criterion_id' => $c3->id, 'score' => 55]);

    $this->service->calculateForPeriod($period);

    $resPassing = SawResult::where('evaluation_period_id', $period->id)->where('mitra_id', $mPassing->id)->first();
    $resFail = SawResult::where('evaluation_period_id', $period->id)->where('mitra_id', $mAttitudeFail->id)->first();

    // Verifikasi status pembinaan & peringkat murni berdasar Nilai V (jangan gugur)
    expect($resPassing->status)->toBe('passed');
    expect($resPassing->isPassed())->toBeTrue();
    expect($resPassing->rank)->toBe(2);

    expect($resFail->status)->toBe('failed_minimum');
    expect($resFail->isFailedMinimum())->toBeTrue();
    expect($resFail->recommendation)->toContain('Perlu Pembinaan');
    expect($resFail->failed_criteria_notes)->toBeArray();
    expect($resFail->failed_criteria_notes[0])->toContain('Attitude');
    expect($resFail->rank)->toBe(1);

    // Uji ambang batas cut-off dinamis
    SpkSetting::current()->update([
        'excellent_cutoff' => 0.900,
        'recommended_cutoff' => 0.700,
    ]);
    SpkSetting::bumpCacheVersion();

    expect($this->service->resolveRecommendation(0.850))->toBe('Layak');
    expect($this->service->resolveRecommendation(0.910))->toBe('Sangat Layak');
});

test('saw matrix show page indexes decision matrix X by criterion_id without missing or shifted columns', function () {
    $admin = User::create([
        'name' => 'Admin BPS',
        'email' => 'admin-matrix@bps.go.id',
        'password' => bcrypt('password'),
        'role' => 'admin',
    ]);

    $c1 = Criterion::create(['name' => 'Kualitas', 'priority_rank' => 1, 'attribute' => 'benefit', 'min_score' => 60, 'is_active' => true]);
    $c2 = Criterion::create(['name' => 'Kapabilitas', 'priority_rank' => 2, 'attribute' => 'benefit', 'min_score' => 60, 'is_active' => true]);
    $c3 = Criterion::create(['name' => 'Kedisiplinan & Sikap Kerja (Attitude)', 'priority_rank' => 3, 'attribute' => 'benefit', 'min_score' => 60, 'is_active' => true]);

    $period = EvaluationPeriod::create([
        'survey_name' => 'Periode Uji Matrix Keying',
        'start_date' => now(),
        'end_date' => now()->addDays(30),
        'status' => 'open',
    ]);

    $mitra = Mitra::create(['nik' => '3201010000000077', 'name' => 'Ronaldo', 'district' => 'Cibinong']);

    $this->actingAs($admin)->post(route('evaluations.store-bulk'), [
        'evaluation_period_id' => $period->id,
        'scores' => [
            $mitra->id => [
                $c1->id => 71,
                $c2->id => 72,
                $c3->id => 73,
            ],
        ],
    ])->assertRedirect();

    $this->actingAs($admin)->post(route('calculations.process', $period))->assertRedirect();

    $response = $this->actingAs($admin)->get(route('calculations.show', $period));
    $response->assertStatus(200);

    $evaluationsView = $response->viewData('evaluations');
    expect((float) $evaluationsView[$mitra->id][$c1->id]->score)->toBe(71.0);
    expect((float) $evaluationsView[$mitra->id][$c2->id]->score)->toBe(72.0);
    expect((float) $evaluationsView[$mitra->id][$c3->id]->score)->toBe(73.0);

    $response->assertSee('Ronaldo');
    $response->assertSeeInOrder(['71', '72', '73']);
});
