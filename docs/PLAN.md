# SI-PENAMI (Sistem Informasi Penilaian Kinerja Mitra Statistik BPS - Metode SAW & ROC) Implementation Plan

> **For AI / Agentic Workers:** Dokumen ini adalah blueprint dan rencana implementasi lengkap (end-to-end) untuk membangun aplikasi **SI-PENAMI** menggunakan Laravel 13, PHP 8.3, MySQL, Tailwind CSS v4, dan Pest. Ikuti setiap Task secara berurutan dari Task 1 hingga Task 9. Gunakan checkbox (`- [ ]`) untuk melacak progres.

**Goal:** Membangun aplikasi web Sistem Penunjang Keputusan (SPK) yang ramah pengguna (*user-friendly*) menggunakan kombinasi pembobotan otomatis **ROC (*Rank Order Centroid*)** dan perangkingan **SAW (*Simple Additive Weighting*)** untuk menilai kinerja Mitra Statistik BPS secara objektif, akurat (3 desimal), dan cepat (< 3 detik untuk 1.000 mitra).

**Architecture:** Aplikasi monolitik berbasis **Laravel 13** (MVC + Service Layer). Pembobotan kriteria dihitung otomatis oleh sistem menggunakan metode **ROC** berdasarkan urutan prioritas (`1, 2, 3, 4...`) sehingga Admin tidak perlu menghitung persentase manual dan total bobot selalu dijamin 100% (`1.0000`). Logika matematis SAW diisolasi di dalam `App\Services\SawCalculationService` dengan operasi koleksi di memori dan *bulk database upsert* agar mampu memproses 1.000+ alternatif di bawah 3 detik.

**Tech Stack:**
- **Backend:** PHP 8.3+, Laravel 13 (`laravel/framework: ^13.17`)
- **Database:** MySQL (`si_penami`)
- **Frontend:** Blade Templates, Tailwind CSS v4 (`@tailwindcss/vite`), Vanilla JS (interaktif untuk preview bobot otomatis)
- **Testing:** Pest v4 (`pestphp/pest: ^4.7`)

## Global Constraints & Aturan UI/UX Ramah Pengguna

1. **UI/UX Manajemen Kriteria Bebas Bingung (Human-Friendly):**
   - **Tanpa Input Kode Kriteria:** Admin **tidak perlu** mengisi kode seperti `C1`, `C2`, dst. Admin cukup mengetik **Nama Kriteria** (contoh: *Kualitas Data*, *Tingkat Kesalahan*).
   - **Input Bobot dengan Angka Prioritas (Metode ROC Otomatis):** Admin tidak perlu pusing menghitung desimal atau persentase agar pas 100%. Admin cukup menentukan **Urutan Prioritas Kepentingan (`1, 2, 3, 4...`)** di mana `1 = Paling Penting`, `2 = Penting Kedua`, dst. Sistem secara otomatis menghitung bobot desimal & persentase menggunakan rumus **ROC (*Rank Order Centroid*)**:
     $$W_k = \frac{1}{K} \sum_{i=k}^{K} \frac{1}{i}$$
     Setiap kali kriteria ditambah, diubah prioritasnya, atau dinonaktifkan, sistem otomatis menghitung ulang bobot seluruh kriteria aktif sehingga **totalnya selalu dijamin 100% (`1.0000`)**.
   - **Penjelasan Sifat/Atribut Kriteria dengan Bahasa Awam:** Di formulir UI, jangan gunakan istilah teknis *"Benefit"* dan *"Cost"* sebagai judul utama. Gunakan **Pilihan Kartu Visual (*Radio Card*)** dengan kalimat yang langsung dimengerti:
     - **Pilihan A (Nilai Tinggi = Bagus):** *"Semakin **TINGGI / BESAR** nilainya, semakin **BAIK**"* — Contoh: Kualitas Data, Kerajinan, Ketepatan Waktu *(disimpan di database sebagai `benefit`)*.
     - **Pilihan B (Nilai Rendah = Bagus):** *"Semakin **RENDAH / KECIL** nilainya, semakin **BAIK**"* — Contoh: Jumlah Kesalahan/Error Data, Jumlah Keterlambatan *(disimpan di database sebagai `cost`)*.
