<?php

namespace Tests\Feature;

use App\Mail\NoticeMail;
use App\Models\Letter;
use App\Models\LetterTemplate;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class LettersTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Member $member;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-06-01 10:00:00');
        $this->admin = User::factory()->create(['is_admin' => true]);
        $this->member = Member::create([
            'name' => 'Neo', 'surname' => 'Kgosi', 'email' => 'neo@example.com', 'category' => 'Professional',
            'organization' => 'Ministry of Health', 'status' => 'approved', 'membership_number' => 'HIA-2026/001',
            'approved_at' => now(), 'membership_started_at' => '2026-01-15', 'membership_expires_at' => '2027-01-14',
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function goodStanding(): LetterTemplate
    {
        return LetterTemplate::where('name', 'Letter of good standing')->firstOrFail();
    }

    private function payload(array $extra = []): array
    {
        $t = $this->goodStanding();

        return array_merge([
            'letter_template_id' => $t->id, 'member_id' => $this->member->id, 'letter_date' => '2026-06-01',
            'recipient_name' => 'Neo Kgosi', 'recipient_address' => "Ministry of Health\nGaborone", 'recipient_email' => 'neo@example.com',
            'salutation' => 'Dear Neo,', 'subject' => $t->subject, 'body' => $t->body, 'closing' => 'Yours sincerely,',
            'signatory_name' => 'Dr K. Molefe', 'signatory_title' => 'Secretary General',
        ], $extra);
    }

    public function test_pages_render(): void
    {
        $this->actingAs($this->admin);
        $this->get(route('admin.letters.index'))->assertOk()->assertSee('Letter register')->assertSee('Letter of good standing');
        $this->get(route('admin.letters.create', ['template' => $this->goodStanding()->id, 'member' => $this->member->id]))
            ->assertOk()->assertSee('Neo Kgosi')->assertSee('{membership_number}');
        $this->get(route('admin.letters.templates.index'))->assertOk()->assertSee('Letter of recommendation');
        $this->get(route('admin.members.show', $this->member))->assertOk()->assertSee('newLetterModal');
    }

    public function test_draft_then_issue_fills_placeholders_and_numbers_letters(): void
    {
        $this->actingAs($this->admin)->post(route('admin.letters.store'), $this->payload(['action' => 'draft']))
            ->assertSessionHasNoErrors();
        $letter = Letter::firstOrFail();
        $this->assertTrue($letter->isDraft());
        $this->assertNull($letter->reference);
        $this->assertStringContainsString('{membership_number}', $letter->body); // drafts keep placeholders

        // Drafts can still be edited.
        $this->put(route('admin.letters.update', $letter), $this->payload(['body' => $letter->body . "\n\nExtra paragraph."]))->assertRedirect();

        $this->post(route('admin.letters.issue', $letter))->assertRedirect(route('admin.letters.show', $letter));
        $letter->refresh();
        $this->assertSame('issued', $letter->status);
        $this->assertSame('HIA/LTR/2026/001', $letter->reference);
        $this->assertSame($this->admin->id, $letter->issued_by);
        $this->assertStringContainsString('HIA-2026/001', $letter->body);
        $this->assertStringContainsString('in good standing', $letter->body);
        $this->assertStringContainsString('15 January 2026', $letter->body);
        $this->assertSame('Letter of Good Standing: Neo Kgosi', $letter->subject);

        // Issued letters are locked.
        $this->get(route('admin.letters.edit', $letter))->assertForbidden();
        $this->put(route('admin.letters.update', $letter), $this->payload())->assertForbidden();
        $this->delete(route('admin.letters.destroy', $letter))->assertForbidden();

        // Next letter gets the next number; a new year restarts.
        $this->post(route('admin.letters.store'), $this->payload(['action' => 'issue']));
        $this->assertSame('HIA/LTR/2026/002', Letter::latest('id')->first()->reference);
        $this->post(route('admin.letters.store'), $this->payload(['action' => 'issue', 'letter_date' => '2027-01-05']));
        $this->assertSame('HIA/LTR/2027/001', Letter::latest('id')->first()->reference);
    }

    public function test_member_placeholders_need_a_member_before_issuing(): void
    {
        $this->actingAs($this->admin)->post(route('admin.letters.store'), $this->payload(['member_id' => null, 'action' => 'issue']))
            ->assertSessionHas('error', fn ($e) => str_contains($e, '{membership_number}'));
        $letter = Letter::firstOrFail();
        $this->assertTrue($letter->isDraft());
    }

    public function test_letter_for_non_member(): void
    {
        $t = LetterTemplate::where('name', 'Invitation letter')->firstOrFail();
        $this->actingAs($this->admin)->post(route('admin.letters.store'), $this->payload([
            'member_id' => null, 'letter_template_id' => $t->id, 'recipient_name' => 'The Director, Botswana Health Hub',
            'salutation' => 'Dear Sir/Madam,', 'subject' => 'Invitation: Digital Health Summit',
            'body' => "Paragraph one with **bold**.\n\n- First point\n- Second point", 'action' => 'issue',
        ]))->assertSessionHasNoErrors();

        $letter = Letter::firstOrFail();
        $this->assertTrue($letter->isIssued());
        $this->assertSame('<p>Paragraph one with <strong>bold</strong>.</p><ul><li>First point</li><li>Second point</li></ul>', (string) Letter::formatBody($letter->body));
    }

    public function test_pdf_download_is_tracked_and_preview_works(): void
    {
        $this->actingAs($this->admin)->post(route('admin.letters.store'), $this->payload(['action' => 'issue']));
        $letter = Letter::firstOrFail();

        $res = $this->get(route('admin.letters.pdf', $letter));
        $res->assertOk();
        $this->assertStringStartsWith('%PDF', $res->getContent());
        $this->assertStringContainsString('HIASWANA-HIA-LTR-2026-001-neo-kgosi.pdf', $res->headers->get('content-disposition'));

        // The on-page preview is a web page and is not counted as a download.
        $this->get(route('admin.letters.pdf', [$letter, 'html' => 1]))->assertOk()->assertSee('HIA/LTR/2026/001')
            ->assertSee('<span style="white-space:nowrap">HIA-2026/001</span>', false)
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $this->get(route('admin.letters.index'))->assertHeader('X-Frame-Options', 'DENY'); // everything else stays unframeable
        $letter->refresh();
        $this->assertSame(1, $letter->download_count);
        $this->assertNotNull($letter->last_downloaded_at);

        $preview = $this->post(route('admin.letters.preview'), $this->payload(['recipient_name' => '']));
        $preview->assertOk();
        $this->assertStringStartsWith('%PDF', $preview->getContent());
        $this->assertSame(1, Letter::count()); // preview saves nothing
    }

    public function test_email_void_duplicate_and_public_check(): void
    {
        Mail::fake();
        $this->actingAs($this->admin)->post(route('admin.letters.store'), $this->payload(['action' => 'issue']));
        $letter = Letter::firstOrFail();

        $this->post(route('admin.letters.email', $letter), ['to' => 'hr@example.com', 'message' => 'Attached as requested.'])
            ->assertSessionHas('success');
        Mail::assertSent(NoticeMail::class, fn ($m) => $m->hasTo('hr@example.com') && $m->kind === 'letter'
            && array_key_exists($letter->fileName(), $m->pdfs));
        $this->assertSame('hr@example.com', $letter->fresh()->emailed_to);

        // Public check: QR link and reference + check code.
        $this->get($letter->verificationUrl())->assertOk()->assertSee('data-letter-result="valid"', false)->assertSee('HIA/LTR/2026/001');
        $this->post(route('letters.lookup.post'), ['reference' => 'hia/ltr/2026/001', 'code' => strtolower($letter->checkCode())])
            ->assertSee('data-letter-result="valid"', false);
        $this->post(route('letters.lookup.post'), ['reference' => 'HIA/LTR/2026/001', 'code' => 'WRONG123'])
            ->assertSee('data-letter-result="not-found"', false)->assertDontSee('Neo Kgosi');

        $this->post(route('admin.letters.void', $letter), ['reason' => 'Wrong date'])->assertSessionHas('success');
        $this->assertTrue($letter->fresh()->isVoid());
        $this->get($letter->verificationUrl())->assertSee('data-letter-result="void"', false)->assertSee('withdrawn');
        $this->post(route('admin.letters.email', $letter), ['to' => 'hr@example.com'])->assertForbidden();

        $this->post(route('admin.letters.duplicate', $letter))->assertRedirect();
        $copy = Letter::latest('id')->first();
        $this->assertTrue($copy->isDraft());
        $this->assertNull($copy->reference);
        $this->assertSame(0, $copy->download_count);
        $this->assertNotSame($letter->verification_token, $copy->verification_token);
    }

    public function test_drafts_cannot_be_checked_publicly(): void
    {
        $this->actingAs($this->admin)->post(route('admin.letters.store'), $this->payload(['action' => 'draft']));
        $letter = Letter::firstOrFail();
        $this->get($letter->verificationUrl())->assertSee('data-letter-result="not-found"', false);
    }

    public function test_templates_can_be_managed(): void
    {
        $this->actingAs($this->admin)->post(route('admin.letters.templates.store'), [
            'name' => 'Conference support', 'subject' => 'Support for {name}', 'body' => 'Text', 'for_members' => 1, 'is_active' => 1,
        ])->assertSessionHasNoErrors();
        $t = LetterTemplate::where('name', 'Conference support')->firstOrFail();
        $this->assertTrue($t->for_members);

        $this->put(route('admin.letters.templates.update', $t), ['name' => 'Conference support', 'subject' => 'x', 'body' => 'y'])->assertSessionHasNoErrors();
        $this->assertFalse($t->fresh()->is_active);

        $this->post(route('admin.letters.store'), $this->payload(['letter_template_id' => $t->id, 'action' => 'issue']));
        $this->delete(route('admin.letters.templates.destroy', $t))->assertSessionHasNoErrors();
        $this->assertNull(Letter::firstOrFail()->letter_template_id);
    }
}
