<?php

use App\Http\Controllers\AdminSekolah\AcademicMasterController;
use App\Http\Controllers\AdminSekolah\DashboardController as AdminDashboardController;
use App\Http\Controllers\AdminSekolah\ExamCommitteeController;
use App\Http\Controllers\AdminSekolah\PromotionController;
use App\Http\Controllers\AdminSekolah\ScheduleController;
use App\Http\Controllers\AdminSekolah\SchoolSettingsController;
use App\Http\Controllers\AdminSekolah\UserImportController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Homeroom\DashboardController as HomeroomDashboardController;
use App\Http\Controllers\Homeroom\LegerController as HomeroomLegerController;
use App\Http\Controllers\Homeroom\RaporController;
use App\Http\Controllers\Homeroom\RevisionController as HomeroomRevisionController;
use App\Http\Controllers\Kajur\DashboardController as KajurDashboardController;
use App\Http\Controllers\ParentPortal\DashboardController as ParentDashboardController;
use App\Http\Controllers\Piket\DashboardController as PiketDashboardController;
use App\Http\Controllers\Principal\DashboardController as PrincipalDashboardController;
use App\Http\Controllers\PublicVerifyController;
use App\Http\Controllers\SecureFileController;
use App\Http\Controllers\Student\AttendanceController as StudentAttendanceController;
use App\Http\Controllers\Student\CourseController as StudentCourseController;
use App\Http\Controllers\Student\ExamController as StudentExamController;
use App\Http\Controllers\Student\HomeController as StudentHomeController;
use App\Http\Controllers\Student\PortfolioController as StudentPortfolioController;
use App\Http\Controllers\Student\RevisionController as StudentRevisionController;
use App\Http\Controllers\Student\ScheduleController as StudentScheduleController;
use App\Http\Controllers\SuperAdmin\AuditLogController;
use App\Http\Controllers\SuperAdmin\DashboardController as SuperAdminDashboardController;
use App\Http\Controllers\SuperAdmin\SchoolController;
use App\Http\Controllers\Teacher\CourseClassController;
use App\Http\Controllers\Teacher\DashboardController as TeacherDashboardController;
use App\Http\Controllers\Teacher\LibraryController;
use App\Http\Controllers\Teacher\QuestionBankController;
use App\Http\Controllers\Teacher\SessionAttendanceController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('login'));

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post')->middleware('throttle:20,1');
Route::match(['get', 'post'], '/sso/vokatrack', [AuthController::class, 'ssoVokaTrack'])->name('sso.vokatrack')->middleware('throttle:20,1');
Route::get('/sso/vokatrack/launch', [AuthController::class, 'launchVokaTrackSso'])->name('sso.vokatrack.launch')->middleware('auth');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');
Route::post('/impersonate/leave', [AuthController::class, 'leaveImpersonation'])->name('impersonate.leave')->middleware('auth');

// Authorized Private File Delivery
Route::get('/files/{path}', [SecureFileController::class, 'show'])
    ->where('path', '.*')
    ->name('files.show')
    ->middleware('auth');

// Public Verification (QR E-Sertifikat, Rapor & Portofolio)
Route::get('/verifikasi', [PublicVerifyController::class, 'search'])->name('public.verify.search')->middleware('throttle:30,1');
Route::get('/portofolio/{nisn}', [PublicVerifyController::class, 'portfolio'])->name('public.portfolio')->middleware('throttle:30,1');

// Super Admin
Route::middleware(['auth', 'role:super-admin'])->prefix('super-admin')->name('super-admin.')->group(function () {
    Route::get('/dashboard', SuperAdminDashboardController::class)->name('dashboard');
    Route::get('/schools', [SchoolController::class, 'index'])->name('schools.index');
    Route::post('/schools', [SchoolController::class, 'store'])->name('schools.store');
    Route::put('/schools/{school}', [SchoolController::class, 'update'])->name('schools.update');
    Route::post('/schools/{school}/toggle', [SchoolController::class, 'toggleStatus'])->name('schools.toggle');
    Route::post('/schools/{school}/quota', [SchoolController::class, 'updateQuota'])->name('schools.quota');
    Route::post('/schools/{school}/impersonate', [SchoolController::class, 'impersonate'])->name('schools.impersonate');
    Route::get('/audit', AuditLogController::class)->name('audit');
});

