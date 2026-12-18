<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocaleSwitcherTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_locale_is_english(): void
    {
        $response = $this->get('/login');
        $response->assertOk();
        $this->assertEquals('en', app()->getLocale());
    }

    public function test_locale_switch_to_bangla(): void
    {
        $response = $this->post(route('locale.switch'), [
            'locale' => 'bn',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('locale', 'bn');
        $response->assertCookie('app_locale', 'bn');
    }

    public function test_persisted_locale_sets_application_locale_in_subsequent_request(): void
    {
        $user = User::factory()->create([
            'user_type' => 'super_admin',
            'status' => 'active',
        ]);

        $response = $this->actingAs($user)
            ->withSession(['locale' => 'bn'])
            ->get(route('admin.dashboard'));

        $response->assertOk();
        $this->assertEquals('bn', app()->getLocale());
        $response->assertSee('ড্যাশবোর্ড');
        $response->assertSee('গ্রাহক');
    }

    public function test_cookie_locale_fallback_works_when_session_is_empty(): void
    {
        $user = User::factory()->create([
            'user_type' => 'super_admin',
            'status' => 'active',
        ]);

        $response = $this->actingAs($user)
            ->withCookie('app_locale', 'bn')
            ->get(route('admin.dashboard'));

        $response->assertOk();
        $this->assertEquals('bn', app()->getLocale());
    }

    public function test_invalid_locale_is_rejected(): void
    {
        $response = $this->post(route('locale.switch'), [
            'locale' => 'invalid_lang',
        ]);

        $response->assertSessionHasErrors('locale');
    }

    public function test_core_views_render_bangla_strings_when_locale_is_bn(): void
    {
        $user = User::factory()->create([
            'user_type' => 'super_admin',
            'status' => 'active',
        ]);

        // Dashboard in Bangla
        $respDashboard = $this->actingAs($user)->withSession(['locale' => 'bn'])->get(route('admin.dashboard'));
        $respDashboard->assertOk();
        $respDashboard->assertSee('ড্যাশবোর্ড');

        // Customers index in Bangla
        $respCustomers = $this->actingAs($user)->withSession(['locale' => 'bn'])->get(route('admin.customers.index'));
        $respCustomers->assertOk();
        $respCustomers->assertSee('গ্রাহক ব্যবস্থাপনা');

        // Packages index in Bangla
        $respPackages = $this->actingAs($user)->withSession(['locale' => 'bn'])->get(route('admin.packages.index'));
        $respPackages->assertOk();
        $respPackages->assertSee('ব্যান্ডউইথ প্যাকেজ');

        // Staff index in Bangla
        $respStaff = $this->actingAs($user)->withSession(['locale' => 'bn'])->get(route('admin.staff.index'));
        $respStaff->assertOk();
        $respStaff->assertSee('স্টাফ সদস্য ও রোল এক্সেস');
    }

    public function test_core_views_render_english_strings_when_locale_is_en(): void
    {
        $user = User::factory()->create([
            'user_type' => 'super_admin',
            'status' => 'active',
        ]);

        // Dashboard in English
        $respDashboard = $this->actingAs($user)->withSession(['locale' => 'en'])->get(route('admin.dashboard'));
        $respDashboard->assertOk();
        $respDashboard->assertSee('Command Center');
        $respDashboard->assertSee('Dashboard');

        // Customers index in English
        $respCustomers = $this->actingAs($user)->withSession(['locale' => 'en'])->get(route('admin.customers.index'));
        $respCustomers->assertOk();
        $respCustomers->assertSee('Customer Directory');

        // Packages index in English
        $respPackages = $this->actingAs($user)->withSession(['locale' => 'en'])->get(route('admin.packages.index'));
        $respPackages->assertOk();
        $respPackages->assertSee('Bandwidth Packages');

        // Staff index in English
        $respStaff = $this->actingAs($user)->withSession(['locale' => 'en'])->get(route('admin.staff.index'));
        $respStaff->assertOk();
        $respStaff->assertSee('Staff Members & RBAC');
    }
}
