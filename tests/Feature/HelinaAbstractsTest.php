<?php

namespace Tests\Feature;

use App\Support\HelinaAbstracts;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HelinaAbstractsTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_58_abstracts_are_loaded_without_email_addresses(): void
    {
        $all = HelinaAbstracts::all();
        $this->assertCount(58, $all);
        $this->assertSame(range(1, 58), range(1, $all->pluck('number')->unique()->count()));
        foreach ($all as $a) {
            $this->assertNotSame('', $a->title);
            $this->assertNotSame('', $a->authors);
            $this->assertGreaterThan(200, strlen($a->abstract), "Abstract #{$a->number} looks cut short");
        }
        $this->assertDoesNotMatchRegularExpression('/[\w.+-]+@[\w-]+\.[\w.]+/', file_get_contents(resource_path('data/helina-2025-abstracts.json')));
    }

    public function test_list_and_single_abstract_pages(): void
    {
        $this->get('/publications')->assertOk()->assertSee(route('helina.index'), false);

        $this->get(route('helina.index'))->assertOk()
            ->assertSee('HELINA 2025 Accepted Abstracts')
            ->assertSee('The Role of mHealth and Virtual Care in Enhancing Diabetes Self-Care')
            ->assertSee('Botswana (9)')
            ->assertDontSee('kennyajele@yahoo.com');

        $this->get(route('helina.show', 1))->assertOk()
            ->assertSee('Kenni Wojujutari Ajele and Erhabor Sunday Idemudia')
            ->assertSee('North-West University')
            ->assertSee('Glycemic Control')
            ->assertSee(route('helina.show', 2), false)
            ->assertDontSee('kennyajele@yahoo.com');

        $this->get(route('helina.show', 4))->assertNotFound(); // #4 was not accepted
        $this->get(route('helina.show', 89))->assertOk()->assertSee('DHIS2');
    }
}