// Admin Sekolah
Route::middleware(['auth', 'role:admin-sekolah'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', AdminDashboardController::class)->name('dashboard');

    Route::get('/academic', [AcademicMasterController::class, 'index'])->name('academic.index');
    Route::post('/academic/years', [AcademicMasterController::class, 'storeAcademicYear'])->name('academic.years.store');
    Route::put('/academic/years/{academicYear}', [AcademicMasterController::class, 'updateAcademicYear'])->name('academic.years.update');
    Route::post('/academic/years/{academicYear}/activate', [AcademicMasterController::class, 'activateAcademicYear'])->name('academic.years.activate');
    Route::delete('/academic/years/{academicYear}', [AcademicMasterController::class, 'destroyAcademicYear'])->name('academic.years.destroy');
    Route::post('/academic/majors', [AcademicMasterController::class, 'storeMajor'])->name('academic.majors.store');
    Route::put('/academic/majors/{major}', [AcademicMasterController::class, 'updateMajor'])->name('academic.majors.update');
    Route::delete('/academic/majors/{major}', [AcademicMasterController::class, 'destroyMajor'])->name('academic.majors.destroy');
    Route::post('/academic/classes', [AcademicMasterController::class, 'storeClass'])->name('academic.classes.store');
    Route::put('/academic/classes/{schoolClass}', [AcademicMasterController::class, 'updateClass'])->name('academic.classes.update');
    Route::delete('/academic/classes/{schoolClass}', [AcademicMasterController::class, 'destroyClass'])->name('academic.classes.destroy');
    Route::post('/academic/subjects', [AcademicMasterController::class, 'storeSubject'])->name('academic.subjects.store');
    Route::put('/academic/subjects/{subject}', [AcademicMasterController::class, 'updateSubject'])->name('academic.subjects.update');
    Route::delete('/academic/subjects/{subject}', [AcademicMasterController::class, 'destroySubject'])->name('academic.subjects.destroy');
    Route::post('/academic/objectives', [AcademicMasterController::class, 'storeObjective'])->name('academic.objectives.store');
    Route::put('/academic/objectives/{objective}', [AcademicMasterController::class, 'updateObjective'])->name('academic.objectives.update');
    Route::delete('/academic/objectives/{objective}', [AcademicMasterController::class, 'destroyObjective'])->name('academic.objectives.destroy');

    Route::get('/schedules', [ScheduleController::class, 'index'])->name('schedules.index');
    Route::post('/schedules/slots', [ScheduleController::class, 'storeSlot'])->name('schedules.slots.store');
    Route::delete('/schedules/slots/{slot}', [ScheduleController::class, 'destroySlot'])->name('schedules.slots.destroy');
    Route::post('/schedules/courses', [ScheduleController::class, 'storeCourseClass'])->name('schedules.courses.store');
    Route::delete('/schedules/courses/{courseClass}', [ScheduleController::class, 'destroyCourseClass'])->name('schedules.courses.destroy');
    Route::post('/schedules', [ScheduleController::class, 'storeSchedule'])->name('schedules.store');
    Route::put('/schedules/{schedule}', [ScheduleController::class, 'updateSchedule'])->name('schedules.update');
    Route::delete('/schedules/{schedule}', [ScheduleController::class, 'destroySchedule'])->name('schedules.destroy');

    Route::get('/users', [UserImportController::class, 'index'])->name('users.index');
    Route::post('/users/teachers', [UserImportController::class, 'storeTeacher'])->name('users.teachers.store');
    Route::post('/users/teachers/import', [UserImportController::class, 'importTeachers'])->name('users.teachers.import');
    Route::post('/users/students', [UserImportController::class, 'storeStudent'])->name('users.students.store');
    Route::post('/users/students/import', [UserImportController::class, 'importStudentsCsv'])->name('users.students.import');
    Route::post('/users/{user}/toggle', [UserImportController::class, 'toggleUserStatus'])->name('users.toggle');
    Route::put('/users/staff/{user}', [UserImportController::class, 'updateStaff'])->name('users.staff.update');
    Route::post('/users/{user}/reset-password', [UserImportController::class, 'resetPassword'])->name('users.reset-password');
    Route::delete('/users/{user}', [UserImportController::class, 'destroyUser'])->name('users.destroy');
    Route::put('/users/students/{student}', [UserImportController::class, 'updateStudent'])->name('users.students.update');
    Route::post('/users/students/{student}/reset-face', [UserImportController::class, 'resetStudentFace'])->name('users.students.reset-face');
    Route::get('/users/template/{type}', [UserImportController::class, 'downloadTemplate'])->name('users.template');
    Route::get('/users/erapor-export', [UserImportController::class, 'exportErapor'])->name('users.erapor.export');
    Route::post('/users/raport-leger/import', [UserImportController::class, 'importRaportLeger'])->name('users.raport-leger.import');
    Route::post('/users/subject-grades/import', [UserImportController::class, 'importSubjectGrades'])->name('users.subject-grades.import');
    Route::get('/users/raport-leger/backup', [UserImportController::class, 'exportCleanLegerBackup'])->name('users.raport-leger.backup');

    Route::get('/promotions', [PromotionController::class, 'index'])->name('promotions.index');
    Route::post('/promotions', [PromotionController::class, 'process'])->name('promotions.process');
    Route::post('/promotions/clone-schedules', [PromotionController::class, 'cloneSchedules'])->name('promotions.clone-schedules');

    Route::get('/settings', [SchoolSettingsController::class, 'index'])->name('settings.index');
    Route::post('/settings/profile', [SchoolSettingsController::class, 'updateProfile'])->name('settings.profile.update');
    Route::post('/settings/holidays', [SchoolSettingsController::class, 'storeHoliday'])->name('settings.holidays.store');
    Route::delete('/settings/holidays/{holiday}', [SchoolSettingsController::class, 'destroyHoliday'])->name('settings.holidays.destroy');
    Route::post('/settings/announcements', [SchoolSettingsController::class, 'storeAnnouncement'])->name('settings.announcements.store');
    Route::delete('/settings/announcements/{announcement}', [SchoolSettingsController::class, 'destroyAnnouncement'])->name('settings.announcements.destroy');
    Route::post('/settings/vokatrack-sync', [SchoolSettingsController::class, 'syncVokaTrack'])->name('settings.vokatrack-sync');

    Route::get('/exams/committee', [ExamCommitteeController::class, 'index'])->name('exams.committee');
    Route::post('/exams/committee/bulk', [ExamCommitteeController::class, 'bulkAction'])->name('exams.committee.bulk');
    Route::post('/exams/{exam}/toggle', [ExamCommitteeController::class, 'togglePublish'])->name('exams.toggle');
    Route::post('/exams/{exam}/token', [ExamCommitteeController::class, 'updateToken'])->name('exams.token.update');
    Route::get('/exams/{exam}/monitor', [ExamCommitteeController::class, 'monitor'])->name('exams.monitor');
    Route::get('/exams/{exam}/export', [ExamCommitteeController::class, 'export'])->name('exams.export');
});