2. **Pencegahan Division by Zero:** Seluruh nilai penilaian (`score`) pada tabel `evaluations` wajib bernilai positif ($> 0$, misal skala `1` s/d `100`). Tidak boleh ada nilai `0` agar rumus normalisasi kriteria rendah-baik (*Cost*: $\frac{\min(X_j)}{X_{ij}}$) tidak menghasilkan *error division by zero*.
3. **Akurasi 3 Desimal:** Nilai normalisasi ($R_{ij}$) dan nilai preferensi akhir ($V_i$) dibulatkan dan ditampilkan hingga **3 angka di belakang koma** (`round($val, 3)` / format `0,875`).
4. **Aturan Tie-Breaker (Nilai Seri):** Jika terdapat dua atau lebih mitra dengan nilai akhir $V_i$ yang sama persis, urutan peringkat ditentukan berdasarkan nilai tertinggi pada kriteria dengan prioritas tertinggi (`priority_rank = 1`, dst.).
5. **Performa Tinggi:** Perhitungan 1.000 mitra tidak boleh melakukan query N+1 di dalam perulangan; wajib menggunakan *in-memory calculation* dan *chunked bulk insert* dalam satu transaksi database.
6. **Soft Delete & Integritas Riwayat:** Tabel `mitras` dan `criteria` menggunakan `SoftDeletes` agar penonaktifan data tidak merusak riwayat penilaian pada periode sebelumnya.

---

## Struktur Database (Skema Tabel & Relasi)

```
users
 ├── id (PK)
 ├── name, email, password
 └── role ('admin' | 'kepala_bps')

criteria (Master Kriteria Dinamis - Tanpa Kode Manual)
 ├── id (PK)
 ├── name (VARCHAR 100: 'Kualitas Data', 'Tingkat Kesalahan Data', ...)
 ├── priority_rank (UNSIGNED INT: 1, 2, 3, 4... urutan kepentingan untuk rumus ROC)
 ├── attribute (ENUM: 'benefit', 'cost' -> di UI ditampilkan dengan bahasa awam)
 ├── weight (DECIMAL(6,4): dihitung otomatis oleh sistem via ROC, total selalu 1.0000)
 ├── is_active (BOOLEAN, default true)
 ├── description (TEXT, nullable: keterangan panduan cara menilai)
 └── deleted_at (SoftDeletes)

sub_criteria (Panduan Skala / Pilihan Nilai Kriteria)
 ├── id (PK)
 ├── criterion_id (FK -> criteria.id)
 ├── label (VARCHAR 100: 'Sangat Baik (90-100)', 'Tidak Ada Error (Skor 5)', ...)
 ├── value (DECIMAL(8,2): nilai angka > 0)
 └── timestamps

mitras (Alternatif / Mitra Statistik BPS)
 ├── id (PK)
 ├── nik (CHAR 16, unique)
 ├── name (VARCHAR 150)
 ├── phone (VARCHAR 20, nullable)
 ├── district (VARCHAR 100, Wilayah Tugas/Kecamatan)
 ├── address (TEXT, nullable)
 ├── is_active (BOOLEAN, default true)
 └── deleted_at (SoftDeletes)

evaluation_periods (Periode Penilaian / Kegiatan Survei)
 ├── id (PK)
 ├── name (VARCHAR 150: 'Evaluasi Mitra November 2026')
 ├── survey_name (VARCHAR 150, nullable: 'Susenas 2026')
 ├── start_date (DATE)
 ├── end_date (DATE)
 ├── status (ENUM: 'draft', 'open', 'closed')
 ├── criteria_snapshot (JSON, nullable: menyimpan nama, prioritas, arah sifat, & bobot saat dikalkulasi)
 └── timestamps

evaluations (Matriks Keputusan X - Nilai Mentah)
 ├── id (PK)
 ├── evaluation_period_id (FK -> evaluation_periods.id)
 ├── mitra_id (FK -> mitras.id)
 ├── criterion_id (FK -> criteria.id)
 ├── score (DECIMAL(8,2), wajib > 0)
 └── UNIQUE(evaluation_period_id, mitra_id, criterion_id)

saw_results (Hasil Normalisasi R, Preferensi V, & Ranking)
 ├── id (PK)
 ├── evaluation_period_id (FK -> evaluation_periods.id)
 ├── mitra_id (FK -> mitras.id)
 ├── normalized_scores (JSON: keyed by criterion_id, contoh {"1": 0.900, "2": 0.850})
 ├── weighted_scores (JSON: keyed by criterion_id, contoh {"1": 0.468, "2": 0.229})
 ├── final_score (DECIMAL(8,3): Nilai V akurat 3 desimal, misal 0.875)
 ├── rank (UNSIGNED INT: 1, 2, 3, ...)
 ├── recommendation (VARCHAR 50: 'Sangat Direkomendasikan' | 'Direkomendasikan' | 'Perlu Evaluasi')
 ├── calculated_at (TIMESTAMP)
 └── UNIQUE(evaluation_period_id, mitra_id)
```

