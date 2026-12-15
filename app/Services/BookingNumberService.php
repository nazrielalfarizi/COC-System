<?php

namespace App\Services;

use App\Models\CocDocument;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Booking Number otomatis PTD/XXX/CC/MM/YYYY (FR-06, BR-03, PRD 6.1).
 * Nomor urut diambil dengan row lock di dalam transaksi supaya dua Admin yang
 * membuat dokumen bersamaan tidak memperoleh nomor yang sama.
 * Harus dipanggil di dalam DB::transaction().
 */
class BookingNumberService
{
    /** Pratinjau nomor berikutnya tanpa memakainya (untuk Input Form). Nomor final tetap ditentukan saat simpan. */
    public function peek(?Carbon $date = null): string
    {
        $cfg = config('coc.booking');
        $date ??= Carbon::now(config('coc.timezone'));
        $period = $this->period($date);
        $n = (int) DB::table('booking_sequences')->where('period', $period)->value('last_number') + 1;
        return $this->format($n, $date);
    }

    private function period(Carbon $date): string
    {
        return match (config('coc.booking.reset')) {
            'monthly' => $date->format('Y-m'),
            'never' => 'all',
            default => $date->format('Y'),
        };
    }

    private function format(int $n, Carbon $date): string
    {
        $cfg = config('coc.booking');
        return sprintf('%s/%s/%s/%s/%s', $cfg['prefix'], str_pad((string) $n, $cfg['pad'], '0', STR_PAD_LEFT), $cfg['code'], $date->format('m'), $date->format('Y'));
    }

    public function next(?Carbon $date = null): string
    {
        $cfg = config('coc.booking');
        $date ??= Carbon::now(config('coc.timezone'));

        $period = match ($cfg['reset']) {
            'monthly' => $date->format('Y-m'),
            'never' => 'all',
            default => $date->format('Y'),
        };

        DB::table('booking_sequences')->insertOrIgnore([
            'period' => $period, 'last_number' => 0, 'created_at' => now(), 'updated_at' => now(),
        ]);

        do {
            $row = DB::table('booking_sequences')->where('period', $period)->lockForUpdate()->first();
            $n = $row->last_number + 1;
            DB::table('booking_sequences')->where('id', $row->id)->update(['last_number' => $n, 'updated_at' => now()]);
            $number = sprintf('%s/%s/%s/%s/%s',
                $cfg['prefix'], str_pad((string) $n, $cfg['pad'], '0', STR_PAD_LEFT), $cfg['code'],
                $date->format('m'), $date->format('Y'));
            // jaga-jaga jika ada nomor yang pernah dimasukkan manual/migrasi
        } while (CocDocument::where('booking_number', $number)->exists());

        return $number;
    }
}