// Kepala Sekolah
Route::middleware(['auth', 'role:kepala-sekolah'])->prefix('kepsek')->name('principal.')->group(function () {
    Route::get('/dashboard', PrincipalDashboardController::class)->name('dashboard');
    Route::get('/export-pdf', [PrincipalDashboardController::class, 'exportPdf'])->name('export-pdf');
    Route::get('/export-excel', [PrincipalDashboardController::class, 'exportExcel'])->name('export-excel');
});

// Kepala Jurusan
Route::middleware(['auth', 'role:kepala-jurusan'])->prefix('kajur')->name('kajur.')->group(function () {
    Route::get('/dashboard', [KajurDashboardController::class, 'index'])->name('dashboard');
    Route::get('/certificates', [KajurDashboardController::class, 'certificates'])->name('certificates.index');
    Route::post('/certificates', [KajurDashboardController::class, 'issueCertificate'])->name('certificates.issue');
    Route::post('/questions/{question}/review', [KajurDashboardController::class, 'reviewQuestion'])->name('questions.review');
    Route::post('/objectives', [KajurDashboardController::class, 'storeObjective'])->name('objectives.store');
});

// Guru Mapel (dan guru dengan peran tambahan)
Route::middleware(['auth', 'role:guru-mapel,wali-kelas,kepala-jurusan,guru-piket'])->prefix('guru')->name('teacher.')->group(function () {
    Route::get('/dashboard', TeacherDashboardController::class)->name('dashboard');
    Route::get('/courses/{courseClass}', [CourseClassController::class, 'show'])->name('courses.show');
    Route::post('/courses/{courseClass}/modules', [CourseClassController::class, 'storeModule'])->name('courses.modules.store');
    Route::put('/modules/{module}', [CourseClassController::class, 'updateModule'])->name('modules.update');
    Route::delete('/modules/{module}', [CourseClassController::class, 'destroyModule'])->name('modules.destroy');
    Route::post('/modules/{module}/materials', [CourseClassController::class, 'storeMaterial'])->name('modules.materials.store');
    Route::put('/materials/{material}', [CourseClassController::class, 'updateMaterial'])->name('materials.update');
    Route::delete('/materials/{material}', [CourseClassController::class, 'destroyMaterial'])->name('materials.destroy');
    Route::post('/modules/{module}/assignments', [CourseClassController::class, 'storeAssignment'])->name('modules.assignments.store');
    Route::put('/assignments/{assignment}', [CourseClassController::class, 'updateAssignment'])->name('assignments.update');
    Route::delete('/assignments/{assignment}', [CourseClassController::class, 'destroyAssignment'])->name('assignments.destroy');
    Route::post('/assignments/{assignment}/bulk-grade', [CourseClassController::class, 'bulkGradeSubmissions'])->name('assignments.bulk-grade');
    Route::post('/submissions/{submission}/grade', [CourseClassController::class, 'gradeSubmission'])->name('submissions.grade');
    Route::post('/courses/{courseClass}/discussions', [CourseClassController::class, 'storeDiscussion'])->name('courses.discussions.store');
    Route::post('/courses/{courseClass}/weights', [CourseClassController::class, 'updateWeights'])->name('courses.weights.update');
    Route::post('/courses/{courseClass}/grades/recalculate', [CourseClassController::class, 'recalculateGrades'])->name('courses.grades.recalculate');
    Route::post('/courses/{courseClass}/grades/lock', [CourseClassController::class, 'lockGrades'])->name('courses.grades.lock');
    Route::post('/grades/{finalGrade}/override', [CourseClassController::class, 'overrideGrade'])->name('grades.override');
    Route::post('/remedials/{remedial}/assign', [CourseClassController::class, 'assignRemedial'])->name('remedials.assign');

    Route::get('/question-bank', [QuestionBankController::class, 'index'])->name('question-bank.index');
    Route::get('/question-bank/template', [QuestionBankController::class, 'downloadImportTemplate'])->name('question-bank.template');
    Route::post('/question-bank/import', [QuestionBankController::class, 'importQuestions'])->name('question-bank.import');
    Route::post('/question-bank', [QuestionBankController::class, 'store'])->name('question-bank.store');
    Route::put('/question-bank/{question}', [QuestionBankController::class, 'update'])->name('question-bank.update');
    Route::delete('/question-bank/{question}', [QuestionBankController::class, 'destroy'])->name('question-bank.destroy');
    Route::post('/courses/{courseClass}/exams', [QuestionBankController::class, 'storeExam'])->name('courses.exams.store');
    Route::put('/exams/{exam}', [QuestionBankController::class, 'updateExam'])->name('exams.update');
    Route::delete('/exams/{exam}', [QuestionBankController::class, 'destroyExam'])->name('exams.destroy');
    Route::get('/exams/{exam}/monitor', [QuestionBankController::class, 'monitorExam'])->name('exams.monitor');
    Route::get('/exams/{exam}/export', [QuestionBankController::class, 'exportExamResults'])->name('exams.export');
    Route::post('/exams/{exam}/token', [QuestionBankController::class, 'updateExamToken'])->name('exams.token.update');
    Route::post('/exams/{exam}/toggle', [QuestionBankController::class, 'toggleExamPublish'])->name('exams.toggle');
    Route::post('/attempts/{attempt}/grade', [QuestionBankController::class, 'gradeEssayAttempt'])->name('attempts.grade');

    Route::get('/library', [LibraryController::class, 'index'])->name('library.index');
    Route::post('/library', [LibraryController::class, 'store'])->name('library.store');
    Route::delete('/library/{resource}', [LibraryController::class, 'destroy'])->name('library.destroy');

    Route::post('/courses/{courseClass}/sessions', [SessionAttendanceController::class, 'storeSession'])->name('courses.sessions.store');
    Route::get('/sessions/{session}', [SessionAttendanceController::class, 'show'])->name('sessions.show');
    Route::post('/sessions/{session}/verify', [SessionAttendanceController::class, 'verify'])->name('sessions.verify');
});