---

## Peta File yang Akan Dibuat / Dimodifikasi

- **Migrations:**
  - `database/migrations/0001_01_01_000000_create_users_table.php` (Modify: tambah kolom `role`)
  - `database/migrations/2026_11_07_000001_create_criteria_table.php`
  - `database/migrations/2026_11_07_000002_create_sub_criteria_table.php`
  - `database/migrations/2026_11_07_000003_create_mitras_table.php`
  - `database/migrations/2026_11_07_000004_create_evaluation_periods_table.php`
  - `database/migrations/2026_11_07_000005_create_evaluations_table.php`
  - `database/migrations/2026_11_07_000006_create_saw_results_table.php`
- **Models:**
  - `app/Models/User.php`
  - `app/Models/Criterion.php` (Dilengkapi helper accessor `direction_label` & `weight_percentage`)
  - `app/Models/SubCriterion.php`
  - `app/Models/Mitra.php`
  - `app/Models/EvaluationPeriod.php`
  - `app/Models/Evaluation.php`
  - `app/Models/SawResult.php`
- **Services:**
  - `app/Services/RocWeightService.php` (Menghitung ulang bobot kriteria aktif secara otomatis menggunakan metode ROC dari urutan prioritas 1, 2, 3...)
  - `app/Services/SawCalculationService.php` (Engine Matriks $X \to R \to V$ + Tie-Breaker + Bulk Upsert)
- **Controllers:**
  - `app/Http/Controllers/AuthController.php`
  - `app/Http/Controllers/DashboardController.php`
  - `app/Http/Controllers/CriterionController.php`
  - `app/Http/Controllers/MitraController.php`
  - `app/Http/Controllers/EvaluationPeriodController.php`
  - `app/Http/Controllers/EvaluationController.php`
  - `app/Http/Controllers/SawCalculationController.php`
  - `app/Http/Controllers/ReportController.php`
- **Middleware:**
  - `app/Http/Middleware/EnsureUserRole.php`
- **Views (Blade + Tailwind CSS v4):**
  - `resources/views/layouts/app.blade.php`
  - `resources/views/auth/login.blade.php`
  - `resources/views/dashboard/index.blade.php`
  - `resources/views/criteria/index.blade.php`, `form.blade.php` (UI/UX Kartu Visual & Kalkulator Preview ROC Otomatis)
  - `resources/views/mitras/index.blade.php`, `form.blade.php`
  - `resources/views/periods/index.blade.php`
  - `resources/views/evaluations/index.blade.php`
  - `resources/views/calculations/show.blade.php`
  - `resources/views/reports/index.blade.php`, `print.blade.php`
