# Anti-Slop Follow-Up Report #003: Revamp Halaman Login (`/login`)

- **Tanggal:** 2026-12-16
- **Merujuk ke:** [audit-003-2026-12-16.md](audit-003-2026-12-16.md)
- **Item Disetujui:** Semua (`#1` sampai `#13`)
- **Arahan Tambahan Pengguna:** Split asimetris penuh layar (`lg:grid-cols-[1.08fr_0.92fr]`) dengan komponen logo modular siap diganti aset logo final (`<x-brand-mark>`).
- **Build, Test & Runtime Check:**
  - `public/hot` dihapus; `npm run build` sukses (`app-C-2oSZsZ.css` `101.13 kB`, `app-JPzkXxP6.js` `64.19 kB`, `1.89s`).
  - `php artisan test`: `47 passed` (`435 assertions`, `12.61s`).
  - Verifikasi browser live pada `http://127.0.0.1:8010/login` dan `/verifikasi` pada 5 ukuran layar (`1280x800`, `768x1024`, `640x900`, `375x812`, `320x568`): `0` console errors, `0` failed network requests (`HTTP 200 OK` untuk seluruh bundle produksi).

---

## Ringkasan Perbaikan per Nomor Temuan

1. **[R-03] FIXED:** Mengganti `min-h-screen` menjadi `min-h-dvh` pada layout guest dan halaman login, serta menerapkan reflow 3 keadaan (`< 640px` mobile stack, `640px` sampai `1023px` kolom baca `max-w-lg` terpusat, `>= 1024px` split asimetris penuh layar `lg:grid-cols-[1.08fr_0.92fr]`).
2. **[R-25] FIXED:** Memisahkan panel identitas `#0B2B25` langsung dengan kanvas terang `#F1F4EC` (`13.63:1`), menaikkan border alert error ke `border-rose-600` (`4.28:1` pada `bg-rose-50`, `4.70:1` pada `#FFFFFF`), serta menggunakan border `#7FA69A` (`5.64:1`) untuk tombol demo di permukaan gelap.
3. **[R-27 / R-39] FIXED:** Menambahkan `aria-invalid="true"` dan `aria-describedby="login-error-alert"` pada `#email` & `#password` saat gagal login, menambahkan banner `session('success')` / `session('info')` / `session('error')` non-Alpine dengan border kontras tinggi (`>= 4.28:1`), dan menambahkan tombol toggle tampilkan/sembunyikan kata sandi (`44x44px`, `aria-pressed`, `aria-label` dinamis).
4. **[R-32 / R-39] FIXED:** Menambahkan skip link `"Lewati ke konten utama"` (`#main-content`) dan mode `:bare="true"` di `layouts/guest.blade.php` sehingga halaman login memiliki landmark top-level `<header>`, `<main id="main-content" tabindex="-1">`, `<footer>`, dan `<aside>`, serta memperluas selector base-layer `cursor: pointer` dan `:disabled, [aria-disabled="true"]` di `resources/css/app.css`.
5. **[R-35 / R-40] FIXED:** Menghapus file `public/hot` yang tertinggal, menjalankan `npm run build` agar aset produksi dimuat langsung dari `/build/assets/*`, dan menetapkan atribut HTML `width="18" height="18"` pada seluruh inline `<svg>` di halaman login.
6. **[R-37 / R-23] FIXED:** Memperbarui `DESIGN.md` dengan arah revamp split asimetris yang disetujui dan membuat komponen modular `resources/views/components/brand-mark.blade.php` yang otomatis memuat `public/images/vokalearn-logo.svg` atau `.png` saat aset logo tersedia (dengan monogram `VL` sebagai placeholder jujur sementara).
7. **[R-06] FIXED:** Meningkatkan ukuran teks UI/label/deskripsi dari `11px` sampai `12px` menjadi `14px` (`text-sm`, minimal `13px` untuk metadata sekunder) dan menerapkan heading fluid berbasis `clamp()`.
8. **[R-07 / R-20] FIXED:** Menambahkan motif identitas khas SMK pada panel `#0B2B25`: bilah proporsi faktual Kurikulum SMK `30% Teori / 70% Praktik` (`#7FA69A` dan `#C6F26B`) serta daftar indeks modul bernomor tabular `01` hingga `04` tanpa dot grid, glow, atau nested boxes.
9. **[R-12] FIXED:** Memindahkan elevasi `shadow-md shadow-[#0B2B25]/8` dan `border-[#0B2B25]/15` ke kartu form `#FFFFFF` di atas kanvas hangat `#F1F4EC` sehingga elevasi terbaca jelas.
10. **[R-04] FIXED:** Menyelaraskan seluruh ikon fungsional (`alert`, `eye`/`eye-off`, `qr-code`, `spinner`) dengan `stroke-width="1.75"`, ukuran eksplisit `18x18`, dan `aria-hidden="true"`.
11. **[R-05 / R-20] FIXED:** Mengganti kotak split 50:50 mengambang dengan tata letak asimetris penuh layar `lg:grid-cols-[1.08fr_0.92fr]` yang memanfaatkan whitespace sebagai struktur ritmis (`RHYTHM 2`).
12. **[R-16 / R-02] FIXED:** Mengganti teks demo berpemisah `|` dengan grid tombol isi-otomatis `@env('local')` (`grid-cols-1 sm:grid-cols-2`, tinggi `53.88px`, pengumuman `aria-live="polite"`) dan menyederhanakan copy panel identitas agar natural dan bebas buzzword.
13. **[R-31] FIXED:** Mencatat alasan satu baris untuk seluruh keputusan warna, tipografi, motif, radius, ikon, dan reflow 3-keadaan di `DESIGN.md`.

