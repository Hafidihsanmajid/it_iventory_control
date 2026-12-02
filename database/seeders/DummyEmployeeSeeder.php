<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DummyEmployeeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $dummyEmployees = [
            [
                'employee_number' => 'USR-006',
                'name' => 'Budi Santoso',
                'email' => 'budi.santoso@example.com',
                'phone' => '08123456701',
                'department_id' => 1,
                'position' => 'IT Support Specialist',
            ],
            [
                'employee_number' => 'USR-007',
                'name' => 'Siti Nurhaliza',
                'email' => 'siti.nurhaliza@example.com',
                'phone' => '08123456702',
                'department_id' => 2,
                'position' => 'HR Specialist',
            ],
            [
                'employee_number' => 'USR-008',
                'name' => 'Dimas Pratama',
                'email' => 'dimas.pratama@example.com',
                'phone' => '08123456703',
                'department_id' => 3,
                'position' => 'Purchasing Staff',
            ],
            [
                'employee_number' => 'USR-009',
                'name' => 'Rina Wijaya',
                'email' => 'rina.wijaya@example.com',
                'phone' => '08123456704',
                'department_id' => 4,
                'position' => 'Finance Analyst',
            ],
            [
                'employee_number' => 'USR-010',
                'name' => 'Hendra Gunawan',
                'email' => 'hendra.gunawan@example.com',
                'phone' => '08123456705',
                'department_id' => 5,
                'position' => 'Production Supervisor',
            ],
            [
                'employee_number' => 'USR-011',
                'name' => 'Maya Anggraini',
                'email' => 'maya.anggraini@example.com',
                'phone' => '08123456706',
                'department_id' => 6,
                'position' => 'Account Executive',
            ],
            [
                'employee_number' => 'USR-012',
                'name' => 'Arif Hidayat',
                'email' => 'arif.hidayat@example.com',
                'phone' => '08123456707',
                'department_id' => 7,
                'position' => 'Internal Auditor',
            ],
            [
                'employee_number' => 'USR-013',
                'name' => 'Dewi Lestari',
                'email' => 'dewi.lestari@example.com',
                'phone' => '08123456708',
                'department_id' => 8,
                'position' => 'PPIC Officer',
            ],
            [
                'employee_number' => 'USR-014',
                'name' => 'Fajar Nugraha',
                'email' => 'fajar.nugraha@example.com',
                'phone' => '08123456709',
                'department_id' => 1,
                'position' => 'Network Engineer',
            ],
            [
                'employee_number' => 'USR-015',
                'name' => 'Anisa Rahmawati',
                'email' => 'anisa.rahmawati@example.com',
                'phone' => '08123456710',
                'department_id' => 2,
                'position' => 'Recruitment Specialist',
            ],
            [
                'employee_number' => 'USR-016',
                'name' => 'Rizky Ramadhan',
                'email' => 'rizky.ramadhan@example.com',
                'phone' => '08123456711',
                'department_id' => 3,
                'position' => 'Procurement Officer',
            ],
            [
                'employee_number' => 'USR-017',
                'name' => 'Mega Putri',
                'email' => 'mega.putri@example.com',
                'phone' => '08123456712',
                'department_id' => 4,
                'position' => 'Accounting Staff',
            ],
            [
                'employee_number' => 'USR-018',
                'name' => 'Agus Setiawan',
                'email' => 'agus.setiawan@example.com',
                'phone' => '08123456713',
                'department_id' => 5,
                'position' => 'Quality Control Inspector',
            ],
            [
                'employee_number' => 'USR-019',
                'name' => 'Dian Permata',
                'email' => 'dian.permata@example.com',
                'phone' => '08123456714',
                'department_id' => 6,
                'position' => 'Sales Representative',
            ],
            [
                'employee_number' => 'USR-020',
                'name' => 'Ilham Saputra',
                'email' => 'ilham.saputra@example.com',
                'phone' => '08123456715',
                'department_id' => 7,
                'position' => 'Compliance Officer',
            ],
            [
                'employee_number' => 'USR-021',
                'name' => 'Putri Ayu',
                'email' => 'putri.ayu@example.com',
                'phone' => '08123456716',
                'department_id' => 8,
                'position' => 'Inventory Planner',
            ],
            [
                'employee_number' => 'USR-022',
                'name' => 'Bayu Kusuma',
                'email' => 'bayu.kusuma@example.com',
                'phone' => '08123456717',
                'department_id' => 1,
                'position' => 'System Administrator',
            ],
            [
                'employee_number' => 'USR-023',
                'name' => 'Tri Wahyuni',
                'email' => 'tri.wahyuni@example.com',
                'phone' => '08123456718',
                'department_id' => 2,
                'position' => 'General Affair Staff',
            ],
            [
                'employee_number' => 'USR-024',
                'name' => 'Eko Prasetyo',
                'email' => 'eko.prasetyo@example.com',
                'phone' => '08123456719',
                'department_id' => 3,
                'position' => 'Sourcing Specialist',
            ],
            [
                'employee_number' => 'USR-025',
                'name' => 'Nita Wulandari',
                'email' => 'nita.wulandari@example.com',
                'phone' => '08123456720',
                'department_id' => 4,
                'position' => 'Tax Specialist',
            ],
            [
                'employee_number' => 'USR-026',
                'name' => 'Wahyu Hidayat',
                'email' => 'wahyu.hidayat@example.com',
                'phone' => '08123456721',
                'department_id' => 5,
                'position' => 'Machine Operator Lead',
            ],
            [
                'employee_number' => 'USR-027',
                'name' => 'Gita Savitri',
                'email' => 'gita.savitri@example.com',
                'phone' => '08123456722',
                'department_id' => 6,
                'position' => 'Marketing Specialist',
            ],
            [
                'employee_number' => 'USR-028',
                'name' => 'Aditya Pratama',
                'email' => 'aditya.pratama@example.com',
                'phone' => '08123456723',
                'department_id' => 7,
                'position' => 'Risk Analyst',
            ],
            [
                'employee_number' => 'USR-029',
                'name' => 'Ratna Sari',
                'email' => 'ratna.sari@example.com',
                'phone' => '08123456724',
                'department_id' => 8,
                'position' => 'Production Planner',
            ],
            [
                'employee_number' => 'USR-030',
                'name' => 'Joko Susilo',
                'email' => 'joko.susilo@example.com',
                'phone' => '08123456725',
                'department_id' => 1,
                'position' => 'Security & Infrastructure',
            ],
        ];

        foreach ($dummyEmployees as $employee) {
            DB::table('employees')->updateOrInsert(
                ['employee_number' => $employee['employee_number']],
                array_merge($employee, [
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ])
            );
        }
    }
}
