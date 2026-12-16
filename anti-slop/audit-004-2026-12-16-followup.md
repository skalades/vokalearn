# Anti-Slop Follow-Up Report #004: Revamp Tampilan Level Siswa (Portal Siswa VokaLearn)

- **Tanggal:** 2026-12-16
- **Referensi Audit:** `anti-slop/audit-004-2026-12-16.md`
- **Item Disetujui & Diperbaiki:** Seluruh temuan `#1` sampai `#14` (14/14 selesai)
- **Arah Desain & Dial Aktif:** `ENERGY 2 / RHYTHM 2 / MOTION 2` untuk Portal Siswa (tercatat di `DESIGN.md`), mempertahankan monogram `VL` via `<x-brand-mark>`.

---

## Ringkasan Perbaikan per Nomor Temuan

1. **[HIGH] [R-02] Em dash dihapus tuntas:** Seluruh judul halaman (`schedule`, `courses/index`, `attendance/index`, `exams/index`, `portfolio`), placeholder nilai kosong (`portfolio.blade.php`), dan label TP (`_remedial-banner.blade.php`) kini memakai `|`, `-`, atau `:`. Verifikasi ulang via regex menghasilkan `0` karakter em dash pada seluruh view siswa.
2. **[HIGH] [R-03] `min-h-dvh`, target sentuh `>= 44x44px`, dan 3-state reflow (Mobile / Tablet / Desktop):** `layouts/student-mobile.blade.php` memakai `min-h-dvh` dan ritme tablet terpusat (`sm:max-w-3xl`, bottom nav `max-w-2xl`); seluruh tombol kembali/keluar, tab bar, chip filter, tombol bab/item, tombol `Tempel`, serta tombol tutup modal ditingkatkan menjadi minimal `44x44px`.
3. **[HIGH] [R-25] Kontras WCAG AA terukur:** Seluruh teks `slate-400` (`2.56:1`) dan `slate-500` di atas krem `#F4F5EF` (`4.34:1`) diganti menjadi `text-slate-600`/`text-slate-700` (`6.82:1` hingga `10.0+:1`); border input memakai `border-[#788682]` (`3.80:1`), border alert remedial memakai `border-amber-700` (`4.67:1`), dan konektor stepper presensi memakai `#7FA69A` (`5.64:1`).
4. **[HIGH] [R-26 / R-32 / R-39] Aksesibilitas keyboard, semantik, dan `Escape`:** Ditambahkan skip link `#main-content` di `student-mobile.blade.php`, `role="dialog" aria-modal="true"` + `@keydown.escape.window` pada modal `Daftar Bab & Materi` (`_module-nav.blade.php`) dan modal CBT, navigasi panah keyboard (`ArrowLeft`/`ArrowRight`/`Home`/`End`) pada `tab-bar.blade.php` dan tab hari `schedule.blade.php`, `<label for>` pada input pencarian/token/diskusi, serta indikator `:focus-visible` yang konsisten.
5. **[HIGH] [R-27] Filtered-empty state lengkap dengan reset:** Ditambahkan state kosong hasil filter beserta tombol/tautan reset pada `courses/index.blade.php` (pencarian mapel, filter tugas, serta filter klien & server E-Library) dan `exams/index.blade.php` (filter tab ujian).
6. **[HIGH] [R-37] Arah desain Portal Siswa diresmikan di `DESIGN.md`:** Dial `ENERGY 2 / RHYTHM 2 / MOTION 2` serta aturan shell, kontras, radius, dan koreografi animasi finite dicatat eksplisit di `DESIGN.md`.
7. **[HIGH] [R-40] Dimensi intrinsik SVG:** Seluruh inline `<svg>` di layout, komponen, dan halaman siswa kini menyertakan atribut `width`, `height`, dan `aria-hidden="true"`.
8. **[MEDIUM] [R-19] Koreografi `MOTION 2` finite & penghapusan animasi loop:** Ditambahkan transisi `x-transition` halus pada seluruh perpindahan tab, akordion remedial, panel materi/tugas, dan modal/sheet; ditambahkan finite staggered entrance (`.vl-stu-enter`, `.vl-stu-d1..d4`), animasi progres bar (`scaleX` `.vl-progress-fill`), dan micro-interaction taktil (`.vl-tile`, `.vl-row-interactive`), seluruhnya terlindung `@media (prefers-reduced-motion: no-preference)`. Animasi loop tanpa batas `hdr-ring-group--a`/`--b` dan `animate-pulse` pada kamera/CBT dihapus.
9. **[MEDIUM] [R-01 / R-10 / R-13] Permukaan solid & batas dosis glassmorphism:** Glow orb `blur-3xl` pada `page-hero.blade.php` dihapus dan diganti aksen garis arsitektural `#C6F26B` statis; `backdrop-blur` dihapus dari topbar desktop, sticky tab bar, dan backdrop modal sehingga hanya aktif pada 1 elemen (mobile bottom navigation bar).
10. **[MEDIUM] [R-14 / R-12] Hierarki prioritas & penghapusan nested boxes:** Beranda siswa (`home.blade.php`) dirombak dari 9 kotak identik menjadi Hero Command Deck (dengan progres materi semester nyata `$completedMaterialsCount/$totalMaterialsCount`), Priority Strip kondisional (`$openExams` & remedial), 2 kartu fitur utama (`Materi Belajar` ber-progres + `Presensi QR`) + 7 tile aksi ringkas, serta panel `Pantauan Hari Ini` bertab dengan garis pemisah halus (`divide-y`) tanpa kotak bersarang.
11. **[MEDIUM] [R-06 / R-08 / R-09] Tipografi baca, penghapusan `&rarr;` dekoratif & eyebrow pill:** Dihapus eyebrow pill di atas `<h1>` pada `page-hero.blade.php`, teks mikro `uppercase tracking-wider` diganti `text-xs`/`text-sm` natural case, dan panah dekoratif `&rarr;` dihapus dari tombol/tautan siswa.
12. **[LOW] [R-05 / R-20] Interaktivitas lintas halaman & collapsible desktop sidebar:** Sidebar desktop (`student-mobile.blade.php`) kini dikelompokkan (*Aktivitas Harian* dan *Akademik & Evaluasi*), memakai `<x-brand-mark>`, dan mendukung tombol collapse (`aria-expanded` + simpan di `localStorage`); `schedule.blade.php` dan `home.blade.php` menyorot sesi yang sedang berlangsung secara real-time berdasarkan waktu browser.
13. **[LOW] [R-11] Sistem radius konsisten:** Diseragamkan menjadi `rounded-2xl` (kartu utama/hero/modal), `rounded-xl` (tombol/input/tab/chip), `rounded-lg`/`rounded-md` (badge/progres), dan `rounded-full` khusus avatar inisial.
14. **[LOW] [R-31] Keputusan satu baris tersinkron di `DESIGN.md`:** Seluruh keputusan revamp Portal Siswa telah diperbarui di `DESIGN.md`.