---

## Delivery Gate (Full Report: Post-Fix)

### Block 1: Hard Gate (Absolute)
- **R-02: PASS** | Tidak ada karakter em dash (`—`) pada `login.blade.php`, `brand-mark.blade.php`, `guest.blade.php`, maupun `DESIGN.md`.
- **R-03: PASS** | `0` horizontal overflow di `1280x800`, `768x1024`, `640x900`, `375x812`, dan `320x568`; seluruh 13 kontrol interaktif memenuhi `>= 44px` (`44px` hingga `53.88px`); form login lengkap tampil di atas fold mobile & tablet; memakai `min-h-dvh`.
- **R-17: PASS** | Tidak ada angka statistik palsu; hanya rasio faktual Kurikulum SMK `30% Teori / 70% Praktik` dan versi `v1.0.0`.
- **R-18: PASS** | Tidak ada testimoni atau avatar fiktif.
- **R-23: PASS** | Tidak membuat aset logo gambar sepihak; memakai komponen `<x-brand-mark>` dengan monogram teks `VL` dan jalur drop-in `public/images/vokalearn-logo.svg`/`.png` sesuai arahan pengguna.
- **R-24: PASS** | Tautan `Verifikasi QR E-Sertifikat & Rapor` menuju `/verifikasi` (`HTTP 200 OK`, `0` console errors).
- **R-25: PASS** | Seluruh pasangan warna terverifikasi `contrast-check.py`: `#0B2B25/#F1F4EC` (`13.63:1`), `#0B2B25/#FFFFFF` (`15.15:1`), `#475569/#FFFFFF` (`7.58:1`), `#64748B/#FFFFFF` (`4.76:1`), `#E11D48/#FFFFFF` (`4.70:1`), `#E11D48/#FFF1F2` (`4.28:1`), `#9F1239/#FFF1F2` (`7.30:1`), `#047857/#ECFDF5` (`5.21:1`), `#0369A1/#F0F9FF` (`5.57:1`), `#C6F26B/#0B2B25` (`11.77:1`), `#D6E4DF/#0B2B25` (`11.56:1`), `#7FA69A/#0B2B25` (`5.64:1`), `#A9C2B9/#071E1A` (`9.18:1`).
- **R-26: PASS** | Seluruh kontrol berfungsi nyata: skip link memindahkan fokus ke `#main-content`, toggle kata sandi mengubah `type` dan atribut ARIA, tombol demo lokal mengisi form & mengumumkan status, checkbox toggle bekerja, submit kosong dicegah validasi HTML5, submit salah memunculkan alert, tautan `/verifikasi` menavigasi ke halaman nyata.
- **R-27: PASS** | Error state (`role="alert"`, `aria-invalid`, `aria-describedby`), loading state (`disabled`, `aria-busy`, spinner, `"Memproses..."`), dan status flash (`session('success')`/`session('info')`/`session('error')`) tersedia penuh.
- **R-28: PASS** | Tidak ada bagian FAQ.
- **R-32: PASS** | Urutan `Tab` logis melewati 13 kontrol (Skip link -> `#email` -> `#password` -> `#toggle-password` -> `#remember` -> `#login-submit-btn` -> `/verifikasi` -> 6 tombol demo lokal) dengan outline fokus `2px` kontras tinggi (`#0B2B25` di terang, `#C6F26B` di gelap).
- **R-33: PASS** | Seluruh perubahan ditulis langsung pada file sumber Blade/CSS tanpa script patch.
- **R-34: PASS (N/A)** | Halaman autentikasi menggunakan skema kontras tetap tanpa theme toggle.
- **R-35: PASS** | `npm run build` (`1.89s`), `php artisan test` (`47 passed`), dan verifikasi klik elemen per elemen pada browser live di 5 ukuran layar dengan `0` console errors dan `0` failed network requests: Skip link -> fokus `#main-content`; `#toggle-password` -> toggle `text`/`password` + `aria-pressed`; tombol demo `Siswa` -> isi email/password + status `aria-live` + fokus submit; `#remember` -> toggle; submit kosong -> validasi HTML5; submit `test@invalid.com`/`wrongpass` -> `#login-error-alert` + `aria-invalid="true"`; `/verifikasi` -> `HTTP 200`.
- **R-36: PASS** | Tidak ada klaim sertifikasi, keamanan, atau performa fiktif.
- **R-37: PASS** | Arah revamp dikonfirmasi pengguna dan terdokumentasi eksplisit di `DESIGN.md` (`ENERGY 1 / RHYTHM 2 / MOTION 1`).
- **R-38: PASS** | Seluruh konten modul faktual, placeholder email generik (`nama@sekolah.vokalearn.id`), dan akun demo lokal terbungkus `@env('local')`.
- **R-39: PASS** | `<html lang="id">`, `<title>` unik, landmark `<header>`, `<main id="main-content">`, `<footer>`, `<aside>`, satu `<h1>` + `<h2>` terurut, `<label for>`, `aria-invalid`, `aria-describedby`, `aria-pressed`, `aria-live`, base-layer `cursor: pointer` + `:disabled, [aria-disabled="true"]`, dan `motion-reduce:animate-none`.
- **R-40: PASS** | Seluruh inline `<svg>` memiliki dimensi eksplisit `width="18" height="18"`, Google Fonts non-blocking (`media="print" onload`), `#demo-fill-status` mencadangkan tinggi `min-h-[1.25rem]`, dan komponen `<x-brand-mark>` menyiapkan `width`/`height` + `fetchpriority="high"` untuk logo final.

