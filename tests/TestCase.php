<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Storage;

abstract class TestCase extends BaseTestCase
{
    /**
     * Aset front-end (Vite) tidak dibangun di CI, jadi tag @vite diganti kosong saat pengujian.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    /**
     * Seeder data contoh mengarsipkan PDF dokumen yang disetujui; disk palsu dipasang sebelum trait
     * RefreshDatabase men-seed database agar pengujian tidak menimpa arsip di storage aplikasi.
     *
     * @return array<class-string, class-string>
     */
    protected function setUpTraits(): array
    {
        Storage::fake('local');

        return parent::setUpTraits();
    }
}
