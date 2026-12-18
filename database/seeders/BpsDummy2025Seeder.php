<?php

namespace Database\Seeders;

use App\Models\Criterion;
use App\Models\Evaluation;
use App\Models\EvaluationPeriod;
use App\Models\Mitra;
use App\Services\SawCalculationService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class BpsDummy2025Seeder extends Seeder
{
    /**
     * Membuat data dummy Tahun 2025 dan 2026 beserta kegiatan survei BPS,
     * peserta mitra terpilih dari Master, irisan jadwal, catatan narasi,
     * dan hasil perhitungan SAW untuk simulasi akumulatif & overload (> 5 kegiatan).
     */
    public function run(): void
    {
        $criteria = Criterion::query()
            ->where('is_active', true)
            ->orderBy('priority_rank')
            ->orderBy('id')
            ->get()
            ->values();

        if ($criteria->isEmpty()) {
            $this->command?->warn('Tidak ada kriteria aktif. Jalankan DatabaseSeeder terlebih dahulu.');

            return;
        }

        $this->ensureMinimumMasterMitras();

        $mitras = Mitra::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->get()
            ->values();

        if ($mitras->count() < 22) {
            $this->command?->warn('Minimal 22 mitra aktif di Master dibutuhkan untuk simulasi peserta.');

            return;
        }

        $activitiesByYear = [
            2025 => [
                [
                    'survey_name' => 'Survei Angkatan Kerja Nasional (Sakernas) Februari 2025',
                    'start_date' => '2025-02-01',
                    'end_date' => '2025-02-28',
                    'status' => 'closed',
                    'mitra_indices' => range(0, 13),
                ],
                [
                    'survey_name' => 'Survei Sosial Ekonomi Nasional (Susenas) Maret 2025',
                    'start_date' => '2025-02-15',
                    'end_date' => '2025-03-31',
                    'status' => 'closed',
                    'mitra_indices' => array_merge(range(0, 9), range(14, 19)),
                ],
                [
                    'survey_name' => 'Survei Ekonomi Rumah Tangga Triwulan I (Seruti) 2025',
                    'start_date' => '2025-03-18',
                    'end_date' => '2025-04-20',
                    'status' => 'closed',
                    'mitra_indices' => array_merge(range(0, 7), range(10, 13)),
                ],
                [
                    'survey_name' => 'Survei Harga Konsumen & Perdagangan (SHK) 2025',
                    'start_date' => '2025-05-05',
                    'end_date' => '2025-06-25',
                    'status' => 'closed',
                    'mitra_indices' => array_merge(range(0, 6), range(14, 19)),
                ],
                [
                    'survey_name' => 'Survei Ubinan Tanaman Pangan (Padi & Palawija) 2025',
                    'start_date' => '2025-07-10',
                    'end_date' => '2025-08-25',
                    'status' => 'closed',
                    'mitra_indices' => array_merge(range(0, 6), range(8, 11), range(18, 21)),
                ],
                [
                    'survey_name' => 'Survei Angkatan Kerja Nasional (Sakernas) Agustus 2025',
                    'start_date' => '2025-08-05',
                    'end_date' => '2025-09-15',
                    'status' => 'closed',
                    'mitra_indices' => array_merge(range(0, 6), range(12, 19)),
                ],
                [
                    'survey_name' => 'Survei Industri Mikro dan Kecil (VIMK) Tahunan 2025',
                    'start_date' => '2025-10-10',
                    'end_date' => '2025-12-15',
                    'status' => 'open',
                    'mitra_indices' => array_merge(range(0, 4), range(15, 21)),
                ],
            ],
            2026 => [
                [
                    'survey_name' => 'Survei Angkatan Kerja Nasional (Sakernas) Februari 2026',
                    'start_date' => '2026-02-01',
                    'end_date' => '2026-02-28',
                    'status' => 'closed',
                    'mitra_indices' => range(1, 14),
                ],
                [
                    'survey_name' => 'Survei Sosial Ekonomi Nasional (Susenas) Maret 2026',
                    'start_date' => '2026-02-16',
                    'end_date' => '2026-03-31',
                    'status' => 'closed',
                    'mitra_indices' => array_merge(range(0, 8), range(12, 18)),
                ],
                [
                    'survey_name' => 'Survei Ekonomi Rumah Tangga Triwulan I (Seruti) 2026',
                    'start_date' => '2026-03-16',
                    'end_date' => '2026-04-18',
                    'status' => 'closed',
                    'mitra_indices' => array_merge(range(0, 6), range(9, 14)),
                ],
                [
                    'survey_name' => 'Sensus Ekonomi (SE2026) Listing Lapangan Mei–Juni 2026',
                    'start_date' => '2026-05-01',
                    'end_date' => '2026-06-30',
                    'status' => 'closed',
                    'mitra_indices' => array_merge(range(0, 7), range(13, 20)),
                ],
                [
                    'survey_name' => 'Survei Ubinan Tanaman Pangan Subround II 2026',
                    'start_date' => '2026-07-12',
                    'end_date' => '2026-08-24',
                    'status' => 'closed',
                    'mitra_indices' => array_merge(range(0, 6), range(8, 10), range(17, 20)),
                ],
                [
                    'survey_name' => 'Survei Angkatan Kerja Nasional (Sakernas) Agustus 2026',
                    'start_date' => '2026-08-03',
                    'end_date' => '2026-09-14',
                    'status' => 'closed',
                    'mitra_indices' => array_merge(range(0, 6), range(11, 18)),
                ],
                [
                    'survey_name' => 'Survei Sosial Ekonomi Nasional (Susenas) 2026',
                    'start_date' => '2026-11-01',
                    'end_date' => '2026-11-30',
                    'status' => 'open',
                    'mitra_indices' => array_merge(range(0, 6), range(14, 21)),
                ],
            ],
        ];

        $sawService = app(SawCalculationService::class);
        $globalIdx = 0;

        foreach ($activitiesByYear as $year => $activities) {
            foreach ($activities as $spec) {
                $scoreSeedIdx = $globalIdx++;

                DB::transaction(function () use ($year, $spec, $scoreSeedIdx, $mitras, $criteria) {
                    $period = EvaluationPeriod::updateOrCreate(
                        [
                            'year' => $year,
                            'survey_name' => $spec['survey_name'],
                        ],
                        [
                            'start_date' => $spec['start_date'],
                            'end_date' => $spec['end_date'],
                            'status' => $spec['status'],
                            'restrict_mitras' => true,
                        ]
                    );

                    // Bersihkan evaluasi lama di periode ini agar idempoten saat seeder dijalankan ulang
                    Evaluation::where('evaluation_period_id', $period->id)->delete();

                    $syncPayload = [];

                    foreach ($spec['mitra_indices'] as $mitraIndex) {
                        $mitra = $mitras->get($mitraIndex);
                        if (! $mitra) {
                            continue;
                        }

                        [$scoresByCriterion, $note] = $this->generateScoresAndNote(
                            $criteria,
                            $scoreSeedIdx,
                            $mitraIndex
                        );

                        $syncPayload[$mitra->id] = [
                            'is_assigned' => true,
                            'notes' => $note,
                        ];

                        foreach ($scoresByCriterion as $criterionId => $score) {
                            Evaluation::create([
                                'evaluation_period_id' => $period->id,
                                'mitra_id' => $mitra->id,
                                'criterion_id' => $criterionId,
                                'score' => $score,
                            ]);
                        }
                    }

                    $period->assignedMitras()->sync($syncPayload);
                });

                $period = EvaluationPeriod::where('year', $year)
                    ->where('name', $spec['name'])
                    ->firstOrFail();

                $sawService->calculateForPeriod($period);
            }
        }
    }

    /**
     * Menghasilkan pola nilai realistis per mitra & kegiatan serta catatan narasi open-text.
     *
     * @return array{0: array<int, float>, 1: string}
     */
    private function generateScoresAndNote($criteria, int $actIdx, int $mitraIndex): array
    {
        $topNotes = [
            'Penguasaan aplikasi CAPI (FASIH) sangat baik, dokumen bersih tanpa revisi.',
            'Sangat responsif terhadap instruksi PML dan target wilayah selesai lebih awal.',
            'Koordinasi dengan responden baik, konsistensi blok pendapatan dan konsumsi rapi.',
            'Ketepatan jadwal lapangan konsisten, minim anomali pada validasi sistem.',
        ];

        $midNotes = [
            'Pencacahan tepat waktu, namun perlu ketelitian tambahan pada rincian catatan kaki.',
            'Cukup baik di lapangan; ada sedikit koreksi isian dokumen saat pemeriksaan PML.',
            'Penguasaan kuesioner baik, perlu menjaga konsistensi jadwal submit harian.',
            'Data responden lengkap; beberapa entri memerlukan konfirmasi ulang via telepon.',
        ];

        $lowNotes = [
            'Perlu pendampingan intensif pada pemahaman konsep definisi operasional dan batas waktu.',
            'Terdapat beberapa temuan error saat editing-coding sehingga dokumen dikembalikan.',
            'Penyerahan dokumen mendekati tenggat akhir, disarankan pengurangan beban pada survei berikutnya.',
        ];

        // Simulasikan beberapa mitra memiliki catatan / nilai di bawah syarat pada kegiatan tertentu
        $isBelowThresholdCase = in_array($mitraIndex, [12, 19, 21], true)
            || ($mitraIndex >= 13 && (($mitraIndex + $actIdx) % 6 === 5));

        $variation = (($actIdx * 3 + $mitraIndex * 2) % 7) - 3; // -3 .. +3
        $baseBenefit = match (true) {
            $mitraIndex <= 2 => 92,
            $mitraIndex <= 6 => 86,
            $mitraIndex <= 11 => 80,
            $mitraIndex <= 17 => 76,
            default => 72,
        };

        $scores = [];
        foreach ($criteria as $cIdx => $criterion) {
            $minScore = (float) ($criterion->min_score ?? 0);

            if ($criterion->attribute === 'cost') {
                if ($isBelowThresholdCase && $cIdx === ($criteria->count() - 1)) {
                    $score = max($minScore + 2, 10) + ($actIdx % 3);
                } else {
                    $baseCost = match (true) {
                        $mitraIndex <= 2 => 2,
                        $mitraIndex <= 6 => 3,
                        $mitraIndex <= 14 => 5,
                        default => 6,
                    };
                    $score = max(1, min((int) max($minScore, 8), $baseCost + (($actIdx + $mitraIndex) % 3)));
                }
            } else {
                $stepAdjust = match ($cIdx) {
                    0 => 2,
                    1 => 0,
                    2 => 1,
                    default => -1,
                };

                if ($isBelowThresholdCase && $cIdx === ($actIdx % max(1, $criteria->count() - 1))) {
                    $score = max(45, ($minScore > 0 ? $minScore - 6 : 58) - ($actIdx % 4));
                } else {
                    $floor = $minScore > 0 ? $minScore + 2 : 65;
                    $score = max($floor, min(98, $baseBenefit + $variation + $stepAdjust));
                }
            }

            $scores[$criterion->id] = round((float) $score, 2);
        }

        if ($isBelowThresholdCase) {
            $note = $lowNotes[($actIdx + $mitraIndex) % count($lowNotes)];
        } elseif ($mitraIndex <= 4) {
            $note = $topNotes[($actIdx + $mitraIndex) % count($topNotes)];
        } else {
            $note = $midNotes[($actIdx + $mitraIndex) % count($midNotes)];
        }

        return [$scores, $note];
    }

    /**
     * Memastikan Master Data memiliki minimal 25 mitra aktif jika seeder dijalankan standalone.
     */
    private function ensureMinimumMasterMitras(): void
    {
        if (Mitra::where('is_active', true)->count() >= 25) {
            return;
        }

        $defaults = [
            ['3201015502900001', 'Ahmad Fauzi Ridwan', '081234567801', 'Kecamatan Brebes', 'Jl. Jenderal Sudirman No. 12'],
            ['3201015603920002', 'Dewi Sartika Putri', '081234567802', 'Kecamatan Brebes', 'Perum Griya Praja Blok B/4'],
            ['3201026004940003', 'Budi Prasetyo Utomo', '081234567803', 'Kecamatan Wanasari', 'Desa Klampok RT 01/02'],
            ['3201026105950004', 'Rina Anggraeni', '081234567804', 'Kecamatan Wanasari', 'Desa Pesantunan RT 02/03'],
            ['3201036506930005', 'Muhammad Rizky Ramadhan', '081234567805', 'Kecamatan Bulakamba', 'Desa Kluwut RT 03/01'],
            ['3201036607910006', 'Siti Nurhaliza', '081234567806', 'Kecamatan Bulakamba', 'Desa Cimohong RT 02/04'],
            ['3201047008960007', 'Eko Wahyudi', '081234567807', 'Kecamatan Tanjung', 'Jl. Raya Tanjung Km 3'],
            ['3201047109940008', 'Nurul Hidayati', '081234567808', 'Kecamatan Tanjung', 'Desa Pejagan RT 01/02'],
            ['3201057510920009', 'Hendra Kusuma', '081234567809', 'Kecamatan Losari', 'Jl. Diponegoro Losari Lor'],
            ['3201057611950010', 'Fitri Handayani', '081234567810', 'Kecamatan Losari', 'Desa Pengabean RT 02/04'],
            ['3201068012930011', 'Agus Supriatna', '081234567811', 'Kecamatan Kersana', 'Desa Limbangan RT 01/03'],
            ['3201068101970012', 'Mega Lestari', '081234567812', 'Kecamatan Kersana', 'Desa Cigedog RT 04/01'],
            ['3201078502940013', 'Aris Munandar', '081234567813', 'Kecamatan Ketanggungan', 'Desa Dukuhturi RT 04/06'],
            ['3201078603950014', 'Tri Wahyuni', '081234567814', 'Kecamatan Ketanggungan', 'Desa Karangmalang RT 02/02'],
            ['3201089004910015', 'Fajar Sidik', '081234567815', 'Kecamatan Banjarharjo', 'Jl. Raya Banjarharjo No. 18'],
            ['3201089105930016', 'Anisa Rahmawati', '081234567816', 'Kecamatan Banjarharjo', 'Desa Cikakak RT 02/01'],
            ['3201099506920017', 'Doni Setiawan', '081234567817', 'Kecamatan Larangan', 'Desa Sitanggal RT 03/05'],
            ['3201099607960018', 'Sri Wahyuni', '081234567818', 'Kecamatan Larangan', 'Desa Pamulihan RT 01/02'],
            ['3201100108950019', 'Rian Hidayat', '081234567819', 'Kecamatan Jatibarang', 'Desa Jatibarang Lor RT 02/03'],
            ['3201100209930020', 'Lilis Karlina', '081234567820', 'Kecamatan Jatibarang', 'Desa Janegara RT 04/02'],
            ['3201110510940021', 'Asep Saepullah', '081234567821', 'Kecamatan Bumiayu', 'Jl. P. Diponegoro Bumiayu'],
            ['3201110611950022', 'Indah Permatasari', '081234567822', 'Kecamatan Bumiayu', 'Desa Kalierang RT 03/02'],
            ['3201121012920023', 'Yusuf Maulana', '081234567823', 'Kecamatan Paguyangan', 'Desa Pagojengan RT 02/05'],
            ['3201121101960024', 'Putri Ayu Wandira', '081234567824', 'Kecamatan Paguyangan', 'Desa Winduaji RT 01/03'],
            ['3201131502930025', 'Rahmat Hidayatullah', '081234567825', 'Kecamatan Tonjong', 'Desa Linggapura RT 03/04'],
        ];

        foreach ($defaults as $m) {
            Mitra::updateOrCreate(
                ['nik' => $m[0]],
                [
                    'name' => $m[1],
                    'phone' => $m[2],
                    'district' => $m[3],
                    'address' => $m[4],
                    'is_active' => true,
                ]
            );
        }
    }
}
