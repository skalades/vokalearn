# Product Requirements Document (PRD)
## VokaLearn — Learning Management System (LMS) SMK Multi-Sekolah

| Atribut | Nilai |
|---|---|
| **Aplikasi** | **VokaLearn** |
| **Versi** | 1.0.0-Draft |
| **Tipe Sistem** | Web Application & PWA (Single Database Scoped Multi-Tenancy) |
| **Target Pengguna** | Super Admin, Admin Sekolah, Kepala Sekolah, Kepala Jurusan (Kajur), Wali Kelas, Guru Piket / BK, Guru Mapel, Siswa, Orang Tua/Wali, Publik |
| **Stack Inti** | Laravel 11 (PHP 8.2+), MySQL 8.0, Blade & Livewire 3, Tailwind CSS, DomPDF, WhatsApp Gateway |
| **Prinsip Arsitektur** | **Scalable** (`school_id` scoping & chunked jobs), **Modular** (Service Layer), **Maintainable** (SRP & DB Transactions), **Konsisten UI** (Reusable Blade Components) |
| **Ekosistem Terkait** | **VokaTrack** (Sistem Presensi, Jurnal & Sertifikasi PKL SMK) |

---

## 1. Definisi & Ruang Lingkup

**VokaLearn** adalah platform *Learning Management System* (LMS) yang dirancang khusus untuk kebutuhan **Sekolah Menengah Kejuruan (SMK)** dengan arsitektur *multi-tenant* dalam satu basis data bersama. Sistem ini menjembatani pembelajaran teori (~30%) dan praktik kejuruan (~70%) secara terstruktur, sekaligus disiapkan untuk terintegrasi dengan ekosistem **VokaTrack**.

### 1.1 Batasan Sistem
- **Multi-Tenant (`school_id`)**: Satu instalasi melayani banyak SMK. Seluruh data akademik terisolasi ketat melalui global scope `BelongsToSchool` dan middleware `IdentifyTenant`.
- **Antarmuka Adaptif**:
  - **Siswa**: *Mobile-First* (viewport 360–430px) & PWA dengan navigasi cepat ke jadwal hari ini, materi, tugas, dan ujian.
  - **Pengelola (Guru, Kajur, Admin, Kepsek)**: Antarmuka *Desktop Multi-Panel* dengan tabel data, filter jurusan/kelas, dan *bulk action*.
- **Integritas Waktu**: Seluruh batas waktu tugas (*deadline*), durasi ujian CBT, dan presensi kelas mengacu pada waktu server sesuai zona waktu sekolah (WIB/WITA/WIT).
- **Kompatibilitas Master Data**: Struktur `schools`, `majors`, `classes`, `teachers`, dan `students` dirancang selaras dengan **VokaTrack** agar siap dihubungkan melalui SSO atau sinkronisasi API di masa depan.

---

## 2. Matriks Peran & Hak Akses (RBAC)

