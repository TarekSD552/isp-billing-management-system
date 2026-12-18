<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Bill;
use App\Models\Complaint;
use App\Models\ComplaintCategory;
use App\Models\Customer;
use App\Models\FinancialCategory;
use App\Models\FinancialTransaction;
use App\Models\Installation;
use App\Models\InventoryItem;
use App\Models\Olt;
use App\Models\Onu;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Role;
use App\Models\Router;
use App\Models\User;
use App\Services\Report\ReportService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ReportWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $staffWithFinance;

    protected User $staffNoFinance;

    protected Area $area;

    protected Package $package;

    protected Customer $subscriber;

    protected ReportService $service;

    private static int $seq = 100;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();

        $this->service = app(ReportService::class);

        $this->superAdmin = User::where('user_type', 'super_admin')->first()
            ?? User::create([
                'name' => 'Super Admin RPT',
                'email' => 'superadmin.rpt@rongdhonu.net',
                'user_type' => 'super_admin',
                'status' => 'active',
                'password' => Hash::make('password'),
            ]);

        // Staff with finance + reports access (via billing-officer role which has these permissions)
        $billingRole = Role::where('slug', 'billing-officer')->first();
        $this->staffWithFinance = User::create([
            'name' => 'Finance Staff RPT',
            'email' => 'finance@rpt.test',
            'password' => Hash::make('password'),
            'user_type' => 'staff',
            'status' => 'active',
        ]);
        if ($billingRole) {
            $this->staffWithFinance->roles()->sync([$billingRole->id]);
        }

        // Staff with NO permissions (no role assigned)
        $this->staffNoFinance = User::create([
            'name' => 'Support Staff RPT',
            'email' => 'support@rpt.test',
            'password' => Hash::make('password'),
            'user_type' => 'staff',
            'status' => 'active',
        ]);

        $this->area = Area::first() ?? $this->createArea(['name' => 'Gulshan RPT']);
        $this->package = Package::first() ?? $this->createPackage(['name' => '50 Mbps RPT', 'price' => 700.00]);

        $this->subscriber = $this->createCustomer([
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'status' => 'active',
            'expiry_date' => Carbon::today()->addDays(10),
        ]);
    }

    // ── Helper Methods for creating test fixtures ─────────────────
    protected function createCustomer(array $attrs = []): Customer
    {
        $id = ++self::$seq;
        $user = User::create([
            'name' => $attrs['full_name'] ?? "Subscriber {$id}",
            'email' => "sub{$id}_".uniqid().'@rpt.test',
            'phone' => '018'.str_pad((string) $id, 8, '0', STR_PAD_LEFT),
            'user_type' => 'customer',
            'status' => 'active',
            'password' => Hash::make('secret123'),
        ]);

        return Customer::create(array_merge([
            'user_id' => $user->id,
            'customer_code' => 'RPT-'.str_pad((string) $id, 4, '0', STR_PAD_LEFT),
            'full_name' => "Subscriber {$id}",
            'phone' => '018'.str_pad((string) $id, 8, '0', STR_PAD_LEFT),
            'email' => $user->email,
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'rpt_user_'.$id.'_'.uniqid(),
            'pppoe_password' => 'secret123',
            'status' => 'active',
            'expiry_date' => Carbon::today()->addDays(10),
        ], $attrs));
    }

    protected function createArea(array $attrs = []): Area
    {
        $id = ++self::$seq;

        return Area::create(array_merge([
            'name' => "Area {$id}",
            'code' => "ARA-{$id}",
        ], $attrs));
    }

    protected function createPackage(array $attrs = []): Package
    {
        $id = ++self::$seq;

        return Package::create(array_merge([
            'name' => "Package {$id}",
            'price' => 700.00,
            'speed_mbps' => 20,
        ], $attrs));
    }

    protected function createBill(array $attrs = []): Bill
    {
        $month = $attrs['billing_month'] ?? now()->format('Y-m');

        return Bill::create(array_merge([
            'bill_number' => Bill::generateBillNumber($month),
            'customer_id' => $this->subscriber->id,
            'package_id' => $this->package->id,
            'billing_month' => $month,
            'billing_date' => now()->toDateString(),
            'due_date' => now()->addDays(7)->toDateString(),
            'current_bill' => 700.00,
            'payable_amount' => 700.00,
            'paid_amount' => 700.00,
            'due_amount' => 0.00,
            'status' => 'paid',
        ], $attrs));
    }

    protected function createPayment(array $attrs = []): Payment
    {
        return Payment::create(array_merge([
            'payment_number' => Payment::generatePaymentNumber(),
            'customer_id' => $this->subscriber->id,
            'amount' => 700.00,
            'payment_method' => 'bkash',
            'payment_date' => now()->toDateString(),
            'status' => 'approved',
        ], $attrs));
    }

    protected function createComplaint(array $attrs = []): Complaint
    {
        $cat = ComplaintCategory::first() ?? ComplaintCategory::create(['name' => 'General', 'slug' => 'general', 'is_active' => true]);

        return Complaint::create(array_merge([
            'ticket_number' => Complaint::generateTicketNumber(),
            'customer_id' => $this->subscriber->id,
            'category_id' => $cat->id,
            'subject' => 'Connection Issue',
            'description' => 'Customer reported connection drop',
            'priority' => 'medium',
            'status' => 'pending',
        ], $attrs));
    }

    protected function createInstallation(array $attrs = []): Installation
    {
        return Installation::create(array_merge([
            'installation_code' => Installation::generateCode(),
            'customer_id' => $this->subscriber->id,
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'status' => 'completed',
            'installation_charge' => 500.00,
            'is_charge_collected' => true,
        ], $attrs));
    }

    protected function createInventoryItem(array $attrs = []): InventoryItem
    {
        return InventoryItem::create(array_merge([
            'item_code' => InventoryItem::generateCode(),
            'name' => 'ONU Device RPT',
            'category' => 'ONU',
            'unit' => 'pcs',
            'purchase_price' => 1500.00,
            'quantity' => 10,
            'available_quantity' => 8,
            'assigned_quantity' => 2,
            'status' => 'in_stock',
        ], $attrs));
    }

    protected function createRouter(array $attrs = []): Router
    {
        $id = ++self::$seq;

        return Router::create(array_merge([
            'name' => "Core-Mikrotik-{$id}",
            'ip_address' => '192.168.88.'.rand(2, 250),
            'api_port' => 8728,
            'username' => 'admin',
            'password' => 'admin123',
            'area_id' => $this->area->id,
            'status' => 'active',
            'is_active' => true,
        ], $attrs));
    }

    protected function createOlt(array $attrs = []): Olt
    {
        $id = ++self::$seq;

        return Olt::create(array_merge([
            'name' => "Huawei-OLT-{$id}",
            'vendor' => 'Huawei',
            'ip_address' => '10.0.0.'.rand(2, 250),
            'management_port' => 23,
            'status' => 'active',
            'is_active' => true,
            'area_id' => $this->area->id,
        ], $attrs));
    }

    protected function createOnu(array $attrs = []): Onu
    {
        $oltId = $attrs['olt_id'] ?? $this->createOlt()->id;
        $id = ++self::$seq;

        return Onu::create(array_merge([
            'name' => "Customer-ONU-{$id}",
            'serial_number' => 'HWTC'.strtoupper(substr(md5((string) $id), 0, 8)),
            'mac_address' => '00:1A:2B:'.sprintf('%02X:%02X:%02X', rand(0, 255), rand(0, 255), rand(0, 255)),
            'olt_id' => $oltId,
            'status' => 'online',
        ], $attrs));
    }

    // ── RBAC Protection ───────────────────────────────────────────
    public function test_unauthenticated_cannot_access_reports(): void
    {
        $this->get(route('admin.reports.index'))->assertRedirect(route('login'));
    }

    public function test_customer_user_cannot_access_reports(): void
    {
        $cu = User::create([
            'name' => 'Customer User',
            'email' => 'cu@rpt.test',
            'user_type' => 'customer',
            'status' => 'active',
            'password' => Hash::make('password'),
        ]);
        $this->actingAs($cu)->get(route('admin.reports.index'))->assertStatus(403);
    }

    public function test_superadmin_accesses_all_tabs(): void
    {
        foreach (['customers', 'billing', 'payments', 'finance', 'network', 'packages', 'areas',
            'expiry', 'complaints', 'installations', 'inventory', 'olt'] as $tab) {
            $this->actingAs($this->superAdmin)
                ->get(route('admin.reports.index', ['type' => $tab]))
                ->assertOk("Tab [$tab] failed");
        }
    }

    public function test_staff_without_reports_view_gets_403(): void
    {
        $this->actingAs($this->staffNoFinance)
            ->get(route('admin.reports.index'))
            ->assertStatus(403);
    }

    public function test_network_engineer_cannot_access_reports_without_permission(): void
    {
        $netRole = Role::where('slug', 'network-engineer')->first();
        $netEngineer = User::create([
            'name' => 'Net Engineer RPT',
            'user_type' => 'staff',
            'status' => 'active',
            'email' => 'net@rpt.test',
            'password' => Hash::make('password'),
        ]);
        if ($netRole) {
            $netEngineer->roles()->sync([$netRole->id]);
        }
        $this->actingAs($netEngineer)
            ->get(route('admin.reports.index', ['type' => 'customers']))
            ->assertStatus(403);
    }

    public function test_staff_with_finance_view_accesses_finance(): void
    {
        $this->actingAs($this->staffWithFinance)
            ->get(route('admin.reports.index', ['type' => 'finance']))->assertOk();
    }

    // ── Customer Report ──────────────────────────────────────────
    public function test_customer_report_returns_correct_metrics(): void
    {
        $this->createCustomer(['status' => 'suspended', 'area_id' => $this->area->id]);
        $data = $this->service->getCustomerReport([]);
        $this->assertGreaterThanOrEqual(2, $data['metrics']['total']);
        $this->assertGreaterThanOrEqual(1, $data['metrics']['active']);
        $this->assertGreaterThanOrEqual(1, $data['metrics']['suspended']);
    }

    public function test_customer_report_area_filter(): void
    {
        $other = $this->createArea(['name' => 'Uttara RPT', 'code' => 'UTR-RPT']);
        $this->createCustomer(['area_id' => $other->id]);
        $data = $this->service->getCustomerReport(['area_id' => $this->area->id]);
        foreach ($data['customers'] as $c) {
            $this->assertEquals($this->area->id, $c->area_id);
        }
    }

    public function test_customer_report_status_filter(): void
    {
        $this->createCustomer(['status' => 'suspended']);
        $data = $this->service->getCustomerReport(['status' => 'active']);
        foreach ($data['customers'] as $c) {
            $this->assertEquals('active', $c->status);
        }
    }

    public function test_customer_csv_export(): void
    {
        $r = $this->actingAs($this->superAdmin)->get(route('admin.reports.export', ['type' => 'customers']));
        $r->assertOk();
        $this->assertStringContainsString('Customer Code', $r->streamedContent());
    }

    // ── Billing Report ────────────────────────────────────────────
    public function test_billing_report_paid_count(): void
    {
        $this->createBill([
            'customer_id' => $this->subscriber->id,
            'billing_month' => now()->format('Y-m'),
            'billing_date' => now()->toDateString(),
            'due_date' => now()->addDays(7)->toDateString(),
            'payable_amount' => 700,
            'paid_amount' => 700,
            'due_amount' => 0,
            'status' => 'paid',
        ]);
        $data = $this->service->getBillingReport(['preset' => 'this_month']);
        $this->assertGreaterThanOrEqual(1, $data['metrics']['paid_count']);
    }

    public function test_billing_csv_export(): void
    {
        $r = $this->actingAs($this->superAdmin)->get(route('admin.reports.export', ['type' => 'billing', 'preset' => 'this_month']));
        $r->assertOk();
        $this->assertStringContainsString('Bill Number', $r->streamedContent());
    }

    // ── Payment Report ────────────────────────────────────────────
    public function test_payment_report_channel_breakdown(): void
    {
        $this->createPayment([
            'customer_id' => $this->subscriber->id,
            'amount' => 700,
            'payment_method' => 'bkash',
            'payment_date' => now()->toDateString(),
            'status' => 'approved',
        ]);
        $data = $this->service->getPaymentReport(['preset' => 'this_month']);
        $this->assertGreaterThanOrEqual(700, $data['channel_stats']['bkash']['total']);
    }

    public function test_payment_method_filter(): void
    {
        $this->createPayment([
            'customer_id' => $this->subscriber->id,
            'amount' => 500,
            'payment_method' => 'cash',
            'payment_date' => now()->toDateString(),
            'status' => 'approved',
        ]);
        $data = $this->service->getPaymentReport(['preset' => 'this_month', 'payment_method' => 'cash']);
        foreach ($data['payments'] as $p) {
            $this->assertEquals('cash', $p->payment_method);
        }
    }

    public function test_payment_csv_export(): void
    {
        $r = $this->actingAs($this->superAdmin)->get(route('admin.reports.export', ['type' => 'payments', 'preset' => 'this_month']));
        $r->assertOk();
        $this->assertStringContainsString('Payment Number', $r->streamedContent());
    }

    // ── Finance Report ────────────────────────────────────────────
    public function test_finance_report_net_profit(): void
    {
        $inc = FinancialCategory::firstOrCreate(['name' => 'Sub-RPT', 'type' => 'income'], ['description' => '']);
        $exp = FinancialCategory::firstOrCreate(['name' => 'BW-RPT',  'type' => 'expense'], ['description' => '']);
        FinancialTransaction::create(['transaction_number' => 'RPT-INC-01', 'type' => 'income', 'category_id' => $inc->id, 'amount' => 5000, 'transaction_date' => now()->toDateString(), 'payment_method' => 'cash', 'created_by' => $this->superAdmin->id]);
        FinancialTransaction::create(['transaction_number' => 'RPT-EXP-01', 'type' => 'expense', 'category_id' => $exp->id, 'amount' => 2000, 'transaction_date' => now()->toDateString(), 'payment_method' => 'bank', 'created_by' => $this->superAdmin->id]);
        $data = $this->service->getFinanceReport(['preset' => 'this_month']);
        $this->assertEquals(round($data['metrics']['income'] - $data['metrics']['expense'], 2), round($data['metrics']['net_profit'], 2));
    }

    public function test_finance_type_filter_uses_finance_type_key(): void
    {
        $cat = FinancialCategory::firstOrCreate(['name' => 'FT-Inc', 'type' => 'income'], ['description' => '']);
        FinancialTransaction::create(['transaction_number' => 'FT-INC-001', 'type' => 'income', 'category_id' => $cat->id, 'amount' => 1000, 'transaction_date' => now()->toDateString(), 'payment_method' => 'cash', 'created_by' => $this->superAdmin->id]);
        $data = $this->service->getFinanceReport(['preset' => 'this_month', 'finance_type' => 'income']);
        foreach ($data['transactions'] as $txn) {
            $this->assertEquals('income', $txn->type);
        }
    }

    public function test_finance_csv_export(): void
    {
        $r = $this->actingAs($this->superAdmin)->get(route('admin.reports.export', ['type' => 'finance', 'preset' => 'this_month']));
        $r->assertOk();
        $this->assertStringContainsString('Transaction #', $r->streamedContent());
    }

    // ── Network / Package / Area ──────────────────────────────────
    public function test_network_report_has_router_data(): void
    {
        $this->createRouter(['status' => 'active']);
        $data = $this->service->getNetworkReport();
        $this->assertGreaterThanOrEqual(1, $data['total_routers']);
    }

    public function test_package_report_subscriber_count(): void
    {
        $data = $this->service->getPackageReport();
        $pkg = $data['packages']->firstWhere('id', $this->package->id);
        $this->assertNotNull($pkg);
        $this->assertGreaterThanOrEqual(1, $pkg->customers_count);
    }

    public function test_area_report_status_breakdowns(): void
    {
        $this->createCustomer(['area_id' => $this->area->id, 'status' => 'suspended']);
        $data = $this->service->getAreaReport();
        $area = $data['areas']->firstWhere('id', $this->area->id);
        $this->assertGreaterThanOrEqual(1, $area->suspended_customers_count);
    }

    // ── Expiry Report ─────────────────────────────────────────────
    public function test_expiry_today_returns_expired_customers(): void
    {
        $this->createCustomer(['status' => 'expired', 'expiry_date' => Carbon::today()]);
        $data = $this->service->getExpiryReport(['expiry_preset' => 'today']);
        $this->assertGreaterThanOrEqual(1, $data['metrics']['expired_today']);
        $this->assertGreaterThan(0, $data['customers']->total());
    }

    public function test_expiry_suspended_preset(): void
    {
        $this->createCustomer(['status' => 'suspended']);
        $data = $this->service->getExpiryReport(['expiry_preset' => 'suspended']);
        foreach ($data['customers'] as $c) {
            $this->assertEquals('suspended', $c->status);
        }
    }

    public function test_expiry_csv_export(): void
    {
        $this->createCustomer(['status' => 'expired', 'expiry_date' => Carbon::today()]);
        $r = $this->actingAs($this->superAdmin)->get(route('admin.reports.export', ['type' => 'expiry', 'expiry_preset' => 'today']));
        $r->assertOk();
        $this->assertStringContainsString('Expiry Date', $r->streamedContent());
    }

    // ── Complaint Report ──────────────────────────────────────────
    public function test_complaint_report_metrics(): void
    {
        $this->createComplaint(['customer_id' => $this->subscriber->id, 'status' => 'pending', 'subject' => 'Test']);
        $data = $this->service->getComplaintReport(['preset' => 'this_month']);
        $this->assertGreaterThanOrEqual(1, $data['metrics']['total']);
    }

    public function test_complaint_technician_filter(): void
    {
        $tech = User::create([
            'name' => 'Technician RPT',
            'email' => 'tech.rpt@test.local',
            'user_type' => 'technician',
            'status' => 'active',
            'password' => Hash::make('password'),
        ]);
        $this->createComplaint(['customer_id' => $this->subscriber->id, 'technician_id' => $tech->id, 'status' => 'in_progress', 'subject' => 'Slow']);
        $data = $this->service->getComplaintReport(['preset' => 'this_month', 'technician_id' => $tech->id]);
        foreach ($data['complaints'] as $c) {
            $this->assertEquals($tech->id, $c->technician_id);
        }
    }

    public function test_complaint_csv_export(): void
    {
        $r = $this->actingAs($this->superAdmin)->get(route('admin.reports.export', ['type' => 'complaints', 'preset' => 'this_month']));
        $r->assertOk();
        $this->assertStringContainsString('Ticket #', $r->streamedContent());
    }

    // ── Installation Report ───────────────────────────────────────
    public function test_installation_report_completed_count(): void
    {
        $this->createInstallation([
            'customer_id' => $this->subscriber->id,
            'area_id' => $this->area->id,
            'installation_charge' => 500,
            'is_charge_collected' => true,
            'status' => 'completed',
        ]);
        $data = $this->service->getInstallationReport(['preset' => 'this_month']);
        $this->assertGreaterThanOrEqual(1, $data['metrics']['completed']);
        $this->assertGreaterThanOrEqual(500, $data['metrics']['charges_collected']);
    }

    public function test_installation_technician_filter(): void
    {
        $tech = User::create([
            'name' => 'Technician Inst RPT',
            'email' => 'tech.inst@test.local',
            'user_type' => 'technician',
            'status' => 'active',
            'password' => Hash::make('password'),
        ]);
        $this->createInstallation(['customer_id' => $this->subscriber->id, 'technician_id' => $tech->id, 'status' => 'assigned']);
        $data = $this->service->getInstallationReport(['preset' => 'this_month', 'technician_id' => $tech->id]);
        foreach ($data['installations'] as $inst) {
            $this->assertEquals($tech->id, $inst->technician_id);
        }
    }

    public function test_installation_csv_export(): void
    {
        $r = $this->actingAs($this->superAdmin)->get(route('admin.reports.export', ['type' => 'installations', 'preset' => 'this_month']));
        $r->assertOk();
        $this->assertStringContainsString('Installation Code', $r->streamedContent());
    }

    // ── Inventory Report ──────────────────────────────────────────
    public function test_inventory_report_valuation(): void
    {
        $this->createInventoryItem([
            'item_code' => 'RPT-ONU-01',
            'name' => 'ONU',
            'category' => 'ONU',
            'unit' => 'pcs',
            'purchase_price' => 1500,
            'quantity' => 10,
            'available_quantity' => 8,
            'assigned_quantity' => 2,
            'status' => 'in_stock',
        ]);
        $data = $this->service->getInventoryReport();
        $this->assertGreaterThan(0, $data['metrics']['stock_valuation']);
    }

    // ── OLT / ONU Report ─────────────────────────────────────────
    public function test_olt_report_metrics(): void
    {
        $olt = $this->createOlt(['status' => 'active']);
        $this->createOnu(['olt_id' => $olt->id, 'status' => 'online', 'customer_id' => $this->subscriber->id]);
        $this->createOnu(['olt_id' => $olt->id, 'status' => 'offline']);
        $data = $this->service->getOltReport();
        $this->assertGreaterThanOrEqual(1, $data['metrics']['online_onus']);
        $this->assertGreaterThanOrEqual(1, $data['metrics']['offline_onus']);
    }

    // ── Print Layout ──────────────────────────────────────────────
    public function test_print_layout_accessible_for_all_tabs(): void
    {
        foreach (['customers', 'billing', 'payments', 'finance', 'network', 'packages', 'areas',
            'expiry', 'complaints', 'installations', 'inventory', 'olt'] as $tab) {
            $this->actingAs($this->superAdmin)
                ->get(route('admin.reports.print', ['type' => $tab]))
                ->assertOk("Print tab [$tab] failed");
        }
    }

    public function test_unauthorized_user_cannot_access_print_layout(): void
    {
        $this->actingAs($this->staffNoFinance)
            ->get(route('admin.reports.print', ['type' => 'customers']))
            ->assertStatus(403);
    }

    // ── Date Ranges ───────────────────────────────────────────────
    public function test_all_date_presets_resolve(): void
    {
        foreach (['today', 'yesterday', 'this_week', 'this_month', 'last_month', 'this_year'] as $preset) {
            $range = $this->service->resolveDateRange($preset);
            $this->assertLessThanOrEqual($range['end'], $range['start']);
        }
    }

    public function test_custom_date_range(): void
    {
        $range = $this->service->resolveDateRange('custom', '2026-01-01', '2026-03-31');
        $this->assertEquals('2026-01-01', $range['start_formatted']);
        $this->assertEquals('2026-03-31', $range['end_formatted']);
    }

    // ── Export Auth ───────────────────────────────────────────────
    public function test_unauthorized_user_cannot_export(): void
    {
        $this->actingAs($this->staffNoFinance)
            ->get(route('admin.reports.export', ['type' => 'customers']))
            ->assertStatus(403);
    }

    // ── Data Integrity ────────────────────────────────────────────
    public function test_empty_finance_returns_zeros(): void
    {
        FinancialTransaction::query()->delete();
        $data = $this->service->getFinanceReport(['preset' => 'this_month']);
        $this->assertEquals(0.0, $data['metrics']['income']);
        $this->assertEquals(0.0, $data['metrics']['expense']);
        $this->assertEquals(0.0, $data['metrics']['net_profit']);
    }
}
