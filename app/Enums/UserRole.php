<?php

namespace App\Enums;

enum UserRole: string
{
    case SuperAdmin = 'super-admin';
    case AdminSekolah = 'admin-sekolah';
    case KepalaSekolah = 'kepala-sekolah';
    case KepalaJurusan = 'kepala-jurusan';
    case WaliKelas = 'wali-kelas';
    case GuruPiket = 'guru-piket';
    case GuruMapel = 'guru-mapel';
    case Siswa = 'siswa';
    case OrangTua = 'orang-tua';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Admin',
            self::AdminSekolah => 'Admin Sekolah',
            self::KepalaSekolah => 'Kepala Sekolah',
            self::KepalaJurusan => 'Kepala Jurusan',
            self::WaliKelas => 'Wali Kelas',
            self::GuruPiket => 'Guru Piket / BK',
            self::GuruMapel => 'Guru Mapel',
            self::Siswa => 'Siswa',
            self::OrangTua => 'Orang Tua / Wali',
        };
    }
}
