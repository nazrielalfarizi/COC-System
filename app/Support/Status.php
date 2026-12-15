<?php

namespace App\Support;

/** Status proses dokumen (FR-15). Dibedakan dari status akhir Major/Minor (BR-16). */
final class Status
{
    public const BELUM_DITUGASKAN = 'belum_ditugaskan';

    public const DITUGASKAN = 'ditugaskan';

    public const MENGERJAKAN = 'mengerjakan';

    public const PENGISIAN_SELESAI = 'pengisian_selesai';

    /** Tahap 1 persetujuan: personel Verified By (CVE) memverifikasi */
    public const MENUNGGU_VERIFIKASI = 'menunggu_verifikasi';

    /** Tahap 2 persetujuan: personel Approved By (AWO) menyetujui setelah verifikasi selesai */
    public const MENUNGGU_PERSETUJUAN = 'menunggu_persetujuan';

    public const PERLU_REVISI = 'perlu_revisi';

    public const DISETUJUI = 'disetujui';

    /** Mgr menutup rangkaian CoC yang sudah disetujui (close loop) */
    public const DITUTUP = 'ditutup';

    /** Urutan mengikuti alur kerja; dipakai juga sebagai urutan grafik "Alur Dokumen" */
    public const LABELS = [
        self::BELUM_DITUGASKAN => 'Belum Diberikan Penugasan',
        self::DITUGASKAN => 'Diberikan Penugasan Pengisian',
        self::MENGERJAKAN => 'Mengerjakan Form',
        self::PENGISIAN_SELESAI => 'Pengisian Selesai',
        self::MENUNGGU_VERIFIKASI => 'Menunggu Verifikasi',
        self::MENUNGGU_PERSETUJUAN => 'Menunggu Persetujuan',
        self::PERLU_REVISI => 'Perlu Revisi',
        self::DISETUJUI => 'Disetujui',
        self::DITUTUP => 'Ditutup',
    ];

    /** Warna status dalam urutan LABELS; urutan warna sudah diperiksa aman untuk buta warna (pasangan bersebelahan) */
    public const COLORS = [
        self::BELUM_DITUGASKAN => 'gray',
        self::DITUGASKAN => 'blue',
        self::MENGERJAKAN => 'amber',
        self::PENGISIAN_SELESAI => 'teal',
        self::MENUNGGU_VERIFIKASI => 'indigo',
        self::MENUNGGU_PERSETUJUAN => 'purple',
        self::PERLU_REVISI => 'red',
        self::DISETUJUI => 'green',
        self::DITUTUP => 'sky',
    ];

    /** Status di mana jawaban masih boleh diubah */
    public const EDITABLE = [self::BELUM_DITUGASKAN, self::DITUGASKAN, self::MENGERJAKAN, self::PERLU_REVISI];

    /** Status selama Approval Request berjalan */
    public const IN_APPROVAL = [self::MENUNGGU_VERIFIKASI, self::MENUNGGU_PERSETUJUAN];

    /** Status dokumen yang sudah disetujui (termasuk yang sudah ditutup Mgr) */
    public const APPROVED = [self::DISETUJUI, self::DITUTUP];

    public static function label(?string $s): string
    {
        return self::LABELS[$s] ?? '-';
    }
}
