<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Company;
use App\Models\Employee;
use App\Models\User;
use App\Support\ListQuery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class ListPaginationTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_SUPER_ADMIN, 'email' => 'boss@x.test']);
    }

    public function test_per_page_accepts_only_allowed_values(): void
    {
        $this->assertSame(10, ListQuery::perPage(Request::create('/', 'GET', ['per_page' => '10'])));
        $this->assertSame(1000, ListQuery::perPage(Request::create('/', 'GET', ['per_page' => '1000'])));
        $this->assertNull(ListQuery::perPage(Request::create('/', 'GET', ['per_page' => 'all'])));
        $this->assertSame(25, ListQuery::perPage(Request::create('/', 'GET', ['per_page' => '7'])));
        $this->assertSame(25, ListQuery::perPage(Request::create('/', 'GET')));
    }

    public function test_user_list_paginates_and_respects_per_page(): void
    {
        for ($i = 1; $i <= 12; $i++) {
            User::factory()->create(['name' => 'Akun '.str_pad((string) $i, 2, '0', STR_PAD_LEFT), 'email' => "akun{$i}@x.test"]);
        }
        $admin = $this->admin();

        $page1 = $this->actingAs($admin)->get(route('admin.users.index', ['per_page' => '10']));
        $page1->assertOk()->assertSee('Menampilkan 1–10 dari 13 data');

        $all = $this->actingAs($admin)->get(route('admin.users.index', ['per_page' => 'all']));
        $all->assertOk()->assertSee('Menampilkan 1–13 dari 13 data');
    }

    public function test_user_list_search_filters_rows(): void
    {
        User::factory()->create(['name' => 'Siti Rahma', 'email' => 'siti@x.test']);
        User::factory()->create(['name' => 'Budi Santoso', 'email' => 'budi@x.test']);

        $this->actingAs($this->admin())->get(route('admin.users.index', ['q' => 'Siti']))
            ->assertOk()
            ->assertSee('Siti Rahma')
            ->assertDontSee('Budi Santoso');
    }

    public function test_employee_list_search_and_status_filter(): void
    {
        $company = Company::create(['code' => 'LCA', 'nama' => 'PT Lunaray']);
        Employee::create(['employee_code' => 'E100', 'name' => 'Aan Aktif', 'company_id' => $company->id, 'status' => 'Active']);
        Employee::create(['employee_code' => 'E200', 'name' => 'Bella Keluar', 'company_id' => $company->id, 'status' => 'Resigned']);
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.employees.index', ['status' => 'Resigned']))
            ->assertOk()->assertSee('Bella Keluar')->assertDontSee('Aan Aktif');

        $this->actingAs($admin)->get(route('admin.employees.index', ['q' => 'E100']))
            ->assertOk()->assertSee('Aan Aktif')->assertDontSee('Bella Keluar');
    }

    public function test_branch_list_search_by_name(): void
    {
        Branch::create(['name' => 'Kantor Pusat', 'latitude' => -6.2, 'longitude' => 106.8, 'radius_meter' => 100]);
        Branch::create(['name' => 'Gudang Timur', 'latitude' => -6.3, 'longitude' => 106.9, 'radius_meter' => 100]);

        $this->actingAs($this->admin())->get(route('admin.branches.index', ['q' => 'Gudang']))
            ->assertOk()->assertSee('Gudang Timur')->assertDontSee('Kantor Pusat');
    }

    public function test_every_admin_table_page_renders_with_each_page_size(): void
    {
        $admin = $this->admin();
        $pages = [
            'admin.users.index', 'admin.roles.index', 'admin.employees.index', 'admin.branches.index',
            'admin.companies.index', 'admin.divisions.index', 'admin.positions.index', 'admin.work-schedules.index',
            'admin.holidays.index', 'admin.pengajuan.index', 'admin.attendances.index', 'admin.logs.index',
            'admin.reports.index',
        ];

        foreach ($pages as $route) {
            foreach (['10', '25', '50', '100', '1000', 'all'] as $size) {
                $this->actingAs($admin)->get(route($route, ['per_page' => $size]))->assertOk();
            }
        }
    }

    public function test_report_rows_search_and_paginate_in_memory(): void
    {
        $rows = [
            ['name' => 'Ani', 'employee_code' => 'A1', 'company' => 'X', 'branch' => 'Pusat', 'division' => '-', 'position' => '-'],
            ['name' => 'Budi', 'employee_code' => 'B2', 'company' => 'X', 'branch' => 'Timur', 'division' => '-', 'position' => '-'],
        ];
        $keys = ['name', 'employee_code', 'company', 'branch', 'division', 'position'];

        $found = ListQuery::paginateCollection($rows, Request::create('/', 'GET', ['q' => 'timur']), $keys);
        $this->assertSame(1, $found->total());
        $this->assertSame('Budi', $found->items()[0]['name']);

        $all = ListQuery::paginateCollection($rows, Request::create('/', 'GET', ['per_page' => 'all']), $keys);
        $this->assertSame(2, $all->total());
    }
}