---

## Bukti Verifikasi Langsung (Build, Tes Otomatis & Browser Click-Through)

- **Build Vite (`npm run build`):** PASS (`public/build/assets/app-BOk_3sKm.css` 106.80 kB, `app-JPzkXxP6.js` 64.19 kB, 0 errors).
- **Tes Otomatis (`php artisan test --filter="Student"`):** **6 passed (91 assertions, 0 failed)** mencakup `StudentPortalRevampTest`, `StudentCourseMobileUiTest`, `StudentExamMobileUiTest`, `GapAuditCompletionTest`, dan `VokaLearnGapAuditFixesTest`.
- **Verifikasi Browser Langsung (`http://127.0.0.1:8011`, akun `siswa@smkn2garut.vokalearn.id`):**
  - **Console Errors:** `0` sepanjang sesi.
  - **Login -> Beranda (`/siswa/beranda`):** redirect sukses (HTTP 200), Hero Command Deck + jam live + bar progres `9/9 (100%)` tampil bersih.
  - **Sidebar Collapse Toggle:** klik `Ciutkan navigasi samping` mengecilkan sidebar dari `256px` (`aria-expanded="true"`) ke `83.84px` (`aria-expanded="false"`), klik ulang memperluas kembali ke `256px`.
  - **Pantauan Hari Ini Tabs:** klik `Tugas` -> `Info` -> `Jadwal` memperbarui `aria-selected="true"` dan menukar konten panel dengan transisi halus.
  - **Jadwal (`/siswa/jadwal`):** klik tab `Selasa`, `Senin`, `Rabu` menukar jadwal harian dengan 0 overflow.
  - **Belajar & E-Library (`/siswa/belajar`):** klik tab `Tugas` (`Belum` / `Terkumpul` / `Semua`), `E-Library` (pencarian `zzzznotfound` menampilkan input tetap terisi + empty state `"Bahan ajar tidak ditemukan"` + klik `"Reset filter E-Library"` membersihkan query kembali ke `/siswa/belajar?tab=library`), `Forum`, dan `Mapel`.
  - **Detail Kelas (`/siswa/belajar/1`):** klik `Daftar Isi` membuka dialog modal; tekan `Escape` menutup modal; klik `Berikutnya` maju ke item berikutnya hingga status `disabled` pada item terakhir.
  - **Presensi (`/siswa/presensi`):** stepper 3 langkah, checklist check-in, input token QR + tombol `Tempel`, form izin, dan riwayat tampil utuh tanpa overflow (`1265px <= 1280px`).
  - **Ujian CBT (`/siswa/ujian`):** klik `Siap Dikerjakan` memicu filtered-empty state + tombol `Tampilkan semua ujian` mengembalikan daftar; tab `Selesai / Jadwal` dan `Semua` bekerja.
  - **Portofolio (`/siswa/portofolio`):** `<title>` `Rapor, Nilai & Portofolio | VokaLearn` dan `<h1>` `Rapor & Portofolio` bersih tanpa entitas ganda; klik `Salin Tautan` berubah menjadi `Tautan Tersalin`; tab `Nilai`, `Karya & PKL`, `Riwayat`, `Rapor` berganti mulus.
  - **Responsif 3 Breakpoint:** Desktop `1280x800` (0 horizontal overflow), Tablet `768x1024` (`753px <= 768px`, 0 overflow, layout terpusat + bottom nav tampil), Mobile `375x812` (`360px <= 375px`, 0 overflow, bottom nav memberi jarak `96px` aman tanpa menutupi konten).