| Peran | Ruang Lingkup | Hak Akses Utama |
|---|---|---|
| **Super Admin** | Lintas Sekolah (Platform) | 1. Registrasi, aktivasi, dan penonaktifan sekolah.<br>2. Manajemen paket/kuota sekolah (batas siswa & storage).<br>3. Monitoring agregat platform & impersonasi Admin Sekolah. |
| **Admin Sekolah** | Satu Sekolah (`school_id`) | 1. Konfigurasi identitas sekolah (logo, kop, TTD kepsek, zona waktu).<br>2. Master data: Tahun Ajaran, Semester, Jurusan, Kelas, Mapel, Jadwal.<br>3. CRUD & Import CSV/Excel akun Guru, Kajur, Siswa, dan Orang Tua.<br>4. Kalender libur akademik & broadcast pengumuman sekolah. |
| **Kepala Sekolah** | Satu Sekolah (`school_id`) | 1. Dashboard analitik eksekutif (progres mengajar, keaktifan siswa, rata-rata nilai).<br>2. Rekap presensi kelas & laporan akademik berkala (PDF/Excel). |
| **Kepala Jurusan (Kajur)** | Satu Jurusan (`major_id`) | 1. Monitoring ketercapaian CP/TP dan kelulusan kompetensi di jurusannya.<br>2. Review bank soal kejuruan & nilai praktik UKK/jurusan.<br>3. Persetujuan penerbitan E-Sertifikat kompetensi jurusan. |
| **Wali Kelas** | Kelas Perwalian (`class_id`) | 1. Monitoring **Presensi Masuk Sekolah** vs **Verifikasi Guru Mapel** (deteksi anomali bolos).<br>2. Verifikasi & approval pengajuan Izin/Sakit harian siswa kelasnya.<br>3. Tindak lanjut kedisiplinan & notifikasi WhatsApp ke orang tua.<br>4. Monitoring rekap nilai seluruh mapel, catatan sikap, dan cetak rapor/leger kelas. |
| **Guru Piket / BK** | Satu Sekolah (`school_id`) | 1. Mencatat siswa terlambat di gerbang & menerbitkan **Izin Keluar / Pulang Awal** (`gate_passes`).<br>2. Mengelola poin pelanggaran kedisiplinan (akumulasi bolos/terlambat) & catatan pembinaan BK.<br>3. Mencetak surat panggilan orang tua otomatis. |
| **Guru Mapel** | Kelas & Mapel Diampu | 1. Mengelola modul belajar (teks, PDF, video, link) & pemetaan CP/TP.<br>2. Membuat tugas teori & tugas praktik (dengan rubrik kejuruan).<br>3. Mengelola Bank Soal & menyelenggarakan ujian CBT.<br>4. **Verifikasi ulang kehadiran siswa** di kelas/bengkel (menandai siswa yang bolos mapel).<br>5. Penilaian, remedial otomatis, forum diskusi, dan rekap nilai bobot. |
| **Siswa** | Data & Kelas Pribadi | 1. Mengakses materi belajar & memantau progres per modul.<br>2. Mengumpulkan tugas teori/praktik (foto/video terkompresi/dokumen).<br>3. Mengikuti kuis & ujian CBT.<br>4. Melakukan presensi kelas (scan QR dinamis).<br>5. Melihat nilai, status remedial, portofolio karya, dan download E-Sertifikat. |
| **Orang Tua / Wali** | Siswa Terkait | 1. Melihat ringkasan kehadiran, tunggakan tugas, dan nilai anak.<br>2. Menerima notifikasi WhatsApp otomatis jika anak Alfa / tugas lewat tenggat. |
| **Publik** | Terbatas (Verifikasi) | 1. Validasi keaslian E-Sertifikat kompetensi & portofolio siswa via QR Code. |

---

## 3. Spesifikasi Fungsional

### 3.1 Manajemen Multi-Sekolah (Super Admin)
- **[F-01] Administrasi Tenant Sekolah**: Pendaftaran sekolah baru (NPSN unik, nama, alamat, kontak) otomatis membuat akun `admin_sekolah` awal dan `school_settings` default dalam satu `DB::transaction()`. Sekolah non-aktif (`is_active = false`) memblokir seluruh login penggunanya.
- **[F-02] Kuota & Monitoring Platform**: Pemantauan jumlah siswa aktif, penggunaan storage media per sekolah, serta fitur impersonasi untuk dukungan teknis.

### 3.2 Master Akademik & Kurikulum Vokasi (Admin Sekolah)
- **[F-03] Tahun Ajaran, Jurusan (3 & 4 Tahun), Kelas & Mapel**:
  - Pengelolaan struktur akademik SMK beserta pengelompokan mapel **Umum** dan **Kejuruan**.
  - **Skema Jurusan 3 Tahun & 4 Tahun**: Setiap jurusan memiliki atribut `program_duration_years` (`3` atau `4` tahun). Jurusan 3 tahun mencakup tingkat **X, XI, XII** (`10–12`), sedangkan jurusan 4 tahun (misal Geologi Pertambangan, Elektronika Industri, dll.) mencakup tingkat **X, XI, XII, XIII** (`10–13`). Proses kenaikan kelas dan kelulusan otomatis mengikuti durasi program jurusan masing-masing.
- **[F-03B] Pembagian Tugas Mengajar (Teaching Assignment) & Penjadwalan Jam (JP)**:
  - **Master Slot Jam Pelajaran (`lesson_slots`)**: Admin mengatur slot jam sekolah per hari (contoh: JP 1 `07:00–07:45`, JP 2 `07:45–08:30`, slot Istirahat, dan jadwal khusus hari Jumat).
  - **Pembagian Mengajar (`course_classes`)**: Pemetaan Guru ke Kelas & Mapel dengan alokasi `weekly_jp` (total Jam Pelajaran per minggu, dapat dipisah porsi teori/praktik) serta dukungan **Team Teaching** (`co_teacher_id`) untuk kelas praktik bengkel/lab.
  - **Penjadwalan Anti-Bentrok (`class_schedules`)**: Penempatan jadwal per hari berdasarkan rentang slot JP dan ruang/bengkel (`room_name`), dilengkapi validasi otomatis **anti-bentrok guru**, **anti-bentrok ruangan**, dan kontrol pemenuhan kuota `weekly_jp`.
