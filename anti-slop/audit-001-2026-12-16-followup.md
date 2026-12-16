# Anti-Slop Follow-Up Report #001 — Halaman Utama (`/` -> `/login`)

- **Tanggal:** 2026-12-16
- **Merujuk ke:** [audit-001-2026-12-16.md](audit-001-2026-12-16.md)
- **Item Disetujui:** Semua (`#1` sampai `#15`)
- **Build & Runtime Check:** `npm run build` sukses (`app-B8xwZuLF.css` 108.64 kB, `app-JPzkXxP6.js` 64.19 kB, `885ms`); server live `http://127.0.0.1:8000` diuji di Desktop (`1280x800`), Tablet (`768x1024`), dan Mobile (`375x812`) dengan `0` console errors.

---

## Ringkasan Perbaikan per Nomor Temuan

1. **[R-02] FIXED:** Menghapus karakter em dash (`—`) dari judul dan teks di `resources/views/auth/login.blade.php` dan `resources/views/layouts/guest.blade.php`.
2. **[R-03] FIXED:** Menaikkan tinggi tap target seluruh elemen interaktif di `login.blade.php` & `components/button.blade.php`: `#email` (`44px`), `#password` (`44px`), `label[for="remember"]` (`44px`, checkbox `20x20px`), `#login-submit-btn` (`46px`), dan tautan `/verifikasi` (`44px`).
3. **[R-03] FIXED:** Mengubah urutan DOM + `order-1 md:order-2` pada form panel dan `order-2 md:order-1` pada brand panel sehingga pada viewport mobile (`375x812`) seluruh form login (`h1` hingga tautan `/verifikasi`) tampil di atas fold (`y=101..544px`).
4. **[R-25] FIXED:** Mengganti `border-slate-300` (`1.48:1`) menjadi `border-slate-500` (`4.76:1`) dan menambahkan `placeholder:text-slate-500` (`4.76:1`) pada `#FFFFFF`.
5. **[R-27] FIXED:** Menambahkan loading state pada submit form (`#login-submit-btn` menjadi `disabled`, `aria-busy="true"`, spinner aktif, teks berubah ke `"Memproses..."`) serta reset otomatis pada `pageshow`.
6. **[R-32] FIXED:** Menghapus `focus:outline-none` dan menggantinya dengan `focus:outline-2 focus:outline-offset-2 focus:outline-[#0B2B25]` pada input serta `focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B2B25]` pada komponen tombol (`components/button.blade.php`).
7. **[R-37] FIXED:** Membuat `DESIGN.md` di root proyek dengan deklarasi Design Read dan dial `ENERGY 1 / RHYTHM 2 / MOTION 1`.
8. **[R-39] FIXED:** Menambahkan landmark `<main id="main-content">` di `layouts/guest.blade.php`, asosiasi `<label for>` + `id` pada seluruh field form, `role="alert"` + ikon peringatan pada error banner, `cursor-pointer` di base layer `app.css` & checkbox, serta menetapkan `"Masuk ke Portal"` sebagai satu-satunya `<h1>` dan `"Portal Pembelajaran & Administrasi Akademik SMK (30:70)."` sebagai `<h2>`.
9. **[R-40] FIXED:** Mengubah pemuatan Google Fonts di `layouts/guest.blade.php` menjadi non-blocking (`media="print" onload="this.media='all'"` + `<noscript>`).
10. **[R-01] FIXED:** Mengganti gradient 3-stop dan glow orb `blur-3xl` pada `login.blade.php` menjadi permukaan solid `#071E1A` dan `#0B2B25` sesuai `DESIGN.md`.
11. **[R-06] FIXED:** Menghapus `uppercase tracking-wider` pada subjudul `"LMS SMK Multi-Sekolah"` dan mendokumentasikan alasan `Plus Jakarta Sans` + `Space Grotesk` di `DESIGN.md`.
12. **[R-08] FIXED:** Menghapus panah dekoratif `&rarr;` dari tautan `Verifikasi QR E-Sertifikat & Rapor`.
13. **[R-12] FIXED:** Mengganti `shadow-2xl` menjadi `shadow-lg shadow-black/25 border border-white/15` dengan alasan elevasi tercatat di `DESIGN.md`.
14. **[R-16 / R-38] FIXED:** Menyederhanakan copy panel brand menjadi deskripsi faktual modul VokaLearn dan membungkus blok akun demo dalam `@env('local') ... @endenv`.
15. **[R-31] FIXED:** Mencatat alasan satu baris untuk seluruh keputusan palet, tipografi, radius, elevasi, dan komposisi di `DESIGN.md`.