---

## Delivery Gate (Full Report: Post-Fix)

### Block 1: Hard Gate (Absolute)
- **R-02: PASS** | 0 karakter em dash (`—`) pada seluruh view dan komponen siswa (diverifikasi via `Select-String`).
- **R-03: PASS** | `min-h-dvh`, seluruh kontrol interaktif `>= 44x44px`, 3-state reflow (Mobile/Tablet/Desktop), 0 horizontal overflow di `1280px`, `768px`, dan `375px`.
- **R-17: PASS** | Seluruh angka berasal dari data database nyata (`HomeController`, `CourseController`, `AttendanceController`, `ExamController`, `PortfolioController`).
- **R-18: PASS** | Tidak ada testimoni atau avatar fiktif.
- **R-23: PASS** | Menggunakan monogram `VL` via `<x-brand-mark>` dan inisial siswa tanpa membuat aset gambar sepihak.
- **R-24: PASS** | Seluruh tautan sidebar, bottom nav, dan menu tile mengarah ke route siswa aktif (HTTP 200).
- **R-25: PASS** | Diverifikasi `contrast-check.py`: teks `>= 4.5:1` (`#475569/#F1F4EC` = `6.82:1`, `#0B2B25/#C6F26B` = `11.77:1`, `#B7CEC5/#0B2B25` = `9.12:1`), non-teks `>= 3.0:1` (`#788682/#FFFFFF` = `3.80:1`, `#B45309/#FDF6E7` = `4.67:1`, `#7FA69A/#0B2B25` = `5.64:1`).
- **R-26: PASS** | Seluruh tombol, tab, filter, modal, form, dan tombol salin bekerja nyata tanpa kontrol mati/placebo.
- **R-27: PASS** | Empty state, filtered-empty state dengan tombol reset, loading state tombol submit, dan error state tersedia.
- **R-28: PASS** | Tidak ada bagian FAQ.
- **R-32: PASS** | Skip link `#main-content`, urutan Tab logis, fokus visual `:focus-visible`, navigasi panah keyboard pada tab bar/hari, dan modal tertutup via `Escape`.
- **R-33: PASS** | Seluruh perubahan ditulis langsung pada file Blade dan CSS sumber tanpa skrip patch.
- **R-34: PASS (N/A)** | Portal siswa tidak menyertakan theme toggle.
- **R-35: PASS** | `npm run build` sukses, 6/6 suite tes siswa PHPUnit lulus (91 assertions), dan click-through browser tercatat pada `1280x800`, `768x1024`, dan `375x812` dengan `0` console errors.
- **R-36: PASS** | Tidak ada klaim keamanan, performa, atau kepatuhan fiktif.
- **R-37: PASS** | Arah revamp Portal Siswa (`ENERGY 2 / RHYTHM 2 / MOTION 2`) disetujui pengguna dan dicatat di `DESIGN.md`.
- **R-38: PASS** | Seluruh konten berbasis data nyata sekolah dan siswa.
- **R-39: PASS** | Base-layer `cursor: pointer`, elemen semantik native (`<button>`, `<a href>`), `<label for>` terikat, `aria-hidden="true"` pada SVG ikon, `role="dialog" aria-modal="true"`, dan seluruh animasi non-esensial tunduk pada `prefers-reduced-motion: no-preference` tanpa loop > 5 detik.
- **R-40: PASS** | Inline `<svg>` dan `<img>` memiliki dimensi eksplisit, font non-blocking (`media="print" onload`), dan tidak ada skor performa tak terukur yang diklaim.

