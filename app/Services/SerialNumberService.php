<?php

namespace App\Services;

use App\Models\CocDocument;
use Illuminate\Support\Facades\DB;

/**
 * Serial Number otomatis SN-0001, SN-0002, … untuk setiap Form 248 baru (tanpa input manual).
 * Form 241 yang dibuat sistem memakai Serial Number Form 248 asalnya (butir 35).
 * Nomor urut berjalan tanpa reset dan disimpan di booking_sequences dengan kunci "serial",
 * diambil dengan row lock seperti Booking Number supaya dua dokumen yang dibuat bersamaan
 * tidak memperoleh nomor yang sama. next() harus dipanggil di dalam DB::transaction().
 */
class SerialNumberService
{
    private const SEQUENCE = 'serial';

    /** Pratinjau Serial Number berikutnya tanpa memakainya (untuk Input Form). Nomor final tetap ditentukan saat simpan. */
    public function peek(): string
    {
        $last = (int) DB::table('booking_sequences')->where('period', self::SEQUENCE)->value('last_number');

        return $this->format($this->nextUnusedNumber($last));
    }

    public function next(): string
    {
        DB::table('booking_sequences')->insertOrIgnore([
            'period' => self::SEQUENCE, 'last_number' => 0, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $row = DB::table('booking_sequences')->where('period', self::SEQUENCE)->lockForUpdate()->first();
        $number = $this->nextUnusedNumber($row->last_number);
        DB::table('booking_sequences')->where('id', $row->id)->update(['last_number' => $number, 'updated_at' => now()]);

        return $this->format($number);
    }

    /** Lewati nomor yang sudah dipakai dokumen lama, mis. Serial Number yang dulu diketik manual. */
    private function nextUnusedNumber(int $last): int
    {
        $number = $last;

        do {
            $number++;
        } while (CocDocument::where('serial_number', $this->format($number))->exists());

        return $number;
    }

    private function format(int $number): string
    {
        $cfg = config('coc.serial');

        return $cfg['prefix'].'-'.str_pad((string) $number, $cfg['pad'], '0', STR_PAD_LEFT);
    }
}
