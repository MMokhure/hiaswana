<?php

namespace Tests\Feature;

use App\Models\Donation;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class DataProtectionTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->admin = User::factory()->create(['is_admin' => true]);
    }

    private function memberWithFiles(): Member
    {
        $appProof = UploadedFile::fake()->create('app.pdf', 10, 'application/pdf')->store('payment-proofs', 'public');
        $renewal  = UploadedFile::fake()->create('renew.pdf', 10, 'application/pdf')->store('payment-proofs', 'public');

        $m = Member::create([
            'name' => 'Neo', 'surname' => 'Kgosi', 'email' => 'neo@example.com', 'category' => 'Professional',
            'identification_number' => '123456789', 'phone' => '+267 71234567', 'residential_address' => 'Plot 1',
            'status' => 'approved', 'membership_number' => 'HIA-2026/001', 'payment_proof' => $appProof,
            'membership_expires_at' => now()->addYear(),
        ]);
        $m->payments()->create(['amount' => 500, 'currency' => 'BWP', 'paid_on' => now(), 'status' => 'verified', 'payment_proof' => $appProof, 'receipt_number' => 'RCT-2026-00001', 'reference' => 'NEO 7123']);
        $m->payments()->create(['amount' => 500, 'currency' => 'BWP', 'paid_on' => now(), 'status' => 'pending', 'payment_proof' => $renewal]);
        Donation::create(['member_id' => $m->id, 'donor_name' => 'Neo Kgosi', 'donor_email' => 'neo@example.com', 'amount' => 100, 'currency' => 'BWP', 'payment_method' => 'cash', 'received_on' => now(), 'receipt_number' => 'RCT-2026-00002']);

        return $m;
    }

    public function test_export_contains_all_records_and_files(): void
    {
        $m = $this->memberWithFiles();

        $res = $this->actingAs($this->admin)->get(route('admin.members.export-data', $m));
        $res->assertOk()->assertDownload('hiaswana-data-HIA-2026-001.zip');

        $zip = new ZipArchive();
        $this->assertTrue($zip->open($res->baseResponse->getFile()->getPathname()));
        $data = json_decode($zip->getFromName('data.json'), true);

        $this->assertSame('123456789', $data['member']['identification_number']);
        $this->assertCount(2, $data['payments']);
        $this->assertCount(1, $data['donations']);
        $this->assertNotFalse($zip->getFromName('README.txt'));
        $this->assertSame(2, collect(range(0, $zip->numFiles - 1))->filter(fn ($i) => str_starts_with($zip->getNameIndex($i), 'files/'))->count());
        $zip->close();
    }

    public function test_deleting_a_member_removes_uploaded_files(): void
    {
        $m = $this->memberWithFiles();
        $files = \App\Support\MemberData::files($m);
        $this->assertCount(2, $files);

        $this->actingAs($this->admin)->delete(route('admin.members.destroy', $m))->assertRedirect();

        foreach ($files as $f) {
            Storage::disk('public')->assertMissing($f);
        }
        $this->assertDatabaseCount('membership_payments', 0);
    }

    public function test_anonymise_removes_personal_data_but_keeps_payments(): void
    {
        $m = $this->memberWithFiles();
        $files = \App\Support\MemberData::files($m);
        $token = $m->verification_token;

        $this->actingAs($this->admin)->post(route('admin.members.anonymise', $m), ['confirm' => 'nope'])->assertSessionHasErrors('confirm');
        $this->assertNull($m->fresh()->anonymised_at);

        $this->actingAs($this->admin)->post(route('admin.members.anonymise', $m), ['confirm' => 'ANONYMISE'])->assertRedirect();

        $m->refresh();
        $this->assertSame('withdrawn', $m->status);
        $this->assertSame('Former member', $m->name);
        $this->assertNull($m->identification_number);
        $this->assertNull($m->phone);
        $this->assertStringEndsWith('@invalid.invalid', $m->email);
        $this->assertSame(2, $m->payments()->count());
        $this->assertSame('RCT-2026-00001', $m->payments()->whereNotNull('receipt_number')->value('receipt_number'));
        $this->assertNull($m->payments()->whereNotNull('payment_proof')->first());
        $this->assertSame('Former member', Donation::first()->donor_name);
        foreach ($files as $f) {
            Storage::disk('public')->assertMissing($f);
        }

        // Gone from member lists and from public verification.
        $this->assertSame(0, Member::approved()->count());
        $this->get('/verify/' . $token)->assertSee('data-verify-result="not-found"', false);
        $this->actingAs($this->admin)->get(route('admin.members.show', $m))->assertOk()->assertSee('Anonymised');
        $this->actingAs($this->admin)->get(route('admin.payments.index'))->assertOk()->assertSee('Former member');
    }

    public function test_data_tools_require_admin(): void
    {
        $m = $this->memberWithFiles();
        $this->get(route('admin.members.export-data', $m))->assertRedirect(route('admin.login'));
        $this->post(route('admin.members.anonymise', $m), ['confirm' => 'ANONYMISE'])->assertRedirect(route('admin.login'));
        $this->assertNull($m->fresh()->anonymised_at);
    }
}
