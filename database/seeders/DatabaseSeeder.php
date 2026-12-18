<?php

namespace Database\Seeders;

use App\Models\Criterion;
use App\Models\Evaluation;
use App\Models\EvaluationPeriod;
use App\Models\Mitra;
use App\Models\User;
use App\Services\RocWeightService;
use App\Services\SawCalculationService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Akun Pengguna BPS
        User::updateOrCreate(
            ['email' => 'admin@bps.go.id'],
            [
                'name' => 'Administrator SPK',
                'password' => Hash::make('password'),
                'role' => 'admin',
            ]
        );

        User::updateOrCreate(
            ['email' => 'viewer@bps.go.id'],
            [
                'name' => 'Dr. H. Bambang Widjanarko, M.Si. (Viewer)',
                'password' => Hash::make('password'),
                'role' => 'viewer',
            ]
        );

        User::updateOrCreate(
            ['email' => 'ketuatim@bps.go.id'],
            [
                'name' => 'Ir. Ratna Dewi Puspita (Ketua Tim)',
                'password' => Hash::make('password'),
                'role' => 'ketua_tim',
            ]
        );

        User::updateOrCreate(
            ['email' => 'pegawai@bps.go.id'],
            [
                'name' => 'Andi Setiawan, S.ST (Pegawai PML)',
                'password' => Hash::make('password'),
                'role' => 'pegawai',
            ]
        );

        // 2. Kriteria Penilaian BPS Dinamis dengan Urutan Prioritas ROC
        $c1 = Criterion::create([
            'name' => 'Kualitas & Kelengkapan Isian Data',
            'priority_rank' => 1,
            'attribute' => 'benefit',
            'min_score' => 65.00,
            'is_active' => true,
            'description' => 'Tingkat akurasi data kuesioner survei, konsistensi jawaban responden, serta kelengkapan seluruh rincian pertanyaan.',
        ]);

        $c2 = Criterion::create([
            'name' => 'Kapabilitas & Pemahaman Konsep Statistik',
            'priority_rank' => 2,
            'attribute' => 'benefit',
            'min_score' => 60.00,
            'is_active' => true,
            'description' => 'Kemampuan memahami SOP wawancara BPS, penguasaan definisi operasional kuesioner, dan pengoperasian aplikasi CAPI (FASIH).',
        ]);

        $c3 = Criterion::create([
            'name' => 'Kedisiplinan & Sikap Kerja (Attitude)',
            'priority_rank' => 3,
            'attribute' => 'benefit',
            'min_score' => 70.00,
            'is_active' => true,
            'description' => 'Ketepatan waktu penyerahan dokumen, kepatuhan jadwal lapangan, koordinasi dengan Pengawas (PML), serta etika kepada responden.',
        ]);

        $c4 = Criterion::create([
            'name' => 'Tingkat Kesalahan / Error Isian Dokumen',
            'priority_rank' => 4,
            'attribute' => 'cost',
            'min_score' => 8.00,
            'is_active' => true,
            'description' => 'Jumlah temuan eror/anomali data saat proses editing-coding dan validasi sistem (nilai kecil menunjukkan kualitas tinggi).',
        ]);

        // Panduan Sub-Kriteria
        $c1->subCriteria()->createMany([
            ['label' => 'Sangat Akurat & Lengkap 100%', 'value' => 95],
            ['label' => 'Akurat dengan Perbaikan Minor', 'value' => 85],
            ['label' => 'Cukup Akurat (Beberapa Rincian Kosong)', 'value' => 70],
            ['label' => 'Banyak Isian Tidak Konsisten', 'value' => 50],
        ]);

        $c2->subCriteria()->createMany([
            ['label' => 'Sangat Menguasai Konsep & Aplikasi CAPI', 'value' => 95],
            ['label' => 'Memahami Sebagian Besar Konsep', 'value' => 85],
            ['label' => 'Perlu Pendampingan Berkala', 'value' => 70],
        ]);

        $c3->subCriteria()->createMany([
            ['label' => 'Sangat Disiplin & Selalu Tepat Waktu', 'value' => 95],
            ['label' => 'Disiplin dan Tanggap', 'value' => 85],
            ['label' => 'Kadang Terlambat Mengirim Data', 'value' => 65],
        ]);

        $c4->subCriteria()->createMany([
            ['label' => 'Nihil Error / Sangat Sedikit (1-2 Error)', 'value' => 2],
            ['label' => 'Sedang (3-5 Error)', 'value' => 5],
            ['label' => 'Banyak Error (> 6 Error)', 'value' => 12],
        ]);

        // Hitung ulang bobot otomatis dengan metode ROC
        app(RocWeightService::class)->recalculateActiveWeights();

        // 3. Periode Penilaian Aktif
        $period = EvaluationPeriod::create([
            'survey_name' => 'Survei Sosial Ekonomi Nasional (Susenas) 2026',
            'start_date' => now()->startOfMonth(),
            'end_date' => now()->endOfMonth(),
            'status' => 'open',
        ]);

        // 4. Data 25 Mitra Statistik Realistis (Kabupaten Brebes)
        $mitraNames = [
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

        $mitraModels = [];
        foreach ($mitraNames as $idx => $m) {
            $slug = strtolower(preg_replace('/[^a-z0-9]+/i', '.', $m[1]));
            $mitraModels[] = Mitra::create([
                'nik' => $m[0],
                'id_sobat' => sprintf('SOBAT-3201-%04d', $idx + 1),
                'email' => trim($slug, '.').'@sobat.bps.go.id',
                'name' => $m[1],
                'phone' => $m[2],
                'district' => $m[3],
                'address' => $m[4],
                'is_active' => true,
            ]);
        }

        // 5. Data Nilai Evaluasi (Scores)
        // Pola realistis agar variatif dan ada ranking jelas
        $sampleScores = [
            [95, 92, 95, 2], // Juara 1 kandidat (Kualitas tinggi, attitude tinggi, error minim 2)
            [92, 90, 93, 3], // Juara 2
            [90, 88, 92, 3], // Juara 3
            [88, 85, 90, 4],
            [86, 84, 88, 4],
            [85, 82, 85, 5],
            [83, 80, 85, 5],
            [82, 82, 80, 6],
            [80, 78, 82, 6],
            [78, 80, 80, 7],
            [77, 75, 78, 7],
            [75, 75, 75, 8],
            [74, 76, 75, 8],
            [73, 72, 74, 9],
            [72, 70, 72, 9],
            [70, 72, 70, 10],
            [68, 70, 70, 10],
            [67, 68, 68, 11],
            [65, 67, 65, 12],
            [64, 65, 65, 12],
            [62, 64, 62, 13],
            [60, 62, 60, 14],
            [58, 60, 60, 15],
            [55, 58, 58, 16],
            [52, 55, 55, 18],
        ];

        $criteriaList = [$c1, $c2, $c3, $c4];

        foreach ($mitraModels as $idx => $mitra) {
            $scorePattern = $sampleScores[$idx % count($sampleScores)];
            foreach ($criteriaList as $cIdx => $criterion) {
                Evaluation::create([
                    'evaluation_period_id' => $period->id,
                    'mitra_id' => $mitra->id,
                    'criterion_id' => $criterion->id,
                    'score' => $scorePattern[$cIdx],
                ]);
            }
        }

        // 6. Jalankan Engine Perhitungan SAW Otomatis
        app(SawCalculationService::class)->calculateForPeriod($period);

        // 7. Seed Data Dummy Periode & Kegiatan Tahun 2025
        $this->call(BpsDummy2025Seeder::class);
    }
}