### Block 2: Purpose-Gate
- **R-01: PASS** | Permukaan solid `#0B2B25`, `#F1F4EC`, `#FFFFFF`; glow orb `blur-3xl` dihapus.
- **R-04: PASS** | Ikon fungsional dengan stroke seragam, dimensi eksplisit, dan `aria-hidden="true"`.
- **R-06: PASS** | `Plus Jakarta Sans` (`12px-14px`) + `Space Grotesk` fluid `clamp()`; bebas teks mikro `uppercase tracking-wider`.
- **R-07: PASS** | Ring putar generik diganti aksen garis arsitektural `#C6F26B` dan motif bar progres SMK.
- **R-08: PASS** | Panah dekoratif `&rarr;` dihapus; ikon arah hanya muncul pada CTA utama Hero Command Deck dan kontrol stepper Prev/Next.
- **R-09: PASS** | Eyebrow pill di atas `<h1>` dihapus; badge hanya untuk status/kategori nyata.
- **R-10: PASS** | `backdrop-blur-sm` dibatasi pada 1 elemen (mobile bottom navigation bar).
- **R-12: PASS** | Elevasi dibatasi pada Hero Command Deck dan kartu utama di atas kanvas `#F1F4EC`; nested boxes diratakan dengan `divide-y`.
- **R-13: PASS** | Tidak ada glow tersebar.
- **R-14: PASS** | Hierarki kartu dibedakan nyata: 2 kartu prioritas ber-progres/QR + 7 tile aksi ringkas + panel pantauan bertab.
- **R-19: PASS** | Koreografi finite `MOTION 2` (staggered entrance, progress reveal `scaleX`, tactile lift, smooth `x-transition`) tanpa animasi loop.
- **R-22: PASS** | Tidak ada ilustrasi stok generik.

### Block 3: Liveliness
- **Dials & Design Read: PASS** | Ditetapkan eksplisit di `DESIGN.md`: `ENERGY 2 / RHYTHM 2 / MOTION 2` untuk Portal Siswa.
- **Consistency with Dials: PASS** | Transisi nyata di tab/akordion/modal, progres bar animasi, dan tata letak asimetris sesuai `ENERGY 2 / RHYTHM 2 / MOTION 2`.
- **Focal Point: PASS** | Hero Command Deck (jam live + aksi presensi utama + progres semester) menjadi titik fokus utama.
- **Whitespace as Structure: PASS** | Garis pemisah halus (`divide-y`) dan ruang napas kanvas `#F1F4EC` menggantikan kotak berlapis.
- **One Deliberate Accent: PASS** | `#C6F26B` terfokus pada CTA utama, navigasi aktif, progres belajar, dan tanda perhatian.
- **Identity Motif: PASS** | Garis aksen arsitektural `#C6F26B` + bar progres belajar SMK + palet forest-and-cream VokaLearn konsisten lintas halaman.

### Block 4: Craftsmanship & Quality Locks
- **C-1: PASS** | Setiap keputusan warna, animasi, dan tata letak punya alasan fungsional terdokumentasi.
- **C-2: PASS** | Seluruh elemen interaktif bekerja penuh termasuk reset filter, salin tautan, collapse sidebar, dan `Escape` modal.
- **C-3: PASS** | Data `$openExams` dan progres belajar keseluruhan dari `HomeController` dimanfaatkan langsung di beranda.
- **C-4: PASS** | Terbukti tangguh di 3 breakpoint, filtered-empty state, dan keyboard-only navigation.
- **C-5: PASS** | Bebas data atau klaim fiktif.
- **R-05: PASS** | Struktur konten asimetris sesuai alur harian siswa + desktop sidebar terkelompok dan collapsible.
- **R-11: PASS** | Sistem radius konsisten (`rounded-2xl`, `rounded-xl`, `rounded-lg`, `rounded-full` avatar saja).
- **R-15: PASS** | Seluruh CTA spesifik aksi siswa (`Check-in sekarang`, `Buka Ujian CBT`, `Buka Portofolio Publik`, `Reset filter E-Library`).
- **R-16: PASS** | Bebas buzzword pemasaran AI.
- **R-20: PASS** | Karakter visual forest-lime VokaLearn SMK tampil kuat dan serasi dengan halaman login.
- **R-21: PASS** | Tema terang + panel forest optimal untuk ruang kelas dan perangkat mobile siswa.
- **R-29: PASS** | Palet aktif tetap 2 warna inti (`#0B2B25`/`#071E1A`, `#F1F4EC`/`#FFFFFF`) + 1 aksen (`#C6F26B`).
- **R-30: PASS** | Identitas VokaLearn mandiri, bukan tiruan produk SaaS lain.
- **R-31: PASS** | Seluruh keputusan utama terdokumentasi satu baris per keputusan di `DESIGN.md`.