- **Tests:**
  - `tests/Feature/CriterionRocManagementTest.php`
  - `tests/Feature/MitraManagementTest.php`
  - `tests/Feature/SawCalculationServiceTest.php`
  - `tests/Feature/PerformanceSawTest.php`

---

### Task 1: Pembuatan Skema Database (Migrations) & Models

**Files:**
- Modify: `database/migrations/0001_01_01_000000_create_users_table.php`
- Create: `database/migrations/2026_11_07_000001_create_criteria_table.php`
- Create: `database/migrations/2026_11_07_000002_create_sub_criteria_table.php`
- Create: `database/migrations/2026_11_07_000003_create_mitras_table.php`
- Create: `database/migrations/2026_11_07_000004_create_evaluation_periods_table.php`
- Create: `database/migrations/2026_11_07_000005_create_evaluations_table.php`
- Create: `database/migrations/2026_11_07_000006_create_saw_results_table.php`
- Create: `app/Models/Criterion.php`, `app/Models/SubCriterion.php`, `app/Models/Mitra.php`, `app/Models/EvaluationPeriod.php`, `app/Models/Evaluation.php`, `app/Models/SawResult.php`

- [x] **Step 1: Tambahkan kolom `role` pada migration `users`**
  Di `0001_01_01_000000_create_users_table.php`, tambahkan:
  ```php
  $table->enum('role', ['admin', 'kepala_bps'])->default('admin');
  ```

- [x] **Step 2: Buat migration `criteria` (Tanpa kolom kode manual, menggunakan `priority_rank`) dan `sub_criteria`**
  ```php
  // 2026_11_07_000001_create_criteria_table.php
  Schema::create('criteria', function (Blueprint $table) {
      $table->id();
      $table->string('name', 100);
      $table->unsignedInteger('priority_rank')->default(1)->index(); // 1 = Paling Penting, 2, 3, 4...
      $table->enum('attribute', ['benefit', 'cost'])->default('benefit');
      $table->decimal('weight', 6, 4)->default(0); // Dihitung otomatis via ROC (contoh: 0.5208 = 52.08%)
      $table->boolean('is_active')->default(true)->index();
      $table->text('description')->nullable();
      $table->timestamps();
      $table->softDeletes();
  });

  // 2026_11_07_000002_create_sub_criteria_table.php
  Schema::create('sub_criteria', function (Blueprint $table) {
      $table->id();
      $table->foreignId('criterion_id')->constrained('criteria')->cascadeOnDelete();
      $table->string('label', 100);
      $table->decimal('value', 8, 2); // Wajib > 0
      $table->timestamps();
  });
  ```

- [x] **Step 3: Buat migration `mitras` (Alternatif dengan SoftDeletes)**
  ```php
  // 2026_11_07_000003_create_mitras_table.php
  Schema::create('mitras', function (Blueprint $table) {
      $table->id();
      $table->string('nik', 16)->unique();
      $table->string('name', 150);
      $table->string('phone', 20)->nullable();
      $table->string('district', 100)->index();
      $table->text('address')->nullable();
      $table->boolean('is_active')->default(true)->index();
      $table->timestamps();
      $table->softDeletes();
  });
  ```

