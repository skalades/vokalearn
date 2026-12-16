<?php

namespace Database\Seeders;

use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\CourseClass;
use App\Models\LearningMaterial;
use App\Models\LearningModule;
use App\Models\LearningObjective;
use App\Models\LibraryResource;
use App\Models\Major;
use App\Models\School;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Seeder;

class PemetaanTopografiMaterialSeeder extends Seeder
{
    public function run(): void
    {
        $school = School::where('npsn', Smkn2GarutSeeder::SCHOOL_NPSN)->firstOrFail();
        $gp = Major::withoutGlobalScopes()->where('school_id', $school->id)->where('code', 'GP')->firstOrFail();
        $herdiUser = User::where('email', 'herdi@smkn2garut.vokalearn.id')->firstOrFail();
        $subjTopo = Subject::withoutGlobalScopes()->where('school_id', $school->id)->where('code', 'GP-TOPO-10')->firstOrFail();
        $subjMath = Subject::withoutGlobalScopes()->where('school_id', $school->id)->where('code', 'UMM-MTK-10')->firstOrFail();

        $ccTopo = CourseClass::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('subject_id', $subjTopo->id)
            ->firstOrFail();

        $student1 = Student::withoutGlobalScopes()->where('nisn', '0081234561')->firstOrFail();

        // Capaian Pembelajaran (CP) & Tujuan Pembelajaran (TP) Pemetaan Topografi
        $cpTopo = LearningObjective::updateOrCreate(
            ['school_id' => $school->id, 'subject_id' => $subjTopo->id, 'code' => 'CP-TOPO-01'],
            [
                'grade_level' => 10,
                'title' => 'Menerapkan teknik pengukuran dan pemetaan topografi untuk kegiatan eksplorasi dan pertambangan',
                'description' => 'Peserta didik mampu memahami skala peta, mengoperasikan alat ukur sudut dan beda tinggi, serta menggambar peta kontur dan penampang topografi.',
                'type' => 'CP',
            ]
        );

        $tp1 = LearningObjective::updateOrCreate(
            ['school_id' => $school->id, 'subject_id' => $subjTopo->id, 'code' => 'TP-TOPO-01'],
            [
                'grade_level' => 10,
                'title' => 'Memahami konsep peta topografi, skala peta, simbol kartografi, dan interval kontur',
                'type' => 'TP',
                'parent_id' => $cpTopo->id,
            ]
        );
        $tp2 = LearningObjective::updateOrCreate(
            ['school_id' => $school->id, 'subject_id' => $subjTopo->id, 'code' => 'TP-TOPO-02'],
            [
                'grade_level' => 10,
                'title' => 'Melakukan pengukuran arah azimuth dan kemiringan lereng menggunakan Kompas Geologi Brunton & Theodolite',
                'type' => 'TP',
                'parent_id' => $cpTopo->id,
            ]
        );
        $tp3 = LearningObjective::updateOrCreate(
            ['school_id' => $school->id, 'subject_id' => $subjTopo->id, 'code' => 'TP-TOPO-03'],
            [
                'grade_level' => 10,
                'title' => 'Melakukan pengukuran sipat datar (waterpass) dan tachymetri untuk menghitung beda tinggi serta jarak optis',
                'type' => 'TP',
                'parent_id' => $cpTopo->id,
            ]
        );
        $tp4 = LearningObjective::updateOrCreate(
            ['school_id' => $school->id, 'subject_id' => $subjTopo->id, 'code' => 'TP-TOPO-04'],
            [
                'grade_level' => 10,
                'title' => 'Mengolah data hasil survei menjadi garis kontur dan penampang melintang (cross section)',
                'type' => 'TP',
                'parent_id' => $cpTopo->id,
            ]
        );

        LearningObjective::updateOrCreate(
            ['school_id' => $school->id, 'subject_id' => $subjMath->id, 'code' => 'TP-MTK-01'],
            [
                'grade_level' => 10,
                'title' => 'Menyelesaikan masalah trigonometri, matriks, dan koordinat untuk perhitungan survei geologi',
                'type' => 'TP',
            ]
        );

        // Bab 1: Pengenalan Peta Topografi, Skala, dan Interval Kontur
        $mod1 = LearningModule::updateOrCreate(
            ['course_class_id' => $ccTopo->id, 'order_index' => 1],
            [
                'school_id' => $school->id,
                'learning_objective_id' => $tp1->id,
                'title' => 'Bab 1: Konsep Dasar Peta Topografi, Skala, dan Interval Kontur',
                'description' => 'Memahami unsur peta topografi, perhitungan skala, jarak datar lapangan, dan penentuan interval kontur (CI).',
                'is_sequential' => true,
                'is_published' => true,
            ]
        );

        LearningMaterial::updateOrCreate(
            ['module_id' => $mod1->id, 'order_index' => 1],
            [
                'school_id' => $school->id,
                'title' => 'Pengertian Pemetaan Topografi & Peta Rupa Bumi Indonesia (RBI)',
                'content_type' => 'text',
                'body' => "Pemetaan topografi adalah proses pengukuran dan penggambaran bentuk permukaan bumi secara detail, meliputi unsur alami (bukit, lembah, sungai, punggungan) dan unsur buatan manusia (jalan tambang, bench, bangunan) pada bidang datar.\n\nCiri utama peta topografi adalah adanya informasi relief/ketinggian yang direpresentasikan melalui garis kontur (contour line), titik tinggi (spot height), dan sistem koordinat (UTM / Geografis). Dalam Geologi Pertambangan, peta topografi menjadi peta dasar (base map) untuk pemetaan singkapan batuan, perencanaan tambang terbuka, dan perhitungan volume cadangan.",
            ]
        );

        LearningMaterial::updateOrCreate(
            ['module_id' => $mod1->id, 'order_index' => 2],
            [
                'school_id' => $school->id,
                'title' => 'Perhitungan Skala Peta, Jarak Sebenarnya, dan Interval Kontur (CI)',
                'content_type' => 'text',
                'body' => "1. Skala Peta:\n   Skala = Jarak pada Peta (JP) : Jarak Sebenarnya di Lapangan (JS)\n   Contoh: Pada peta skala 1 : 25.000, jarak 4 cm di peta berarti 4 x 25.000 cm = 100.000 cm = 1.000 meter (1 km).\n\n2. Interval Kontur (Contour Interval / CI):\n   Rumus standar peta topografi RBI:\n   CI = 1 / 2000 x Penyebut Skala (dalam meter)\n   Contoh: Peta skala 1 : 50.000 memiliki CI = 50.000 / 2.000 = 25 meter.\n\n3. Indeks Kontur:\n   Setiap kelipatan 4 atau 5 garis kontur digambarkan lebih tebal dan diberi angka elevasi untuk memudahkan pembacaan peta.",
            ]
        );

        LearningMaterial::updateOrCreate(
            ['module_id' => $mod1->id, 'order_index' => 3],
            [
                'school_id' => $school->id,
                'title' => 'Referensi Peta RBI & Standar Kartografi (Badan Informasi Geospasial)',
                'content_type' => 'link',
                'body' => 'Akses portal resmi Ina-Geoportal / Peta Rupa Bumi Indonesia (BIG) sebagai referensi pembacaan simbol dan lembar peta wilayah Garut dan Jawa Barat.',
                'external_url' => 'https://tanahair.indonesia.go.id',
            ]
        );

        $assign1 = Assignment::updateOrCreate(
            ['module_id' => $mod1->id, 'title' => 'Praktik Membaca Peta Topografi & Menghitung Skala'],
            [
                'school_id' => $school->id,
                'learning_objective_id' => $tp1->id,
                'instructions' => 'Amati lembar peta topografi area Garut Selatan, tentukan skala numeris, hitung interval kontur (CI), dan identifikasi bentuk morfologi lembah serta punggungan bukit.',
                'type' => 'praktik',
                'rubric_schema' => [
                    ['criterion' => 'Ketepatan Perhitungan Skala & CI', 'weight' => 30],
                    ['criterion' => 'K3 & Kelengkapan Alat Gambar', 'weight' => 20],
                    ['criterion' => 'Identifikasi Morfologi & Simbol', 'weight' => 25],
                    ['criterion' => 'Kerapian Laporan & Analisis', 'weight' => 25],
                ],
                'max_score' => 100,
                'due_at' => now()->addDays(7),
                'allow_late' => true,
            ]
        );

        AssignmentSubmission::updateOrCreate(
            ['assignment_id' => $assign1->id, 'student_id' => $student1->id],
            [
                'school_id' => $school->id,
                'submission_text' => 'Hasil perhitungan skala 1:25.000 dengan CI = 12,5 meter dan identifikasi 3 zona punggungan serta aliran sungai utama telah dilampirkan.',
                'notes' => 'Siap direview oleh Bapak Herdi Pebryana Putra, S.T.',
                'rubric_scores' => [
                    'Ketepatan Perhitungan Skala & CI' => 92,
                    'K3 & Kelengkapan Alat Gambar' => 90,
                    'Identifikasi Morfologi & Simbol' => 88,
                    'Kerapian Laporan & Analisis' => 90,
                ],
                'final_score' => 90,
                'teacher_feedback' => 'Perhitungan skala dan interpretasi pola kontur sudah tepat dan rapi.',
                'is_portfolio' => true,
                'portfolio_title' => 'Analisis Peta Topografi Eksplorasi GP SMKN 2 Garut',
                'submitted_at' => now()->subDay(),
                'graded_at' => now(),
                'graded_by' => $herdiUser->id,
            ]
        );

        // Bab 2: Pengukuran Azimuth, Kemiringan Lereng, dan Kompas Geologi Brunton
        $mod2 = LearningModule::updateOrCreate(
            ['course_class_id' => $ccTopo->id, 'order_index' => 2],
            [
                'school_id' => $school->id,
                'learning_objective_id' => $tp2->id,
                'title' => 'Bab 2: Pengukuran Sudut, Azimuth, & Kompas Geologi Brunton',
                'description' => 'Mengenal bagian Kompas Geologi Brunton, pengukuran Forward/Back Azimuth, serta pengenalan Theodolite & Total Station.',
                'is_sequential' => false,
                'is_published' => true,
            ]
        );

        LearningMaterial::updateOrCreate(
            ['module_id' => $mod2->id, 'order_index' => 1],
            [
                'school_id' => $school->id,
                'title' => 'Bagian-Bagian Kompas Geologi (Brunton) dan Fungsinya',
                'content_type' => 'text',
                'body' => "Kompas Geologi Brunton adalah alat utama surveyor geologi pertambangan untuk menentukan arah azimuth, kemiringan lereng (slope), serta jurus dan kemiringan lapisan batuan (strike/dip).\n\nKomponen kunci kompas Brunton:\n- Jarum Magnet & Lingkaran Azimuth (0°–360°)\n- Clinometer & Skala Kemiringan (mengukur sudut vertikal/slope/dip)\n- Bull's Eye Level (nivo bulat untuk mendatarkan kompas saat bidik azimuth)\n- Clinometer Level (nivo tabung untuk pembacaan sudut vertikal)\n- Sighting Arm & Cermin Bidik (untuk membidik target di lapangan).",
            ]
        );

        LearningMaterial::updateOrCreate(
            ['module_id' => $mod2->id, 'order_index' => 2],
            [
                'school_id' => $school->id,
                'title' => 'Forward Azimuth, Back Azimuth, dan Deklinasi Magnetik',
                'content_type' => 'text',
                'body' => "Azimuth adalah sudut horizontal yang diukur searah jarum jam dari arah utara (0°) menuju garis bidik target.\n\nAturan Back Azimuth (arah kebalikan):\n- Jika Forward Azimuth < 180°, maka Back Azimuth = Azimuth + 180°.\n- Jika Forward Azimuth > 180°, maka Back Azimuth = Azimuth - 180°.\nContoh: Forward Azimuth P1 -> P2 = 65°, maka Back Azimuth P2 -> P1 = 65° + 180° = 245°.\n\nCatatan penting: Sebelum survei, atur koreksi deklinasi magnetik (perbedaan antara Utara Magnetik dan Utara Geografis/True North) sesuai lokasi survei di Kabupaten Garut.",
            ]
        );

        // Bab 3: Pengukuran Beda Tinggi (Waterpass) & Poligon
        $mod3 = LearningModule::updateOrCreate(
            ['course_class_id' => $ccTopo->id, 'order_index' => 3],
            [
                'school_id' => $school->id,
                'learning_objective_id' => $tp3->id,
                'title' => 'Bab 3: Pengukuran Sipat Datar (Waterpass), Tachymetri, & Poligon',
                'description' => 'Pembacaan rambu ukur BA/BT/BB, perhitungan jarak optis, beda tinggi, dan kerangka kontrol poligon tertutup.',
                'is_sequential' => false,
                'is_published' => true,
            ]
        );

        LearningMaterial::updateOrCreate(
            ['module_id' => $mod3->id, 'order_index' => 1],
            [
                'school_id' => $school->id,
                'title' => 'Pembacaan Rambu Ukur (BA, BT, BB) & Perhitungan Jarak Optis',
                'content_type' => 'text',
                'body' => "Pada pengukuran sipat datar (waterpass) dengan garis bidik mendatar, surveyor membaca tiga benang diafragma pada rambu ukur:\n- BA = Benang Atas\n- BT = Benang Tengah (koreksi cek: BT = (BA + BB) / 2)\n- BB = Benang Bawah\n\nRumus Jarak Optis (garis bidik mendatar):\nD = 100 x (BA - BB)\nContoh: Jika BA = 1,850 m dan BB = 1,250 m, maka jarak optis D = 100 x (1,850 - 1,250) = 60 meter.\n\nUntuk metode tachymetri dengan sudut miring (elevasi) alpha:\n- Jarak Datar: D = 100 x (BA - BB) x cos^2(alpha)\n- Beda Tinggi: dH = (0,5 x 100 x (BA - BB) x sin(2*alpha)) + Tinggi Alat - BT.",
            ]
        );

        LearningMaterial::updateOrCreate(
            ['module_id' => $mod3->id, 'order_index' => 2],
            [
                'school_id' => $school->id,
                'title' => 'Kerangka Kontrol Horizontal: Metode Poligon Tertutup',
                'content_type' => 'text',
                'body' => "Poligon tertutup (Closed Traverse) merupakan rangkaian titik ukur yang berawal dan berakhir pada titik yang sama (atau titik tetap yang diketahui koordinatnya).\n\nKeunggulan poligon tertutup pada pemetaan lokasi tambang terbuka:\n1. Memungkinkan pengecekan syarat geometri sudut dalam: Jumlah sudut = (n - 2) x 180°.\n2. Memungkinkan koreksi salah penutup linier koordinat (fx dan fy) sehingga akurasi peta situasi tambang terjamin.",
            ]
        );

        // Bab 4: Garis Kontur & Penampang Melintang Topografi
        $mod4 = LearningModule::updateOrCreate(
            ['course_class_id' => $ccTopo->id, 'order_index' => 4],
            [
                'school_id' => $school->id,
                'learning_objective_id' => $tp4->id,
                'title' => 'Bab 4: Garis Kontur, Interpolasi, dan Penampang Topografi',
                'description' => 'Memahami karakteristik garis kontur, teknik interpolasi titik tinggi, dan pembuatan profil melintang.',
                'is_sequential' => false,
                'is_published' => true,
            ]
        );

        LearningMaterial::updateOrCreate(
            ['module_id' => $mod4->id, 'order_index' => 1],
            [
                'school_id' => $school->id,
                'title' => 'Karakteristik Garis Kontur & Interpretasi Bentuk Lereng',
                'content_type' => 'text',
                'body' => "Garis kontur adalah garis khayal di permukaan tanah yang menghubungkan titik-titik dengan ketinggian (elevasi) yang sama di atas bidang acuan (Mean Sea Level).\n\nSifat-sifat penting garis kontur:\n1. Garis kontur rapat menunjukkan lereng terjal/curam; garis kontur renggang menunjukkan lereng landai.\n2. Garis kontur tidak pernah bercabang atau saling berpotongan, kecuali pada tebing menggantung (overhang) atau gua.\n3. Garis kontur yang membelok membentuk huruf 'V' mengarah ke hulu saat memotong lembah sungai.\n4. Garis kontur selalu menutup pada dirinya sendiri (di dalam atau di luar batas lembar peta).",
            ]
        );

        LearningMaterial::updateOrCreate(
            ['module_id' => $mod4->id, 'order_index' => 2],
            [
                'school_id' => $school->id,
                'title' => 'Pembuatan Penampang Melintang (Cross Section) Topografi',
                'content_type' => 'text',
                'body' => "Penampang topografi (cross section) adalah irisan tegak bentuk permukaan bumi sepanjang garis sayatan A–B pada peta kontur.\n\nLangkah pembuatan:\n1. Tarik garis sayatan A–B melintasi struktur geologi atau area tambang yang ingin diamati.\n2. Tandai setiap perpotongan garis sayatan dengan garis kontur beserta elevasinya.\n3. Plot titik elevasi tersebut ke sumbu vertikal (ketinggian) dan sumbu horizontal (jarak sesuai skala peta), lalu hubungkan menjadi kurva profil topografi.",
            ]
        );

        // E-Library Jurusan Geologi Pertambangan
        LibraryResource::updateOrCreate(
            ['school_id' => $school->id, 'title' => 'Modul Ajar Pemetaan Topografi Fase E — Geologi Pertambangan'],
            [
                'major_id' => $gp->id,
                'grade_level' => 10,
                'uploaded_by' => $herdiUser->id,
                'category' => 'modul_ajar',
                'description' => 'Modul ajar resmi mata pelajaran Pemetaan Topografi oleh Herdi Pebryana Putra, S.T. (SMKN 2 Garut).',
                'external_url' => 'https://guru.kemdikbud.go.id',
            ]
        );

        LibraryResource::updateOrCreate(
            ['school_id' => $school->id, 'title' => 'Job Sheet Praktikum Kompas Brunton & Sipat Datar (Waterpass)'],
            [
                'major_id' => $gp->id,
                'grade_level' => 10,
                'uploaded_by' => $herdiUser->id,
                'category' => 'job_sheet',
                'description' => 'Panduan praktikum lapangan survei topografi jurusan Geologi Pertambangan SMKN 2 Garut.',
                'external_url' => 'https://tanahair.indonesia.go.id',
            ]
        );
    }
}