- **[F-03C] Pergantian Tahun Ajaran, Kenaikan Kelas & Kelulusan**:
  - **Riwayat Kelas (`student_enrollments`)**: Penempatan siswa di kelas dicatat per `academic_year_id` (tidak menimpa data tahun sebelumnya), sehingga riwayat presensi, nilai, ujian, dan rapor tahun ajaran lama tetap utuh (*immutable history*).
  - **Promotion Wizard (Menyesuaikan Jurusan 3 & 4 Tahun)**:
    - Tingkat X (`10`) → naik ke XI (`11`); Tingkat XI (`11`) → naik ke XII (`12`).
    - Tingkat XII (`12`) pada jurusan **3 tahun** → berstatus `Lulus (Alumni)`; pada jurusan **4 tahun** → naik ke Tingkat XIII (`13`).
    - Tingkat XIII (`13`) → berstatus `Lulus (Alumni)`.
    - Mendukung pengecualian **Tinggal Kelas** / **Mutasi**, *bulk mapping* kelas asal ke kelas tujuan, dan *clone* struktur jadwal/mapel tahun sebelumnya.
  - **Mode Alumni**: Siswa yang sudah `Lulus` tetap dapat login dengan akses *read-only* untuk mengunduh transkrip, portofolio karya, dan E-Sertifikat.
- **[F-04] Import Massal Pengguna**: Import data Guru dan Siswa via `.xlsx`/`.csv` dengan validasi duplikasi NISN/NIP/Email dan pelaporan baris gagal tanpa menggagalkan baris yang valid.
- **[F-04B] Kompatibilitas Template Dapodik & e-Rapor SMK**: Format import siswa/guru/rombongan belajar mendukung template ekspor **Dapodik**, serta hasil nilai akhir dapat diekspor ke format template **e-Rapor SMK**.
- **[F-05] Pemetaan Kurikulum (CP, TP & KKTP)**: Admin/Kajur/Guru dapat mendefinisikan **Capaian Pembelajaran (CP)**, **Tujuan Pembelajaran (TP)**, dan **Kriteria Ketercapaian Tujuan Pembelajaran (KKTP)** per mapel dan tingkat kelas.

### 3.3 Kelas, Materi & Progres Belajar (Guru & Siswa)
- **[F-06] Manajemen Kelas & Modul (Learning Path)**:
  - Satu kelas pembelajaran (`course_classes`) memetakan: `academic_year_id`, `class_id`, `subject_id`, `teacher_id`.
  - Materi disusun per **Bab/Topik** dan **Sub-Materi** (Rich Text, PDF, Slide, Embed Video YouTube/Drive, atau Link Eksternal).
  - Mendukung mode **Prerequisite (Berurutan)**: siswa wajib menandai selesai / lulus kuis modul sebelumnya sebelum membuka modul berikutnya (opsional per bab).
- **[F-07] Forum Diskusi Kelas**: Ruang tanya-jawab terstruktur per bab/materi antara guru dan siswa.
- **[F-06B] E-Library / Bank Bahan Ajar Jurusan**: Repositori terpusat modul ajar, LKPD, dan buku paket digital per jurusan/tingkat agar guru serumpun dapat berbagi materi dan siswa dapat mengaksesnya lintas kelas.

### 3.4 Tugas Teori & Praktik Kejuruan (Guru & Siswa)
- **[F-08] Penugasan & Rubrik Praktik**:
  - Guru memilih tipe tugas: **Teori** (dokumen/teks) atau **Praktik Kejuruan** (foto/video hasil kerja bengkel/lab + rubrik penilaian multi-aspek seperti *Persiapan Alat, K3, Proses Kerja, Hasil Akhir*).
  - Pengaturan batas waktu (*deadline*), izin pengumpulan terlambat (*allow_late* dengan penalti opsional), dan kompresi gambar/media di sisi klien sebelum upload.
  - Guru dapat melakukan *grading* satuan maupun *bulk grading* dengan catatan umpan balik.