- [x] **Step 4: Buat migration `evaluation_periods`, `evaluations`, dan `saw_results`**
  ```php
  // 2026_11_07_000004_create_evaluation_periods_table.php
  Schema::create('evaluation_periods', function (Blueprint $table) {
      $table->id();
      $table->string('name', 150);
      $table->string('survey_name', 150)->nullable();
      $table->date('start_date');
      $table->date('end_date');
      $table->enum('status', ['draft', 'open', 'closed'])->default('open');
      $table->json('criteria_snapshot')->nullable();
      $table->timestamps();
  });

  // 2026_11_07_000005_create_evaluations_table.php
  Schema::create('evaluations', function (Blueprint $table) {
      $table->id();
      $table->foreignId('evaluation_period_id')->constrained('evaluation_periods')->cascadeOnDelete();
      $table->foreignId('mitra_id')->constrained('mitras')->cascadeOnDelete();
      $table->foreignId('criterion_id')->constrained('criteria')->cascadeOnDelete();
      $table->decimal('score', 8, 2);
      $table->timestamps();

      $table->unique(['evaluation_period_id', 'mitra_id', 'criterion_id'], 'eval_period_mitra_crit_unique');
  });

  // 2026_11_07_000006_create_saw_results_table.php
  Schema::create('saw_results', function (Blueprint $table) {
      $table->id();
      $table->foreignId('evaluation_period_id')->constrained('evaluation_periods')->cascadeOnDelete();
      $table->foreignId('mitra_id')->constrained('mitras')->cascadeOnDelete();
      $table->json('normalized_scores');
      $table->json('weighted_scores');
      $table->decimal('final_score', 8, 3);
      $table->unsignedInteger('rank')->index();
      $table->string('recommendation', 50);
      $table->timestamp('calculated_at');
      $table->timestamps();

      $table->unique(['evaluation_period_id', 'mitra_id'], 'saw_period_mitra_unique');
      $table->index(['evaluation_period_id', 'rank']);
  });
  ```

- [x] **Step 5: Buat Eloquent Models beserta Helper Accessor Bahasa Awam pada `Criterion`**
  Di `app/Models/Criterion.php`, sediakan accessor agar seluruh tampilan UI konsisten menggunakan keterangan yang mudah dipahami:
  ```php
  public function getAttributeLabelAttribute(): string
  {
      return $this->attribute === 'benefit'
          ? 'Semakin Tinggi Semakin Baik'
          : 'Semakin Rendah Semakin Baik';
  }

  public function getAttributeHintAttribute(): string
  {
      return $this->attribute === 'benefit'
          ? 'Nilai besar menambah poin (Contoh: Kualitas, Kerajinan)'
          : 'Nilai kecil/sedikit lebih bagus (Contoh: Jumlah Error, Keterlambatan)';
  }

  public function getWeightPercentageAttribute(): string
  {
      return number_format(((float) $this->weight) * 100, 1, ',', '.') . '%';
  }
  ```

- [x] **Step 6: Jalankan migrasi**
  Run: `php artisan migrate:fresh`

---

### Task 2: Autentikasi, Role Middleware, & Layout Responsif (Desktop + Mobile)

**Files:**
- Create: `app/Http/Controllers/AuthController.php`
- Create: `app/Http/Middleware/EnsureUserRole.php`
- Create: `resources/views/layouts/app.blade.php`
- Create: `resources/views/auth/login.blade.php`
- Modify: `routes/web.php`

- [x] **Step 1: Buat `AuthController` dan Middleware Role (`admin`, `kepala_bps`)**
- [x] **Step 2: Buat Layout Utama `resources/views/layouts/app.blade.php`**
  - Menggunakan warna identitas BPS (Biru Tua `#003366`, Biru `#0284c7`, Hijau `#16a34a`, Oranye `#ea580c`).
  - Sidebar di Desktop dan Drawer Menu di Mobile.

---

### Task 3: Engine Pembobotan Otomatis ROC (`RocWeightService`) & UI/UX Manajemen Kriteria yang Mudah Dipahami

**Files:**
- Create: `app/Services/RocWeightService.php`
- Create: `app/Http/Controllers/CriterionController.php`
- Create: `resources/views/criteria/index.blade.php`
- Create: `resources/views/criteria/form.blade.php`
- Test: `tests/Feature/CriterionRocManagementTest.php`