---

## Delivery Gate (Full Report — Post-Fix)

### Block 1: Hard Gate (Absolute)
- **R-02 — PASS:** Tidak ada em dash (`—`) di `login.blade.php` maupun `guest.blade.php`; judul halaman terverifikasi `"Masuk | VokaLearn LMS SMK"`.
- **R-03 — PASS:** `0` horizontal overflow di `1280x800`, `768x1024`, dan `375x812`; semua 5 target interaktif `>= 44px` (`44px`–`46px`); form login lengkap tampil di atas fold mobile (`y <= 544px`).
- **R-17 — PASS:** Tidak ada statistik tanpa sumber; hanya rasio Kurikulum SMK `30:70` dan versi `v1.0.0`.
- **R-18 — PASS:** Tidak ada testimoni atau avatar fiktif.
- **R-23 — PASS:** Memakai monogram teks `VL` sesuai identitas yang sudah ada.
- **R-24 — PASS:** Tautan `Verifikasi QR E-Sertifikat & Rapor` menuju `/verifikasi` (`HTTP 200`, `0` console errors).
- **R-25 — PASS:** Seluruh kontras teks (`#0F172A/#FFFFFF` = `17.85:1`, `#475569/#FFFFFF` = `7.58:1`, `#9F1239/#FFF1F2` = `7.30:1`, `#FFFFFF/#0B2B25` = `15.15:1`, `#A9C2B9/#0B2B25` = `8.01:1`, `#C6F26B/#0B2B25` = `11.77:1`) dan kontras non-teks border input (`#64748B/#FFFFFF` = `4.76:1`) lolos `contrast-check.py`.
- **R-26 — PASS:** Seluruh kontrol interaktif berfungsi nyata (validasi HTML5 pada submit kosong, `POST /login` error banner & `old('email')` pada kredensial salah, checkbox toggle, navigasi `/verifikasi`).
- **R-27 — PASS:** Error state (`role="alert"`) dan loading state (`Memproses...` + `disabled` + `aria-busy`) terverifikasi berfungsi saat submit; halaman login bukan data table sehingga empty state tidak berlaku.
- **R-28 — PASS:** Tidak ada bagian FAQ.
- **R-32 — PASS:** Urutan `Tab` logis (`#email -> #password -> #remember -> #login-submit-btn -> /verifikasi`), `label[for]` memfokuskan input, dan outline fokus `2px solid #0B2B25` terlihat jelas di kelima kontrol.
- **R-33 — PASS:** Seluruh perubahan ditulis langsung di file Blade/CSS sumber tanpa script patch.
- **R-34 — PASS (N/A):** Tidak ada theme toggle pada halaman publik.
- **R-35 — PASS:** `npm run build` sukses (`885ms`) dan seluruh kontrol diuji klik/Tab/submit di browser live (`1280x800`, `768x1024`, `375x812`) dengan `0` console errors dan `11/11` request `HTTP 200`.
- **R-36 — PASS:** Tidak ada klaim sertifikasi/performa palsu.
- **R-37 — PASS:** `DESIGN.md` tersedia dengan Design Read dan dial `ENERGY 1 / RHYTHM 2 / MOTION 1`.
- **R-38 — PASS:** Konten faktual dan akun demo dibatasi ke `@env('local')`.
- **R-39 — PASS:** `<html lang="id">`, `<title>` unik, `<main id="main-content">`, satu `<h1>` + `<h2>` terurut, `<label for>`, `role="alert"`, `cursor: pointer` di base layer `app.css`, `disabled:cursor-not-allowed`, dan `motion-reduce:animate-none`.
- **R-40 — PASS:** Tidak ada gambar/media tanpa ukuran pada `/login` dan Google Fonts dimuat non-blocking (`media="print" onload="this.media='all'"`).