### 3.5 Bank Soal & Ujian CBT (Guru & Siswa)
- **[F-09] Bank Soal Terstruktur**: Penyimpanan soal per mapel, tingkat kelas, dan TP. Mendukung tipe: Pilihan Ganda, Pilihan Ganda Kompleks, Benar/Salah, Isian Singkat, dan Esai, lengkap dengan dukungan gambar, *code snippet*, alur review soal (`draft | approved | revision`) oleh Kajur, serta **Import Massal Soal (`.xlsx`/`.csv`)** dengan template resmi dan validasi per baris.
- **[F-10] Penyelenggaraan Ujian CBT (Kuis, ASTS, ASAS, UKK & Susulan)**:
  - Mendukung tipe asesmen Kurikulum Merdeka: **Kuis/Sumatif**, **ASTS** (*Asesmen Sumatif Tengah Semester*), **ASAS** (*Asesmen Sumatif Akhir Semester*), **UKK**, dan **Remedial** (serta kompatibilitas alias `pts`/`pas`).
  - Konfigurasi: durasi timer, jadwal buka/tutup, token ujian (4–6 karakter alfanumerik), batas percobaan (*max_attempts*), acak urutan soal, acak opsi jawaban, dan penanda **Ujian Susulan (`is_makeup`)** bagi siswa sakit/izin/sedang PKL (nilai penuh 0–100).
  - **Bulk Publish Kelas Paralel**: Guru dapat menerbitkan paket ujian yang sama sekaligus ke beberapa kelas paralel yang diampu (dengan pilihan token acak unik per kelas atau token bersama).
  - **Auto-Grading**: Soal objektif dinilai otomatis oleh sistem saat submit; soal esai masuk antrean koreksi guru.
  - **Anti-Cheat Ringan**: Deteksi pindah tab/kehilangan fokus (*tab-switch counter*) yang tercatat di log pengawas/guru.
- **[F-10B] Monitoring Pengawas, Reset Attempt & Panitia ASAS Terpusat**:
  - **Monitoring Peserta Real-time**: Guru/pengawas memantau status peserta (`Belum Mulai`, `Sedang Mengerjakan`, `Selesai`) beserta `tab_switch_count`, melakukan **Reset Attempt** (jika perangkat/jaringan bermasalah) atau **Force Submit**, dan mengekspor rekap hasil ujian (`.xlsx`/`.csv`).
  - **Panel Panitia Ujian ASAS Terpusat (Admin Sekolah / Kurikulum)**: Rekap jadwal, kesiapan paket soal, status buka/tutup, dan pengelolaan token seluruh ujian `asts`/`asas` lintas rombel dan jurusan dari satu dasbor terpusat.

### 3.6 Remedial & Pengayaan Otomatis
- **[F-11] Deteksi KKTP & Remedial**:
  - Jika nilai asesmen siswa di bawah **KKTP** mapel terkait, sistem otomatis menandai siswa berstatus `perlu_remedial` dan membuka akses tugas/ujian remedial yang telah disiapkan guru.
  - Apabila siswa dinyatakan `tuntas` pada ujian remedial (`exam_type = remedial`), nilai komponen ASTS/ASAS terkait otomatis terangkat dengan **batas maksimal sebesar KKTP** agar adil terhadap siswa yang tuntas pada ujian utama (berbeda dengan **Ujian Susulan** `is_makeup` yang tetap memperoleh nilai penuh).

### 3.7 Presensi 2-Lapis Anti-Bolos (Gerbang Sekolah + Verifikasi Guru Mapel)
- **[F-12A] Lapis 1 — Presensi Masuk & Pulang Sekolah (Adopsi VokaTrack)**:
  - Siswa melakukan check-in/check-out harian menggunakan **Kamera Selfie**, **Geofencing GPS** (radius area sekolah), dan **AI Face Recognition** (sidecar verifikasi wajah untuk mencegah titip absen/foto palsu).
  - Tersedia pengajuan **Izin / Sakit** yang disetujui oleh **Wali Kelas** (dengan lampiran surat/foto terkompresi).
  - Cron job *Auto-Alfa* menandai siswa yang belum check-in melewati batas jam masuk sekolah (mengecualikan hari libur).
- **[F-12B] Lapis 2 — Verifikasi Ulang Guru Mapel (Multi-Mapel Harian) & Deteksi Bolos**:
  - Dalam satu hari, satu kelas memiliki beberapa jadwal mata pelajaran (*Jam Pelajaran / JP*). Lapis 1 (`school_attendances`) dicatat **1 kali per hari** di gerbang, sedangkan Lapis 2 (`class_attendances`) dicatat **per sesi mata pelajaran** sesuai jadwal hari tersebut.
  - Saat jam pelajaran dimulai, sistem menampilkan daftar siswa kelas tersebut beserta **status Lapis 1 hari itu** (misal: *Check-in Gerbang 06:52*, *Izin*, *Sakit*, atau *Belum Hadir*).
  - Guru Mapel melakukan **verifikasi ulang cepat** (*1-click confirm all* lalu tandai pengecualian) dengan status: `Hadir`, `Izin/Dispen` (misal ke UKS/OSIS), `Sakit`, atau `Bolos Mapel`.
  - **Deteksi Anomali Bolos**: Jika siswa berstatus `Hadir` di Lapis 1 (gerbang sekolah) tetapi ditandai `Bolos Mapel` pada salah satu sesi mapel hari itu, sistem mencatat `is_gate_mismatch = true`, menampilkan *timeline* bolos di dashboard **Wali Kelas** (contoh: *Mapel 1 Hadir → Mapel 2 Bolos → Mapel 3 Hadir*), dan mengirim notifikasi **WhatsApp Gateway** ke Orang Tua/Wali Kelas.
