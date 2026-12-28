<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Partner;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EventSponsorTest extends TestCase
{
    use RefreshDatabase;

    public function test_helina_2025_and_the_mou_are_shown_from_this_site(): void
    {
        $event = Event::firstWhere('title', 'HELINA 2025 Scientific Conference');
        foreach (['/', route('events.show', $event)] as $url) {
            $this->get($url)->assertOk()->assertSeeInOrder(['Sponsors', 'MEDITECH', 'Platinum sponsor', 'Diagnofirm', 'Bofedile', 'Partners', 'Ministry of Health'])
                ->assertDontSee('https://helina.africa', false);
        }
        $this->get('/')->assertSee('mou-boitekanelo-college.jpg')->assertDontSee('boitekanelo.ac.bw', false);
        $this->get('/events')->assertSee(route('events.show', $event));

        foreach ($event->sponsors as $sponsor) {
            $this->assertFileExists(public_path($sponsor->logo));
        }
        $this->assertFileExists(public_path(Partner::firstWhere('name', 'Boitekanelo College')->image));
    }

    public function test_draft_events_have_no_page(): void
    {
        $event = Event::create(['title' => 'Hidden', 'category' => 'forums', 'status' => 'draft']);
        $this->get(route('events.show', $event))->assertNotFound();
    }

    public function test_admin_can_add_and_remove_sponsors(): void
    {
        Storage::fake('public');
        $event = Event::create(['title' => 'Next', 'category' => 'conference', 'status' => 'published']);
        $this->post(route('admin.events.sponsors.store', $event), ['name' => 'X'])->assertRedirect(route('admin.login'));

        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $logo = UploadedFile::fake()->createWithContent('l.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));
        $this->post(route('admin.events.sponsors.store', $event), ['name' => 'X', 'level' => 'bogus'])->assertSessionHasErrorsIn('sponsor', ['level', 'logo']);
        $this->post(route('admin.events.sponsors.store', $event), ['name' => 'Small Co', 'level' => 'bronze', 'logo' => $logo])->assertSessionHasNoErrors();
        $sponsor = $event->sponsors()->first();
        Storage::disk('public')->assertExists($sponsor->logo);
        $this->get(route('admin.events.edit', $event))->assertOk()->assertSee('Small Co');
        $this->get(route('events.show', $event))->assertSee('Small Co')->assertSee('Bronze sponsor');

        // Not removable through another event.
        $this->delete(route('admin.events.sponsors.destroy', [Event::first(), $sponsor]))->assertNotFound();
        $this->delete(route('admin.events.destroy', $event));
        $this->assertModelMissing($sponsor);
        Storage::disk('public')->assertMissing($sponsor->logo);
    }
}
