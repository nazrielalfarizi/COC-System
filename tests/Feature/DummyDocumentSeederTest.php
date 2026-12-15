<?php

namespace Tests\Feature;

use App\Models\CocDocument;
use App\Support\Status;
use Database\Seeders\DummyDocumentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Data dummy tambahan yang dibuat lewat alur aplikasi di atas data contoh DatabaseSeeder */
class DummyDocumentSeederTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_dummy_seeder_adds_two_documents_for_every_status(): void
    {
        $lastId = CocDocument::max('id');

        $this->seed(DummyDocumentSeeder::class);

        $added = CocDocument::where('id', '>', $lastId)->get();
        $perStatus = collect(Status::LABELS)->map(fn (string $label, string $status) => $added->where('process_status', $status)->count())->all();
        $this->assertSame(array_fill_keys(array_keys(Status::LABELS), 2), $perStatus);
    }

    public function test_running_dummy_seeder_again_adds_no_documents(): void
    {
        $this->seed(DummyDocumentSeeder::class);
        $count = CocDocument::count();

        $this->seed(DummyDocumentSeeder::class);

        $this->assertSame($count, CocDocument::count());
    }
}