// Wali Kelas
Route::middleware(['auth', 'role:wali-kelas'])->prefix('wali-kelas')->name('homeroom.')->group(function () {
    Route::get('/dashboard', HomeroomDashboardController::class)->name('dashboard');
    Route::post('/leaves/{attendance}/approve', [HomeroomDashboardController::class, 'approveLeave'])->name('leaves.approve');
    Route::post('/attendance/{student}/override', [HomeroomDashboardController::class, 'overrideAttendance'])->name('attendance.override');
    Route::post('/students/{student}/notify-parent', [HomeroomDashboardController::class, 'notifyParent'])->name('students.notify-parent');

    Route::get('/rapor', [RaporController::class, 'index'])->name('rapor.index');
    Route::post('/rapor/generate', [RaporController::class, 'generateLeger'])->name('rapor.generate');
    Route::post('/rapor/publish-all', [RaporController::class, 'publishAll'])->name('rapor.publish-all');
    Route::post('/rapor/import-nilai-mapel', [RaporController::class, 'importSubjectGrades'])->name('rapor.import-grades');
    Route::get('/rapor/template-nilai/{type}', [RaporController::class, 'downloadImportTemplate'])->whereIn('type', ['mapel', 'ekskul'])->name('rapor.import-template');
    Route::get('/rapor/export-setoran-nilai', [RaporController::class, 'exportGradeSubmissions'])->name('rapor.export-submissions');
    Route::get('/rapor/export-setoran-nilai/{courseClass}', [RaporController::class, 'exportCourseClassGrades'])->name('rapor.export-submission-sheet');
    Route::post('/rapor/migrasi-mapel/{courseClass}', [RaporController::class, 'migrateCourseClassPeriod'])->name('rapor.migrate-course-class');
    Route::post('/rapor/tanda-tangan', [RaporController::class, 'updateSignatures'])->name('rapor.signatures.update');
    Route::put('/rapor/{reportCard}', [RaporController::class, 'update'])->name('rapor.update');
    Route::post('/rapor/{reportCard}/publish', [RaporController::class, 'publish'])->name('rapor.publish');
    Route::get('/rapor/{reportCard}/pdf', [RaporController::class, 'downloadPdf'])->name('rapor.pdf');
    Route::get('/siswa/{student}/riwayat', [RaporController::class, 'studentHistory'])->name('students.history');
    Route::post('/nilai/{finalGrade}/perbaiki', [RaporController::class, 'correctGrade'])->name('grades.correct');

    Route::get('/revisi', [HomeroomRevisionController::class, 'index'])->name('revisions.index');
    Route::post('/revisi/approve-batch', [HomeroomRevisionController::class, 'approveBatch'])->name('revisions.approve-batch');
    Route::post('/revisi/{revision}/approve', [HomeroomRevisionController::class, 'approve'])->name('revisions.approve');
    Route::post('/revisi/{revision}/reject', [HomeroomRevisionController::class, 'reject'])->name('revisions.reject');
});

