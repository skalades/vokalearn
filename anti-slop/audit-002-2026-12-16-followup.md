# Anti-Slop Follow-Up Report #002 — Halaman Utama Siswa (`/siswa/beranda`)

- **Tanggal:** 2026-12-16
- **Merujuk ke:** [audit-002-2026-12-16.md](audit-002-2026-12-16.md)
- **Item Disetujui:** Semua (`#1` sampai `#14`)
- **Build, Test & Runtime Check:**
  - `npm run build` sukses (`app-CItfrSBR.css` 95.80 kB, `app-JPzkXxP6.js` 64.19 kB, `1.69s`)
  - `php artisan test`: **47 passed (435 assertions)**
  - Browser live (`http://127.0.0.1:8000/siswa/beranda`): Desktop (`1280x800`), Tablet (`768x1024`), Mobile (`375x812`) dengan **0 console errors** dan **12/12 HTTP 200**

---

## Ringkasan Perbaikan per Nomor Temuan

1. **[R-26 / R-35] FIXED:** Mengganti ekspresi `@if` di dalam atribut `@click` pada tile `"Remedial"` di `resources/views/student/home.blade.php` dengan variabel `$hasRemedials` dan `$remedialClickAction` yang valid JS. Terverifikasi di browser: `0` console error dan klik tile `"Remedial"` membuka `#remedial-banner` (`aria-expanded="true"`) serta menggulirkan banner ke layar.
2. **[R-02] FIXED:** Mengganti `<title>` di `student/home.blade.php` menjadi `"Beranda | VokaLearn Siswa"` (tanpa em dash `—`).
3. **[R-03] FIXED:** Menaikkan tinggi tap target di `student/home.blade.php` & `layouts/student-mobile.blade.php`: tombol logout mobile (`44x44 px`), `"Semua Hari"` (`82.1x44 px`), `"Semua Tugas"` (`92.9x44 px`), serta tombol remedial (`min-h-[44px]`).
4. **[R-03 / R-32] FIXED:** Menambahkan `scroll-pb-24 lg:scroll-pb-0` pada `<html>` dan `pb-[env(safe-area-inset-bottom)]` pada bottom nav di `layouts/student-mobile.blade.php`. Terverifikasi pada `375x812`: tabbing ke `"Semua Hari"` (`y=335.5..379.5`) dan `"Semua Tugas"` (`y=672..716`) tetap berada di atas fixed bottom nav (`y=743..812`).
5. **[R-25] FIXED:** Mengganti `text-slate-400` menjadi `text-slate-600` pada `(KKTP ...)`, `Tenggat`, dan tanggal pengumuman di `student/home.blade.php`, serta meningkatkan warna teks sekunder di `empty-state.blade.php`, `menu-tile.blade.php`, dan `layouts/student-mobile.blade.php`.
6. **[R-32] FIXED:** Menambahkan token `:focus-visible` (`outline-[#0B2B25]` pada permukaan terang, `outline-[#C6F26B]` pada permukaan gelap `#0B2B25`) di seluruh tombol/tautan, serta menambahkan `aria-controls="remedial-list"` pada tombol akordeon remedial.
7. **[R-39] FIXED:** Menambahkan `aria-hidden="true"` pada `27/27` ikon `<svg>` di sidebar, hero, remedial banner, 9 menu tile, empty state, flash alerts, dan bottom nav; mengubah hero beranda menjadi `<section aria-label="Ringkasan Siswa">` agar hanya ada 1 `<header>` visible di desktop; dan menambahkan `aria-label="Sidebar Portal Siswa"` pada `<aside>`.
8. **[R-40] FIXED:** Mengubah Google Fonts stylesheet di `layouts/student-mobile.blade.php` menjadi non-blocking (`media="print" onload="this.media='all'"` + `<noscript>`).
9. **[R-19 / R-01 / R-13] FIXED:** Menghapus animasi rotasi SVG `.hdr-ring-group--a` (`42s infinite`) dan glow orb `blur-3xl` dari hero `student/home.blade.php` agar sesuai dial `MOTION 1`.
10. **[R-09 / R-19] FIXED:** Menghapus titik dekoratif di konteks sekolah sidebar (`layouts/student-mobile.blade.php`) dan menghapus `animate-ping` endless loop di `components/badge.blade.php`.
11. **[R-06] FIXED:** Menghapus `uppercase tracking-wider` pada label sidebar, topbar, dan `Tenggat`.
12. **[R-08] FIXED:** Menghapus `&rarr;` dekoratif dari `"Semua Hari"` dan `"Semua Tugas"`.
13. **[R-14 / R-39] FIXED:** Memberi `aria-hidden="true"` pada badge angka di `menu-tile.blade.php` (nama aksesibel tombol terbaca bersih `"Remedial 1 mapel"`) serta menonjolkan tile yang memiliki badge perhatian (`bg-[#F8FBF3] border-[#0B2B25]/40`).
14. **[R-11] FIXED:** Menyelaraskan radius pada hero (`rounded-b-2xl lg:rounded-2xl`), tombol (`rounded-xl`), badge (`rounded-lg`), dan bottom nav pill (`rounded-xl`) sesuai `DESIGN.md`.