- **[F-12C] Kalkulasi Status Kehadiran Harian Komposit (Masuk + Pulang + Setiap Mapel)**:
  - Status kehadiran final siswa per hari (`final_status`) tidak hanya ditentukan dari check-in pagi, melainkan gabungan **3 komponen wajib**: **Presensi Masuk + Presensi Pulang + Kehadiran di Setiap Sesi Mapel** hari tersebut:
    - **`Hadir Penuh`**: Check-in masuk sah + seluruh sesi mapel hari itu berstatus `Hadir`/`Dispen` + Check-out pulang sah.
    - **`Terlambat`**: Check-in melewati batas `checkin_late` + seluruh sesi mapel tersisa `Hadir`/`Dispen` + Check-out pulang sah.
    - **`Bolos Mapel` (`Tidak Lengkap`)**: Check-in masuk sah, namun terdapat minimal 1 sesi mapel berstatus `Bolos Mapel`.
    - **`Belum / Tidak Checkout`**: Check-in masuk sah, namun siswa tidak melakukan presensi pulang hingga batas waktu akhir hari (`checkout_end`).
    - **`Izin` / `Sakit`**: Pengajuan disetujui **Wali Kelas**.
    - **`Alfa`**: Tidak check-in masuk dan tidak ada izin/sakit yang disetujui.
  - Rekonsiliasi status dilakukan otomatis setiap ada pembaruan (check-in, verifikasi guru mapel, check-out) dan difinalisasi oleh cron job akhir hari. Persentase kehadiran semester dihitung dari rasio kelengkapan harian dan ketercapaian sesi mapel.
- **[F-12D] Guru Piket, Izin Keluar Gerbang & Poin Kedisiplinan BK**:
  - Guru Piket/BK dapat menerbitkan **Izin Keluar / Pulang Awal** (`gate_passes`) di tengah jam sekolah; status tersebut otomatis tersinkron ke Lapis 2 agar Guru Mapel tidak menandai siswa sebagai *Bolos Mapel*.
  - Akumulasi keterlambatan dan *Bolos Mapel* otomatis tercatat sebagai **poin pelanggaran BK** beserta riwayat konseling dan generator PDF surat panggilan orang tua.

### 3.8 Penilaian Akhir, Portofolio & E-Sertifikat (Guru, Kajur & Publik)
- **[F-13] Rekap Nilai Bobot & Kunci Nilai Mapel**: Kalkulasi nilai akhir otomatis per semester berdasarkan bobot yang dapat dikonfigurasi (Formatif, Sumatif/Tugas Teori-Praktik, ASTS/PTS, ASAS/PAS/UKK, Kehadiran) dilengkapi **Preset Kurikulum Merdeka**, **auto-generate Deskripsi Capaian Kompetensi** berdasarkan TP tertinggi & TP yang perlu bimbingan, serta tombol **Kirim/Kunci Nilai ke Wali Kelas**.
- **[F-16] Penarikan Nilai, Leger & Rapor Digital SMK (Sesuai Peraturan Kurikulum Merdeka)**:
  - **Penarikan Nilai oleh Wali Kelas**: Wali Kelas memantau status setoran nilai tiap guru mapel (*Belum Setor / Terkunci*), lalu menarik seluruh nilai mapel untuk membentuk **Leger Nilai Kelas** secara otomatis.
  - **Struktur Rapor Sesuai Regulasi SMK**:
    - Pengelompokan mapel **Kelompok Umum** dan **Kelompok Kejuruan** (serta Fase **E** untuk Kelas X, Fase **F** untuk Kelas XI–XIII).
    - Menampilkan **Nilai Akhir (0–100)** dan **Deskripsi Capaian Kompetensi (CP/TP)** per mapel.
    - **Rekap Ketidakhadiran** (Sakit, Izin, Tanpa Keterangan) yang ditarik otomatis dari rekap Presensi 2-Lapis.
    - **Nilai PKL (dari VokaTrack)** bila siswa sedang/telah menempuh PKL pada semester berjalan (nama DU/DI, lokasi, lama bulan, nilai/predikat, deskripsi).
    - **Ekstrakurikuler, Prestasi, Catatan Wali Kelas**, dan keputusan **Naik Kelas / Tinggal Kelas / Lulus** (mengikuti durasi jurusan 3 atau 4 tahun).
  - **Cetak PDF & Rapor Digital**: Ekspor PDF resmi (DomPDF) dengan kop sekolah, TTD digital Wali Kelas & Kepala Sekolah + QR Code verifikasi keaslian, serta akses baca bagi Siswa & Orang Tua setelah tanggal rilis rapor.
