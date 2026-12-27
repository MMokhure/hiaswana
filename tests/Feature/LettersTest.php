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

    // ── Rich text ────────────────────────────────────────────────────────

    public function test_rich_text_letters_are_cleaned_and_placeholders_escaped(): void
    {
        $this->member->update(['surname' => 'Kgosi & Sons <b>']);
        $html = '<h2>Heading</h2><p class="ql-align-center" onclick="x()">Dear {name}, <strong>bold</strong> <em>it</em> <u>u</u></p>'
            . '<ol><li>One</li><li>Two</li></ol><p><a href="javascript:alert(1)">bad</a> <a href="https://hiaswana.org.bw">site</a></p><script>alert(1)</script>';

        $this->actingAs($this->admin)->post(route('admin.letters.store'), $this->payload(['body' => $html, 'action' => 'issue']))
            ->assertSessionHasNoErrors();
        $letter = Letter::firstOrFail();

        $this->assertStringNotContainsString('<script', $letter->body);
        $this->assertStringNotContainsString('onclick', $letter->body);
        $this->assertStringNotContainsString('javascript:', $letter->body);
        $this->assertStringContainsString('<p class="ql-align-center">', $letter->body);
        $this->assertStringContainsString('<ol><li>One</li>', $letter->body);
        $this->assertStringContainsString('<a href="https://hiaswana.org.bw" rel="noopener">site</a>', $letter->body);
        // The member's name went in escaped, so it can't inject markup.
        $this->assertStringContainsString('Neo Kgosi &amp; Sons &lt;b&gt;', $letter->body);

        $res = $this->get(route('admin.letters.pdf', [$letter, 'html' => 1]));
        $res->assertOk()->assertSee('<h2>Heading</h2>', false)->assertDontSee('<script>alert', false);
        $this->assertStringStartsWith('%PDF', $this->get(route('admin.letters.pdf', $letter))->getContent());
    }

    public function test_empty_rich_text_is_rejected(): void
    {
        $this->actingAs($this->admin)->post(route('admin.letters.store'), $this->payload(['body' => '<p><br></p>', 'action' => 'draft']))
            ->assertSessionHasErrors('body');
    }

    public function test_plain_text_letters_still_render_and_editor_loads_them_as_html(): void
    {
        $this->actingAs($this->admin)->get(route('admin.letters.create', ['template' => $this->goodStanding()->id]))
            ->assertOk()->assertSee('data-rich-editor', false)
            ->assertSee('&lt;p&gt;This letter serves to confirm', false); // template text arrives as paragraphs
    }

    // ── Membership confirmation letters in the register ─────────────────

    public function test_confirmation_letters_are_recorded_once_per_membership_period(): void
    {
        Mail::fake();
        $this->actingAs($this->admin);

        $this->get(route('admin.members.letter', [$this->member, 'inline' => 1]))->assertOk();
        $this->get(route('admin.members.letter', $this->member))->assertOk();

        $this->assertSame(1, Letter::count());
        $letter = Letter::firstOrFail();
        $this->assertTrue($letter->isConfirmation());
        $this->assertTrue($letter->isIssued());
        $this->assertSame('HIA/LTR/2026/001', $letter->reference);
        $this->assertSame(2, $letter->download_count);
        $this->assertSame('2027-01-14', $letter->valid_until->toDateString());
        $this->assertSame($this->admin->id, $letter->issued_by);
        $this->assertStringContainsString('HIA-2026/001', $letter->body);

        // Emailing the documents is recorded on the same letter.
        $this->post(route('admin.members.send-documents', $this->member))->assertSessionHas('success');
        $this->assertSame('neo@example.com', $letter->fresh()->emailed_to);
        $this->assertSame(1, Letter::count());

        // It appears in the register and on the member's page, and can be checked online.
        $this->get(route('admin.letters.index', ['template' => Letter::KIND_CONFIRMATION]))->assertOk()->assertSee('HIA/LTR/2026/001')->assertSee('Membership confirmation');
        $this->get(route('admin.members.show', $this->member))->assertSee('HIA/LTR/2026/001');
        $this->get(route('admin.letters.show', $letter))->assertOk()->assertSee('standard confirmation of membership letter');
        $this->get(route('admin.letters.pdf', [$letter, 'html' => 1]))->assertOk()->assertSee('Confirmation of Membership')->assertSee('lh-ribbon', false)->assertSee($letter->checkCode());
        $this->get($letter->verificationUrl())->assertSee('data-letter-result="valid"', false);
        $this->post(route('admin.letters.duplicate', $letter))->assertForbidden();

        // A renewal (new expiry) gives the next letter its own reference.
        $this->member->update(['membership_expires_at' => '2028-01-14']);
        $this->get(route('admin.members.letter', $this->member))->assertOk();
        $this->assertSame(2, Letter::count());
        $this->assertSame('HIA/LTR/2026/002', Letter::latest('id')->first()->reference);

        // Voiding one means the next download issues a fresh letter.
        Letter::latest('id')->first()->void($this->admin->id, 'Reprinted');
        $this->get(route('admin.members.letter', $this->member))->assertOk();
        $this->assertSame('HIA/LTR/2026/003', Letter::latest('id')->first()->reference);
    }

    public function test_approval_email_records_the_confirmation_letter(): void
    {
        Mail::fake();
        $pending = Member::create([
            'name' => 'Kabo', 'surname' => 'Seretse', 'email' => 'kabo@example.com', 'category' => 'Student', 'status' => 'pending',
        ]);
        $this->actingAs($this->admin)->post(route('admin.members.approve', $pending), ['notify' => 1])->assertSessionHasNoErrors();

        $letter = Letter::where('member_id', $pending->id)->firstOrFail();
        $this->assertTrue($letter->isConfirmation());
        $this->assertSame('kabo@example.com', $letter->emailed_to);
        Mail::assertSent(NoticeMail::class, fn ($m) => $m->kind === 'approved' && $m->hasTo('kabo@example.com'));
    }

    public function test_confirmation_letter_stays_readable_after_member_is_deleted(): void
    {
        $this->actingAs($this->admin)->get(route('admin.members.letter', $this->member))->assertOk();
        $letter = Letter::firstOrFail();
        $this->member->delete();

        $letter->refresh();
        $this->assertNull($letter->member_id);
        $this->assertStringStartsWith('%PDF', $this->get(route('admin.letters.pdf', $letter))->getContent());
        $this->get(route('admin.letters.pdf', [$letter, 'html' => 1]))->assertOk()->assertSee('HIA-2026/001');
    }

    public function test_non_breaking_spaces_from_the_editor_do_not_stop_wrapping(): void
    {
        $this->assertSame('<p>one two three</p>', \App\Support\RichText::clean('<p>one&nbsp;two&nbsp;three</p>'));
        $this->assertSame('<p>one two</p>', \App\Support\RichText::clean("<p>one\u{00A0}two</p>"));
        // Letters saved before the fix still wrap.
        $this->assertStringNotContainsString("\u{00A0}", (string) Letter::formatBody("<p>a\u{00A0}b</p>"));
    }

    public function test_agm_invitation_template_and_official_letterhead(): void
    {
        $t = LetterTemplate::where('name', 'AGM invitation')->firstOrFail();
        $this->assertStringContainsString('Annual General Meeting (AGM)', $t->body);
        $this->assertSame('hiaswana@gmail.com', setting('doc_email'));
        $this->assertStringContainsString('P O Box 423 AAD', setting('doc_org_address'));

        $letter = Letter::create(['letter_date' => '2026-12-15', 'recipient_name' => 'HIASWANA MEMBER,', 'subject' => $t->subject,
            'body' => $t->body, 'closing' => 'Yours sincerely,', 'signatory_name' => 'For and on behalf of HIASWANA Leadership.', 'letter_template_id' => $t->id]);
        $html = $letter->screenHtml();
        $this->assertStringContainsString('class="lh-ribbon"', $html);
        $this->assertStringContainsString('hiaswana@gmail.com', $html);
        $this->assertStringContainsString('15 December, 2026', $html);
        $this->assertStringContainsString('class="subject">Invitation to the Annual General Meeting (AGM)', $html);
        $this->assertSame('%PDF', substr($letter->pdf()->output(), 0, 4));
    }
}