---

## Delivery Gate (Post-Fix — `/siswa/beranda`)

### Block 1: Hard Gate (Absolute)
- **R-02 — PASS:** Judul terverifikasi `"Beranda | VokaLearn Siswa"`, bebas em dash (`—`).
- **R-03 — PASS:** `0` horizontal overflow di `1280x800`, `768x1024`, dan `375x812`; seluruh kontrol mobile `>= 44 px`; `scroll-pb-24` menjaga fokus keyboard di atas fixed bottom nav.
- **R-17 / R-18 / R-23 / R-36 / R-38 — PASS:** Seluruh data (`Andi Saputra`, `X GP 1`, `Pemetaan Topografi`, hitungan mapel/tugas) bersumber dari database; avatar memakai inisial `AS`.
- **R-24 — PASS:** Seluruh 12 tautan rute siswa terverifikasi `HTTP 200`.
- **R-25 — PASS:** Seluruh pasangan warna di atas `#FFFFFF`, `#F8FAF6`, `#FDF6E7`, `#0B2B25`, dan `#C6F26B` lolos WCAG AA `>= 4.5:1`.
- **R-26 — PASS:** Tile `"Remedial"` dan akordeon `#remedial-banner` berfungsi penuh membuka `#remedial-list` dan menggulirkan layar ke banner.
- **R-27 — PASS:** `x-empty-state` kontekstual tersedia untuk Jadwal/Tugas, serta `x-flash-alerts` memiliki `role="status"` / `role="alert"`.
- **R-28 — PASS:** Tidak ada FAQ.
- **R-32 — PASS:** Urutan Tab logis, `aria-controls="remedial-list"` terpasang, `:focus-visible` kontras di semua latar, dan tidak ada fokus yang tertutup bottom nav di mobile.
- **R-33 — PASS:** Tidak ada patch script eksternal.
- **R-34 — PASS (N/A):** Tidak ada theme toggle.
- **R-35 — PASS:** `npm run build` (`1.69s`), `php artisan test` (**47 passed, 435 assertions**), dan browser live terverifikasi dengan `0` console errors.
- **R-37 — PASS:** Selaras dengan [DESIGN.md](file:///c:/Users/skala/OneDrive/Documents/project/lms/DESIGN.md) (`ENERGY 1 / RHYTHM 2 / MOTION 1`).
- **R-39 — PASS:** `27/27` ikon `<svg>` memakai `aria-hidden="true"`, hanya 1 `<header>` visible di desktop, `<aside aria-label="Sidebar Portal Siswa">`, `<nav aria-label>`, `<main>`, dan hierarki heading `h1 -> h2 -> h3 -> h4` berurutan.
- **R-40 — PASS:** Google Fonts di `layouts/student-mobile.blade.php` dimuat secara non-blocking.

### Block 2: Purpose-Gate
- **R-01 / R-04 / R-06 / R-07 / R-08 / R-09 / R-10 / R-12 / R-13 / R-14 / R-19 / R-22 — PASS:** Animasi loop dan elemen dekoratif dihapus agar patuh pada `MOTION 1`, panah & wide-tracked uppercase dihapus, dan hierarki tile dengan perhatian (`badgeCount > 0`) dibedakan secara visual.

### Block 3: Liveliness
- **Dials, Focal Point, Whitespace & Accent — PASS:** Patuh pada `ENERGY 1 / RHYTHM 2 / MOTION 1` dengan fokus hero check-in + aksen lime terarah.

### Block 4: Craftsmanship & Quality Locks
- **C-1..C-5, R-05, R-11, R-15, R-16, R-20, R-21, R-29, R-30, R-31 — PASS:** Seluruh kontrol fungsional, skala radius selaras dengan `DESIGN.md`, palet konsisten, dan alasan desain tercatat.