// Buku Leger Spreadsheet Multi-Sheet (Wali Kelas & Admin Sekolah)
Route::middleware(['auth', 'role:wali-kelas,admin-sekolah'])->prefix('wali-kelas')->name('homeroom.')->group(function () {
    Route::get('/leger', [HomeroomLegerController::class, 'index'])->name('leger.index');
    Route::post('/leger', [HomeroomLegerController::class, 'update'])->name('leger.update');
    Route::post('/leger/tambah-mapel', [HomeroomLegerController::class, 'addSubjectColumn'])->name('leger.add-subject');
    Route::get('/leger/ekspor', [HomeroomLegerController::class, 'exportExcel'])->name('leger.export');
});

// Modul P5 (Wali Kelas, Koordinator/Fasilitator Guru Mapel, Kajur, Admin Sekolah)
Route::middleware(['auth', 'role:wali-kelas,guru-mapel,kepala-jurusan,admin-sekolah'])->prefix('wali-kelas')->name('homeroom.')->group(function () {
    Route::get('/p5', [RaporController::class, 'index'])->name('p5.index');
    Route::post('/p5/projects', [RaporController::class, 'storeP5Project'])->name('p5.store');
    Route::put('/p5/projects/{project}', [RaporController::class, 'updateP5Project'])->name('p5.update');
    Route::delete('/p5/projects/{project}', [RaporController::class, 'destroyP5Project'])->name('p5.destroy');
    Route::post('/p5/projects/{project}/assess', [RaporController::class, 'storeP5Assessment'])->name('p5.assess');
    Route::get('/p5/students/{student}/pdf', [RaporController::class, 'downloadP5Pdf'])->name('p5.pdf');
});

