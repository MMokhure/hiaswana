<?php

namespace Tests\Feature;

use App\Models\Publication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_helina_2025_proceedings_are_listed_and_downloadable(): void
    {
        $pub = Publication::where('title', 'HELINA 2025 Conference Proceedings')->firstOrFail();
        $this->assertSame('published', $pub->status);
        $this->assertFalse($pub->isUploadedFile());
        $this->assertFileExists(public_path('assets/docs/HELINA_2025_Proceedings.pdf'));

        $this->get('/publications')->assertOk()
            ->assertSee('HELINA 2025 Conference Proceedings')
            ->assertSee(url('/assets/docs/HELINA_2025_Proceedings.pdf'), false);
    }

    public function test_links_for_web_links_and_uploaded_files(): void
    {
        $this->assertSame('https://example.org/x', (new Publication(['file_url' => 'https://example.org/x']))->link());
        $uploaded = new Publication(['file_url' => 'publications/a.pdf']);
        $this->assertTrue($uploaded->isUploadedFile());
        $this->assertStringEndsWith('/storage/publications/a.pdf', $uploaded->link());
        $this->assertNull((new Publication)->link());
    }
}
