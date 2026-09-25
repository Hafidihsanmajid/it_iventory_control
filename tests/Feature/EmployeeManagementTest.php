<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class EmployeeManagementTest extends TestCase
{
    use DatabaseTransactions;

    public function test_system_management_page_shows_employee_section(): void
    {
        $user = User::first();
        $response = $this->actingAs($user)->get(route('system-management.index'));

        $response->assertStatus(200);
        $response->assertSee('Input Data Karyawan');
        $response->assertSee('Daftar Data Karyawan');
        $response->assertSee('User ID');
        $response->assertSee('name="user_id"', false);
        $response->assertSee('name="name"', false);
        $response->assertSee('name="email"', false);
        $response->assertSee('name="department_id"', false);
        $response->assertSee('name="phone"', false);
        $response->assertSee('Simpan Data Karyawan');
        $response->assertSee(route('employees.store'));

        // Check that department codes appear in the select options
        $department = DB::table('departments')->whereNotNull('code')->first();
        if ($department) {
            $response->assertSee($department->code);
        }
    }

    public function test_can_create_employee_with_user_id_and_department(): void
    {
        $user = User::first();
        $department = DB::table('departments')->first();
        $userId = 'USR-' . strtoupper(substr(uniqid(), -6));
        $employeeName = 'Employee ' . uniqid();
        $employeeEmail = 'emp_' . uniqid() . '@example.com';
        $employeePhone = '0812' . rand(10000000, 99999999);

        $response = $this->actingAs($user)->post(route('employees.store'), [
            'user_id' => $userId,
            'name' => $employeeName,
            'email' => $employeeEmail,
            'department_id' => $department->id,
            'phone' => $employeePhone,
        ]);

        $response->assertRedirect(route('system-management.index'));
        $response->assertSessionHas('success', 'Data karyawan berhasil ditambahkan.');

        $employee = DB::table('employees')->where('employee_number', $userId)->first();
        $this->assertNotNull($employee);
        $this->assertEquals($employeeName, $employee->name);
        $this->assertEquals($employeeEmail, $employee->email);
        $this->assertEquals($department->id, $employee->department_id);
        $this->assertEquals($employeePhone, $employee->phone);
    }

    public function test_can_create_employee_using_department_code(): void
    {
        $user = User::first();
        $department = DB::table('departments')->whereNotNull('code')->first();
        $userId = 'USR-' . strtoupper(substr(uniqid(), -6));
        $employeeName = 'Employee ' . uniqid();

        $response = $this->actingAs($user)->post(route('employees.store'), [
            'user_id' => $userId,
            'name' => $employeeName,
            'department_id' => $department->code,
        ]);

        $response->assertRedirect(route('system-management.index'));
        $employee = DB::table('employees')->where('employee_number', $userId)->first();
        $this->assertNotNull($employee);
        $this->assertEquals($department->id, $employee->department_id);
    }

    public function test_validates_required_and_unique_user_id(): void
    {
        $user = User::first();
        $department = DB::table('departments')->first();
        $existingEmployee = DB::table('employees')->first();

        // Test missing fields
        $responseEmpty = $this->actingAs($user)->post(route('employees.store'), []);
        $responseEmpty->assertSessionHasErrors(['user_id', 'name', 'department_id']);

        // Test duplicate user_id
        $responseDuplicate = $this->actingAs($user)->post(route('employees.store'), [
            'user_id' => $existingEmployee->employee_number,
            'name' => 'Duplicate Person',
            'department_id' => $department->id,
        ]);
        $responseDuplicate->assertSessionHasErrors(['user_id']);
    }
}