// Guru Piket & BK
Route::middleware(['auth', 'role:guru-piket'])->prefix('piket')->name('piket.')->group(function () {
    Route::get('/dashboard', [PiketDashboardController::class, 'index'])->name('dashboard');
    Route::post('/gate-passes', [PiketDashboardController::class, 'storeGatePass'])->name('gate-passes.store');
    Route::delete('/gate-passes/{gatePass}', [PiketDashboardController::class, 'destroyGatePass'])->name('gate-passes.destroy');
    Route::post('/late-arrival', [PiketDashboardController::class, 'recordLateArrival'])->name('late-arrival.store');
    Route::post('/discipline', [PiketDashboardController::class, 'storeDiscipline'])->name('discipline.store');
    Route::delete('/discipline/{disciplineRecord}', [PiketDashboardController::class, 'destroyDiscipline'])->name('discipline.destroy');
    Route::get('/students/{student}/summon-pdf', [PiketDashboardController::class, 'summonLetterPdf'])->name('summon.pdf');
    Route::post('/students/{student}/summon-pdf', [PiketDashboardController::class, 'issueSummonLetterPdf'])->name('summon.issue');
});

// Siswa (Mobile-First & PWA)
Route::middleware(['auth', 'role:siswa'])->prefix('siswa')->name('student.')->group(function () {
    Route::get('/beranda', StudentHomeController::class)->name('home');
    Route::get('/jadwal', StudentScheduleController::class)->name('schedule');
    Route::get('/belajar', [StudentCourseController::class, 'index'])->name('courses.index');
    Route::get('/belajar/{courseClass}', [StudentCourseController::class, 'show'])->name('courses.show');
    Route::post('/materials/{material}/complete', [StudentCourseController::class, 'completeMaterial'])->name('materials.complete');
    Route::post('/assignments/{assignment}/submit', [StudentCourseController::class, 'submitAssignment'])->name('assignments.submit');
    Route::post('/belajar/{courseClass}/discussions', [StudentCourseController::class, 'storeDiscussion'])->name('courses.discussions.store');

    Route::get('/presensi', [StudentAttendanceController::class, 'index'])->name('attendance.index');
    Route::post('/presensi/checkin', [StudentAttendanceController::class, 'checkIn'])->name('attendance.checkin');
    Route::post('/presensi/checkout', [StudentAttendanceController::class, 'checkOut'])->name('attendance.checkout');
    Route::post('/presensi/izin', [StudentAttendanceController::class, 'submitLeaveRequest'])->name('attendance.leave');
    Route::post('/presensi/scan-qr', [StudentAttendanceController::class, 'scanClassQr'])->name('attendance.scan-qr')->middleware('throttle:15,1');

    Route::get('/ujian', [StudentExamController::class, 'index'])->name('exams.index');
    Route::post('/ujian/{exam}/start', [StudentExamController::class, 'start'])->name('exams.start')->middleware('throttle:15,1');
    Route::get('/ujian/attempt/{attempt}', [StudentExamController::class, 'attempt'])->name('exams.attempt');

    Route::get('/portofolio', [StudentPortfolioController::class, 'index'])->name('portfolio');
    Route::post('/portofolio/{submission}/toggle', [StudentPortfolioController::class, 'togglePortfolio'])->name('portfolio.toggle');
    Route::post('/revisi/biodata', [StudentRevisionController::class, 'storeBiodata'])->name('revisions.biodata')->middleware('throttle:15,1');
    Route::post('/revisi/nilai', [StudentRevisionController::class, 'storeGrade'])->name('revisions.grade')->middleware('throttle:15,1');
    Route::get('/p5/pdf', [StudentPortfolioController::class, 'downloadP5Pdf'])->name('p5.pdf');
    Route::get('/rapor/{reportCard}/pdf', [StudentPortfolioController::class, 'downloadRapor'])->name('rapor.pdf');
    Route::get('/sertifikat/{certificate}/pdf', [StudentPortfolioController::class, 'downloadCertificate'])->name('certificates.pdf');
});

// Orang Tua / Wali
Route::middleware(['auth', 'role:orang-tua'])->prefix('orang-tua')->name('parent.')->group(function () {
    Route::get('/dashboard', ParentDashboardController::class)->name('dashboard');
    Route::get('/rapor/{reportCard}/pdf', [ParentDashboardController::class, 'downloadRapor'])->name('rapor.pdf');
    Route::get('/p5/{student}/pdf', [ParentDashboardController::class, 'downloadP5Pdf'])->name('p5.pdf');
});
