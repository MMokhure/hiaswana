<?php

namespace Tests\Feature;

use App\Models\TeamMember;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeamPageTest extends TestCase
{
    use RefreshDatabase;

    private function member(string $name, string $role, ?string $bio = 'A short bio.', int $order = 0): TeamMember
    {
        return TeamMember::create(['name' => $name, 'role' => $role, 'bio' => $bio, 'sort_order' => $order, 'is_active' => true]);
    }

    public function test_president_and_vice_president_lead_whatever_the_sort_order(): void
    {
        $this->member('Tess Treasurer', 'Treasurer', order: 1);
        $this->member('Vic Vice', 'Vice President', order: 2);
        $this->member('Pat President', 'President', order: 3);

        $this->get('/team')->assertOk()->assertSeeInOrder(['Pat President', 'Vic Vice', 'Tess Treasurer']);
    }

    public function test_tier_is_read_from_the_role(): void
    {
        foreach (['President' => 1, 'Chairperson' => 1, 'Vice President' => 2, 'Vice-President' => 2, 'Deputy Chairperson' => 2,
            'President-Elect' => 3, 'Past President' => 3, 'Secretary' => 3] as $role => $tier) {
            $this->assertSame($tier, (new TeamMember(['role' => $role]))->tier(), $role);
        }
    }

    public function test_only_members_with_a_bio_can_be_opened(): void
    {
        $with = $this->member('Has Bio', 'Secretary');
        $without = $this->member('No Bio', 'Treasurer', null);

        $this->get('/team')
            ->assertSee('id="member-team-' . $with->id . '"', false)
            ->assertDontSee('member-team-' . $without->id, false);
    }
}
