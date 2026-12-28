<?php

namespace Tests\Feature;

use App\Models\Slide;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SlideshowTest extends TestCase
{
    use RefreshDatabase;

    private function slide(array $extra = []): void
    {
        Slide::create($extra + ['location' => 'hero', 'image_path' => 'assets/img/c2.jpg', 'sort_order' => 1, 'is_active' => true]);
    }

    public function test_slide_titles_show_and_hidden_slides_do_not(): void
    {
        $this->slide(['title' => 'First <b>slide</b>', 'subtitle' => 'About the first']);
        $this->slide(['title' => 'Second slide', 'sort_order' => 2]);
        $this->slide(['title' => 'Switched off', 'is_active' => false]);

        $this->get('/')->assertOk()
            ->assertSeeInOrder(['First <b>slide</b>', 'About the first', 'Second slide', 'Pause slideshow'])
            ->assertDontSee('First <b>slide</b>', false)
            ->assertDontSee('Switched off')
            ->assertDontSee('We bring together clinicians');
    }

    public function test_home_page_works_with_no_slides_or_an_untitled_one(): void
    {
        $this->get('/')->assertOk()->assertSee('assets/img/bg-img.jpeg')->assertDontSee('show-captions', false);

        $this->slide();
        $this->get('/')->assertOk()->assertSee('assets/img/c2.jpg')->assertDontSee('show-captions', false);
    }

    public function test_leader_posters_become_widescreen_photos_unless_their_text_was_edited(): void
    {
        $poster = fn (string $subtitle) => Slide::create(['title' => 'T', 'subtitle' => $subtitle, 'image_path' => 'assets/img/c2.jpg', 'location' => 'hero', 'is_active' => true]);
        $original = $poster('Bringing together clinicians, technologists, academics, and policymakers to strengthen health information systems.');
        $edited = $poster('Our own words');

        $migration = require database_path('migrations/2026_12_28_000800_widescreen_leader_slides.php');
        \Illuminate\Support\Facades\Schema::table('slides', fn ($table) => $table->dropColumn('focus'));
        $migration->up();

        $this->assertSame('assets/img/slide-benson-ncube.jpg', $original->fresh()->image_path);
        $this->assertSame('Dr. Benson Ncube (PhD), Vice President', $original->fresh()->subtitle);
        $this->assertSame('right', $original->fresh()->focus);
        $this->assertSame('assets/img/c2.jpg', $edited->fresh()->image_path);
        $this->assertSame('Our own words', $edited->fresh()->subtitle);
        $this->get('/')->assertOk()->assertSee('focus-right', false);
    }
}
