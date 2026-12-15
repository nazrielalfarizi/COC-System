<<<<<<< HEAD
Proyek KP UNIKOM
=======
# Sistem CoC (Classification of Changes) – versi pertama

Aplikasi web untuk mengelola dokumen Classification of Changes sesuai PRD
"Pengembangan Sistem Pembuatan Dokumen CoC – PT Dirgantara Indonesia".

## Teknologi

| Lapisan | Pilihan | Alasan singkat |
|---|---|---|
| Backend | **Laravel 13 (PHP 8.3)** | Monolit MVC yang matang untuk aplikasi internal berbasis form & alur kerja; auth, validasi, transaksi DB, otorisasi, dan migrasi sudah tersedia; mudah di-deploy on-premise (Apache/Nginx + PHP-FPM) dan dikenal luas oleh tim KP. |
| Database | **MySQL/MariaDB atau PostgreSQL** (produksi), SQLite (demo) | Relasional, sesuai struktur TM/TH pada PRD Bab 7; row lock untuk Booking Number unik. |
| Tampilan | **Blade + Tailwind CSS v4**, dibundel **Vite 8** | Halaman tetap server-rendered (PRD 8.1). Design system di `resources/css/app.css` (token warna OKLCH, mode terang/gelap/sistem), komponen Blade di `resources/views/components`. Font Geist di-host sendiri saat build (aman untuk intranet). Node.js hanya dibutuhkan saat build, tidak di server. |
| Interaksi | **API platform web modern**, tanpa framework JS | Popover API + CSS Anchor Positioning (menu), `<dialog>` (konfirmasi), View Transitions (perpindahan halaman), Speculation Rules (prefetch tautan), container query (form pengisian). Modul kecil di `resources/js`. |
| PDF | **barryvdh/laravel-dompdf** | Generate PDF dari data tersimpan (BR-19) tanpa layanan eksternal. |
| SSO | Laravel Socialite (OIDC/Azure AD) atau paket SAML2 | Versi ini memakai login lokal NIK+password sebagai pengganti sampai detail SSO PTDI dikonfirmasi (butir 30). |

## Menjalankan (demo lokal)