- [x] **Step 1: Buat `App\Services\RocWeightService` untuk menghitung bobot otomatis**
  Rumus *Rank Order Centroid* (ROC) untuk $K$ kriteria aktif yang diurutkan berdasarkan `priority_rank` ($k = 1, 2, \dots, K$):
  $$W_k = \frac{1}{K} \sum_{i=k}^{K} \frac{1}{i}$$
  Contoh untuk 4 kriteria aktif (Prioritas 1, 2, 3, 4):
  - Prioritas 1: $\frac{1 + 1/2 + 1/3 + 1/4}{4} = 0.5208$ (**52,1%**)
  - Prioritas 2: $\frac{1/2 + 1/3 + 1/4}{4} = 0.2708$ (**27,1%**)
  - Prioritas 3: $\frac{1/3 + 1/4}{4} = 0.1458$ (**14,6%**)
  - Prioritas 4: $\frac{1/4}{4} = 0.0625$ (**6,3%**)
  - Total = `1.0000` (**100%**)

  ```php
  namespace App\Services;

  use App\Models\Criterion;
  use Illuminate\Support\Facades\DB;

  class RocWeightService
  {
      /**
       * Merapikan urutan priority_rank (1..K) untuk semua kriteria aktif
       * dan menghitung ulang bobot (weight) secara otomatis menggunakan metode ROC
       * sehingga total bobot seluruh kriteria aktif tepat = 1.0000 (100%).
       */
      public function recalculateActiveWeights(): void
      {
          DB::transaction(function () {
              $activeCriteria = Criterion::query()
                  ->where('is_active', true)
                  ->orderBy('priority_rank')
                  ->orderBy('id')
                  ->get();

              $totalK = $activeCriteria->count();

              if ($totalK === 0) {
                  return;
              }

              $runningSum = 0.0;

              foreach ($activeCriteria->values() as $index => $criterion) {
                  $rank = $index + 1; // Normalisasi urutan menjadi 1, 2, 3, ... K

                  $harmonicSum = 0.0;
                  for ($i = $rank; $i <= $totalK; $i++) {
                      $harmonicSum += (1.0 / $i);
                  }

                  if ($rank < $totalK) {
                      $weight = round($harmonicSum / $totalK, 4);
                      $runningSum += $weight;
                  } else {
                      // Kriteria terakhir menyerap selisih pembulatan agar total tepat 1.0000
                      $weight = round(1.0 - $runningSum, 4);
                  }

                  $criterion->update([
                      'priority_rank' => $rank,
                      'weight' => $weight,
                  ]);
              }

              // Kriteria non-aktif diset weight = 0
              Criterion::query()
                  ->where('is_active', false)
                  ->update(['weight' => 0]);
          });
      }
  }
  ```

- [x] **Step 2: Buat UI/UX Halaman & Form Kriteria (`criteria/index.blade.php` & `criteria/form.blade.php`) yang Anti-Bingung**
  1. **Tanpa Input Kode:** Hanya meminta **Nama Kriteria** (contoh: *"Kualitas Hasil Survei"*).
  2. **Input Tingkat Prioritas (Angka 1, 2, 3, 4...):**
     - Tersedia pilihan angka `1, 2, 3, 4...` (atau tombol naik/turun prioritas $\uparrow \downarrow$ langsung di tabel kriteria!) dengan keterangan jelas:
       - `Prioritas 1` = **Paling Utama / Paling Penting**
       - `Prioritas 2` = **Penting Kedua**
       - `Prioritas 3` = **Penting Ketiga**, dst.
     - Dilengkapi **Kotak Preview Otomatis (Live ROC Preview)**: Begitu admin memilih angka prioritas, tampil informasi bahwa sistem otomatis menghitung persentase bobotnya hingga total seluruh kriteria pas **100%**.
  3. **Pilihan Sifat Penilaian dengan Bahasa Mudah Dipahami (Menggantikan tulisan Benefit/Cost):**
     - Dua kartu besar (*Radio Card*) yang bisa diklik:
       - 🟢 **Kartu 1: "Semakin TINGGI nilainya, semakin BAIK"**
         *Penjelasan:* Pilih ini jika angka penilaian yang besar menunjukkan prestasi bagus (Misal: *Kualitas Data, Kerajinan, Ketepatan Waktu*).
       - 🟠 **Kartu 2: "Semakin RENDAH nilainya, semakin BAIK"**
         *Penjelasan:* Pilih ini jika angka penilaian yang kecil/sedikit justru lebih bagus (Misal: *Jumlah Error/Kesalahan Data, Jumlah Hari Terlambat*).