### Block 2: Purpose-Gate
- **R-01 — PASS:** Permukaan solid `#071E1A` dan `#0B2B25` dengan alasan hierarki tertulis di `DESIGN.md`.
- **R-04 — PASS:** Hanya 1 ikon peringatan fungsional di alert error (`aria-hidden="true"`) dan spinner loading fungsional.
- **R-06 — PASS:** Alasan pemilihan `Plus Jakarta Sans` & `Space Grotesk` tercatat di `DESIGN.md`; label wide-tracked uppercase telah dihapus.
- **R-07 — PASS:** Tidak ada pola background grid/dots.
- **R-08 — PASS:** Panah dekoratif `&rarr;` dihapus.
- **R-09 — PASS:** Tidak ada capsule badge dekoratif.
- **R-10 — PASS:** Tidak ada glassmorphism pada halaman login.
- **R-12 — PASS:** `shadow-lg shadow-black/25` hanya pada kartu portal utama dengan alasan elevasi di `DESIGN.md`.
- **R-13 — PASS:** Tidak ada glow dekoratif.
- **R-14 — PASS:** Tidak ada feature card grid.
- **R-19 — PASS:** Hanya transisi hover/active `150ms` dan spinner loading saat submit sesuai `MOTION 1`, menghormati `prefers-reduced-motion`.
- **R-22 — PASS:** Tidak ada ilustrasi generik.

### Block 3: Liveliness
- **Dials & Design Read — PASS:** Dideklarasikan eksplisit di `DESIGN.md` (`ENERGY 1 / RHYTHM 2 / MOTION 1`).
- **Focal Point — PASS:** Panel form `"Masuk ke Portal"` dengan CTA `Masuk VokaLearn` menjadi satu titik fokus utama.
- **Whitespace & Accent — PASS:** Aksen `#C6F26B` hanya dipakai pada monogram `VL`, sub-merek, dan teks CTA utama; ruang napas seimbang di desktop maupun mobile.

### Block 4: Craftsmanship & Quality Locks
- **C-1 — PASS:** Seluruh keputusan visual dan copy memiliki alasan tertulis di `DESIGN.md`.
- **C-2 — PASS:** Seluruh tombol, input, checkbox, dan tautan berfungsi nyata.
- **C-3 — PASS:** Tidak ada section template landing page yang dipaksakan.
- **C-4 — PASS:** Teruji di 3 ukuran layar, keyboard-only navigation, validation state, error state, dan loading state.
- **C-5 — PASS:** Tidak ada klaim atau testimoni fiktif.
- **R-05 — PASS:** Komposisi 2-panel split card sesuai konteks portal masuk.
- **R-11 — PASS:** Variasi radius berjenjang (`rounded-2xl`, `rounded-xl`, `rounded-md`).
- **R-15 — PASS:** CTA spesifik (`Masuk VokaLearn`).
- **R-16 — PASS:** Copy faktual dan bebas buzzword AI.
- **R-20 — PASS:** Identitas visual forest `#0B2B25` + lime `#C6F26B` milik VokaLearn terjaga.
- **R-21 — PASS:** Tema kontras gelap/terang konsisten di semua komponen halaman masuk.
- **R-29 — PASS:** Palet terkunci pada 2 warna inti (`#0B2B25`/`#071E1A`, `#F1F4EC`/`#FFFFFF`) + 1 aksen (`#C6F26B`).
- **R-30 — PASS:** Tidak meniru layout produk populer lain.
- **R-31 — PASS:** Alasan satu baris untuk warna, tipografi, radius, elevasi, dan reflow tercatat di `DESIGN.md`.
