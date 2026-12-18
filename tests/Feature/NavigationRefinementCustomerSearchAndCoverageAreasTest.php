<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Customer;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NavigationRefinementCustomerSearchAndCoverageAreasTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $staffUser;

    protected User $unauthorizedUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->superAdmin = User::where('user_type', 'super_admin')->first() ?? User::factory()->create([
            'user_type' => 'super_admin',
            'status' => 'active',
        ]);

        $this->staffUser = User::factory()->create([
            'user_type' => 'admin',
            'status' => 'active',
        ]);

        $staffRole = Role::firstOrCreate(['name' => 'Operator', 'slug' => 'operator'], [
            'description' => 'Operator Role',
        ]);
        $perms = Permission::whereIn('slug', ['customers.view', 'areas.manage'])->get();
        $staffRole->permissions()->sync($perms);
        $this->staffUser->roles()->attach($staffRole);

        $this->unauthorizedUser = User::factory()->create([
            'user_type' => 'admin',
            'status' => 'active',
        ]);
        $limitedRole = Role::firstOrCreate(['name' => 'Limited', 'slug' => 'limited'], [
            'description' => 'Limited Role',
        ]);
        $limitedPerms = Permission::whereIn('slug', ['billing.view'])->get();
        $limitedRole->permissions()->sync($limitedPerms);
        $this->unauthorizedUser->roles()->attach($limitedRole);
    }

    public function test_customer_search_is_removed_from_top_level_and_moved_inside_customers_menu(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.dashboard'));
        $response->assertStatus(200);

        // Top level standalone customer search link must NOT exist
        $response->assertDontSee('id="nav-customer-search"', false);

        // Inside Customers accordion, Search Customer must be present
        $response->assertSee('id="group-customers"', false);
        $response->assertSee(route('admin.customers.search'), false);
        $response->assertSee('Search Customer');
    }

    public function test_coverage_areas_is_a_collapsible_accordion_with_area_list_and_add_area(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.dashboard'));
        $response->assertStatus(200);

        // Must be a collapsible accordion group
        $response->assertSee('id="group-areas"', false);
        $response->assertSee('id="nav-area-list"', false);
        $response->assertSee('id="nav-add-area"', false);
        $response->assertSee(route('admin.areas.index'), false);
        $response->assertSee(route('admin.areas.create'), false);
        $response->assertSee('Area List');
        $response->assertSee('Add Area');
    }

    public function test_active_highlighting_for_customer_search_in_customers_group(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.customers.search'));
        $response->assertStatus(200);

        // When visiting Customer Search, the Customers group should be open and active
        $response->assertSee('nav-group open active-group', false);
        $response->assertSee('id="group-customers"', false);
    }

    public function test_active_highlighting_for_coverage_areas_group_on_index_and_create(): void
    {
        // 1. On Areas Index (Area List)
        $indexResponse = $this->actingAs($this->superAdmin)->get(route('admin.areas.index'));
        $indexResponse->assertStatus(200);
        $indexResponse->assertSee('id="group-areas"', false);
        $indexResponse->assertSee('open active-group', false);

        // 2. On Areas Create (Add Area)
        $createResponse = $this->actingAs($this->superAdmin)->get(route('admin.areas.create'));
        $createResponse->assertStatus(200);
        $createResponse->assertSee('id="group-areas"', false);
        $createResponse->assertSee('open active-group', false);
    }

    public function test_coverage_areas_area_list_and_add_area_crud_functionality(): void
    {
        // 1. Create Area via form
        $postData = [
            'name' => 'Mirpur-10 Fiber Zone',
            'code' => 'M10-FZ',
            'description' => 'Distribution cluster for Mirpur-10 roundabouts',
            'status' => 'active',
        ];

        $createResponse = $this->actingAs($this->superAdmin)->post(route('admin.areas.store'), $postData);
        $createResponse->assertRedirect(route('admin.areas.index'));

        $this->assertDatabaseHas('areas', [
            'name' => 'Mirpur-10 Fiber Zone',
            'code' => 'M10-FZ',
            'status' => 'active',
        ]);

        // 2. View in Area List
        $listResponse = $this->actingAs($this->superAdmin)->get(route('admin.areas.index'));
        $listResponse->assertStatus(200);
        $listResponse->assertSee('Mirpur-10 Fiber Zone');
        $listResponse->assertSee('M10-FZ');
    }

    public function test_permissions_protection_for_customer_search_and_coverage_areas(): void
    {
        // Staff with customers.view and areas.manage can access
        $staffSearch = $this->actingAs($this->staffUser)->get(route('admin.customers.search'));
        $staffSearch->assertStatus(200);

        $staffAreas = $this->actingAs($this->staffUser)->get(route('admin.areas.index'));
        $staffAreas->assertStatus(200);

        $staffAreaCreate = $this->actingAs($this->staffUser)->get(route('admin.areas.create'));
        $staffAreaCreate->assertStatus(200);

        // Unauthorized user without customers.view or areas.manage gets 403
        $unauthorizedSearch = $this->actingAs($this->unauthorizedUser)->get(route('admin.customers.search'));
        $unauthorizedSearch->assertStatus(403);

        $unauthorizedAreas = $this->actingAs($this->unauthorizedUser)->get(route('admin.areas.index'));
        $unauthorizedAreas->assertStatus(403);

        $unauthorizedCreate = $this->actingAs($this->unauthorizedUser)->get(route('admin.areas.create'));
        $unauthorizedCreate->assertStatus(403);

        // Unauthorized user should NOT see the menus in sidebar
        $dashResponse = $this->actingAs($this->unauthorizedUser)->get(route('admin.dashboard'));
        $dashResponse->assertStatus(200);
        $dashResponse->assertDontSee('id="group-areas"', false);
        $dashResponse->assertDontSee('id="group-customers"', false);
    }

    public function test_localization_in_english_and_bangla(): void
    {
        // English
        app()->setLocale('en');
        $enResponse = $this->actingAs($this->superAdmin)->get(route('admin.dashboard'));
        $enResponse->assertStatus(200);
        $enResponse->assertSee('Search Customer');
        $enResponse->assertSee('Coverage Areas');
        $enResponse->assertSee('Area List');
        $enResponse->assertSee('Add Area');

        // Bengali
        app()->setLocale('bn');
        $bnResponse = $this->actingAs($this->superAdmin)->get(route('admin.dashboard'));
        $bnResponse->assertStatus(200);
        $bnResponse->assertSee('গ্রাহক অনুসন্ধান');
        $bnResponse->assertSee('কভারেজ এলাকা');
        $bnResponse->assertSee('এলাকা তালিকা');
        $bnResponse->assertSee('নতুন এলাকা যোগ করুন');
    }
}
