<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CategoryAutoIncrementTest extends TestCase
{
    use DatabaseTransactions;

    public function test_system_management_page_shows_category_auto_increment_codes(): void
    {
        $user = User::first();
        $response = $this->actingAs($user)->get(route('system-management.index'));

        $response->assertStatus(200);
        $response->assertSee('kset-', false);
        $response->assertSee('kasu-', false);
        $response->assertSee('dept-', false);
    }

    public function test_can_create_asset_category_with_kset_auto_increment_code(): void
    {
        $user = User::first();
        $name1 = 'Kategori Aset ' . uniqid();
        $name2 = 'Kategori Aset ' . uniqid();

        $this->actingAs($user)->post(route('asset-categories.store'), [
            'name' => $name1,
            'description' => 'Test Desc 1',
        ]);

        $cat1 = DB::table('asset_categories')->where('name', $name1)->first();
        $this->assertNotNull($cat1);
        $this->assertMatchesRegularExpression('/^kset-\d{3,}$/', $cat1->code);

        $this->actingAs($user)->post(route('asset-categories.store'), [
            'name' => $name2,
            'description' => 'Test Desc 2',
        ]);

        $cat2 = DB::table('asset_categories')->where('name', $name2)->first();
        $this->assertNotNull($cat2);
        $this->assertMatchesRegularExpression('/^kset-\d{3,}$/', $cat2->code);

        $num1 = (int) substr($cat1->code, 5);
        $num2 = (int) substr($cat2->code, 5);
        $this->assertEquals($num1 + 1, $num2);
    }

    public function test_can_create_supply_category_with_kasu_auto_increment_code(): void
    {
        $user = User::first();
        $name1 = 'Kategori Supplies ' . uniqid();
        $name2 = 'Kategori Supplies ' . uniqid();

        $this->actingAs($user)->post(route('supply-categories.store'), [
            'name' => $name1,
            'description' => 'Test Supply Desc 1',
        ]);

        $cat1 = DB::table('supply_categories')->where('name', $name1)->first();
        $this->assertNotNull($cat1);
        $this->assertMatchesRegularExpression('/^kasu-\d{3,}$/', $cat1->code);

        $this->actingAs($user)->post(route('supply-categories.store'), [
            'name' => $name2,
            'description' => 'Test Supply Desc 2',
        ]);

        $cat2 = DB::table('supply_categories')->where('name', $name2)->first();
        $this->assertNotNull($cat2);
        $this->assertMatchesRegularExpression('/^kasu-\d{3,}$/', $cat2->code);

        $num1 = (int) substr($cat1->code, 5);
        $num2 = (int) substr($cat2->code, 5);
        $this->assertEquals($num1 + 1, $num2);
    }

    public function test_category_pages_render_readonly_code_input(): void
    {
        $user = User::first();

        $responseAsset = $this->actingAs($user)->get(route('asset-categories.index'));
        $responseAsset->assertStatus(200);
        $responseAsset->assertSee('kset-', false);
        $responseAsset->assertSee('readonly', false);

        $responseSupply = $this->actingAs($user)->get(route('supply-categories.index'));
        $responseSupply->assertStatus(200);
        $responseSupply->assertSee('kasu-', false);
        $responseSupply->assertSee('readonly', false);
    }
}

