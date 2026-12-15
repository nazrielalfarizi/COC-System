<?php

/**
 * Pengaturan yang masih menunggu konfirmasi PTDI (PRD Bagian 12).
 * Nilai di sini adalah nilai bawaan. SE2K Mgr dapat mengubahnya lewat halaman Pengaturan;
 * nilai yang diubah disimpan di tabel settings dan menimpa nilai bawaan ini (App\Services\SettingService).
 */
return [
    // Butir 1 & 2: format dan reset nomor urut Booking Number PTD/XXX/CC/MM/YYYY
    'booking' => [
        'prefix' => 'PTD',
        'code' => 'CC',
        'reset' => env('COC_BOOKING_RESET', 'yearly'), // yearly | monthly | never
        'pad' => 3,
    ],

    // Butir 35: Serial Number dibuat otomatis SN-0001, SN-0002, … (nomor urut berjalan, tanpa reset)
    // saat Form 248 dibuat; Form 241 memakai Serial Number Form 248 asalnya
    'serial' => [
        'prefix' => 'SN',
        'pad' => 4,
    ],

    // Butir 3: batas personel AWO/CVE per panel (v1 = 2). Butir 33: Prepared By = pembuat dokumen,
    // Verified By = CVE dan Approved By = AWO pada penugasan panel, sehingga tidak ada batas tersendiri.
    'max_per_panel' => (int) env('COC_MAX_PER_PANEL', 2),

    // Butir 14: Justification wajib untuk Decision apa saja
    'justification_required_for' => ['yes'],

    // Butir 12 & NFR-12: zona waktu operasional
    'timezone' => env('COC_TIMEZONE', 'Asia/Jakarta'),

    // Butir 6: aturan tahap persetujuan AWO: 'all' = semua Approved By harus setuju, 'any' = cukup satu.
    // Tahap verifikasi CVE selalu menunggu semua Verified By.
    'approval_rule' => env('COC_APPROVAL_RULE', 'all'),

    // Butir 26: salin penugasan panel Form 248 ke Form 241 yang dibuat otomatis (hanya panel yang juga
    // ada di Form 241); Verified/Approved By Form 241 mengikuti penugasan tersebut
    'copy_assignments_to_minor' => true,
];