- **[F-16B] Modul Rapor P5 (Projek Penguatan Profil Pelajar Pancasila)**: Pengelolaan tema projek P5 per semester, pemetaan dimensi/elemen, input capaian predikat (**MB / SB / BSH / SAB**) oleh koordinator/fasilitator projek, dan cetak PDF **Rapor P5** terpisah sesuai regulasi Kurikulum Merdeka SMK.
- **[F-17] Audit Trail & Keamanan Data Nilai/Presensi**: Pencatatan log otomatis (*immutable audit log*) untuk setiap perubahan nilai yang sudah dikunci, override presensi manual, penerbitan izin piket, serta sesi impersonasi Super Admin, dilengkapi backup database terjadwal.
- **[F-14] Portofolio Karya Siswa**: Tugas praktik terbaik siswa dapat ditandai guru/siswa untuk tampil di halaman **Portofolio Digital** siswa (siap dilampirkan saat melamar PKL di VokaTrack atau kerja di industri).
- **[F-15] E-Sertifikat Kompetensi & Verifikasi QR Publik**: Penerbitan sertifikat kelulusan kompetensi kejuruan/UKK dalam format PDF (DomPDF) yang dilengkapi token QR unik untuk verifikasi publik.

---

## 4. Arsitektur & Skema Database Inti

Seluruh tabel transaksional dan master (kecuali `schools` dan tabel platform) wajib memiliki kolom `school_id` yang di-index untuk menjamin isolasi *multi-tenant*.

```mermaid
erDiagram
    schools ||--o{ academic_years : has
    schools ||--o{ majors : has
    schools ||--o{ users : has
    majors ||--o{ classes : has
    majors ||--o{ subjects : has
    classes ||--o{ students : contains
    users ||--o| teachers : profile
    users ||--o| students : profile

    academic_years ||--o{ course_classes : scopes
    classes ||--o{ course_classes : assigned_to
    subjects ||--o{ course_classes : teaches
    teachers ||--o{ course_classes : instructs

    course_classes ||--o{ learning_modules : contains
    learning_modules ||--o{ learning_materials : has
    learning_modules ||--o{ assignments : has
    learning_modules ||--o{ exams : has
    course_classes ||--o{ class_sessions : schedules

    assignments ||--o{ assignment_submissions : receives
    exams ||--o{ exam_attempts : records
    class_sessions ||--o{ class_attendances : tracks
    students ||--o{ certificates : earns
```

### Ringkasan Tabel Utama
1. **Tenant & Pengguna**:
   - `schools` (`id`, `npsn`, `name`, `timezone`, `is_active`, `max_students`, `storage_quota_mb`)
   - `school_settings` (`school_id`, `key`, `value`)
   - `users` (`id`, `school_id`, `name`, `email`, `password`, `role`, `phone_wa`, `is_active`)
   - `teachers` (`id`, `school_id`, `user_id`, `nip`, `nuptk`)
   - `students` (`id`, `school_id`, `user_id`, `major_id`, `current_class_id`, `nis`, `nisn`, `entry_year`, `status` [aktif/lulus/pindah/keluar], `parent_phone_wa`)
   - `student_enrollments` (`id`, `school_id`, `academic_year_id`, `student_id`, `class_id`, `status` [aktif/naik_kelas/tinggal_kelas/lulus/mutasi], `promoted_at`) — *menjaga histori kelas per tahun ajaran*.
2. **Master Akademik**:
   - `academic_years` (`id`, `school_id`, `name`, `semester`, `is_active`)
   - `majors` (`id`, `school_id`, `code`, `name`, `program_duration_years` [3/4])
   - `classes` (`id`, `school_id`, `major_id`, `homeroom_teacher_id`, `grade_level` [10/11/12/13], `name`)
   - `subjects` (`id`, `school_id`, `major_id`, `code`, `name`, `grade_level` [10/11/12/13], `category` [umum/kejuruan], `default_weekly_jp`, `kktp`)
   - `learning_objectives` (`id`, `school_id`, `subject_id`, `code`, `title`, `type` [CP/TP])
