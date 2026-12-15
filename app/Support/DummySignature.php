<?php

namespace App\Support;

use App\Models\User;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * Tanda tangan dummy setiap user untuk kolom Signature pada PDF: coretan tulisan sambung (SVG) yang dibangkitkan
 * dari nama dan NIK, sehingga tiap user punya bentuk sendiri yang selalu sama. Hanya gambar contoh, bukan tanda
 * tangan elektronik tersertifikasi (PRD 1.4 B.2).
 */
final class DummySignature
{
    /** Ukuran kanvas; setiap tanda tangan diskalakan ke kotak ini agar ukurannya seragam di PDF */
    public const WIDTH = 150;

    public const HEIGHT = 50;

    private const INK = '#1e2d7d';

    private const PADDING = 4;

    /** Huruf bertangkai ke atas dan ke bawah garis dasar */
    private const ASCENDERS = 'bdfhklt';

    private const DESCENDERS = 'gjpqy';

    private function __construct(private Randomizer $random) {}

    public static function dataUri(User $user): string
    {
        return 'data:image/svg+xml;base64,'.base64_encode(self::svg($user));
    }

    public static function svg(User $user): string
    {
        $signature = new self(new Randomizer(new Mt19937(crc32($user->nik ?: 'user-'.$user->id))));
        $penWidth = $signature->between(1.5, 2);
        $curves = $signature->fit(array_map(self::bezier(...), $signature->tilt($signature->draw(self::words((string) $user->name)))));
        $path = implode('', array_map(self::pathData(...), $curves));

        return sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" width="%1$d" height="%2$d" viewBox="0 0 %1$d %2$d">'
            .'<path d="%3$s" fill="none" stroke="%4$s" stroke-width="%5$.2F" stroke-linecap="round" stroke-linejoin="round"/></svg>',
            self::WIDTH, self::HEIGHT, $path, self::INK, $penWidth,
        );
    }

    /**
     * Kata-kata nama dalam huruf kecil tanpa keterangan dalam kurung, mis. "Dewi Lestari (Staff)" → [dewi, lestari].
     * Nama lebih dari dua kata diwakili kata pertama dan terakhir.
     *
     * @return list<string>
     */
    private static function words(string $name): array
    {
        preg_match_all('/\p{L}+/u', (string) preg_replace('/\(.*?\)/u', ' ', $name), $matches);
        $words = array_map(mb_strtolower(...), $matches[0]);
        if (count($words) > 2) {
            $words = [$words[0], $words[count($words) - 1]];
        }

        return $words ?: ['x'];
    }

    /**
     * Lintasan pena dengan garis dasar y = 0 (y negatif berarti ke atas). Huruf pertama tiap kata menjadi huruf
     * kapital yang tinggi, huruf berikutnya mengecil seperti tanda tangan (titik huruf i dan palang huruf t ikut
     * digambar), lalu ditutup coretan akhir.
     *
     * @param  list<string>  $words
     * @return list<list<array{float, float}>> goresan (pena diangkat di antaranya), masing-masing berisi titik x, y
     */
    private function draw(array $words): array
    {
        $xHeight = $this->between(6.5, 9.5);
        $letterWidth = $this->between(6.5, 9);
        $loopiness = $this->between(0.7, 1.3);
        $shrink = $this->between(0.86, 0.95);

        $strokes = [];
        $marks = [];
        $stroke = [];
        $x = 0.0;
        foreach ($words as $index => $word) {
            $letters = mb_str_split(mb_substr($word, 0, $index === 0 ? $this->random->getInt(4, 7) : $this->random->getInt(2, 5)));
            $capitalHeight = $xHeight * $this->between(2.4, 3.2);
            $capitalWidth = $letterWidth * $this->between(1.2, 1.6);
            if ($stroke === [] || $this->random->getInt(0, 2) > 0) {
                if ($stroke !== []) {
                    $strokes[] = $stroke;
                    $x += $this->between(5, 10);
                }
                $stroke = $this->random->getInt(0, 1) === 0
                    ? [[$x - $this->between(3, 6), $this->between(1, 4)], [$x, 0.0]]
                    : [[$x - $capitalWidth * $this->between(0.5, 0.8), -$capitalHeight * $this->between(0.6, 0.85)], [$x - $capitalWidth * 0.3, -$capitalHeight * 0.15], [$x, 0.0]];
            }

            if ($this->random->getInt(0, 2) > 0) {
                $x = $this->letter($stroke, $x, $capitalWidth, $capitalHeight, $letterWidth * $this->between(0.35, 0.55));
            } else {
                $x = $this->letter($stroke, $x, $capitalWidth * 0.7, $capitalHeight, $letterWidth * 0.05);
                $x = $this->letter($stroke, $x, $capitalWidth * 0.7, $capitalHeight * $this->between(0.6, 0.9), $letterWidth * 0.1);
            }
            $scale = 1.0;
            foreach (array_slice($letters, 1) as $letter) {
                $width = $letterWidth * $this->between(0.85, 1.15) * max($scale, 0.7);
                $isAscender = str_contains(self::ASCENDERS, $letter);
                $height = $xHeight * $scale * ($isAscender ? $this->between(1.9, 2.4) : $this->between(0.8, 1.15));
                $start = $x;
                $x = $this->letter($stroke, $x, $width, $height, $width * $loopiness * ($isAscender ? $this->between(0.3, 0.45) : $this->between(0.05, 0.3)));
                if ($letter === 'i' || $letter === 'j') {
                    $dot = [$start + $width / 2 + $this->between(1, 3), -$height - $xHeight * $this->between(0.6, 0.9)];
                    $marks[] = [$dot, [$dot[0] + 0.8, $dot[1] - 0.3]];
                } elseif ($letter === 't') {
                    $bar = -$height * $this->between(0.65, 0.8);
                    $marks[] = [[$start - $this->between(1, 3), $bar + 0.5], [$x + $this->between(2, 6), $bar - 0.5]];
                }
                if (str_contains(self::DESCENDERS, $letter)) {
                    $x = $this->letter($stroke, $x, $width * 0.8, -$xHeight * $scale * $this->between(1.4, 1.9), $width * $this->between(0.3, 0.45));
                }
                $scale *= $shrink;
            }
        }

        return [...$this->flourish($strokes, $stroke, $x, $xHeight), ...$marks];
    }

    /**
     * Satu huruf tulisan sambung dari garis dasar: naik setinggi $height lalu turun kembali (tinggi negatif = ikal
     * di bawah garis dasar). $loop lebih besar dari lebar/2π membuat pena mundur di puncak sehingga membentuk ikal.
     *
     * @param  list<array{float, float}>  $stroke
     */
    private function letter(array &$stroke, float $x, float $width, float $height, float $loop): float
    {
        $steps = 10;
        for ($i = 1; $i <= $steps; $i++) {
            $angle = 2 * M_PI * $i / $steps;
            $stroke[] = [$x + $width * $i / $steps + $loop * sin($angle), -$height * (1 - cos($angle)) / 2];
        }

        return $x + $width;
    }

    /**
     * Coretan penutup: garis bawah bergelombang, ekor yang naik, atau sapuan balik di bawah nama.
     *
     * @param  list<list<array{float, float}>>  $strokes
     * @param  list<array{float, float}>  $stroke
     * @return list<list<array{float, float}>>
     */
    private function flourish(array $strokes, array $stroke, float $end, float $xHeight): array
    {
        switch ($this->random->getInt(0, 2)) {
            case 0:
                $strokes[] = $stroke;
                $y = $this->between(5, 8);
                $phase = $this->between(0, M_PI);
                $stroke = [];
                for ($x = $this->between(-4, 6); $x <= $end + 8; $x += 6) {
                    $stroke[] = [$x, $y - $x * 0.04 + 1.5 * sin($phase + $x / 9)];
                }
                break;
            case 1:
                $stroke[] = [$end + $this->between(4, 7), -$xHeight * $this->between(0.4, 0.7)];
                $stroke[] = [$end + $this->between(10, 14), -$xHeight * $this->between(1.3, 1.8)];
                break;
            default:
                $stroke[] = [$end + $this->between(4, 7), $this->between(4, 6)];
                $stroke[] = [$end * 0.55, $this->between(9, 12)];
                $stroke[] = [$end * 0.15, $this->between(7, 10)];
                $stroke[] = [-$this->between(2, 6), $this->between(2, 5)];
        }
        $strokes[] = $stroke;

        return $strokes;
    }

    /**
     * Huruf dimiringkan ke kanan dan garis dasar sedikit diputar seperti tulisan tangan.
     *
     * @param  list<list<array{float, float}>>  $strokes
     * @return list<list<array{float, float}>>
     */
    private function tilt(array $strokes): array
    {
        $slant = $this->between(0.2, 0.45);
        $angle = deg2rad($this->between(-7, 1));

        return array_map(fn (array $stroke) => array_map(function (array $point) use ($slant, $angle) {
            $x = $point[0] - $point[1] * $slant;

            return [$x * cos($angle) - $point[1] * sin($angle), $x * sin($angle) + $point[1] * cos($angle)];
        }, $stroke), $strokes);
    }

    /**
     * Kurva Catmull-Rom melalui seluruh titik goresan sebagai rangkaian kurva Bézier kubik: titik awal, lalu tiap
     * segmen berupa dua titik kendali dan titik akhir.
     *
     * @param  list<array{float, float}>  $points
     * @return list<array{float, float}>
     */
    private static function bezier(array $points): array
    {
        $curve = [$points[0]];
        $last = count($points) - 1;
        for ($i = 0; $i < $last; $i++) {
            [$before, $from, $to, $after] = [$points[max($i - 1, 0)], $points[$i], $points[$i + 1], $points[min($i + 2, $last)]];
            $curve[] = [$from[0] + ($to[0] - $before[0]) / 6, $from[1] + ($to[1] - $before[1]) / 6];
            $curve[] = [$to[0] - ($after[0] - $from[0]) / 6, $to[1] - ($after[1] - $from[1]) / 6];
            $curve[] = $to;
        }

        return $curve;
    }

    /**
     * Skala seragam dan pusatkan ke kanvas WIDTH × HEIGHT. Titik kendali ikut dihitung karena kurva Bézier selalu
     * berada di dalam titik kendalinya, sehingga coretan tidak terpotong di tepi kanvas.
     *
     * @param  list<list<array{float, float}>>  $curves
     * @return list<list<array{float, float}>>
     */
    private function fit(array $curves): array
    {
        $points = array_merge(...$curves);
        $xs = array_column($points, 0);
        $ys = array_column($points, 1);
        [$left, $top] = [min($xs), min($ys)];
        [$width, $height] = [max(max($xs) - $left, 1), max(max($ys) - $top, 1)];
        $scale = min((self::WIDTH - 2 * self::PADDING) / $width, (self::HEIGHT - 2 * self::PADDING) / $height);
        $offsetX = (self::WIDTH - $width * $scale) / 2;
        $offsetY = (self::HEIGHT - $height * $scale) / 2;

        return array_map(fn (array $curve) => array_map(
            fn (array $point) => [($point[0] - $left) * $scale + $offsetX, ($point[1] - $top) * $scale + $offsetY],
            $curve,
        ), $curves);
    }

    /**
     * Data path SVG satu goresan: M ke titik awal, lalu satu perintah C per segmen Bézier.
     *
     * @param  list<array{float, float}>  $curve
     */
    private static function pathData(array $curve): string
    {
        $data = sprintf('M%.1F %.1F', ...$curve[0]);
        foreach (array_chunk(array_slice($curve, 1), 3) as [$control1, $control2, $end]) {
            $data .= sprintf('C%.1F %.1F %.1F %.1F %.1F %.1F', ...$control1, ...$control2, ...$end);
        }

        return $data;
    }

    private function between(float $min, float $max): float
    {
        return $this->random->getFloat($min, $max);
    }
}
