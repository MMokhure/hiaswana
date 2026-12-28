<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Meeting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class WhatsOnTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // HELINA 2025 and the 2027 AGM are added by migrations
        Event::query()->delete();
        Meeting::query()->delete();
        Carbon::setTestNow('2027-03-10 10:00:00');
    }

    private function event(array $extra = []): Event
    {
        return Event::create($extra + ['title' => 'Big Conference', 'category' => 'conference', 'status' => 'published',
            'show_on_home' => true, 'event_date' => '2027-03-08', 'end_date' => '2027-03-10']);
    }

    private function meeting(array $extra = []): Meeting
    {
        return Meeting::create($extra + ['title' => 'AGM 2027', 'type' => 'agm', 'status' => 'open', 'show_on_site' => true,
            'starts_at' => '2027-03-10 09:00', 'venue' => 'Gaborone Hall', 'description' => 'Private details']);
    }

    public function test_event_moves_from_coming_up_to_past_after_its_last_day(): void
    {
        $this->event();
        $this->get('/')->assertOk()->assertSee('id="coming-up"', false)->assertDontSee('id="past-events"', false)->assertSee('8–10 March 2027');
        Carbon::setTestNow('2027-03-11 00:30:00');
        $this->get('/')->assertDontSee('id="coming-up"', false)->assertSee('id="past-events"', false)->assertSee('Big Conference');
    }

    public function test_only_chosen_and_published_items_are_public(): void
    {
        $this->event(['show_on_home' => false]);
        $this->event(['status' => 'draft']);
        $this->meeting(['show_on_site' => false]);
        $this->meeting(['status' => 'draft']);
        $this->get('/')->assertOk()->assertDontSee('Big Conference')->assertDontSee('AGM 2027');
        $this->get('/events')->assertOk()->assertDontSee('AGM 2027');
    }

    public function test_agm_notice_shows_until_its_day_is_over_without_private_details(): void
    {
        $this->meeting();
        foreach (['/', '/events'] as $url) {
            $this->get($url)->assertOk()->assertSee('AGM 2027')->assertSee('Gaborone Hall')->assertDontSee('Private details');
        }
        Carbon::setTestNow('2027-03-11 08:00:00');
        $this->get('/')->assertDontSee('AGM 2027');
    }

    public function test_helina_2025_is_on_the_home_page_after_migrating(): void
    {
        (require database_path('migrations/2026_12_28_000200_add_helina_2025_event.php'))->up();
        $this->get('/')->assertSee('HELINA 2025 Scientific Conference')->assertSee('28–29 August 2025')->assertSee('assets/img/P1.jpg');
        $this->get('/events')->assertSee('assets/img/P1.jpg');
    }

    public function test_agm_2027_is_announced_after_migrating(): void
    {
        Carbon::setTestNow('2026-12-28 10:00:00');
        $file = '2026_12_28_000400_add_participation_and_agm_2027.php';
        $migrate = function () use ($file) {
            $migration = require database_path('migrations/' . $file);
            $migration->down();
            $migration->up();
        };
        $migrate();
        foreach (['/', '/events'] as $url) {
            $this->get($url)->assertOk()->assertSee('Friday, 22 January 2027, time to be confirmed')
                ->assertSee('Hybrid: physical and virtual')->assertDontSee('00:00')->assertDontSee('your invitation email');
        }

        // Already entered by an admin: their details stay and nothing is added twice.
        Meeting::query()->update(['title' => 'Our AGM', 'starts_at' => '2027-01-22 09:00:00', 'show_on_site' => false]);
        $migrate();
        $this->assertSame(1, Meeting::count());
        $this->get('/')->assertSee('Our AGM')->assertSee('22 January 2027, 09:00')->assertSee('Hybrid: physical and virtual');
    }

    public function test_agm_2027_contacts_are_added_once(): void
    {
        $migration = require database_path('migrations/2026_12_28_000600_add_agm_2027_contacts.php');
        $agm = $this->meeting(['starts_at' => '2027-01-22']);
        $other = $this->meeting(['starts_at' => '2027-04-01']);
        $migration->up();
        $this->assertSame(['Fioana Kesalefa', 'Ogone Ganetsang'], array_column($agm->fresh()->contactList(), 'name'));
        $this->assertNull($other->fresh()->contacts);

        $agm->update(['contacts' => 'Someone Else; else@example.org']);
        $migration->up();
        $this->assertSame('Someone Else; else@example.org', $agm->fresh()->contacts);
    }

    public function test_meeting_contacts_are_shown_and_checked(): void
    {
        $this->meeting(['contacts' => "First Contact; first@example.org\nSecond Contact; second@example.org"]);
        $this->get('/')->assertSee('First Contact')->assertSee('mailto:second@example.org', false)->assertDontSee('Ask a question');

        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $data = ['title' => 'AGM', 'type' => 'agm', 'status' => 'open', 'starts_at' => '2027-05-01T09:00'];
        $this->post(route('admin.meetings.store'), $data + ['contacts' => 'No address here'])->assertSessionHasErrors('contacts');
        $this->post(route('admin.meetings.store'), $data + ['contacts' => "A Person; a@example.org\r\n\r\nB Person; b@example.org"])->assertSessionHasNoErrors();
        $this->assertCount(2, Meeting::latest('id')->first()->contactList());
    }

    public function test_admin_can_set_the_new_fields(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $data = ['title' => 'Next one', 'category' => 'conference', 'status' => 'published', 'theme' => 'Data for health',
            'event_date' => '2027-09-30', 'end_date' => '2027-10-02', 'link_url' => 'https://example.org/next', 'show_on_home' => '1'];
        $this->post(route('admin.events.store'), $data)->assertSessionHasNoErrors();
        $this->get('/')->assertSee('30 September – 2 October 2027')->assertSee('https://example.org/next');
        $this->post(route('admin.events.store'), ['link_url' => 'javascript:alert(1)', 'end_date' => '2027-01-01'] + $data)->assertSessionHasErrors(['link_url', 'end_date']);
        $this->get(route('admin.events.edit', Event::first()))->assertOk()->assertSee('Data for health');
        $this->put(route('admin.events.update', Event::first()), array_diff_key($data, ['show_on_home' => 1]));
        $this->assertFalse(Event::first()->show_on_home);

        $this->post(route('admin.meetings.store'), ['title' => 'AGM', 'type' => 'agm', 'status' => 'open', 'starts_at' => '2027-05-01T09:00', 'show_on_site' => '1', 'participation' => 'hybrid'])->assertSessionHasNoErrors();
        $this->assertTrue(Meeting::first()->show_on_site);
        $this->assertSame('hybrid', Meeting::first()->participation);
    }
}