- [x] **Step 3: Tulis Feature Test di `tests/Feature/CriterionRocManagementTest.php`**
  - Uji penambahan 4 kriteria hanya dengan nama, angka prioritas (`1, 2, 3, 4`), dan arah penilaian.
  - Pastikan bobot terhitung otomatis dengan rumus ROC dan jumlah total `weight` tepat `1.0000` (100%).
  - Uji ketika 1 kriteria dinonaktifkan, 3 kriteria tersisa otomatis dihitung ulang bobot ROC-nya (`0.6111`, `0.2778`, `0.1111`) sehingga total tetap `1.0000`.

---

### Task 4: Modul Manajemen Alternatif (Mitra Statistik) + Soft Delete & Import CSV

**Files:**
- Create: `app/Http/Controllers/MitraController.php`
- Create: `resources/views/mitras/index.blade.php`
- Create: `resources/views/mitras/form.blade.php`
- Test: `tests/Feature/MitraManagementTest.php`

- [x] **Step 1: Buat `MitraController`**
  - CRUD Biodata Mitra (`nik` 16 digit, `name`, `phone`, `district`/Wilayah Tugas, `address`).
  - Fitur *Soft Delete* (Nonaktifkan mitra tanpa menghapus histori penilaian).
  - Fitur Import & Download Template CSV untuk memudahkan input ratusan hingga 1.000 mitra.

- [x] **Step 2: Buat View & Feature Test Manajemen Mitra**

---

### Task 5: Engine Perhitungan SAW (`SawCalculationService`)

**Files:**
- Create: `app/Services/SawCalculationService.php`
- Test: `tests/Feature/SawCalculationServiceTest.php`
- Test: `tests/Feature/PerformanceSawTest.php`

- [x] **Step 1: Implementasi `SawCalculationService` terintegrasi dengan `RocWeightService`**
  - Sebelum menghitung, panggil `RocWeightService::recalculateActiveWeights()` untuk menjamin bobot seluruh kriteria aktif valid (`1.0000`).
  - Membentuk Matriks Keputusan ($X$).
  - Menghitung Normalisasi Matriks ($R$):
    - Jika `attribute === 'benefit'` (*Semakin Tinggi Semakin Baik*): $R_{ij} = \frac{X_{ij}}{\max(X_j)}$
    - Jika `attribute === 'cost'` (*Semakin Rendah Semakin Baik*): $R_{ij} = \frac{\min(X_j)}{X_{ij}}$
  - Menghitung Nilai Preferensi Akhir ($V_i = \sum R_{ij} \cdot W_j$) dengan akurasi **3 angka di belakang koma**.
  - Mengurutkan peringkat dari tertinggi ke terendah dengan *Tie-Breaker* berdasarkan `priority_rank` kriteria (Prioritas 1, lalu Prioritas 2, dst.).
  - Menyimpan dengan *Chunked Bulk Insert* agar 1.000 data mitra selesai dihitung **di bawah 3 detik**.

- [x] **Step 2: Buat Test Akurasi 3 Desimal & Benchmark Performa 1.000 Mitra (< 3 Detik)**

---

### Task 6: Modul Periode & Formulir Penilaian Dinamis

**Files:**
- Create: `app/Http/Controllers/EvaluationPeriodController.php`
- Create: `app/Http/Controllers/EvaluationController.php`
- Create: `resources/views/periods/index.blade.php`
- Create: `resources/views/evaluations/index.blade.php`

