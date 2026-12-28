<?php

namespace Tests\Feature;

use App\Models\Partner;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PartnerTest extends TestCase
{
    use RefreshDatabase;

    public function test_boitekanelo_mou_is_on_the_home_page_and_drafts_are_not(): void
    {
        Partner::create(['name' => 'Secret Partner', 'status' => 'draft']);
        $this->get('/')->assertOk()->assertSee('Boitekanelo College')->assertSee('Announced 30 July 2026')->assertDontSee('Secret Partner');
        Partner::query()->delete();
        $this->get('/')->assertOk()->assertDontSee('id="partners"', false);
    }

    public function test_admin_can_manage_partners(): void
    {
        Storage::fake('public');
        $this->post('/admin/partners', ['name' => 'X', 'status' => 'published'])->assertRedirect();
        $this->assertDatabaseMissing('partners', ['name' => 'X']);

        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $data = ['name' => 'New Partner', 'status' => 'published', 'link_url' => 'https://example.org'];
        $photo = UploadedFile::fake()->createWithContent('p.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));
        $this->post(route('admin.partners.store'), $data + ['image' => $photo])->assertSessionHasNoErrors();
        $partner = Partner::firstWhere('name', 'New Partner');
        Storage::disk('public')->assertExists($path = $partner->image);
        $this->get(route('admin.partners.index'))->assertOk()->assertSee('New Partner');
        $this->get(route('admin.partners.create'))->assertOk();
        $this->get(route('admin.partners.edit', $partner))->assertOk()->assertSee('Remove current photo');
        $this->get('/')->assertSee($path);

        $this->put(route('admin.partners.update', $partner), ['link_url' => 'javascript:alert(1)'] + $data)->assertSessionHasErrors('link_url');
        $this->put(route('admin.partners.update', $partner), $data)->assertSessionHasNoErrors();
        $this->assertSame($path, $partner->fresh()->image);
        $this->put(route('admin.partners.update', $partner), $data + ['remove_image' => '1']);
        $this->assertNull($partner->fresh()->image);
        Storage::disk('public')->assertMissing($path);
        $this->delete(route('admin.partners.destroy', $partner));
        $this->assertModelMissing($partner);
    }
}
