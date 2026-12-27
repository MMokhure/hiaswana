<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaginationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_lists_use_bootstrap_page_numbers(): void
    {
        for ($i = 1; $i <= 25; $i++) {
            Member::create(['name' => "Person{$i}", 'surname' => 'Test', 'email' => "p{$i}@example.com", 'category' => 'Student', 'status' => 'pending']);
        }
        $admin = User::factory()->create(['is_admin' => true]);

        $html = $this->actingAs($admin)->get(route('admin.members.index'))->assertOk()->getContent();
        $this->assertStringContainsString('class="pagination', $html);
        $this->assertStringContainsString('page=2', $html);
        $this->assertStringNotContainsString('<svg class="w-5 h-5"', $html); // Tailwind arrows
        $this->get(route('admin.members.index', ['page' => 2]))->assertOk()->assertSee('Showing')->assertSee('21')->assertSee('25');
    }
}
