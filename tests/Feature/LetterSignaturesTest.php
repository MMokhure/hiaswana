<?php

namespace Tests\Feature;

use App\Models\Letter;
use App\Models\LetterSignatory;
use App\Models\Member;
use App\Models\User;
use App\Support\SignatureImage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LetterSignaturesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->admin = User::factory()->create(['is_admin' => true]);
    }

    /** A grey "paper" photo with a dark pen stroke in the middle. */
    private function signaturePhoto(string $name = 'signature.jpg'): UploadedFile
    {
        $im = imagecreatetruecolor(400, 200);
        imagefill($im, 0, 0, imagecolorallocate($im, 228, 226, 220));
        $ink = imagecolorallocate($im, 20, 30, 90);
        imagesetthickness($im, 5);
        imageline($im, 100, 120, 200, 70, $ink);
        imageline($im, 200, 70, 300, 130, $ink);
        ob_start(); imagejpeg($im, null, 92); $bytes = ob_get_clean();

        return UploadedFile::fake()->createWithContent($name, $bytes);
    }

    private function payload(array $extra = []): array
    {
        return array_merge([
            'letter_date' => '2026-06-01', 'recipient_name' => 'The Director', 'subject' => 'Invitation',
            'body' => '<p>Hello.</p>', 'closing' => 'Yours sincerely,',
            'signatory_name' => 'Dr K. Molefe', 'signatory_title' => 'Secretary General', 'letter_signatory_id' => '',
        ], $extra);
    }

    public function test_cleaner_makes_paper_transparent_and_crops(): void
    {
        $png = SignatureImage::process($this->signaturePhoto());
        $im = imagecreatefromstring($png);
        $this->assertStringStartsWith("\x89PNG", $png);
        $this->assertLessThan(400, imagesx($im)); // cropped to the stroke
        $this->assertLessThan(200, imagesy($im));
        $corner = imagecolorsforindex($im, imagecolorat($im, 0, 0));
        $this->assertSame(127, $corner['alpha']); // paper is transparent
    }

    public function test_upload_signature_while_writing_and_save_signer(): void
    {
        $this->actingAs($this->admin)->post(route('admin.letters.store'), $this->payload([
            'signature' => $this->signaturePhoto(), 'save_signatory' => 1, 'action' => 'issue',
        ]))->assertSessionHasNoErrors();

        $letter = Letter::firstOrFail();
        $this->assertTrue($letter->isIssued());
        $this->assertNotNull($letter->signature_path);
        Storage::disk('local')->assertExists($letter->signature_path);

        $signatory = LetterSignatory::firstOrFail();
        $this->assertSame('Dr K. Molefe', $signatory->name);
        $this->assertTrue($signatory->is_default); // first one becomes the default
        $this->assertNotSame($signatory->signature_path, $letter->signature_path); // the letter has its own copy
        $this->assertSame($signatory->id, $letter->letter_signatory_id);

        $html = $letter->screenHtml();
        $this->assertStringContainsString('alt="Signature"', $html);
        $this->assertStringContainsString('Dr K. Molefe', $html);
        $this->get(route('admin.letters.show', $letter))->assertOk()->assertSee('Uploaded signature printed on the letter');
        $this->get(route('admin.letters.index'))->assertOk()->assertSee('Dr K. Molefe')->assertSee('bi-pen text-primary', false);
        $this->assertSame('%PDF', substr($letter->pdf()->output(), 0, 4));
    }

    public function test_choosing_a_saved_signatory_signs_with_a_frozen_copy(): void
    {
        $s = LetterSignatory::create(['name' => 'Dr Neo Kgosi', 'title' => 'President']);
        $s->replaceSignature(SignatureImage::process($this->signaturePhoto()));

        $this->actingAs($this->admin)->post(route('admin.letters.store'), $this->payload([
            'letter_signatory_id' => $s->id, 'signatory_name' => 'Dr Neo Kgosi', 'signatory_title' => 'President',
        ]))->assertSessionHasNoErrors();
        $letter = Letter::firstOrFail();
        $copy = $letter->signature_path;
        $this->assertNotNull($copy);

        // Replacing or removing the person's signature later does not change the letter.
        $s->replaceSignature(SignatureImage::process($this->signaturePhoto('new.jpg')));
        $s->delete();
        Storage::disk('local')->assertExists($copy);
        $this->assertNull($letter->fresh()->letter_signatory_id);
        $this->assertNotNull($letter->fresh()->signatureDataUri());
    }

    public function test_no_signature_and_keep_on_edit(): void
    {
        $this->actingAs($this->admin)->post(route('admin.letters.store'), $this->payload(['signature' => $this->signaturePhoto()]));
        $letter = Letter::firstOrFail();
        $path = $letter->signature_path;
        $this->assertNotNull($path);
        $this->assertSame(0, LetterSignatory::count()); // not saved unless asked

        // Editing other text keeps the same signature.
        $this->put(route('admin.letters.update', $letter), $this->payload(['keep_signature' => 1, 'subject' => 'Changed']))->assertSessionHasNoErrors();
        $this->assertSame($path, $letter->fresh()->signature_path);

        // Choosing "sign by hand" removes it and deletes the file.
        $this->put(route('admin.letters.update', $letter), $this->payload(['signature_choice' => 'none']))->assertSessionHasNoErrors();
        $this->assertNull($letter->fresh()->signature_path);
        Storage::disk('local')->assertMissing($path);
        $this->assertStringContainsString('signed by hand', $this->get(route('admin.letters.show', $letter))->getContent());
    }

    public function test_signer_name_is_required_and_files_must_be_images(): void
    {
        $this->actingAs($this->admin)->post(route('admin.letters.store'), $this->payload(['signatory_name' => '']))->assertSessionHasErrors('signatory_name');
        $this->post(route('admin.letters.store'), $this->payload(['signature' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')]))
            ->assertSessionHasErrors('signature');
    }

    public function test_preview_uses_uploaded_signature_without_saving(): void
    {
        $this->actingAs($this->admin)->post(route('admin.letters.preview'), $this->payload(['signature' => $this->signaturePhoto()]))->assertOk();
        $this->assertSame(0, Letter::count());
        $this->assertSame([], Storage::disk('local')->allFiles('signatures'));
    }

    public function test_signatories_page_and_default_signs_confirmations(): void
    {
        $this->actingAs($this->admin)->get(route('admin.letters.signatories.index'))->assertOk()->assertSee('No signatories yet');
        $this->post(route('admin.letters.signatories.store'), ['name' => 'Dr K. Molefe', 'title' => 'Secretary General, HIASWANA', 'signature' => $this->signaturePhoto()])
            ->assertSessionHasNoErrors();
        $this->post(route('admin.letters.signatories.store'), ['name' => 'Dr Neo Kgosi', 'title' => 'President']);
        $first = LetterSignatory::where('name', 'Dr K. Molefe')->first();
        $this->assertTrue($first->is_default);
        $this->get(route('admin.letters.signatories.index'))->assertOk()->assertSee('Dr Neo Kgosi')->assertSee('Default');
        $this->get(route('admin.letters.create'))->assertOk()->assertSee('Who is signing')->assertSee('Dr K. Molefe · Secretary General, HIASWANA');

        $member = Member::create(['name' => 'Neo', 'surname' => 'Kgosi', 'email' => 'neo@example.com', 'category' => 'Professional',
            'status' => 'approved', 'membership_number' => 'HIA-2026/001', 'approved_at' => now(), 'membership_expires_at' => now()->addYear()]);
        $this->get(route('admin.members.letter', $member))->assertOk();
        $conf = Letter::where('kind', Letter::KIND_CONFIRMATION)->firstOrFail();
        $this->assertSame('Dr K. Molefe', $conf->signatory_name);
        $this->assertNotNull($conf->signature_path);
        $this->assertStringContainsString('alt="Signature"', $conf->screenHtml());

        // Make the other one default; remove a signature.
        $other = LetterSignatory::where('name', 'Dr Neo Kgosi')->first();
        $this->put(route('admin.letters.signatories.update', $other), ['name' => 'Dr Neo Kgosi', 'title' => 'President', 'is_default' => 1]);
        $this->assertTrue($other->fresh()->is_default);
        $this->assertFalse($first->fresh()->is_default);
        $this->put(route('admin.letters.signatories.update', $first), ['name' => 'Dr K. Molefe', 'remove_signature' => 1]);
        $this->assertNull($first->fresh()->signature_path);
        $this->delete(route('admin.letters.signatories.destroy', $first))->assertRedirect();
        $this->assertNotNull($conf->fresh()->signatureDataUri()); // confirmation keeps its copy
    }
}
