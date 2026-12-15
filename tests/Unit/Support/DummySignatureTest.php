<?php

namespace Tests\Unit\Support;

use App\Models\User;
use App\Support\DummySignature;
use PHPUnit\Framework\TestCase;

class DummySignatureTest extends TestCase
{
    /** Ragam nama: satu kata, keterangan dalam kurung, lebih dari dua kata, huruf beraksen, tanpa huruf */
    private const USERS = [
        ['nik' => 'SPV001', 'name' => 'Andi Pratama (Spv)'],
        ['nik' => 'STF001', 'name' => 'Dewi Lestari (Staff)'],
        ['nik' => 'CVE003', 'name' => 'Fajar (CVE P3)'],
        ['nik' => 'CVE100', 'name' => 'Galih Saputra (CVE P3, P4)'],
        ['nik' => 'AWO006', 'name' => 'Wahyu (AWO P6)'],
        ['nik' => 'X01', 'name' => 'Muhammad Rizky Ananda Putra'],
        ['nik' => 'X02', 'name' => 'Agnès Müller'],
        ['nik' => 'X03', 'name' => '(Admin)'],
    ];

    public function test_same_user_gets_the_same_signature_on_every_render(): void
    {
        $user = new User(self::USERS[2]);

        $first = DummySignature::svg($user);

        $this->assertSame($first, DummySignature::svg(new User(self::USERS[2])));
    }

    public function test_each_user_gets_a_different_signature(): void
    {
        $signatures = array_map(fn (array $attributes) => DummySignature::svg(new User($attributes)), self::USERS);

        $this->assertCount(count(self::USERS), array_unique($signatures));
    }

    public function test_signature_is_drawn_inside_its_fixed_150_by_50_canvas(): void
    {
        foreach (self::USERS as $attributes) {
            $svg = simplexml_load_string(DummySignature::svg(new User($attributes)));

            preg_match_all('/-?\d+(?:\.\d+)?/', (string) $svg->path['d'], $matches);
            $coordinates = array_map(floatval(...), $matches[0]);
            $xs = array_values(array_filter($coordinates, fn (int $i) => $i % 2 === 0, ARRAY_FILTER_USE_KEY));
            $ys = array_values(array_filter($coordinates, fn (int $i) => $i % 2 === 1, ARRAY_FILTER_USE_KEY));
            $this->assertSame(['150', '50'], [(string) $svg['width'], (string) $svg['height']], $attributes['nik']);
            $this->assertGreaterThanOrEqual(0, min($xs), $attributes['nik']);
            $this->assertLessThanOrEqual(150, max($xs), $attributes['nik']);
            $this->assertGreaterThanOrEqual(0, min($ys), $attributes['nik']);
            $this->assertLessThanOrEqual(50, max($ys), $attributes['nik']);
        }
    }
}