Butuh PHP 8.3+ (ekstensi pdo_sqlite, mbstring, gd, dom), Composer, dan Node.js 20.19+ atau 22.12+ (hanya untuk build aset).

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate:fresh --seed     # skema + data contoh
php artisan db:seed --class=DummyDocumentSeeder   # opsional: +18 dokumen dummy, 2 per status proses
npm install && npm run build         # build CSS/JS/font ke public/build
php artisan serve                    # buka http://127.0.0.1:8000
php artisan test                     # skenario uji PRD Bab 10
```

`DummyDocumentSeeder` membuat dokumen lewat alur aplikasi (penugasan, jawaban, verifikasi/persetujuan, arsip) dengan akun demo di bawah. Seeder ini hanya menambah data, aman untuk database yang sedang dipakai, dan tidak menambah lagi bila dokumennya sudah ada.

Saat mengubah tampilan, jalankan `npm run dev` (atau `composer run dev`) agar perubahan CSS/Blade langsung terlihat.
Bila muncul galat "Unable to locate file in Vite manifest", jalankan ulang `npm run build`.

Akun demo (password `password`):

| NIK | Peran | Keterangan |
|---|---|---|
| SPV001 | Admin | SE2K Spv: semua dokumen, penugasan di semua dokumen, Management Pengguna & Form |
| MGR001 | Admin | SE2K Mgr: hak Spv + halaman Pengaturan dan Tutup CoC (close loop) |
| STF001, STF002 | User | SE2K Staff: membuat dokumen, mengisi semua panel, menugaskan personel pada dokumen yang ia buat/terlibat, mengajukan persetujuan |
| CVE000 … CVE008 | User | CVE pada panel 0 … 8: membuat dokumen, mengisi panelnya, memverifikasi sebagai Verified By |
| AWO000 … AWO008 | User | AWO pada panel 0 … 8: mengisi panelnya, menyetujui sebagai Approved By |
| CVE100 | User | CVE pada panel 3 dan 4 (contoh multi-afiliasi) |

Untuk MySQL ubah `DB_CONNECTION=mysql` dan isian `DB_*` di `.env`.

## Alur dokumen (Excel Role_and_CoC_Workflow_v.1, Flowchart "CoC Phase 2")

1. Staff, Admin, atau CVE membuat dokumen. Dokumen pertama selalu **Form Major (EST/Form 248, Template A)**: Booking Number dan Serial Number otomatis, header A. Title, B. Reason, C. Product Type.
2. Staff/Admin menugaskan CVE/AWO pada Questioner Panel 0–8; CVE/AWO mengisi panelnya. Prepared By (pembuat dokumen), Verified By (CVE) dan Approved By (AWO) terisi otomatis dari penugasan itu.
3. Klasifikasi bagian F Form 248: ada **Yes** di bagian D → *Major Changes to Type Design* → Ajukan Persetujuan dari Form 248. Semua **No/N/A** → *Minor Changes to Type Design* → sistem membuat **Form Minor (EST/Form 241, Template B)**: Booking Number baru, Serial Number sama, D. Reference = Booking Number Form 248; personel dan panel yang juga ada di Form 241 disalin.
4. Pada Form 241, Admin/Staff memilih E (Repair/Alteration) yang menentukan bagian F atau G; H. Classification dari jawaban. Lalu Ajukan Persetujuan dari Form 241 (berlaku juga untuk Form 248 asalnya).
5. Persetujuan dua tahap: **Verified By (CVE)** memverifikasi lebih dulu, lalu **Approved By (AWO)** menyetujui. Ditolak di tahap mana pun → Perlu Revisi. Disetujui → PDF final → Finished CoC Database.
6. SE2K Mgr menutup rangkaian yang sudah disetujui (**Tutup CoC**, status Ditutup, tercatat di log aktivitas).

Status proses: Belum Diberikan Penugasan → Diberikan Penugasan Pengisian → Mengerjakan Form → Pengisian Selesai → Menunggu Verifikasi → Menunggu Persetujuan → Disetujui → Ditutup (Perlu Revisi bila ditolak).

## Cakupan fitur (PRD Bab V)

- FR-01 Login, peran dibaca dari data role (bukan dipilih)
- FR-02 Management Pengguna: peran Admin/User, afiliasi SE2K Staff/Spv/Mgr, CVE/AWO per panel 0–8, satu orang bisa beberapa afiliasi
- FR-03/04 Manajemen Form: Template A (EST/Form 248) & B (EST/Form 241), pertanyaan per panel, urutan, wajib, aktif/nonaktif, pratinjau, unggah CSV, versi (draft → publikasi; dokumen lama tetap memakai versinya)
- FR-05–08 Dokumen CoC: Input Form (selalu Form 248), Booking Number `PTD/XXX/CC/MM/YYYY` dan Serial Number `SN-0001` otomatis & unik, tanggal pembuatan & usia dokumen, daftar/cari/filter/detail dengan tautan Form 248 ↔ Form 241 (Target Approval dilengkapi lewat Ubah Identitas; D. Reference Form 241 diisi sistem)
- FR-09/10 Penugasan Panel (hanya anggota panel, maks. 2) dan Prepared/Verified/Approved By yang diturunkan dari penugasan panel (Prepared = pembuat, Verified = CVE, Approved = AWO; Form 248 Major dan Form 241 baru bisa dikirim bila panel memuat minimal satu CVE dan satu AWO); dibuka Staff untuk dokumen yang ia buat/terlibat dan Spv/Mgr untuk semua dokumen, dicek di server
- FR-11 Tugas Saya + pembatasan akses di server: Staff, CVE, dan AWO hanya melihat dan membuka dokumen yang ia buat atau yang panelnya ditugaskan kepadanya (daftar, detail, isi form, PDF; tautan Form 248 ↔ Form 241 hanya tampil bila dokumen itu juga ditugaskan). Spv/Mgr melihat semua dokumen
- FR-12–15 Pengisian di sistem (Decision Yes/No/N/A + Justification), validasi kelengkapan, klasifikasi Form 248 (ada Yes → Major; semua No/N/A → pembuatan Form 241 otomatis), klasifikasi H Form 241, status proses terpisah dari status akhir
- FR-16 Monitoring: panel ditugaskan, progres, usia, status
- FR-17 Persetujuan dua tahap: verifikasi Verified By (CVE), lalu persetujuan Approved By (AWO); tolak (+komentar) di tahap mana pun → kembali untuk revisi
- FR-18/19 PDF dari data dengan tata letak EST/Form 248 dan EST/Form 241 (kotak No./Revision/Date/Page di tiap halaman, ringkasan APPROVAL + halaman rincian multidisiplin; watermark DRAFT sebelum disetujui/ditutup) dan arsip Finished CoC Database
- Tanda tangan dummy per user (`App\Support\DummySignature`, SVG dari nama + NIK; pratinjau di Edit Pengguna). Tercetak di kolom Signature setelah tindakannya tercatat: Prepared By saat form dikirim, Verified By/Approved By saat memverifikasi/menyetujui pada putaran yang tidak ditolak. Bukan tanda tangan elektronik tersertifikasi (PRD 1.4 B.2)
- SE2K Mgr: halaman Pengaturan (nilai `config/coc.php` disimpan di tabel `settings`) dan Tutup CoC
- FR-20–22 Dashboard Admin/User, log aktivitas, notifikasi di dalam sistem (N-01 … N-06) dengan penanda belum dibaca

## Asumsi untuk butir yang belum dikonfirmasi (PRD Bab XII)

Semua bisa diubah di `config/coc.php`, `.env`, atau halaman Pengaturan (SE2K Mgr) tanpa mengubah kode. Nilai yang diubah di Pengaturan disimpan di tabel `settings` dan menimpa nilai bawaan.

| Butir | Asumsi v1 |
|---|---|
| 1–2 Booking Number | XXX 3 digit, reset tiap tahun (`COC_BOOKING_RESET=yearly|monthly|never`) |
| 3 Personel per panel | Maks. 2 (`COC_MAX_PER_PANEL`) |
| 4 Pengirim form | Staff/Admin atau personel panel yang ditugaskan; form hanya terkirim bila semua pertanyaan wajib (semua panel) terjawab |
| 6–7 Persetujuan | Dua tahap: semua Verified By (CVE) memverifikasi, lalu semua Approved By (AWO) setuju (`COC_APPROVAL_RULE=all|any` untuk tahap AWO); paralel dalam tiap tahap |
| 9–10 PDF & arsip | PDF bisa dilihat kapan saja (DRAFT); final dibuat & diarsipkan otomatis saat disetujui |
| 14 Justification | Wajib untuk jawaban Yes |
| 18 Spv vs Mgr | Keduanya Admin; hanya Mgr yang membuka Pengaturan dan menutup CoC |
| 19 Progres | Pertanyaan wajib terjawab / total pertanyaan wajib |
| 24 Status penugasan | Berubah saat minimal satu panel ditugaskan |
| 26 Penugasan Form 241 | Penugasan panel yang juga ada di Form 241 disalin dari Form 248 (`copy_assignments_to_minor`); Verified/Approved By Form 241 mengikuti penugasan itu |
| 28 Cakupan persetujuan | Rangkaian Major diajukan dari Form 248; rangkaian Minor diajukan sekali dari Form 241 dan menyetujui Form 248 asalnya sekaligus; keduanya diarsipkan |
| 33 Personel sign-off | Tidak dipilih manual: Prepared By = pembuat dokumen, Verified By = CVE dan Approved By = AWO yang ditugaskan pada panel (tanpa batas jumlah tersendiri; PDF mencetak semua nama) |
| 35 Serial Number | Dibuat otomatis `SN-0001`, `SN-0002`, … saat Form 248 dibuat (nomor urut berjalan tanpa reset, melewati nomor yang sudah dipakai; format di `serial`); Form 241 memakai Serial Number Form 248 asalnya |
| Reklasifikasi | Form 248 yang sudah melahirkan Form 241 hanya dapat dikirim ulang menjadi Major oleh Admin; Form 241-nya tidak dilanjutkan |
| Penolakan rangkaian Minor | Form 248 asal ikut dikembalikan untuk revisi; kirim ulang Form 248 sebelum Form 241 diajukan lagi |

## Peta tabel PRD → database

| PRD | Tabel |
|---|---|
| TM_Pengguna | `users` + `user_affiliations` |
| TM_Panel | `panels` |
| TM_Template | `templates` |
| TM_Pertanyaan | `questions` |
| TH_Dokumen_CoC | `coc_documents` (+ `booking_sequences` untuk nomor urut Booking Number dan Serial Number, kunci `serial`) |
| TH_Penugasan_Panel | `panel_assignments` |
| TH_Penugasan_Personel | `personnel_assignments` |
| TH_Jawaban | `answers` |
| TH_Persetujuan | `approvals` |
| TH_Arsip | `archives` (file PDF di `storage/app/private/archives`) |
| TH_Log_Aktivitas | `activity_logs` |
| TH_Notifikasi | `coc_notifications` |
| (Pengaturan Mgr) | `settings` |

## Struktur kode penting

- `app/Services/WorkflowService.php` – inti alur: buat Form 248, simpan jawaban, kirim & klasifikasi, buat Form 241, persetujuan dua tahap (CVE → AWO), Tutup CoC, arsip/PDF
- `app/Services/BookingNumberService.php`, `app/Services/SerialNumberService.php` – penomoran otomatis dengan row lock
- `app/Services/DocumentAccess.php` – otorisasi server (NFR-02/03), termasuk hak penugasan Staff dan Tutup CoC
- `app/Services/SettingService.php` + middleware `ApplyCocSettings` – Pengaturan Mgr yang menimpa `config('coc')`; middleware `EnsureManager` membatasi halaman Mgr
- `app/Support/Status.php` – daftar status proses
- `tests/Feature/CocWorkflowTest.php` – skenario AT-01 … AT-16 dan alur Excel

Data contoh bukan data operasional PTDI. Teks pertanyaan masih placeholder sampai teks resmi tersedia.
#   C O C - S y s t e m  
 
>>>>>>> 269ebff (add signature)
