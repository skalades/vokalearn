<?php

namespace App\Imports;

use App\Models\AcademicYear;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class StudentsImport implements ToCollection, WithChunkReading, WithHeadingRow
{
    public int $imported = 0;

    /** @var array<int, string> */
    public array $errors = [];

    /** @var array<string, string> */
    protected array $passwordHashMemo = [];

    protected int $currentRow = 1;

    public function __construct(
        protected int $schoolId,
        protected ?AcademicYear $activeYear = null
    ) {}

    public function chunkSize(): int
    {
        return 200;
    }

    public function collection(Collection $rows): void
    {
        $school = School::find($this->schoolId);
        $activeCount = Student::withoutGlobalScopes()
            ->where('school_id', $this->schoolId)
            ->where('status', 'aktif')
            ->count();

        foreach ($rows as $row) {
            $this->currentRow++;
            $rowNum = $this->currentRow;
            $data = collect($row)->mapWithKeys(fn ($v, $k) => [strtolower(trim((string) $k)) => trim((string) $v)]);

            $name = (string) ($data['nama'] ?? $data['name'] ?? '');
            $nisn = (string) ($data['nisn'] ?? '');
            $nis = (string) ($data['nis'] ?? $data['nipd'] ?? $nisn);
            $className = (string) ($data['kelas'] ?? $data['rombel'] ?? '');
            $email = strtolower((string) ($data['email'] ?? ''));
            if ($email === '' && $nisn !== '') {
                $email = strtolower("{$nisn}@siswa.vokalearn.id");
            }
            $parentWa = (string) ($data['no_hp_ortu'] ?? $data['parent_phone_wa'] ?? '');
            $parentEmail = strtolower(trim((string) ($data['email_ortu'] ?? $data['parent_email'] ?? '')));
            $parentName = trim((string) ($data['nama_ortu'] ?? $data['parent_name'] ?? ''));

            if ($name === '' && $nisn === '' && $className === '') {
                continue;
            }

            if ($name === '' || $nisn === '') {
                $this->errors[] = "Baris {$rowNum}: Nama atau NISN kosong.";

                continue;
            }

            if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $this->errors[] = "Baris {$rowNum} ({$name}): Format email '{$email}' tidak valid.";

                continue;
            }

            if ($school && $school->max_students > 0 && ($activeCount + $this->imported) >= $school->max_students) {
                $this->errors[] = "Baris {$rowNum}: Kuota siswa aktif sekolah ({$school->max_students}) penuh.";

                continue;
            }

            if (Student::withoutGlobalScopes()->where('nisn', $nisn)->exists() || User::withoutGlobalScopes()->where('email', $email)->exists()) {
                $this->errors[] = "Baris {$rowNum} ({$name}): NISN {$nisn} atau email {$email} sudah terdaftar.";

                continue;
            }

            if ($className === '') {
                $this->errors[] = "Baris {$rowNum} ({$name}): Kolom kelas/rombel wajib diisi.";

                continue;
            }

            $schoolClass = SchoolClass::withoutGlobalScopes()
                ->where('school_id', $this->schoolId)
                ->where('name', $className)
                ->first();

            if (! $schoolClass) {
                $this->errors[] = "Baris {$rowNum} ({$name}): Kelas/rombel '{$className}' tidak ditemukan di sekolah ini.";

                continue;
            }

            $initialHash = $this->passwordHashMemo[$nisn] ??= Hash::make($nisn);

            DB::transaction(function () use ($name, $email, $nis, $nisn, $schoolClass, $parentWa, $parentEmail, $parentName, $initialHash) {
                $parentId = null;
                if ($parentEmail !== '' && filter_var($parentEmail, FILTER_VALIDATE_EMAIL)) {
                    $existingParent = User::where('email', $parentEmail)->first();
                    if ($existingParent && $existingParent->role === 'orang-tua' && (int) $existingParent->school_id === $this->schoolId) {
                        $parentId = $existingParent->id;
                    } elseif (! $existingParent) {
                        $parent = User::create([
                            'school_id' => $this->schoolId,
                            'name' => $parentName !== '' ? $parentName : "Orang Tua {$name}",
                            'email' => $parentEmail,
                            'password' => $initialHash,
                            'role' => 'orang-tua',
                            'phone_wa' => $parentWa ?: null,
                        ]);
                        $parentId = $parent->id;
                    }
                }

                $user = User::create([
                    'school_id' => $this->schoolId,
                    'name' => $name,
                    'email' => $email,
                    'password' => $initialHash,
                    'role' => 'siswa',
                ]);

                $student = Student::create([
                    'school_id' => $this->schoolId,
                    'user_id' => $user->id,
                    'major_id' => $schoolClass->major_id,
                    'current_class_id' => $schoolClass->id,
                    'parent_user_id' => $parentId,
                    'nis' => $nis,
                    'nisn' => $nisn,
                    'entry_year' => now()->year,
                    'status' => 'aktif',
                    'parent_phone_wa' => $parentWa ?: null,
                ]);

                if ($this->activeYear) {
                    StudentEnrollment::create([
                        'school_id' => $this->schoolId,
                        'academic_year_id' => $this->activeYear->id,
                        'student_id' => $student->id,
                        'class_id' => $schoolClass->id,
                        'status' => 'aktif',
                    ]);
                }
            });

            $this->imported++;
        }
    }
}
