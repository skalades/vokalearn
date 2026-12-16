<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\Certificate;
use App\Models\ClassAttendance;
use App\Models\ClassSchedule;
use App\Models\ClassSession;
use App\Models\CourseClass;
use App\Models\LessonSlot;
use App\Models\Major;
use App\Models\P5Project;
use App\Models\School;
use App\Models\SchoolAttendance;
use App\Models\SchoolClass;
use App\Models\SchoolSetting;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class Smkn2GarutSeeder extends Seeder
{
    public const SCHOOL_NPSN = '20209203';

    public const TENANT_2_NPSN = '20219902';

    public function run(): void
    {
        $password = Hash::make('password');

        // Platform Super Admin
        User::updateOrCreate(
            ['email' => 'superadmin@vokalearn.id'],
            [
                'school_id' => null,
                'name' => 'Super Admin VokaLearn',
                'password' => $password,
                'role' => 'super-admin',
                'phone_wa' => '628110000001',
                'is_active' => true,
            ]
        );

        // Tenant 1: SMK Negeri 2 Garut — Jurusan Geologi Pertambangan
        $school = School::updateOrCreate(
            ['npsn' => self::SCHOOL_NPSN],
            [
                'name' => 'SMK Negeri 2 Garut',
                'address' => 'Jl. Mayor Suherman No. 90, Tarogong Kaler, Kab. Garut, Jawa Barat 44151',
                'phone' => '0262-233141',
                'email' => 'info@smkn2garut.sch.id',
                'headmaster_name' => 'Drs. H. Dadang Suryana, M.Pd.',
                'headmaster_nip' => '196805121994031005',
                'timezone' => 'Asia/Jakarta',
                'latitude' => -7.2044620,
                'longitude' => 107.8887110,
                'geofence_radius_meters' => 250,
                'is_active' => true,
                'max_students' => 1500,
                'storage_quota_mb' => 10240,
            ]
        );

        foreach (config('vokalearn.default_school_settings') as $key => $val) {
            SchoolSetting::updateOrCreate(
                ['school_id' => $school->id, 'key' => $key],
                ['value' => $val]
            );
        }

        $year = AcademicYear::updateOrCreate(
            ['school_id' => $school->id, 'name' => '2026/2027', 'semester' => 'ganjil'],
            ['is_active' => true]
        );

        // Staff & Guru SMKN 2 Garut
        $admin = User::updateOrCreate(['email' => 'admin@smkn2garut.vokalearn.id'], [
            'school_id' => $school->id,
            'name' => 'Operator Admin SMKN 2 Garut',
            'password' => $password,
            'role' => 'admin-sekolah',
            'phone_wa' => '628120000001',
        ]);
        User::updateOrCreate(['email' => 'kepsek@smkn2garut.vokalearn.id'], [
            'school_id' => $school->id,
            'name' => 'Drs. H. Dadang Suryana, M.Pd.',
            'password' => $password,
            'role' => 'kepala-sekolah',
            'phone_wa' => '628120000002',
        ]);
        $kajurUser = User::updateOrCreate(['email' => 'kajur@smkn2garut.vokalearn.id'], [
            'school_id' => $school->id,
            'name' => 'Ir. Asep Suryaman, M.T.',
            'password' => $password,
            'role' => 'kepala-jurusan',
            'phone_wa' => '628120000003',
        ]);
        $waliUser = User::updateOrCreate(['email' => 'walikelas@smkn2garut.vokalearn.id'], [
            'school_id' => $school->id,
            'name' => 'Rina Marlina, S.Pd.',
            'password' => $password,
            'role' => 'wali-kelas',
            'phone_wa' => '628120000004',
        ]);
        User::updateOrCreate(['email' => 'piket@smkn2garut.vokalearn.id'], [
            'school_id' => $school->id,
            'name' => 'Dedi Kurniawan, S.Pd. (BK)',
            'password' => $password,
            'role' => 'guru-piket',
            'phone_wa' => '628120000005',
        ]);
        $herdiUser = User::updateOrCreate(['email' => 'herdi@smkn2garut.vokalearn.id'], [
            'school_id' => $school->id,
            'name' => 'Herdi Pebryana Putra, S.T.',
            'password' => $password,
            'role' => 'guru-mapel',
            'phone_wa' => '628120000006',
        ]);

        $kajurTeacher = Teacher::updateOrCreate(['user_id' => $kajurUser->id], [
            'school_id' => $school->id,
            'nip' => '198004122008011001',
            'specialization' => 'Geologi Pertambangan',
        ]);
        $waliTeacher = Teacher::updateOrCreate(['user_id' => $waliUser->id], [
            'school_id' => $school->id,
            'nip' => '198702142012012002',
            'specialization' => 'Matematika Terapan',
        ]);
        $herdiTeacher = Teacher::updateOrCreate(['user_id' => $herdiUser->id], [
            'school_id' => $school->id,
            'nip' => '199102182019031004',
            'specialization' => 'Pemetaan Topografi & Survei Tambang',
        ]);

        // Jurusan Geologi Pertambangan (Program 4 Tahun: X–XIII)
        $gp = Major::updateOrCreate(['school_id' => $school->id, 'code' => 'GP'], [
            'name' => 'Geologi Pertambangan',
            'program_duration_years' => 4,
            'head_teacher_id' => $kajurTeacher->id,
        ]);

        // Kelas / Rombongan Belajar X–XIII Geologi Pertambangan
        $xGp1 = SchoolClass::updateOrCreate(['school_id' => $school->id, 'name' => 'X GP 1'], [
            'major_id' => $gp->id,
            'homeroom_teacher_id' => $waliTeacher->id,
            'grade_level' => 10,
        ]);
        $xiGp1 = SchoolClass::updateOrCreate(['school_id' => $school->id, 'name' => 'XI GP 1'], [
            'major_id' => $gp->id,
            'homeroom_teacher_id' => $herdiTeacher->id,
            'grade_level' => 11,
        ]);
        $xiiGp1 = SchoolClass::updateOrCreate(['school_id' => $school->id, 'name' => 'XII GP 1'], [
            'major_id' => $gp->id,
            'grade_level' => 12,
        ]);
        $xiiiGp1 = SchoolClass::updateOrCreate(['school_id' => $school->id, 'name' => 'XIII GP 1'], [
            'major_id' => $gp->id,
            'homeroom_teacher_id' => $kajurTeacher->id,
            'grade_level' => 13,
        ]);

        // Orang Tua & Siswa Jurusan Geologi Pertambangan
        $parentUser = User::updateOrCreate(['email' => 'ortu@smkn2garut.vokalearn.id'], [
            'school_id' => $school->id,
            'name' => 'Hendra Wijaya (Orang Tua)',
            'password' => $password,
            'role' => 'orang-tua',
            'phone_wa' => '6281399990001',
        ]);

        $siswa1User = User::updateOrCreate(['email' => 'siswa@smkn2garut.vokalearn.id'], [
            'school_id' => $school->id,
            'name' => 'Andi Saputra',
            'password' => $password,
            'role' => 'siswa',
            'phone_wa' => '628560000001',
        ]);
        $student1 = Student::updateOrCreate(['nisn' => '0081234561'], [
            'school_id' => $school->id,
            'user_id' => $siswa1User->id,
            'major_id' => $gp->id,
            'current_class_id' => $xGp1->id,
            'parent_user_id' => $parentUser->id,
            'nis' => '25261001',
            'entry_year' => 2026,
            'status' => 'aktif',
            'parent_phone_wa' => '6281399990001',
        ]);
        StudentEnrollment::updateOrCreate(
            ['academic_year_id' => $year->id, 'student_id' => $student1->id],
            ['school_id' => $school->id, 'class_id' => $xGp1->id, 'status' => 'aktif']
        );

        $siswa2User = User::updateOrCreate(['email' => 'siswa4th@smkn2garut.vokalearn.id'], [
            'school_id' => $school->id,
            'name' => 'Nadia Putri (XIII GP)',
            'password' => $password,
            'role' => 'siswa',
            'phone_wa' => '628560000002',
        ]);
        $student2 = Student::updateOrCreate(['nisn' => '0071234562'], [
            'school_id' => $school->id,
            'user_id' => $siswa2User->id,
            'major_id' => $gp->id,
            'current_class_id' => $xiiiGp1->id,
            'nis' => '23241301',
            'entry_year' => 2023,
            'status' => 'aktif',
            'parent_phone_wa' => '6281399990002',
        ]);
        StudentEnrollment::updateOrCreate(
            ['academic_year_id' => $year->id, 'student_id' => $student2->id],
            ['school_id' => $school->id, 'class_id' => $xiiiGp1->id, 'status' => 'aktif']
        );

        $siswa3User = User::updateOrCreate(['email' => 'siswapkl@smkn2garut.vokalearn.id'], [
            'school_id' => $school->id,
            'name' => 'Raka Maulana (PKL)',
            'password' => $password,
            'role' => 'siswa',
            'phone_wa' => '628560000003',
        ]);
        $student3 = Student::updateOrCreate(['nisn' => '0071234563'], [
            'school_id' => $school->id,
            'user_id' => $siswa3User->id,
            'major_id' => $gp->id,
            'current_class_id' => $xiiGp1->id,
            'nis' => '24251201',
            'entry_year' => 2024,
            'status' => 'aktif',
            'is_on_pkl' => true,
            'pkl_company_name' => 'PT Aneka Tambang Tbk (UBPE Pongkor)',
            'pkl_started_at' => now()->subDays(30),
            'pkl_ended_at' => now()->addDays(60),
            'parent_phone_wa' => '6281399990003',
        ]);
        StudentEnrollment::updateOrCreate(
            ['academic_year_id' => $year->id, 'student_id' => $student3->id],
            ['school_id' => $school->id, 'class_id' => $xiiGp1->id, 'status' => 'aktif']
        );

        // Slot Jam Pelajaran
        $slotData = [
            ['day_group' => 'senin_kamis', 'slot_number' => 1, 'label' => 'JP 1', 'start_time' => '07:00', 'end_time' => '07:45', 'is_break' => false],
            ['day_group' => 'senin_kamis', 'slot_number' => 2, 'label' => 'JP 2', 'start_time' => '07:45', 'end_time' => '08:30', 'is_break' => false],
            ['day_group' => 'senin_kamis', 'slot_number' => 3, 'label' => 'JP 3', 'start_time' => '08:30', 'end_time' => '09:15', 'is_break' => false],
            ['day_group' => 'senin_kamis', 'slot_number' => 4, 'label' => 'Istirahat 1', 'start_time' => '09:15', 'end_time' => '09:35', 'is_break' => true],
            ['day_group' => 'senin_kamis', 'slot_number' => 5, 'label' => 'JP 4', 'start_time' => '09:35', 'end_time' => '10:20', 'is_break' => false],
            ['day_group' => 'senin_kamis', 'slot_number' => 6, 'label' => 'JP 5', 'start_time' => '10:20', 'end_time' => '11:05', 'is_break' => false],
        ];
        $slots = [];
        foreach ($slotData as $s) {
            $slots[$s['slot_number']] = LessonSlot::updateOrCreate(
                ['school_id' => $school->id, 'day_group' => $s['day_group'], 'slot_number' => $s['slot_number']],
                $s
            );
        }

        // Mata Pelajaran: Pemetaan Topografi (Kejuruan GP) & Matematika Terapan (Umum)
        $subjTopo = Subject::updateOrCreate(['school_id' => $school->id, 'code' => 'GP-TOPO-10'], [
            'major_id' => $gp->id,
            'name' => 'Pemetaan Topografi',
            'grade_level' => 10,
            'category' => 'kejuruan',
            'default_weekly_jp' => 6,
            'kktp' => 75,
        ]);
        $subjMath = Subject::updateOrCreate(['school_id' => $school->id, 'code' => 'UMM-MTK-10'], [
            'major_id' => null,
            'name' => 'Matematika Terapan',
            'grade_level' => 10,
            'category' => 'umum',
            'default_weekly_jp' => 4,
            'kktp' => 75,
        ]);

        // Kelas Mata Pelajaran & Jadwal Mengajar
        $ccTopo = CourseClass::updateOrCreate([
            'academic_year_id' => $year->id,
            'class_id' => $xGp1->id,
            'subject_id' => $subjTopo->id,
        ], [
            'school_id' => $school->id,
            'teacher_id' => $herdiTeacher->id,
            'co_teacher_id' => $kajurTeacher->id,
            'weekly_jp' => 6,
        ]);
        $ccMath = CourseClass::updateOrCreate([
            'academic_year_id' => $year->id,
            'class_id' => $xGp1->id,
            'subject_id' => $subjMath->id,
        ], [
            'school_id' => $school->id,
            'teacher_id' => $waliTeacher->id,
            'weekly_jp' => 4,
        ]);

        ClassSchedule::updateOrCreate([
            'school_id' => $school->id,
            'course_class_id' => $ccTopo->id,
            'day_of_week' => 1,
        ], [
            'start_slot_id' => $slots[1]->id,
            'end_slot_id' => $slots[3]->id,
            'jp_count' => 3,
            'room_name' => 'Lab Survei & Pemetaan GP',
            'session_mode' => 'praktik',
        ]);
        ClassSchedule::updateOrCreate([
            'school_id' => $school->id,
            'course_class_id' => $ccMath->id,
            'day_of_week' => 1,
        ], [
            'start_slot_id' => $slots[5]->id,
            'end_slot_id' => $slots[6]->id,
            'jp_count' => 2,
            'room_name' => 'Ruang X GP 1',
            'session_mode' => 'teori',
        ]);

        // P5, Sesi Presensi, & Sertifikat Kompetensi Geologi Pertambangan
        P5Project::updateOrCreate(['school_id' => $school->id, 'academic_year_id' => $year->id, 'title' => 'Konservasi Lahan Bekas Tambang Berkelanjutan'], [
            'grade_level' => 10,
            'theme' => 'Gaya Hidup Berkelanjutan & Rekayasa Teknologi',
            'dimensions' => ['Bernalar Kritis', 'Kreatif', 'Gotong Royong'],
            'coordinator_id' => $waliTeacher->id,
        ]);

        $session1 = ClassSession::updateOrCreate(['course_class_id' => $ccTopo->id, 'session_date' => now()->toDateString()], [
            'school_id' => $school->id,
            'start_time' => '07:00',
            'end_time' => '09:15',
            'topic' => 'Pengenalan Pemetaan Topografi & Skala Peta',
            'qr_token' => 'QRTOPO2026',
            'qr_expires_at' => now()->addHours(4),
        ]);
        SchoolAttendance::updateOrCreate(['school_id' => $school->id, 'student_id' => $student1->id, 'attendance_date' => now()->toDateString()], [
            'checkin_at' => now()->setTime(6, 55),
            'gate_status' => 'hadir',
            'final_status' => 'hadir_penuh',
            'attended_sessions_count' => 1,
            'total_sessions_count' => 1,
        ]);
        ClassAttendance::updateOrCreate(['class_session_id' => $session1->id, 'student_id' => $student1->id], [
            'school_id' => $school->id,
            'status' => 'hadir',
            'checkin_method' => 'qr',
            'recorded_at' => now(),
        ]);

        Certificate::updateOrCreate(['verification_token' => 'CERT-SMKN2GRT-GP-2026'], [
            'school_id' => $school->id,
            'student_id' => $student1->id,
            'major_id' => $gp->id,
            'title' => 'Sertifikat Kompetensi Dasar Pemetaan Topografi',
            'competency_unit' => 'B.090001.004.02 - Melaksanakan Pengukuran & Pemetaan Topografi Tambang',
            'predicate' => 'Sangat Kompeten',
            'issued_by' => $admin->id,
            'approved_by_kajur' => $kajurUser->id,
            'issued_at' => now(),
        ]);

        // Tenant 2: SMK Mandiri Karya (untuk pengujian isolasi multi-tenant)
        $school2 = School::updateOrCreate(
            ['npsn' => self::TENANT_2_NPSN],
            [
                'name' => 'SMK Mandiri Karya',
                'address' => 'Jl. Industri No. 88, Surabaya',
                'timezone' => 'Asia/Jakarta',
                'is_active' => true,
            ]
        );
        User::updateOrCreate(['email' => 'admin@smkmandiri.vokalearn.id'], [
            'school_id' => $school2->id,
            'name' => 'Admin SMK Mandiri',
            'password' => $password,
            'role' => 'admin-sekolah',
        ]);
    }
}
