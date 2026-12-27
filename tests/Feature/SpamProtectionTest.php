<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\User;
use App\Support\SpamGuard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SpamProtectionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Storage::fake('public');
    }

    private function person(array $extra = []): array
    {
        return array_merge([
            'name' => 'Neo', 'surname' => 'Kgosi-Molefe', 'identification_number' => 'BW 123456789', 'nationality' => 'Motswana',
            'residential_address' => 'Plot 1, Gaborone', 'email' => 'neo@example.com', 'phone' => '+267 71 234 567',
            'organization' => 'Ministry of Health', 'category' => 'Professional', 'consent_privacy' => '1', 'consent_terms' => '1',
            'form_stamp' => SpamGuard::stamp(time() - 90),
        ], $extra);
    }

    /** The bot application seen on the live site. */
    private function botFromScreenshot(array $extra = []): array
    {
        return $this->person(array_merge([
            'name' => '* * * SCAM SERVICE 24/7: https://myxa.cc/ * * * hs=80983884aaf15b2ecdb4eb834c360b9a* xxx*',
            'surname' => 'dnw9k9', 'identification_number' => '856904789656', 'nationality' => 'xk60yy',
            'email' => '2ry~e95v0d4d2y@merepost.com', 'phone' => '856904789656', 'organization' => 'x5ygrf',
            'residential_address' => 'vngaky', 'postal_address' => '2rro8o', 'category' => 'Institutional', 'motivation' => '0rhtif',
        ], $extra));
    }

    public function test_a_person_can_still_apply(): void
    {
        $this->get('/membership')->assertOk()->assertSee(SpamGuard::HONEYPOT)->assertSee(SpamGuard::STAMP);
        $this->post('/membership', $this->person())->assertSessionHasNoErrors()->assertSessionHas('success');
        $this->assertSame(1, Member::count());
        $this->assertSame(0, DB::table('blocked_submissions')->count());
    }

    public function test_the_screenshot_bot_is_rejected_by_field_rules(): void
    {
        $this->from('/membership')->post('/membership', $this->botFromScreenshot([
            'payment_proof' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf'),
        ]))->assertSessionHasErrors(['name', 'surname', 'nationality', 'email']);
        $this->assertSame(0, Member::count());
        $this->assertSame([], Storage::disk('public')->allFiles());
        Mail::assertNothingSent();
    }

    public function test_messages_people_understand(): void
    {
        $this->from('/membership')->post('/membership', $this->person([
            'name' => 'Neo2', 'phone' => 'call me', 'organization' => 'see www.example.com', 'email' => 'neo@yopmail.com',
        ]))->assertSessionHasErrors([
            'name' => 'Please use letters only in your name.',
            'phone' => 'Enter a phone number with digits only, e.g. +267 71 234 567.',
            'organization' => 'Please remove web links from this field.',
        ]);
        $this->assertStringContainsString('permanent email', session('errors')->first('email'));

        // Real names with accents, apostrophes and hyphens are fine.
        $this->post('/membership', $this->person(['name' => "Thato O'Neil", 'surname' => 'Mosimanegape-Ndlovu', 'nationality' => 'Côte d’Ivoire']))
            ->assertSessionHasNoErrors();
    }

    public function test_hidden_field_and_instant_posts_are_dropped_quietly(): void
    {
        $this->post('/membership', $this->person([SpamGuard::HONEYPOT => 'http://spam.example']))
            ->assertSessionHasNoErrors()->assertSessionHas('success');
        $this->post('/membership', $this->person(['email' => 'b@example.com', 'form_stamp' => SpamGuard::stamp(time())]))
            ->assertSessionHasNoErrors()->assertSessionHas('success');

        $this->assertSame(0, Member::count());
        Mail::assertNothingSent();
        $this->assertSame(['trap', 'too_fast'], DB::table('blocked_submissions')->orderBy('id')->pluck('reason')->all());
    }

    public function test_posting_without_loading_the_form_asks_to_resend(): void
    {
        foreach ([null, 'forged', SpamGuard::stamp(time() - 13 * 3600)] as $stamp) {
            $this->from('/membership')->post('/membership', $this->person(['form_stamp' => $stamp]))->assertSessionHasErrors('form');
        }
        $this->assertSame(0, Member::count());
        $this->assertSame(3, DB::table('blocked_submissions')->where('reason', 'expired')->count());
    }

    public function test_submissions_are_rate_limited(): void
    {
        for ($i = 0; $i < 6; $i++) {
            $this->post('/membership', $this->person(['email' => "p{$i}@example.com"]));
        }
        $this->post('/membership', $this->person(['email' => 'p9@example.com']))->assertStatus(429);
    }

    public function test_admin_sees_and_deletes_spam_already_received(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        Storage::disk('public')->put('payment-proofs/bot.pdf', 'x');
        $bot = Member::create([
            'name' => '* * * SCAM SERVICE 24/7: https://myxa.cc/ * * *', 'surname' => 'dnw9k9', 'nationality' => 'xk60yy',
            'email' => '2ry@merepost.com', 'category' => 'Institutional', 'status' => 'rejected', 'payment_proof' => 'payment-proofs/bot.pdf',
        ]);
        $real = Member::create(['name' => 'Neo', 'surname' => 'Kgosi', 'nationality' => 'Motswana', 'email' => 'neo@example.com', 'category' => 'Student', 'status' => 'pending']);
        $approved = Member::create(['name' => 'Odd 1', 'surname' => 'X', 'email' => 'x@example.com', 'category' => 'Student', 'status' => 'approved']);

        $this->assertContains('web link in name', SpamGuard::reasons($bot));
        $this->assertContains('throwaway email address', SpamGuard::reasons($bot));
        $this->assertFalse(SpamGuard::looksLikeSpam($real));
        $this->assertFalse(SpamGuard::looksLikeSpam($approved)); // approved members are never flagged

        $this->actingAs($admin)->get(route('admin.members.index'))->assertOk()
            ->assertSee('1 application looks like spam')->assertSee('Looks like spam')->assertSee('Delete all spam');
        $this->get(route('admin.members.index', ['status' => 'spam']))->assertOk()->assertSee('dnw9k9')->assertDontSee('neo@example.com');
        $this->get(route('admin.members.show', $bot))->assertOk()->assertSee('This application looks like spam')->assertSee('Delete as spam');
        $this->get(route('admin.members.show', $real))->assertOk()->assertDontSee('This application looks like spam');

        $this->post(route('admin.members.delete-spam'))->assertRedirect(route('admin.members.index'))->assertSessionHas('success', '1 spam application deleted.');
        $this->assertModelMissing($bot);
        $this->assertModelExists($real);
        $this->assertModelExists($approved);
        Storage::disk('public')->assertMissing('payment-proofs/bot.pdf');
    }
}
