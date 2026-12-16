<?php

namespace Database\Seeders;

use App\Models\CourseClass;
use App\Models\Exam;
use App\Models\ExamQuestion;
use App\Models\LearningModule;
use App\Models\LearningObjective;
use App\Models\QuestionBank;
use App\Models\School;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Database\Seeder;

class PemetaanTopografiCbtSeeder extends Seeder
{
    public function run(): void
    {
        $school = School::where('npsn', Smkn2GarutSeeder::SCHOOL_NPSN)->firstOrFail();
        $herdiUser = User::where('email', 'herdi@smkn2garut.vokalearn.id')->firstOrFail();
        $herdiTeacher = Teacher::withoutGlobalScopes()->where('user_id', $herdiUser->id)->firstOrFail();
        $subjTopo = Subject::withoutGlobalScopes()->where('school_id', $school->id)->where('code', 'GP-TOPO-10')->firstOrFail();

        $ccTopo = CourseClass::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('subject_id', $subjTopo->id)
            ->firstOrFail();

        $mod1 = LearningModule::withoutGlobalScopes()
            ->where('course_class_id', $ccTopo->id)
            ->where('order_index', 1)
            ->first();

        $tpMap = LearningObjective::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('subject_id', $subjTopo->id)
            ->where('type', 'TP')
            ->pluck('id', 'code');

        // 10 Soal CBT Pemetaan Topografi (Total 100 Poin, Auto-Graded, PG 5 Pilihan A-E)
        $questions = [
            [
                'tp' => 'TP-TOPO-01',
                'type' => 'pg',
                'text' => 'Unsur utama yang membedakan peta topografi dengan peta tematik datar pada umumnya adalah penyajian informasi relief dan ketinggian permukaan bumi berupa...',
                'options' => [
                    'A' => 'Batas administrasi desa dan kecamatan',
                    'B' => 'Garis kontur (contour line) dan titik elevasi',
                    'C' => 'Pola kepadatan penduduk dan jaringan jalan',
                    'D' => 'Sebaran curah hujan tahunan',
                    'E' => 'Klasifikasi jenis tutupan vegetasi',
                ],
                'answer' => ['value' => 'B'],
                'points' => 10,
            ],
            [
                'tp' => 'TP-TOPO-01',
                'type' => 'pg',
                'text' => 'Pada peta topografi berskala 1 : 25.000, jarak antara titik singkapan A dan B terukur sebesar 4 cm. Berapakah jarak datar sebenarnya di lapangan?',
                'options' => [
                    'A' => '100 meter',
                    'B' => '250 meter',
                    'C' => '1.000 meter',
                    'D' => '2.500 meter',
                    'E' => '10.000 meter',
                ],
                'answer' => ['value' => 'C'],
                'points' => 10,
            ],
            [
                'tp' => 'TP-TOPO-01',
                'type' => 'pg',
                'text' => 'Menggunakan rumus standar peta Rupa Bumi Indonesia CI = (1 / 2000) × penyebut skala, berapakah Interval Kontur (CI) untuk peta topografi berskala 1 : 50.000?',
                'options' => [
                    'A' => '10 meter',
                    'B' => '12,5 meter',
                    'C' => '25 meter',
                    'D' => '50 meter',
                    'E' => '100 meter',
                ],
                'answer' => ['value' => 'C'],
                'points' => 10,
            ],
            [
                'tp' => 'TP-TOPO-04',
                'type' => 'pg',
                'text' => 'Apabila pada peta topografi garis-garis kontur tampak saling berdekatan sangat rapat, maka kondisi morfologi medan di lapangan menunjukkan...',
                'options' => [
                    'A' => 'Lereng yang sangat terjal atau curam',
                    'B' => 'Dataran aluvial yang sangat landai',
                    'C' => 'Cekungan danau yang datar',
                    'D' => 'Sungai berarus tenang di hilir',
                    'E' => 'Hamparan rawa pasang surut',
                ],
                'answer' => ['value' => 'A'],
                'points' => 10,
            ],
            [
                'tp' => 'TP-TOPO-02',
                'type' => 'pg',
                'text' => 'Bagian pada Kompas Geologi Brunton yang digunakan untuk mengukur sudut kemiringan lereng (slope) atau dip lapisan batuan adalah...',
                'options' => [
                    'A' => 'Bull\'s eye level (nivo bulat)',
                    'B' => 'Clinometer',
                    'C' => 'Sighting arm (lengan bidik)',
                    'D' => 'Jarum magnet kompas',
                    'E' => 'Cermin bidik (mirror)',
                ],
                'answer' => ['value' => 'B'],
                'points' => 10,
            ],
            [
                'tp' => 'TP-TOPO-02',
                'type' => 'pg',
                'text' => 'Seorang surveyor geologi membidik arah dari stasiun P1 ke P2 dan memperoleh Forward Azimuth sebesar 65°. Berapakah nilai Back Azimuth dari P2 ke P1?',
                'options' => [
                    'A' => '115°',
                    'B' => '155°',
                    'C' => '205°',
                    'D' => '245°',
                    'E' => '295°',
                ],
                'answer' => ['value' => 'D'],
                'points' => 10,
            ],
            [
                'tp' => 'TP-TOPO-03',
                'type' => 'pg',
                'text' => 'Pada pengukuran sipat datar (waterpass) dengan garis bidik mendatar, terbaca Benang Atas (BA) = 1,850 m dan Benang Bawah (BB) = 1,250 m. Jarak optis dari alat ke rambu ukur adalah...',
                'options' => [
                    'A' => '30 meter',
                    'B' => '60 meter',
                    'C' => '125 meter',
                    'D' => '185 meter',
                    'E' => '310 meter',
                ],
                'answer' => ['value' => 'B'],
                'points' => 10,
            ],
            [
                'tp' => 'TP-TOPO-03',
                'type' => 'pg',
                'text' => 'Dalam pembuatan kerangka kontrol horizontal pada pemetaan area tambang terbuka agar salah penutup sudut dan koordinat dapat dikoreksi, metode yang paling tepat digunakan adalah...',
                'options' => [
                    'A' => 'Poligon tertutup (Closed Traverse)',
                    'B' => 'Poligon terbuka tanpa titik ikat',
                    'C' => 'Pengukuran langkah (pacing)',
                    'D' => 'Sketsa bebas tanpa kontrol elevasi',
                    'E' => 'Estimasi jarak visual (eye-balling)',
                ],
                'answer' => ['value' => 'A'],
                'points' => 10,
            ],
            [
                'tp' => 'TP-TOPO-04',
                'type' => 'benar_salah',
                'text' => 'Garis kontur dengan nilai elevasi berbeda tidak pernah saling berpotongan, kecuali pada kondisi tebing menggantung (overhang) atau gua.',
                'options' => ['Benar' => 'Benar', 'Salah' => 'Salah'],
                'answer' => ['value' => 'Benar'],
                'points' => 10,
            ],
            [
                'tp' => 'TP-TOPO-01',
                'type' => 'benar_salah',
                'text' => 'Semakin besar angka penyebut skala pada peta topografi (misalnya 1 : 100.000 dibandingkan 1 : 10.000), maka detail kenampakan permukaan bumi yang digambarkan semakin rinci.',
                'options' => ['Benar' => 'Benar', 'Salah' => 'Salah'],
                'answer' => ['value' => 'Salah'],
                'points' => 10,
            ],
        ];

        $exam = Exam::updateOrCreate(
            ['course_class_id' => $ccTopo->id, 'title' => 'Ujian CBT Pemetaan Topografi (10 Soal)'],
            [
                'school_id' => $school->id,
                'module_id' => $mod1?->id,
                'description' => 'Evaluasi CBT Pemetaan Topografi — Jurusan Geologi Pertambangan SMKN 2 Garut (Guru: Herdi Pebryana Putra, S.T.).',
                'exam_type' => 'kuis',
                'token' => 'TOPO01',
                'duration_minutes' => 45,
                'start_at' => now()->subHour(),
                'end_at' => now()->addDays(14),
                'shuffle_questions' => true,
                'shuffle_options' => true,
                'max_attempts' => 2,
                'is_published' => true,
            ]
        );

        foreach ($questions as $index => $item) {
            $qb = QuestionBank::updateOrCreate(
                [
                    'school_id' => $school->id,
                    'subject_id' => $subjTopo->id,
                    'question_text' => $item['text'],
                ],
                [
                    'learning_objective_id' => $tpMap[$item['tp']] ?? null,
                    'teacher_id' => $herdiTeacher->id,
                    'grade_level' => 10,
                    'question_type' => $item['type'],
                    'options' => $item['options'],
                    'correct_answer' => $item['answer'],
                    'points' => $item['points'],
                    'review_status' => 'approved',
                ]
            );

            ExamQuestion::updateOrCreate(
                ['exam_id' => $exam->id, 'question_bank_id' => $qb->id],
                ['school_id' => $school->id, 'order_index' => $index + 1]
            );
        }
    }
}
