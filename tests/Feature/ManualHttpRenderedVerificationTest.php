<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Bill;
use App\Models\Complaint;
use App\Models\ComplaintCategory;
use App\Models\Customer;
use App\Models\Installation;
use App\Models\InventoryItem;
use App\Models\Olt;
use App\Models\Onu;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Router;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ManualHttpRenderedVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $customerUser;

    protected Customer $customer;

    protected Package $package;

    protected Area $area;

    protected Router $router;

    protected Bill $bill;

    protected Payment $payment;

    protected Complaint $ticket;

    protected Installation $installation;

    protected InventoryItem $inventoryItem;

    protected Olt $olt;

    protected Onu $onu;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->superAdmin = User::where('user_type', 'super_admin')->first()
            ?? User::factory()->create(['user_type' => 'super_admin', 'status' => 'active']);

        $this->area = Area::first() ?? Area::create(['name' => 'Mirpur Central', 'code' => 'MIR-01']);
        $this->package = Package::first() ?? Package::create([
            'name' => 'Super Fiber 30M',
            'price' => 1000.00,
            'speed_mbps' => 30,
            'upload_speed_mbps' => 15,
            'validity_days' => 30,
            'is_active' => true,
        ]);

        $this->router = Router::first() ?? Router::create([
            'name' => 'Core Gateway MikroTik',
            'ip_address' => '192.168.88.1',
            'username' => 'admin',
            'password' => 'secret',
            'port' => 8728,
            'status' => 'offline',
        ]);

        $this->customerUser = User::create([
            'name' => 'Tanvir Live',
            'email' => 'tanvir.manual@rongdhonu.test',
            'phone' => '01719999999',
            'user_type' => 'customer',
            'status' => 'active',
            'password' => bcrypt('password123'),
        ]);

        $this->customer = Customer::create([
            'user_id' => $this->customerUser->id,
            'customer_code' => 'RNG-8888',
            'full_name' => 'Tanvir Live',
            'phone' => '01719999999',
            'email' => 'tanvir.manual@rongdhonu.test',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'router_id' => $this->router->id,
            'monthly_bill' => 1000.00,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'tanvir_live',
            'pppoe_password' => 'secret123',
            'status' => 'active',
            'balance' => 1000.00,
            'expiry_date' => Carbon::now('Asia/Dhaka')->addDays(15)->toDateString(),
        ]);

        $this->bill = Bill::create([
            'bill_number' => 'BILL-8888-01',
            'customer_id' => $this->customer->id,
            'package_id' => $this->package->id,
            'billing_month' => date('Y-m'),
            'billing_date' => date('Y-m-01'),
            'due_date' => date('Y-m-10'),
            'payable_amount' => 1000.00,
            'paid_amount' => 0.00,
            'due_amount' => 1000.00,
            'status' => 'unpaid',
        ]);

        $this->payment = Payment::create([
            'payment_number' => 'PAY-8888-01',
            'customer_id' => $this->customer->id,
            'bill_id' => $this->bill->id,
            'amount' => 1000.00,
            'payment_method' => 'bkash',
            'transaction_id' => 'TXN-BKASH-8888',
            'payment_date' => date('Y-m-d'),
            'billing_month' => date('Y-m'),
            'status' => 'pending',
        ]);

        $category = ComplaintCategory::first() ?? ComplaintCategory::create(['name' => 'Line Down', 'slug' => 'line-down']);
        $this->ticket = Complaint::create([
            'ticket_number' => 'TKT-8888-01',
            'customer_id' => $this->customer->id,
            'category_id' => $category->id,
            'subject' => 'LOS Red Light Alarm',
            'description' => 'Fiber wire disconnected',
            'priority' => 'high',
            'status' => 'pending',
        ]);

        $this->installation = Installation::create([
            'installation_code' => 'INST-8888-01',
            'customer_id' => $this->customer->id,
            'area_id' => $this->area->id,
            'installation_charge' => 500.00,
            'status' => 'pending',
        ]);

        $this->inventoryItem = InventoryItem::create([
            'item_code' => 'INV-ONU-01',
            'name' => 'XPON Dual Band ONU',
            'category' => 'ONU',
            'brand' => 'VSOL',
            'model' => 'V2802DAC',
            'unit' => 'pcs',
            'quantity' => 20,
            'available_quantity' => 20,
            'purchase_price' => 1650.00,
            'status' => 'in_stock',
        ]);

        $this->olt = Olt::create([
            'name' => 'Mirpur Main EPON OLT',
            'ip_address' => '10.10.10.1',
            'model' => 'VSOL V1600D4',
            'pon_ports' => 4,
            'status' => 'offline',
        ]);

        $this->onu = Onu::create([
            'serial_number' => 'VSOL12345678',
            'onu_identifier' => 'VSOL-8888',
            'olt_id' => $this->olt->id,
            'customer_id' => $this->customer->id,
            'mac_address' => '00:11:22:33:44:55',
            'status' => 'offline',
        ]);
    }

    // =========================================================================
    // 1. AUTHENTICATION & LOGIN RENDERED VERIFICATION
    // =========================================================================

    public function test_rendered_login_page_branding_and_validation(): void
    {
        // 1. Check login page HTML
        $response = $this->get('/login');
        $response->assertOk();
        $response->assertSee('Rongdhonu.net');
        $response->assertSee('Tarek Rahaman');
        $response->assertSee('https://www.facebook.com/profile.php?id=100062564562333');
        $response->assertSee('Username');
        $response->assertSee('Password');
        $response->assertSee('Access Management Console');

        // 2. Check invalid login rejection
        $invalidRes = $this->post('/login', [
            'login' => 'wrong_username',
            'password' => 'invalidpass',
        ]);
        $invalidRes->assertSessionHasErrors();
        $this->assertGuest();

        // 3. Check Super Admin login
        $validRes = $this->post('/login', [
            'login' => $this->superAdmin->username ?? 'tarek',
            'password' => 'password123',
        ]);
        $validRes->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($this->superAdmin);
    }

    // =========================================================================
    // 2. ADMIN DASHBOARD & EXPIRY RADAR RENDERED VERIFICATION
    // =========================================================================

    public function test_rendered_admin_dashboard_and_expiry_radar(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.dashboard'));
        $response->assertOk();

        // Check Top Cards
        $response->assertSee('Total Subscribers');
        $response->assertSee('Active Subscribers');
        $response->assertSee('Suspended Lines');
        $response->assertSee('Expired Lines');
        $response->assertSee("Today's Collections");
        $response->assertSee('Outstanding Dues');

        // Check Expiry Radar Bar
        $response->assertSee('Subscription Expiry Telemetry Radar');
        $response->assertSee('Expired Today');
        $response->assertSee('1 Day Ago');
        $response->assertSee('2 Days Ago');
        $response->assertSee('3 Days Ago');
        $response->assertSee('7 Days Ago');
        $response->assertSee('Month Expired');
        $response->assertSee('Total Expired');
        $response->assertSee('Expiring Today');
        $response->assertSee('Tomorrow');
        $response->assertSee('In 2 Days');
        $response->assertSee('In 3 Days');
        $response->assertSee('In 7 Days');

        // Check Network Widget
        $response->assertSee('MikroTik & Fiber Infrastructure');
        $response->assertSee('Not Connected');
    }

    // =========================================================================
    // 3. EXPIRY CLICK-THROUGH AND FILTERS RENDERED VERIFICATION
    // =========================================================================

    public function test_rendered_expiry_clickthrough_filter_pages(): void
    {
        $expiryFilters = [
            'expired_today',
            'expired_1_day',
            'expired_2_days',
            'expired_3_days',
            'expired_7_days',
            'expired_this_month',
            'total_expired',
            'expiring_today',
            'expiring_tomorrow',
            'expiring_2_days',
            'expiring_3_days',
            'expiring_7_days',
        ];

        foreach ($expiryFilters as $filter) {
            $res = $this->actingAs($this->superAdmin)->get(route('admin.customers.index', ['expiry' => $filter]));
            $res->assertOk();
            $res->assertSee('Customer Directory');
        }

        // Connection status filters
        $this->actingAs($this->superAdmin)->get(route('admin.customers.index', ['connection' => 'online']))->assertOk();
        $this->actingAs($this->superAdmin)->get(route('admin.customers.index', ['connection' => 'offline']))->assertOk();
        $this->actingAs($this->superAdmin)->get(route('admin.customers.index', ['created' => 'today']))->assertOk();
    }

    // =========================================================================
    // 4. CUSTOMER MANAGEMENT RENDERED VERIFICATION
    // =========================================================================

    public function test_rendered_customer_screens(): void
    {
        // 1. Customer Index
        $indexRes = $this->actingAs($this->superAdmin)->get(route('admin.customers.index'));
        $indexRes->assertOk();
        $indexRes->assertSee($this->customer->full_name);
        $indexRes->assertSee($this->customer->customer_code);

        // 2. Customer Create Form
        $createRes = $this->actingAs($this->superAdmin)->get(route('admin.customers.create'));
        $createRes->assertOk();
        $createRes->assertSee('Register New Customer');
        $createRes->assertSee('PPPoE Username');

        // 3. Customer Detail Page
        $showRes = $this->actingAs($this->superAdmin)->get(route('admin.customers.show', $this->customer));
        $showRes->assertOk();
        $showRes->assertSee($this->customer->full_name);
        $showRes->assertSee('PPPoE Credentials');
        $showRes->assertSee('Billing History');

        // 4. Customer Edit Form
        $editRes = $this->actingAs($this->superAdmin)->get(route('admin.customers.edit', $this->customer));
        $editRes->assertOk();
        $editRes->assertSee('Edit Subscriber Profile');
    }

    // =========================================================================
    // 5. PACKAGES & AREAS RENDERED VERIFICATION
    // =========================================================================

    public function test_rendered_package_and_area_screens(): void
    {
        // Packages
        $pkgIndex = $this->actingAs($this->superAdmin)->get(route('admin.packages.index'));
        $pkgIndex->assertOk();
        $pkgIndex->assertSee($this->package->name);
        $pkgIndex->assertSee('Mbps');

        $pkgCreate = $this->actingAs($this->superAdmin)->get(route('admin.packages.create'));
        $pkgCreate->assertOk();

        // Areas
        $areaIndex = $this->actingAs($this->superAdmin)->get(route('admin.areas.index'));
        $areaIndex->assertOk();
        $areaIndex->assertSee($this->area->name);

        // Package Change Requests
        $pkgReq = $this->actingAs($this->superAdmin)->get(route('admin.package-requests.index'));
        $pkgReq->assertOk();
        $pkgReq->assertSee('Package Change Requests');
    }

    // =========================================================================
    // 6. BILLING & MANUAL PAYMENTS RENDERED VERIFICATION
    // =========================================================================

    public function test_rendered_billing_and_payment_screens(): void
    {
        // Bills Index
        $billIndex = $this->actingAs($this->superAdmin)->get(route('admin.bills.index'));
        $billIndex->assertOk();
        $billIndex->assertSee($this->bill->bill_number);

        // Bill Detail
        $billShow = $this->actingAs($this->superAdmin)->get(route('admin.bills.show', $this->bill));
        $billShow->assertOk();
        $billShow->assertSee($this->bill->bill_number);
        $billShow->assertSee('৳');

        // Printable Invoice
        $billPrint = $this->actingAs($this->superAdmin)->get(route('admin.bills.print', $this->bill));
        $billPrint->assertOk();
        $billPrint->assertSee('INVOICE');
        $billPrint->assertSee('Rongdhonu.net');

        // Payments
        $payIndex = $this->actingAs($this->superAdmin)->get(route('admin.payments.index'));
        $payIndex->assertOk();
        $payIndex->assertSee($this->payment->payment_number);

        $payShow = $this->actingAs($this->superAdmin)->get(route('admin.payments.show', $this->payment));
        $payShow->assertOk();

        // Mark payment approved to render receipt
        $this->payment->update(['status' => 'approved', 'verified_at' => now(), 'verified_by' => $this->superAdmin->id]);

        $payReceipt = $this->actingAs($this->superAdmin)->get(route('admin.payments.receipt', $this->payment));
        $payReceipt->assertOk();
        $payReceipt->assertSee('MONEY RECEIPT');
    }

    // =========================================================================
    // 7. NETWORK, MIKROTIK, OLT & ONU RENDERED VERIFICATION
    // =========================================================================

    public function test_rendered_network_and_olt_screens(): void
    {
        // Router Index
        $routerRes = $this->actingAs($this->superAdmin)->get(route('admin.routers.index'));
        $routerRes->assertOk();
        $routerRes->assertSee($this->router->name);

        // PPPoE Index
        $pppoeRes = $this->actingAs($this->superAdmin)->get(route('admin.network.pppoe.index'));
        $pppoeRes->assertOk();
        $pppoeRes->assertSee('PPPoE Subscribers');

        // Hotspot Index
        $hotspotRes = $this->actingAs($this->superAdmin)->get(route('admin.network.hotspot.index'));
        $hotspotRes->assertOk();
        $hotspotRes->assertSee('Hotspot Users');

        // Monitoring
        $monRes = $this->actingAs($this->superAdmin)->get(route('admin.network.monitoring.index'));
        $monRes->assertOk();
        $monRes->assertSee('Live Network Monitoring');

        // OLT & ONU
        $oltRes = $this->actingAs($this->superAdmin)->get(route('admin.olt.index'));
        $oltRes->assertOk();
        $oltRes->assertSee($this->olt->name);

        $onuRes = $this->actingAs($this->superAdmin)->get(route('admin.onus.index'));
        $onuRes->assertOk();
        $onuRes->assertSee($this->onu->onu_identifier);
    }

    // =========================================================================
    // 8. SUPPORT, INSTALLATIONS & INVENTORY RENDERED VERIFICATION
    // =========================================================================

    public function test_rendered_support_installations_inventory_screens(): void
    {
        // Trouble Tickets
        $ticketIndex = $this->actingAs($this->superAdmin)->get(route('admin.tickets.index'));
        $ticketIndex->assertOk();
        $ticketIndex->assertSee($this->ticket->ticket_number);

        $ticketShow = $this->actingAs($this->superAdmin)->get(route('admin.tickets.show', $this->ticket));
        $ticketShow->assertOk();

        $ticketEdit = $this->actingAs($this->superAdmin)->get(route('admin.tickets.edit', $this->ticket));
        $ticketEdit->assertOk();

        // Installations
        $instIndex = $this->actingAs($this->superAdmin)->get(route('admin.installations.index'));
        $instIndex->assertOk();
        $instIndex->assertSee($this->installation->installation_code);

        // Inventory
        $invIndex = $this->actingAs($this->superAdmin)->get(route('admin.inventory.index'));
        $invIndex->assertOk();
        $invIndex->assertSee($this->inventoryItem->name);

        // Inventory Create screen
        $createRes = $this->actingAs($this->superAdmin)->get(route('admin.inventory.create'));
        $createRes->assertOk();
        $createRes->assertSee('serializedDevicesSection');
        $createRes->assertSee('Physical Device Identifiers');

        // Serialized Inventory Show screen with legacy reconciliation
        $serializedItem = InventoryItem::create([
            'item_code' => 'ITEM-0999',
            'name' => 'ONU Tracked Device Render Test',
            'category' => 'ONU',
            'unit' => 'pcs',
            'is_serialized' => true,
            'quantity' => 2,
            'available_quantity' => 2,
            'status' => 'in_stock',
        ]);

        $showRes = $this->actingAs($this->superAdmin)->get(route('admin.inventory.show', $serializedItem));
        $showRes->assertOk();
        $showRes->assertSee('Serial / MAC Tracked');
        $showRes->assertSee('Legacy Tracked Units Require Identification');
        $showRes->assertSee('reconcileModal');
        $showRes->assertSee('stockInModal');
        $showRes->assertSee('stockOutModal');
        $showRes->assertSee('assignModal');
        $showRes->assertSee('Tracked Physical Devices');
    }

    // =========================================================================
    // 9. FINANCE, REPORTS, AUDIT & BACKUP RENDERED VERIFICATION
    // =========================================================================

    public function test_rendered_finance_reports_audit_backup_screens(): void
    {
        // Finance
        $finSummary = $this->actingAs($this->superAdmin)->get(route('admin.finance.summary'));
        $finSummary->assertOk();
        $finSummary->assertSee('Financial Summary');

        // Reports (11 tabs)
        $tabs = ['customers', 'billing', 'payments', 'finance', 'network', 'packages', 'areas', 'complaints', 'installations', 'inventory', 'olt'];
        foreach ($tabs as $tab) {
            $repRes = $this->actingAs($this->superAdmin)->get(route('admin.reports.index', ['type' => $tab]));
            $repRes->assertOk();
        }

        // CSV Export
        $exportRes = $this->actingAs($this->superAdmin)->get(route('admin.reports.export', ['type' => 'customers']));
        $exportRes->assertOk();
        $this->assertEquals('text/csv; charset=UTF-8', $exportRes->headers->get('Content-Type'));

        // Audit Logs
        $auditRes = $this->actingAs($this->superAdmin)->get(route('admin.audit-logs.index'));
        $auditRes->assertOk();
        $auditRes->assertSee('Audit Events');

        // Backups
        $backupRes = $this->actingAs($this->superAdmin)->get(route('admin.settings.backup'));
        $backupRes->assertOk();
        $backupRes->assertSee('Database Backup');

        // Settings
        $settingsRes = $this->actingAs($this->superAdmin)->get(route('admin.settings.index'));
        $settingsRes->assertOk();
        $settingsRes->assertSee('System Settings');

        // SMS Settings & Logs
        $smsRes = $this->actingAs($this->superAdmin)->get(route('admin.sms.settings'));
        $smsRes->assertOk();
        $smsLogs = $this->actingAs($this->superAdmin)->get(route('admin.sms.logs'));
        $smsLogs->assertOk();
    }

    // =========================================================================
    // 10. CUSTOMER SELF-SERVICE PORTAL RENDERED VERIFICATION
    // =========================================================================

    public function test_rendered_customer_portal_pages(): void
    {
        $this->actingAs($this->customerUser);

        // Dashboard
        $dash = $this->get(route('customer.dashboard'));
        $dash->assertOk();
        $dash->assertSee($this->customer->full_name);
        $dash->assertSee('Internet Connectivity');

        // Status
        $this->get(route('customer.internet.status'))->assertOk();

        // Packages
        $this->get(route('customer.packages.index'))->assertOk();

        // Bills
        $bills = $this->get(route('customer.bills.index'));
        $bills->assertOk();
        $this->get(route('customer.bills.show', $this->bill))->assertOk();
        $this->get(route('customer.bills.print', $this->bill))->assertOk();

        // Payments
        $this->get(route('customer.payments.index'))->assertOk();
        $this->get(route('customer.payments.create'))->assertOk();

        // Usage
        $this->get(route('customer.usage.index'))->assertOk();

        // Tickets
        $this->get(route('customer.tickets.index'))->assertOk();
        $this->get(route('customer.tickets.create'))->assertOk();
        $this->get(route('customer.tickets.show', $this->ticket))->assertOk();

        // Notifications
        $this->get(route('customer.notifications.index'))->assertOk();

        // Profile
        $this->get(route('customer.profile.index'))->assertOk();

        // Customer Firewall check: customer cannot access admin dashboard
        $adminAttempt = $this->get(route('admin.dashboard'));
        $adminAttempt->assertForbidden();
    }

    // =========================================================================
    // 11. RESPONSIVE META TAGS & CSS STRUCTURE VERIFICATION
    // =========================================================================

    public function test_responsive_meta_tags_and_css_structure(): void
    {
        $response = $this->get('/login');
        $response->assertOk();
        $response->assertSee('<meta name="viewport" content="width=device-width, initial-scale=1.0">', false);
        $response->assertSee('rongdhonu.css');

        $adminRes = $this->actingAs($this->superAdmin)->get(route('admin.dashboard'));
        $adminRes->assertOk();
        $adminRes->assertSee('<meta name="viewport" content="width=device-width, initial-scale=1.0">', false);
        $adminRes->assertSee('app-container');
        $adminRes->assertSee('sidebarToggle');
        $adminRes->assertSee('stat-grid');
    }
}
