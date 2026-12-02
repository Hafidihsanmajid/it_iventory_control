<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AssetPaginationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_input_aset_renders_transparent_pagination(): void
    {
        $user = User::first();

        $response = $this->actingAs($user)->get(route('assets.index'));
        $response->assertStatus(200);

        // Check transparent pagination footer elements
        $response->assertSee('per halaman');
        $response->assertSee('Menampilkan');
        $response->assertSee('Prev');
        $response->assertSee('Next');
    }

    public function test_input_aset_row_numbering_continues_on_page_2(): void
    {
        $user = User::first();

        // Page 1
        $responsePage1 = $this->actingAs($user)->get(route('assets.index', ['page' => 1]));
        $responsePage1->assertStatus(200);
        $contentPage1 = $responsePage1->getContent();

        preg_match_all('/<td class="px-5 py-4 text-sm text-\[#8a9790\]">(\d+)<\/td>/', $contentPage1, $matchesPage1);
        $this->assertNotEmpty($matchesPage1[1]);
        $this->assertEquals(1, (int) $matchesPage1[1][0]);
        $this->assertEquals(2, (int) $matchesPage1[1][1]);

        // Page 2
        $responsePage2 = $this->actingAs($user)->get(route('assets.index', ['page' => 2]));
        $responsePage2->assertStatus(200);
        $contentPage2 = $responsePage2->getContent();

        preg_match_all('/<td class="px-5 py-4 text-sm text-\[#8a9790\]">(\d+)<\/td>/', $contentPage2, $matchesPage2);
        $this->assertNotEmpty($matchesPage2[1]);
        $this->assertEquals(11, (int) $matchesPage2[1][0]);
        $this->assertEquals(12, (int) $matchesPage2[1][1]);
    }
}
