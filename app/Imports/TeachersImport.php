<?php

namespace App\Imports;

use App\Models\Teacher;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class TeachersImport implements ToCollection, WithChunkReading, WithHeadingRow
{
    public int $imported = 0;

    /** @var array<int, string> */
    public array $errors = [];

    /** @var array<string, string> */
    protected array $passwordHashMemo = [];

    protected int $currentRow = 1;

    public function __construct(protected int $schoolId) {}

    public function chunkSize(): int
    {
        return 200;
    }

    public function collection(Collection $rows): void
    {
        $allowedRoles = ['guru-mapel', 'wali-kelas', 'kepala-jurusan', 'guru-piket', 'kepala-sekolah'];

        foreach ($rows as $row) {
            $this->currentRow++;
            $rowNum = $this->currentRow;
            $data = collect($row)->mapWithKeys(fn ($v, $k) => [strtolower(trim((string) $k)) => trim((string) $v)]);

            $name = (string) ($data['nama'] ?? $data['name'] ?? '');
            $email = strtolower((string) ($data['email'] ?? ''));
            $nip = (string) ($data['nip'] ?? '');
            $nuptk = (string) ($data['nuptk'] ?? '');
            $role = strtolower((string) ($data['role'] ?? $data['peran'] ?? 'guru-mapel'));
            $phoneWa = (string) ($data['no_hp'] ?? $data['phone_wa'] ?? '');
            $specialization = (string) ($data['bidang'] ?? $data['specialization'] ?? '');

            if ($name === '' && $email === '' && $nip === '') {
                continue;
            }

            if (! in_array($role, $allowedRoles, true)) {
                $role = 'guru-mapel';
            }

            if ($name === '' || $email === '') {
                $this->errors[] = "Baris {$rowNum}: Nama atau Email kosong.";

                continue;
            }

            if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $this->errors[] = "Baris {$rowNum} ({$name}): Format email '{$email}' tidak valid.";

                continue;
            }

            if (User::withoutGlobalScopes()->where('email', $email)->exists()) {
                $this->errors[] = "Baris {$rowNum} ({$name}): Email {$email} sudah terdaftar.";

                continue;
            }

            if ($nip !== '' && Teacher::withoutGlobalScopes()->where('school_id', $this->schoolId)->where('nip', $nip)->exists()) {
                $this->errors[] = "Baris {$rowNum} ({$name}): NIP {$nip} sudah terdaftar.";

                continue;
            }

            $rawPassword = $nip !== '' ? $nip : 'password';
            $hashedPassword = $this->passwordHashMemo[$rawPassword] ??= Hash::make($rawPassword);

            DB::transaction(function () use ($name, $email, $nip, $nuptk, $role, $phoneWa, $specialization, $hashedPassword) {
                $user = User::create([
                    'school_id' => $this->schoolId,
                    'name' => $name,
                    'email' => $email,
                    'password' => $hashedPassword,
                    'role' => $role,
                    'phone_wa' => $phoneWa ?: null,
                ]);

                if ($role !== 'kepala-sekolah') {
                    Teacher::create([
                        'school_id' => $this->schoolId,
                        'user_id' => $user->id,
                        'nip' => $nip ?: null,
                        'nuptk' => $nuptk ?: null,
                        'specialization' => $specialization ?: null,
                    ]);
                }
            });

            $this->imported++;
        }
    }
}