3. **Pembelajaran, Pembagian Mengajar & Penugasan**:
   - `lesson_slots` (`id`, `school_id`, `day_group` [senin_kamis/jumat/sabtu], `slot_number`, `start_time`, `end_time`, `is_break`)
   - `course_classes` (`id`, `school_id`, `academic_year_id`, `class_id`, `subject_id`, `teacher_id`, `co_teacher_id`, `weekly_jp`, `grading_weights` JSON)
   - `learning_modules` (`id`, `school_id`, `course_class_id`, `learning_objective_id`, `title`, `order_index`, `is_sequential`)
   - `learning_materials` (`id`, `school_id`, `module_id`, `title`, `content_type`, `body`, `file_path`, `video_url`)
   - `material_progress` (`id`, `school_id`, `material_id`, `student_id`, `completed_at`)
   - `assignments` (`id`, `school_id`, `module_id`, `title`, `type` [teori/praktik], `rubric_schema` JSON, `due_at`, `allow_late`)
   - `assignment_submissions` (`id`, `school_id`, `assignment_id`, `student_id`, `file_path`, `notes`, `rubric_scores` JSON, `final_score`, `is_portfolio`, `submitted_at`)
4. **Bank Soal & CBT**:
   - `question_banks` (`id`, `school_id`, `subject_id`, `learning_objective_id`, `teacher_id`, `question_type`, `question_text`, `media_path`, `options` JSON, `correct_answer`, `points`)
   - `exams` (`id`, `school_id`, `course_class_id`, `title`, `exam_type` [kuis/asts/asas/ukk/remedial/pts/pas], `is_makeup`, `token`, `duration_minutes`, `start_at`, `end_at`, `shuffle_questions`, `shuffle_options`, `max_attempts`)
   - `exam_attempts` (`id`, `school_id`, `exam_id`, `student_id`, `started_at`, `submitted_at`, `answers` JSON, `score`, `tab_switch_count`, `status`)
5. **Presensi 2-Lapis (Multi-Mapel Harian), Forum & Sertifikasi**:
   - `school_attendances` (`id`, `school_id`, `student_id`, `attendance_date`, `checkin_at`, `checkout_at`, `checkin_lat`, `checkin_lng`, `checkin_photo_path`, `checkout_photo_path`, `face_match_score`, `gate_status` [hadir/terlambat/izin/sakit/alfa], `final_status` [hadir_penuh/terlambat/bolos_mapel/tidak_checkout/izin/sakit/alfa], `attended_sessions_count`, `total_sessions_count`, `approved_by`) — *1 record per siswa per hari*.
   - `class_schedules` (`id`, `school_id`, `course_class_id`, `day_of_week`, `start_slot_id`, `end_slot_id`, `jp_count`, `room_name`, `session_mode` [teori/praktik]) — *jadwal multi-mapel per hari dengan validasi anti-bentrok*.
   - `class_sessions` (`id`, `school_id`, `course_class_id`, `schedule_id`, `session_date`, `start_time`, `end_time`, `topic`, `verified_by_teacher_at`) — *1 record per pertemuan mapel*.
   - `class_attendances` (`id`, `school_id`, `class_session_id`, `student_id`, `status` [hadir/dispen/sakit/bolos_mapel], `is_gate_mismatch`, `notes`, `recorded_at`) — *bisa banyak per hari sesuai jumlah mapel*.
   - `discussions` (`id`, `school_id`, `course_class_id`, `module_id`, `user_id`, `parent_id`, `body`)
   - `certificates` (`id`, `school_id`, `student_id`, `major_id`, `title`, `verification_token`, `issued_at`, `file_path`)
   - `subject_final_grades` (`id`, `school_id`, `academic_year_id`, `course_class_id`, `student_id`, `numeric_score`, `competency_description`, `status` [draft/submitted/locked], `submitted_at`)
   - `report_cards` (`id`, `school_id`, `academic_year_id`, `student_id`, `class_id`, `homeroom_teacher_id`, `phase` [E/F], `sick_days`, `permission_days`, `absent_days`, `extracurriculars` JSON, `pkl_summary` JSON, `homeroom_notes`, `promotion_decision`, `verification_token`, `published_at`, `pdf_path`)
6. **Piket/BK, P5, E-Library & Audit**:
   - `gate_passes` (`id`, `school_id`, `student_id`, `issued_by`, `pass_date`, `leave_time`, `return_time`, `reason`, `type` [pulang_awal/izin_keluar])
   - `discipline_records` (`id`, `school_id`, `student_id`, `recorded_by`, `category` [terlambat/bolos_mapel/lainnya], `points`, `notes`, `counseling_action`)
   - `p5_projects` (`id`, `school_id`, `academic_year_id`, `grade_level`, `theme`, `title`, `dimensions` JSON)
   - `p5_assessments` (`id`, `school_id`, `p5_project_id`, `student_id`, `dimension_scores` JSON, `predicate` [MB/SB/BSH/SAB], `notes`)
   - `library_resources` (`id`, `school_id`, `major_id`, `grade_level`, `uploaded_by`, `title`, `file_path`, `category`)
   - `audit_logs` (`id`, `school_id`, `actor_id`, `action`, `auditable_type`, `auditable_id`, `old_values` JSON, `new_values` JSON, `ip_address`, `created_at`)