### Block 2: Purpose-Gate
- **R-01: PASS** | Permukaan solid `#0B2B25`, `#F1F4EC`, dan `#FFFFFF` tanpa gradient/glow generik, alasan tertulis di `DESIGN.md`.
- **R-04: PASS** | Hanya ikon fungsional (`alert`, `eye`/`eye-off`, `qr-code`, `spinner`) dengan stroke `1.75` seragam dan alasan di `DESIGN.md`.
- **R-06: PASS** | `Plus Jakarta Sans` (`14px` base) + `Space Grotesk` (fluid `clamp()`) dengan alasan karakter merek di `DESIGN.md`; bebas uppercase wide-tracking.
- **R-07: PASS** | Tidak ada dot grid atau blueprint slop; memakai motif proporsi kurikulum SMK `30:70` yang relevan.
- **R-08: PASS** | Tidak ada panah dekoratif pada tombol atau tautan.
- **R-09: PASS** | Tidak ada capsule badge AI atau eyebrow pill di atas `<h1>`.
- **R-10: PASS** | Tidak ada glassmorphism di halaman login.
- **R-12: PASS** | `shadow-md shadow-[#0B2B25]/8` hanya pada kartu form putih di atas kanvas `#F1F4EC` dengan alasan elevasi di `DESIGN.md`.
- **R-13: PASS** | Tidak ada glow dekoratif.
- **R-14: PASS** | Daftar modul memakai indeks baris tipografis `01` hingga `04`, bukan feature card grid identik.
- **R-19: PASS** | 3 animasi finite GPU-composited ditambahkan sesuai dial `MOTION 2` pada login (`vl-enter` `480ms` bertahap, `vl-bar-grow` `540ms` berurutan pada bilah `30:70`, serta mikro-interaksi hover/shake `380ms`/field sweep `520ms`), seluruhnya dibungkus `@media (prefers-reduced-motion: no-preference)` tanpa loop.
- **R-22: PASS** | Tidak ada ilustrasi stok generik.

