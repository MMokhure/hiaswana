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
            ->assertSeeInOrder(['About the first', 'Show slide 1 of 2: First <b>slide</b>', 'Show slide 2 of 2: Second slide'])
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
}