---

## 5. Kebutuhan Non-Fungsional
1. **Keamanan & Isolasi**: Semua query model menggunakan trait `BelongsToSchool`; seluruh upload file disimpan di `storage/app/schools/{school_id}/...` dengan validasi MIME & batas ukuran.
2. **Performa & Skalabilitas**:
   - Auto-grading massal, ekspor rapor PDF/Excel, dan pengiriman notifikasi WhatsApp dijalankan asinkron melalui **Laravel Queue** (`chunkById`).
   - Kompresi foto/bukti praktik dilakukan di browser siswa sebelum dikirim ke server.
3. **Konsistensi UI**: Menggunakan *design tokens* dan library Blade Components yang seragam dengan VokaTrack.

---

## 6. Roadmap Implementasi

| Fase | Target Modul |
|---|---|
| **Fase 1: MVP Inti** | Multi-Tenancy Sekolah, Master Akademik & Import User, Kelas & Modul Materi, Tugas Teori, Kuis/CBT Dasar, Presensi Kelas Manual. |
| **Fase 2: Kekhasan SMK** | Pemetaan CP/TP/KKTP, Tugas Praktik & Rubrik Kejuruan, Bank Soal & Token CBT + Anti-Cheat, Remedial Otomatis, Presensi QR Dinamis, Forum Diskusi, Rekap Nilai Bobot. |
| **Fase 3: Ekosistem & Otomasi** | Notifikasi WhatsApp Gateway ke Orang Tua, Portal Orang Tua, Portofolio Digital Siswa, E-Sertifikat Kompetensi QR Publik, Integrasi/SSO dengan **VokaTrack**, Penyelarasan ASTS/ASAS, Ujian Susulan, Remedial Cap KKTP & Bulk Publish Paralel. |
| **Fase 4: Operasional ASAS Skala Sekolah** | Monitoring Pengawas Real-time & Reset/Force-Submit Attempt, Ekspor Hasil Ujian (`.xlsx`/`.csv`), Import Massal Bank Soal (`.xlsx`/`.csv`), serta Panel Panitia Ujian ASAS Terpusat (Admin Sekolah / Kurikulum). |

---

## 7. Sinergi & Integrasi Ekosistem dengan VokaTrack

Karena **VokaLearn** (LMS) dan **VokaTrack** (PKL) dibangun dengan struktur master data yang seragam (`schools.npsn`, `majors`, `classes`, `students.nisn`, `teachers.nip`), kedua platform dapat bersinergi penuh melalui **REST API / Webhook** (plus opsi **SSO**):

```mermaid
flowchart LR
    VL["VokaLearn (LMS Sekolah)"] -->|"1. Sync Master Data & Kesiapan PKL"| VT["VokaTrack (Platform PKL)"]
    VT -->|"2. Status Siswa: Sedang PKL\n(Bypass Presensi Gerbang & Auto-Alfa)"| VL
    VT -->|"3. Tarik Nilai Akhir & E-Sertifikat PKL"| VL
```

1. **Pra-PKL (VokaLearn → VokaTrack)**:
   - Sinkronisasi otomatis master Sekolah, Jurusan (3 & 4 tahun), Kelas, Guru, dan Siswa (tanpa input ulang CSV di VokaTrack).
   - VokaLearn dapat mengirimkan **skor kelayakan/kesiapan PKL** (rekap kehadiran & nilai prasyarat kejuruan) sebagai acuan Admin/Kajur saat plotting PKL di VokaTrack.
2. **Selama Masa PKL (Status `sedang_pkl`)**:
   - VokaTrack mengirim status periode PKL aktif ke VokaLearn. Siswa yang sedang PKL otomatis berstatus **`Sedang PKL`** di `school_attendances` VokaLearn sehingga **tidak terkena Auto-Alfa gerbang** dan tidak memicu alert bolos ke orang tua.
   - Siswa tetap dapat mengakses mapel daring/bimbingan tugas akhir di VokaLearn selama PKL berlangsung.
3. **Pasca-PKL (VokaTrack → VokaLearn)**:
   - Nilai akhir PKL (kombinasi DU/DI + Guru Pembimbing) dan tautan **E-Sertifikat PKL** dari VokaTrack otomatis masuk ke **Rapor & Portofolio Digital** siswa di VokaLearn (sangat krusial terutama untuk kelulusan Kelas XII maupun Kelas XIII jurusan 4 tahun).