### Block 3: Liveliness
- **Dials & Design Read: PASS** | Dinyatakan eksplisit di `DESIGN.md` (`ENERGY 1 / RHYTHM 2 / MOTION 2` pada login).
- **Consistency with Dials: PASS** | Kontras tenang (`ENERGY 1`), split asimetris `1.08fr / 0.92fr` dengan 3 keadaan responsif (`RHYTHM 2`), 3 animasi finite yang memiliki tujuan UX (`MOTION 2`).
- **One Focal Point: PASS** | Kartu putih `"Masuk ke Portal"` dengan CTA `Masuk VokaLearn` menjadi titik fokus utama di kanvas terang.
- **Whitespace as Structure: PASS** | Kanvas `#F1F4EC` membingkai kartu form secara terstruktur tanpa kotak gelap mengambang di ruang hampa.
- **One Deliberate Accent: PASS** | `#C6F26B` dipakai selektif pada monogram `VL`, garis aksen pendek, segmen `70%` praktik, indeks nomor `01` sampai `04`, dan teks CTA utama.
- **Identity Motif: PASS** | Bilah proporsi `30% Teori / 70% Praktik` dan indeks modul ber-hairline memberi karakter khas SMK VokaLearn.

### Block 4: Craftsmanship & Quality Locks
- **C-1: PASS** | Seluruh keputusan visual dan copy memiliki alasan tercatat di `DESIGN.md`.
- **C-2: PASS** | Seluruh 13 elemen interaktif teruji bekerja nyata.
- **C-3: PASS** | Seluruh konten melayani autentikasi dan konteks SMK tanpa section template.
- **C-4: PASS** | Tahan pada 5 breakpoint, keyboard-only navigation, error state, loading state, flash state, dan bundle produksi tanpa Vite dev server.
- **C-5: PASS** | Tidak ada testimoni, statistik, atau klaim fiktif.
- **R-05: PASS** | Struktur asimetris penuh layar berbasis konten, bukan template landing page atau split 50:50 generik.
- **R-11: PASS** | Variasi radius konsisten (`rounded-2xl`, `rounded-xl`, `rounded-md`, `rounded-sm`) tanpa pill seragam.
- **R-15: PASS** | CTA spesifik (`Masuk VokaLearn`).
- **R-16: PASS** | Bebas buzzword pemasaran AI.
- **R-20: PASS** | Identitas forest-lime + motif proporsi `30:70` SMK tetap kuat bahkan tanpa nama produk.
- **R-21: PASS** | Kontras panel gelap & kanvas terang konsisten tanpa mode rusak.
- **R-29: PASS** | Palet terkunci pada 2 inti (`#0B2B25`/`#071E1A`, `#F1F4EC`/`#FFFFFF`) + 1 aksen (`#C6F26B`).
- **R-30: PASS** | Tidak meniru tampilan produk SaaS populer lain.
- **R-31: PASS** | Alasan satu baris lengkap terdokumentasi di `DESIGN.md`.
