<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DepartmentManagementTest extends TestCase
{
    use DatabaseTransactions;

    public function test_system_management_page_shows_department_section(): void
    {
        $user = User::first();
        $response = $this->actingAs($user)->get(route('system-management.index'));

        $response->assertStatus(200);
        $response->assertSee('Input Departemen');
        $response->assertSee('Daftar Departemen');
        $response->assertSee('Kode Departemen');
        $response->assertSee('Nama Departemen');
        $response->assertSee('name="code"', false);
        $response->assertSee('readonly', false);
        $response->assertSee('name="name"', false);
        $response->assertSee('Simpan Departemen');
        $response->assertSee(route('departments.store'));
    }

    public function test_can_create_department_with_auto_increment_code(): void
    {
        $user = User::first();
        $departmentName = 'Finance ' . uniqid();

        $response = $this->actingAs($user)->post(route('departments.store'), [
            'name' => $departmentName,
        ]);

        $response->assertRedirect(route('system-management.index'));
        $response->assertSessionHas('success', 'Departemen berhasil ditambahkan.');

        $dept = DB::table('departments')->where('name', $departmentName)->first();
        $this->assertNotNull($dept);
        $this->assertMatchesRegularExpression('/^dept-\d{3,}$/', $dept->code);
    }

    public function test_can_create_multiple_departments_with_sequential_auto_increment(): void
    {
        $user = User::first();
        $dept1 = 'Test Dept A ' . uniqid();
        $dept2 = 'Test Dept B ' . uniqid();

        $this->actingAs($user)->post(route('departments.store'), ['name' => $dept1]);
        $code1 = DB::table('departments')->where('name', $dept1)->value('code');

        $this->actingAs($user)->post(route('departments.store'), ['name' => $dept2]);
        $code2 = DB::table('departments')->where('name', $dept2)->value('code');

        $num1 = (int) substr($code1, 5);
        $num2 = (int) substr($code2, 5);
        $this->assertEquals($num1 + 1, $num2);
    }
}
