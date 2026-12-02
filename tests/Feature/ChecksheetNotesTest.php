<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ChecksheetNotesTest extends TestCase
{
    public function test_checksheet_page_displays_notes_column_and_updates_notes(): void
    {
        $user = User::first();

        $asset = DB::table('assets')->whereNull('deleted_at')->first();

        DB::table('assets')->where('id', $asset->id)->update([
            'preventive_check_date' => now()->toDateString(),
            'checksheet_processed_at' => now(),
            'checksheet_notes' => 'Catatan awal pengujian',
        ]);

        $response = $this->actingAs($user)->get(route('checksheet.index'));
        $response->assertStatus(200);
        $response->assertSee('Catatan');
        $response->assertSee('Catatan awal pengujian');
        $response->assertSee('Filter Kategori Aset:');
        $response->assertSee('Cetak Excel');

        $patchResponse = $this->actingAs($user)->patch(route('checksheet.notes.update', $asset->id), [
            'checksheet_notes' => 'Kipas sudah dibersihkan dan suhu normal',
        ]);

        $patchResponse->assertRedirect(route('checksheet.index'));
        $patchResponse->assertSessionHas('success');

        $this->assertEquals(
            'Kipas sudah dibersihkan dan suhu normal',
            DB::table('assets')->where('id', $asset->id)->value('checksheet_notes')
        );
    }

    public function test_checksheet_filters_by_category(): void
    {
        $user = User::first();
        $categories = DB::table('asset_categories')->get();

        $firstCat = $categories[0];
        $secondCat = $categories[1];

        $asset1 = DB::table('assets')->where('asset_category_id', $firstCat->id)->first();
        if ($asset1) {
            DB::table('assets')->where('id', $asset1->id)->update([
                'preventive_check_date' => now()->toDateString(),
                'checksheet_processed_at' => now(),
            ]);
        }

        $response = $this->actingAs($user)->get(route('checksheet.index', ['category_id' => $firstCat->id]));
        $response->assertStatus(200);
        $response->assertSee($firstCat->name);
    }

    public function test_checksheet_exports_excel(): void
    {
        $user = User::first();

        $response = $this->actingAs($user)->get(route('checksheet.export'));
        $response->assertStatus(200);
        $this->assertStringContainsString('application/vnd.ms-excel', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('data-checksheet-', (string) $response->headers->get('Content-Disposition'));
    }

    public function test_saving_schedule_preventive_again_resets_processed_status_and_allows_reprocessing(): void
    {
        $user = User::first();
        $asset = DB::table('assets')->whereNull('deleted_at')->first();

        // 1. Simpan tanggal pertama dan proses ke checksheet
        $this->actingAs($user)->patch(route('schedule-preventive.update', $asset->id), [
            'preventive_check_date' => '2026-11-01',
        ]);
        $this->actingAs($user)->post(route('schedule-preventive.process', $asset->id));

        $this->assertNotNull(DB::table('assets')->where('id', $asset->id)->value('checksheet_processed_at'));

        // View schedule preventive menunjukkan "Sudah diproses"
        $response = $this->actingAs($user)->get(route('schedule-preventive.index'));
        $response->assertSee('Sudah diproses');

        // 2. Klik simpan lagi di schedule preventive dengan tanggal baru
        $updateResponse = $this->actingAs($user)->patch(route('schedule-preventive.update', $asset->id), [
            'preventive_check_date' => '2026-12-01',
        ]);
        $updateResponse->assertRedirect();

        // Status checksheet_processed_at harus ter-reset null
        $this->assertNull(DB::table('assets')->where('id', $asset->id)->value('checksheet_processed_at'));

        // Tombol Proses ke Checksheet harus muncul lagi
        $responseAfterSave = $this->actingAs($user)->get(route('schedule-preventive.index'));
        $responseAfterSave->assertSee('Proses ke Checksheet');

        // 3. Klik proses lagi ke checksheet
        $processAgainResponse = $this->actingAs($user)->post(route('schedule-preventive.process', $asset->id));
        $processAgainResponse->assertRedirect();

        // Data kembali terinput di checksheet dengan tanggal baru
        $this->assertNotNull(DB::table('assets')->where('id', $asset->id)->value('checksheet_processed_at'));
        $checksheetResponse = $this->actingAs($user)->get(route('checksheet.index'));
        $checksheetResponse->assertSee('01/12/2026');
    }
}
