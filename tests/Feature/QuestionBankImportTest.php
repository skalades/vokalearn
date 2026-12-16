<?php

namespace Tests\Feature;

use App\Exports\QuestionBankTemplateExport;
use App\Models\CourseClass;
use App\Models\LearningObjective;
use App\Models\QuestionBank;
use App\Models\Subject;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

class QuestionBankImportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_teacher_can_view_import_card_and_download_xlsx_and_csv_templates(): void
    {
        $guru = User::where('email', 'herdi@smkn2garut.vokalearn.id')->firstOrFail();
        $siswa = User::where('email', 'siswa@smkn2garut.vokalearn.id')->firstOrFail();
        app(TenantContext::class)->setSchool($guru->school);

        $this->actingAs($guru)
            ->get(route('teacher.question-bank.index'))
            ->assertOk()
            ->assertSee('Import Massal Bank Soal')
            ->assertSee('Template .xlsx')
            ->assertSee('Template .csv');

        $xlsxResponse = $this->actingAs($guru)
            ->get(route('teacher.question-bank.template', ['format' => 'xlsx']))
            ->assertOk();
        $this->assertStringContainsString('template-import-bank-soal.xlsx', (string) $xlsxResponse->headers->get('content-disposition'));

        $csvResponse = $this->actingAs($guru)
            ->get(route('teacher.question-bank.template', ['format' => 'csv']))
            ->assertOk();
        $this->assertStringContainsString('template-import-bank-soal.csv', (string) $csvResponse->headers->get('content-disposition'));

        $this->actingAs($siswa)
            ->get(route('teacher.question-bank.template'))
            ->assertForbidden();
    }

    public function test_teacher_can_import_all_five_question_types_from_csv_and_xlsx_template(): void
    {
        $guru = User::where('email', 'herdi@smkn2garut.vokalearn.id')->firstOrFail();
        app(TenantContext::class)->setSchool($guru->school);

        $courseClass = CourseClass::whereHas('subject', fn ($q) => $q->where('code', 'GP-TOPO-10'))->firstOrFail();
        $subject = $courseClass->subject;

        $objective = LearningObjective::firstOrCreate(
            [
                'school_id' => $guru->school_id,
                'subject_id' => $subject->id,
                'code' => 'TP-IMP-01',
            ],
            [
                'grade_level' => 10,
                'title' => 'Pengenalan Theodolit & K3',
                'type' => 'TP',
            ]
        );

        $csvRows = [
            ['tipe_soal', 'pertanyaan', 'opsi_a', 'opsi_b', 'opsi_c', 'opsi_d', 'opsi_e', 'kunci_jawaban', 'bobot_poin', 'tingkat', 'kode_tp', 'kode_mapel', 'code_snippet'],
            ['pg', 'Soal PG Import', 'Opsi Satu', 'Opsi Dua', 'Opsi Tiga', '', '', 'b', '10', '10', 'TP-IMP-01', '', ''],
            ['pg_kompleks', 'Soal PGK Import', 'Komp A', 'Komp B', 'Komp C', '', '', 'A;C', '15', 'XI', '', '', ''],
            ['benar_salah', 'Soal BS Import', '', '', '', '', '', 'salah', '5', '', '', '', ''],
            ['isian_singkat', 'Soal Isian Import', '', '', '', '', '', 'Theodolit', '10', '', '', '', ''],
            ['esai', 'Soal Esai Import', '', '', '', '', '', '', '25', '', '', '', 'SELECT * FROM survey;'],
        ];

        $csvContent = collect($csvRows)->map(function (array $row) {
            $handle = fopen('php://temp', 'r+');
            fputcsv($handle, $row);
            rewind($handle);
            $line = stream_get_contents($handle);
            fclose($handle);

            return rtrim((string) $line, "\r\n");
        })->implode("\n");

        $csvFile = UploadedFile::fake()->createWithContent('bank-soal.csv', $csvContent);

        $this->actingAs($guru)
            ->post(route('teacher.question-bank.import'), [
                'subject_id' => $subject->id,
                'grade_level' => 10,
                'needs_review' => 1,
                'file' => $csvFile,
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'Import Bank Soal selesai: 5 soal berhasil ditambahkan.')
            ->assertSessionMissing('import_errors');

        $pg = QuestionBank::where('question_text', 'Soal PG Import')->firstOrFail();
        $this->assertSame('pg', $pg->question_type);
        $this->assertSame(['A' => 'Opsi Satu', 'B' => 'Opsi Dua', 'C' => 'Opsi Tiga'], $pg->options);
        $this->assertSame(['value' => 'B'], $pg->correct_answer);
        $this->assertSame($objective->id, $pg->learning_objective_id);
        $this->assertSame('draft', $pg->review_status);

        $pgk = QuestionBank::where('question_text', 'Soal PGK Import')->firstOrFail();
        $this->assertSame(11, $pgk->grade_level);
        $this->assertSame(['value' => ['A', 'C']], $pgk->correct_answer);

        $bs = QuestionBank::where('question_text', 'Soal BS Import')->firstOrFail();
        $this->assertSame(['Benar' => 'Benar', 'Salah' => 'Salah'], $bs->options);
        $this->assertSame(['value' => 'Salah'], $bs->correct_answer);

        $isian = QuestionBank::where('question_text', 'Soal Isian Import')->firstOrFail();
        $this->assertSame(['value' => 'Theodolit'], $isian->correct_answer);

        $esai = QuestionBank::where('question_text', 'Soal Esai Import')->firstOrFail();
        $this->assertNull($esai->correct_answer);
        $this->assertSame('SELECT * FROM survey;', $esai->code_snippet);

        // Round-trip import of the generated .xlsx template itself
        $xlsxBinary = Excel::raw(new QuestionBankTemplateExport(12), ExcelWriter::XLSX);
        $xlsxFile = UploadedFile::fake()->createWithContent('template-bank-soal.xlsx', $xlsxBinary);

        $beforeCount = QuestionBank::where('subject_id', $subject->id)->count();

        $this->actingAs($guru)
            ->post(route('teacher.question-bank.import'), [
                'subject_id' => $subject->id,
                'grade_level' => 12,
                'file' => $xlsxFile,
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'Import Bank Soal selesai: 5 soal berhasil ditambahkan.');

        $this->assertSame($beforeCount + 5, QuestionBank::where('subject_id', $subject->id)->count());
    }

    public function test_import_skips_invalid_rows_without_aborting_valid_rows_and_enforces_subject_authorization(): void
    {
        $guru = User::where('email', 'herdi@smkn2garut.vokalearn.id')->firstOrFail();
        $wali = User::where('email', 'walikelas@smkn2garut.vokalearn.id')->firstOrFail();
        app(TenantContext::class)->setSchool($guru->school);

        $ownedSubject = CourseClass::where('teacher_id', $guru->teacher->id)->firstOrFail()->subject;

        $otherSubject = Subject::create([
            'school_id' => $guru->school_id,
            'major_id' => $ownedSubject->major_id,
            'code' => 'OTH-99',
            'name' => 'Mapel Guru Lain',
            'grade_level' => 10,
            'category' => 'umum',
            'default_weekly_jp' => 2,
            'kktp' => 75,
        ]);

        // Unrelated teacher cannot post import for a subject they don't teach
        $dummyCsv = UploadedFile::fake()->createWithContent(
            'unauth.csv',
            "tipe_soal,pertanyaan,opsi_a,opsi_b,kunci_jawaban\npg,Tes,Ya,Tidak,A"
        );
        $this->actingAs($wali)
            ->post(route('teacher.question-bank.import'), [
                'subject_id' => $ownedSubject->id,
                'grade_level' => 10,
                'file' => $dummyCsv,
            ])
            ->assertForbidden();

        // Mixed valid & invalid rows
        $csvContent = implode("\n", [
            'tipe_soal,pertanyaan,opsi_a,opsi_b,kunci_jawaban,kode_tp,kode_mapel',
            'pg,"Soal Valid 1",Alpha,Beta,A,,',
            'pg,"Soal Kunci Kosong",Alpha,Beta,E,,',
            'pg,"Soal TP Salah",Alpha,Beta,A,TP-TIDAK-ADA,',
            'pg,"Soal Mapel Lain",Alpha,Beta,A,,OTH-99',
            'benar_salah,"Soal BS Valid",,,b,,',
        ]);

        $mixedFile = UploadedFile::fake()->createWithContent('mixed.csv', $csvContent);

        $response = $this->actingAs($guru)
            ->post(route('teacher.question-bank.import'), [
                'subject_id' => $ownedSubject->id,
                'grade_level' => 10,
                'file' => $mixedFile,
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'Import Bank Soal selesai: 2 soal berhasil ditambahkan. 3 baris dilewati karena tidak valid.')
            ->assertSessionHas('import_errors');

        $importErrors = session('import_errors');
        $this->assertCount(3, $importErrors);
        $this->assertDatabaseHas('question_banks', ['question_text' => 'Soal Valid 1', 'review_status' => 'approved']);
        $this->assertDatabaseHas('question_banks', ['question_text' => 'Soal BS Valid', 'question_type' => 'benar_salah']);
        $this->assertDatabaseMissing('question_banks', ['question_text' => 'Soal Kunci Kosong']);
        $this->assertDatabaseMissing('question_banks', ['question_text' => 'Soal Mapel Lain']);
    }
}