- [x] **Step 1: Buat `EvaluationPeriodController` & `EvaluationController`**
  - Kolom formulir penilaian otomatis menyesuaikan kriteria yang aktif, diurutkan berdasarkan `priority_rank` (`Prioritas 1`, `Prioritas 2`, dst.).
  - Pada header setiap kolom kriteria di tabel input nilai, tampilkan **Nama Kriteria**, **Persentase Bobot (misal 52,1%)**, serta petunjuk singkat (*"Semakin tinggi semakin baik"* atau *"Semakin rendah semakin baik"*), sehingga penilai tidak pernah salah memasukkan angka.
  - Mendukung simpan per baris, **Simpan Sekaligus (Bulk Save)**, dan **Import CSV**.

---

### Task 7: Halaman Transparansi Perhitungan SAW (Matriks X, R, dan V)

**Files:**
- Create: `app/Http/Controllers/SawCalculationController.php`
- Create: `resources/views/calculations/show.blade.php`

- [x] **Step 1: Buat Halaman Rincian Tahapan Matriks SAW & ROC**
  - Menampilkan **Tabel Ringkasan Bobot ROC** (Urutan Prioritas `1..K`, Nama Kriteria, Keterangan Sifat Penilaian, Rumus ROC, dan Hasil Persentase Bobot).
  - Menampilkan **Tahap 1: Matriks Keputusan ($X$)** beserta nilai Maksimum & Minimum tiap kriteria.
  - Menampilkan **Tahap 2: Matriks Normalisasi ($R$)** (3 angka di belakang koma).
  - Menampilkan **Tahap 3: Perhitungan Nilai Preferensi ($V$) & Peringkat Akhir**.

---

### Task 8: Modul Dashboard Utama & Laporan Cetak/PDF Kepala BPS

**Files:**
- Create: `app/Http/Controllers/DashboardController.php`
- Create: `app/Http/Controllers/ReportController.php`
- Create: `resources/views/dashboard/index.blade.php`
- Create: `resources/views/reports/index.blade.php`
- Create: `resources/views/reports/print.blade.php`

- [x] **Step 1: Buat Dashboard Utama**
  - Menampilkan ringkasan **Total Mitra**, **Total Kriteria Aktif**, dan **Podium Top 3 Mitra Terbaik Bulan Ini**.
- [x] **Step 2: Buat Halaman Laporan Ranking & Cetak PDF Resmi Kepala BPS**
  - Dilengkapi Kop Surat BPS, tabel hasil perangkingan dari nilai $V$ tertinggi ke terendah, kategori rekomendasi, dan ruang tanda tangan Kepala BPS.

---

### Task 9: Database Seeder Realistis BPS & Verifikasi Akhir

**Files:**
- Modify: `database/seeders/DatabaseSeeder.php`

- [x] **Step 1: Buat Seeder dengan 4 Kriteria Default yang Menggunakan Prioritas ROC**
  1. **Prioritas 1:** *Kualitas & Kelengkapan Data* (`benefit` / Semakin tinggi semakin baik $\rightarrow$ otomatis **52,08%**)
  2. **Prioritas 2:** *Kapabilitas & Pemahaman Konsep* (`benefit` / Semakin tinggi semakin baik $\rightarrow$ otomatis **27,08%**)
  3. **Prioritas 3:** *Kedisiplinan & Kerjasama (Attitude)* (`benefit` / Semakin tinggi semakin baik $\rightarrow$ otomatis **14,58%**)
  4. **Prioritas 4:** *Tingkat Kesalahan / Error Isian* (`cost` / Semakin rendah semakin baik $\rightarrow$ otomatis **6,25%**)
- [x] **Step 2: Jalankan Test Suite & Pint Formatter**
  - Run: `php artisan migrate:fresh --seed`
  - Run: `php artisan test --compact`
  - Run: `vendor/bin/pint --format agent`
