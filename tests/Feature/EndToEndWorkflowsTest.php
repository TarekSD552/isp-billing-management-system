<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\AuditLog;
use App\Models\Bill;
use App\Models\Complaint;
use App\Models\ComplaintCategory;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\FinancialCategory;
use App\Models\Income;
use App\Models\Installation;
use App\Models\Inventory;
use App\Models\Olt;
use App\Models\Onu;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Router;
use App\Models\SystemNotification;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class EndToEndWorkflowsTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;

    protected User $customerUser;

    protected Customer $customer;

    protected Area $area;

    protected Package $package;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->adminUser = User::where('email', 'admin@rongdhonu.net')->first();
        $this->area = Area::first();
        $this->package = Package::first();

        // Ensure customer user and customer profile exist
        $this->customerUser = User::factory()->create([
            'name' => 'Tanvir Ahmed Customer',
            'email' => 'tanvir.test@rongdhonu.test',
            'password' => Hash::make('password123'),
            'user_type' => 'customer',
            'status' => 'active',
        ]);

        $this->customer = Customer::create([
            'user_id' => $this->customerUser->id,
            'customer_code' => 'CUST-E2E-001',
            'full_name' => 'Tanvir Ahmed Customer',
            'phone' => '01711998877',
            'email' => 'tanvir.test@rongdhonu.test',
            'address' => 'House 45, Road 2, Block A',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'pppoe_username' => 'tanvir_e2e',
            'pppoe_password' => 'secret123',
            'status' => 'active',
            'connection_date' => Carbon::now()->subMonths(2),
            'billing_day' => 1,
            'monthly_bill' => $this->package->price,
        ]);
    }

    // ==========================================
    // WORKFLOW 1: ADMIN LOGIN / LOGOUT
    // ==========================================
    public function test_01_admin_login_and_logout(): void
    {
        // 1. Invalid login attempt
        $badResponse = $this->post('/login', [
            'login' => 'admin@rongdhonu.net',
            'password' => 'wrong_password',
        ]);
        $badResponse->assertSessionHasErrors();
        $this->assertGuest();

        // 2. Valid login
        $goodResponse = $this->post('/login', [
            'login' => 'admin@rongdhonu.net',
            'password' => 'password123',
        ]);
        $goodResponse->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($this->adminUser);

        // 3. Logout
        $logoutResponse = $this->post('/logout');
        $logoutResponse->assertRedirect(route('login'));
        $this->assertGuest();
    }

    // ==========================================
    // WORKFLOW 2: DASHBOARD
    // ==========================================
    public function test_02_dashboard(): void
    {
        $response = $this->actingAs($this->adminUser)->get('/admin/dashboard');
        $response->assertStatus(200);
        $response->assertSee('Rongdhonu.net');
        $response->assertSee('Tarek Rahaman');
        $response->assertSee('https://www.facebook.com/profile.php?id=100062564562333');
        $response->assertSee('Not Configured'); // Zero fake data rule for unconfigured router
    }

    // ==========================================
    // WORKFLOW 3: CUSTOMER REGISTRATION
    // ==========================================
    public function test_03_customer_registration(): void
    {
        // Validation failure
        $invalid = $this->actingAs($this->adminUser)->post('/admin/customers', []);
        $invalid->assertSessionHasErrors(['customer_code', 'full_name', 'phone', 'area_id', 'package_id']);

        // Valid creation
        $validData = [
            'customer_code' => 'CUST-NEW-99',
            'full_name' => 'Farhan Kabir',
            'phone' => '01811223344',
            'email' => 'farhan@rongdhonu.test',
            'installation_address' => 'Plot 8, Main Road',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'farhan_pppoe',
            'pppoe_password' => 'pass1234',
            'status' => 'active',
            'billing_cycle_day' => 1,
            'connection_date' => now()->toDateString(),
            'monthly_bill' => 1000,
        ];

        $response = $this->actingAs($this->adminUser)->post('/admin/customers', $validData);
        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('customers', ['customer_code' => 'CUST-NEW-99', 'phone' => '01811223344']);
    }

    // ==========================================
    // WORKFLOW 4: CUSTOMER LIST
    // ==========================================
    public function test_04_customer_list(): void
    {
        $response = $this->actingAs($this->adminUser)->get('/admin/customers');
        $response->assertStatus(200);
        $response->assertSee($this->customer->name);
        $response->assertSee($this->customer->customer_code);
    }

    // ==========================================
    // WORKFLOW 5: CUSTOMER SEARCH / FILTER
    // ==========================================
    public function test_05_customer_search_filter(): void
    {
        $response = $this->actingAs($this->adminUser)->get('/admin/customers?search='.$this->customer->customer_code);
        $response->assertStatus(200);
        $response->assertSee($this->customer->name);
    }

    // ==========================================
    // WORKFLOW 6: CUSTOMER VIEW / EDIT / DELETE (STATUS)
    // ==========================================
    public function test_06_customer_view_edit_status(): void
    {
        // View
        $viewRes = $this->actingAs($this->adminUser)->get('/admin/customers/'.$this->customer->id);
        $viewRes->assertStatus(200);
        $viewRes->assertSee($this->customer->name);

        // Edit
        $editRes = $this->actingAs($this->adminUser)->put('/admin/customers/'.$this->customer->id, [
            'customer_code' => $this->customer->customer_code,
            'full_name' => 'Tanvir Ahmed Updated',
            'phone' => '01711998877',
            'email' => $this->customer->email,
            'installation_address' => 'Updated Address 123',
            'area_id' => $this->area->id,
            'package_id' => $this->package->id,
            'connection_type' => 'pppoe',
            'pppoe_username' => 'tanvir_e2e',
            'billing_cycle_day' => 5,
            'balance' => 0.00,
            'status' => 'active',
            'monthly_bill' => 1200,
        ]);
        $editRes->assertSessionHasNoErrors();
        $this->assertDatabaseHas('customers', ['id' => $this->customer->id, 'full_name' => 'Tanvir Ahmed Updated']);

        // Status Toggle
        $statusRes = $this->actingAs($this->adminUser)->post('/admin/customers/'.$this->customer->id.'/status', [
            'status' => 'suspended',
            'reason' => 'Non-payment suspension',
        ]);
        $statusRes->assertSessionHasNoErrors();
        $this->assertDatabaseHas('customers', ['id' => $this->customer->id, 'status' => 'suspended']);
    }

    // ==========================================
    // WORKFLOW 7: PACKAGE CREATE / EDIT / DELETE
    // ==========================================
    public function test_07_package_create_edit_delete(): void
    {
        // Create
        $createRes = $this->actingAs($this->adminUser)->post('/admin/packages', [
            'name' => 'E2E Fiber Blast 100M',
            'speed_mbps' => 100,
            'price' => 2500,
            'billing_type' => 'monthly',
            'validity_days' => 30,
            'is_active' => true,
        ]);
        $createRes->assertSessionHasNoErrors();
        $pkg = Package::where('name', 'E2E Fiber Blast 100M')->first();
        $this->assertNotNull($pkg);

        // Edit
        $editRes = $this->actingAs($this->adminUser)->put('/admin/packages/'.$pkg->id, [
            'name' => 'E2E Fiber Blast 120M',
            'speed_mbps' => 120,
            'price' => 2800,
            'billing_type' => 'monthly',
            'validity_days' => 30,
            'is_active' => true,
        ]);
        $editRes->assertSessionHasNoErrors();
        $this->assertDatabaseHas('packages', ['id' => $pkg->id, 'name' => 'E2E Fiber Blast 120M', 'price' => 2800]);

        // Delete
        $delRes = $this->actingAs($this->adminUser)->delete('/admin/packages/'.$pkg->id);
        $delRes->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('packages', ['id' => $pkg->id]);
    }

    // ==========================================
    // WORKFLOW 8: COVERAGE AREA CREATE / EDIT / DELETE
    // ==========================================
    public function test_08_coverage_area_create_edit_delete(): void
    {
        // Create
        $createRes = $this->actingAs($this->adminUser)->post('/admin/areas', [
            'name' => 'Sector 15 Uttara',
            'code' => 'SEC-15',
            'status' => 'active',
            'description' => 'New fiber expansion zone',
        ]);
        $createRes->assertSessionHasNoErrors();
        $area = Area::where('code', 'SEC-15')->first();
        $this->assertNotNull($area);

        // Edit
        $editRes = $this->actingAs($this->adminUser)->put('/admin/areas/'.$area->id, [
            'name' => 'Sector 15 Uttara North',
            'code' => 'SEC-15N',
            'status' => 'active',
            'description' => 'Updated expansion zone',
        ]);
        $editRes->assertSessionHasNoErrors();
        $this->assertDatabaseHas('areas', ['id' => $area->id, 'code' => 'SEC-15N']);

        // Delete
        $delRes = $this->actingAs($this->adminUser)->delete('/admin/areas/'.$area->id);
        $delRes->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('areas', ['id' => $area->id]);
    }

    // ==========================================
    // WORKFLOW 9: PAYMENT SUBMISSION
    // ==========================================
    public function test_09_payment_submission(): void
    {
        $response = $this->actingAs($this->adminUser)->post('/admin/payments', [
            'customer_id' => $this->customer->id,
            'amount' => 1000,
            'payment_method' => 'bkash',
            'transaction_id' => 'TRX-E2E-12345',
            'payment_date' => now()->toDateString(),
            'notes' => 'Test payment submission',
        ]);
        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('payments', [
            'customer_id' => $this->customer->id,
            'transaction_id' => 'TRX-E2E-12345',
            'amount' => 1000,
        ]);
    }

    // ==========================================
    // WORKFLOW 10: PAYMENT VERIFICATION (APPROVE / REJECT)
    // ==========================================
    public function test_10_payment_verification(): void
    {
        // Create a bill first
        $bill = Bill::create([
            'customer_id' => $this->customer->id,
            'bill_number' => 'INV-E2E-99',
            'billing_month' => now()->format('Y-m'),
            'billing_date' => now()->toDateString(),
            'amount' => 1000,
            'due_amount' => 1000,
            'paid_amount' => 0,
            'status' => 'unpaid',
            'due_date' => now()->addDays(7),
        ]);

        $payment = Payment::create([
            'customer_id' => $this->customer->id,
            'bill_id' => $bill->id,
            'amount' => 1000,
            'payment_method' => 'nagad',
            'transaction_id' => 'TRX-NAGAD-001',
            'status' => 'pending',
            'payment_date' => now(),
        ]);

        // Approve
        $approveRes = $this->actingAs($this->adminUser)->post('/admin/payments/'.$payment->id.'/approve');
        $approveRes->assertSessionHasNoErrors();
        $this->assertDatabaseHas('payments', ['id' => $payment->id, 'status' => 'approved']);
        $this->assertDatabaseHas('bills', ['id' => $bill->id, 'status' => 'paid']);

        // Create second payment to test reject
        $payment2 = Payment::create([
            'customer_id' => $this->customer->id,
            'amount' => 500,
            'payment_method' => 'rocket',
            'transaction_id' => 'TRX-ROCKET-002',
            'status' => 'pending',
            'payment_date' => now(),
        ]);

        $rejectRes = $this->actingAs($this->adminUser)->post('/admin/payments/'.$payment2->id.'/reject', [
            'rejection_reason' => 'Invalid transaction number on Rocket statement',
        ]);
        $rejectRes->assertSessionHasNoErrors();
        $this->assertDatabaseHas('payments', ['id' => $payment2->id, 'status' => 'rejected']);
    }

    // ==========================================
    // WORKFLOW 11: BILLING / INVOICE
    // ==========================================
    public function test_11_billing_generation_and_invoice(): void
    {
        // Generate monthly bills
        $genRes = $this->actingAs($this->adminUser)->post('/admin/bills/generate', [
            'billing_month' => now()->format('Y-m'),
        ]);
        $genRes->assertSessionHasNoErrors();

        $bill = Bill::where('customer_id', $this->customer->id)->first();
        $this->assertNotNull($bill);

        // View bill invoice
        $invRes = $this->actingAs($this->adminUser)->get('/admin/bills/'.$bill->id);
        $invRes->assertStatus(200);
        $invRes->assertSee($bill->bill_number);

        // Print invoice
        $printRes = $this->actingAs($this->adminUser)->get('/admin/bills/'.$bill->id.'/print');
        $printRes->assertStatus(200);
        $printRes->assertSee('INVOICE');
    }

    // ==========================================
    // WORKFLOW 12: INCOME LEDGER
    // ==========================================
    public function test_12_income_ledger(): void
    {
        // Index
        $indexRes = $this->actingAs($this->adminUser)->get('/admin/income');
        $indexRes->assertStatus(200);

        $cat = FinancialCategory::income()->first();

        // Store
        $storeRes = $this->actingAs($this->adminUser)->post('/admin/income', [
            'category_id' => $cat->id,
            'amount' => 3500,
            'transaction_date' => now()->toDateString(),
            'payment_method' => 'cash',
            'description' => 'Sold dual-band router',
        ]);
        $storeRes->assertSessionHasNoErrors();
        $this->assertDatabaseHas('financial_transactions', ['type' => 'income', 'amount' => 3500]);
    }

    // ==========================================
    // WORKFLOW 13: EXPENSE LEDGER
    // ==========================================
    public function test_13_expense_ledger(): void
    {
        // Index
        $indexRes = $this->actingAs($this->adminUser)->get('/admin/expense');
        $indexRes->assertStatus(200);

        $cat = FinancialCategory::expense()->first();

        // Store
        $storeRes = $this->actingAs($this->adminUser)->post('/admin/expense', [
            'category_id' => $cat->id,
            'amount' => 15000,
            'transaction_date' => now()->toDateString(),
            'payment_method' => 'bank',
            'description' => 'Upstream provider payment',
        ]);
        $storeRes->assertSessionHasNoErrors();
        $this->assertDatabaseHas('financial_transactions', ['type' => 'expense', 'amount' => 15000]);
    }

    // ==========================================
    // WORKFLOW 14: FINANCIAL SUMMARY
    // ==========================================
    public function test_14_financial_summary(): void
    {
        $response = $this->actingAs($this->adminUser)->get('/admin/finance/summary');
        $response->assertStatus(200);
        $response->assertSee('Financial Summary');
    }

    // ==========================================
    // WORKFLOW 15: MIKROTIK ROUTER CONFIGURATION
    // ==========================================
    public function test_15_mikrotik_router_configuration(): void
    {
        // List
        $listRes = $this->actingAs($this->adminUser)->get('/admin/routers');
        $listRes->assertStatus(200);

        // Create router record
        $createRes = $this->actingAs($this->adminUser)->post('/admin/routers', [
            'name' => 'Core Gateway CCR1036',
            'ip_address' => '10.0.0.1',
            'api_port' => 8728,
            'username' => 'admin_api',
            'password' => 'mikrotik_pass',
            'is_active' => true,
        ]);
        $createRes->assertSessionHasNoErrors();
        $this->assertDatabaseHas('routers', ['name' => 'Core Gateway CCR1036', 'ip_address' => '10.0.0.1']);

        $router = Router::where('name', 'Core Gateway CCR1036')->first();

        // Safe test connection without crash
        $testConnRes = $this->actingAs($this->adminUser)->post('/admin/routers/'.$router->id.'/test');
        $testConnRes->assertStatus(302); // Redirect back with message
    }

    // ==========================================
    // WORKFLOW 16: PPPOE USERS
    // ==========================================
    public function test_16_pppoe_users(): void
    {
        $response = $this->actingAs($this->adminUser)->get('/admin/network/pppoe');
        $response->assertStatus(200);
    }

    // ==========================================
    // WORKFLOW 17: HOTSPOT
    // ==========================================
    public function test_17_hotspot(): void
    {
        $response = $this->actingAs($this->adminUser)->get('/admin/network/hotspot');
        $response->assertStatus(200);
    }

    // ==========================================
    // WORKFLOW 18: LIVE MONITORING
    // ==========================================
    public function test_18_live_monitoring(): void
    {
        // View page
        $response = $this->actingAs($this->adminUser)->get('/admin/network/monitoring');
        $response->assertStatus(200);

        // Historical traffic graph endpoint
        $graphRes = $this->actingAs($this->adminUser)->get('/admin/network/monitoring/graph');
        $graphRes->assertStatus(200);
        $graphRes->assertJsonStructure(['has_data', 'labels', 'rx_mbps', 'tx_mbps']);
    }

    // ==========================================
    // WORKFLOW 19: OLT / ONU
    // ==========================================
    public function test_19_olt_and_onu(): void
    {
        // OLT list
        $oltRes = $this->actingAs($this->adminUser)->get('/admin/olt');
        $oltRes->assertStatus(200);

        // Create OLT
        $createOlt = $this->actingAs($this->adminUser)->post('/admin/olt', [
            'name' => 'Main Fiber OLT VSOL',
            'ip_address' => '172.16.0.10',
            'model' => 'V1600D8',
            'vendor' => 'VSOL',
            'protocol' => 'snmp',
            'area_id' => $this->area->id,
            'total_pons' => 8,
        ]);
        $createOlt->assertSessionHasNoErrors();
        $this->assertDatabaseHas('olts', ['name' => 'Main Fiber OLT VSOL']);

        $olt = Olt::where('name', 'Main Fiber OLT VSOL')->first();

        // Create ONU
        $createOnu = $this->actingAs($this->adminUser)->post('/admin/onus', [
            'olt_id' => $olt->id,
            'name' => 'Home ONU Tanvir',
            'serial_number' => 'VSOL12345678',
            'mac_address' => 'AA:BB:CC:DD:EE:FF',
            'pon_port_number' => 1,
            'customer_id' => $this->customer->id,
            'status' => 'online',
        ]);
        $createOnu->assertSessionHasNoErrors();
        $this->assertDatabaseHas('onus', ['serial_number' => 'VSOL12345678']);
    }

    // ==========================================
    // WORKFLOW 20: INSTALLATIONS
    // ==========================================
    public function test_20_installations(): void
    {
        $response = $this->actingAs($this->adminUser)->get('/admin/installations');
        $response->assertStatus(200);

        $tech = User::where('user_type', 'staff')->first() ?? $this->adminUser;

        // Create installation
        $createRes = $this->actingAs($this->adminUser)->post('/admin/installations', [
            'customer_id' => $this->customer->id,
            'technician_id' => $tech->id,
            'package_id' => $this->package->id,
            'area_id' => $this->area->id,
            'scheduled_date' => now()->addDay()->format('Y-m-d H:i'),
            'installation_charge' => 1200.00,
            'notes' => 'Fiber drop cable 100m required',
        ]);
        $createRes->assertSessionHasNoErrors();
        $this->assertDatabaseHas('installations', ['customer_id' => $this->customer->id]);
    }

    // ==========================================
    // WORKFLOW 21: FIELD TECHNICIANS
    // ==========================================
    public function test_21_field_technicians(): void
    {
        $response = $this->actingAs($this->adminUser)->get('/admin/technicians');
        $response->assertStatus(200);

        // Create technician
        $createRes = $this->actingAs($this->adminUser)->post('/admin/technicians', [
            'name' => 'Fahim Technician',
            'email' => 'fahim.tech@rongdhonu.test',
            'phone' => '01911887766',
            'password' => 'techpass123',
            'status' => 'active',
            'area_id' => $this->area->id,
            'address' => 'Mirpur 10',
        ]);
        $createRes->assertSessionHasNoErrors();
        $this->assertDatabaseHas('technician_profiles', ['status' => 'active']);
    }

    // ==========================================
    // WORKFLOW 22: INVENTORY
    // ==========================================
    public function test_22_inventory(): void
    {
        $response = $this->actingAs($this->adminUser)->get('/admin/inventory');
        $response->assertStatus(200);

        // Store item
        $createRes = $this->actingAs($this->adminUser)->post('/admin/inventory', [
            'name' => 'Cat6 UTP Cable Drum 305M',
            'category' => 'LAN Cable',
            'unit' => 'meter',
            'purchase_price' => 25.00,
            'quantity' => 305,
        ]);
        $createRes->assertSessionHasNoErrors();
        $this->assertDatabaseHas('inventory_items', ['name' => 'Cat6 UTP Cable Drum 305M']);
    }

    // ==========================================
    // WORKFLOW 23: COMPLAINTS & SLA
    // ==========================================
    public function test_23_complaints_and_sla(): void
    {
        $response = $this->actingAs($this->adminUser)->get('/admin/tickets');
        $response->assertStatus(200);

        $category = ComplaintCategory::first();

        // Create complaint ticket
        $createRes = $this->actingAs($this->adminUser)->post('/admin/tickets', [
            'customer_id' => $this->customer->id,
            'category_id' => $category->id,
            'subject' => 'Slow Optical Speed at Evening',
            'priority' => 'medium',
            'description' => 'Bandwidth drops below 10Mbps during 8PM-11PM',
        ]);
        $createRes->assertSessionHasNoErrors();
        $this->assertDatabaseHas('complaints', ['customer_id' => $this->customer->id, 'subject' => 'Slow Optical Speed at Evening']);

        $ticket = Complaint::where('customer_id', $this->customer->id)->latest('id')->first();

        // Admin Reply
        $replyRes = $this->actingAs($this->adminUser)->post('/admin/tickets/'.$ticket->id.'/reply', [
            'message' => 'We are adjusting your PPPoE profile queue. Please verify now.',
        ]);
        $replyRes->assertSessionHasNoErrors();
        $this->assertDatabaseHas('complaint_replies', ['complaint_id' => $ticket->id]);
    }

    // ==========================================
    // WORKFLOW 24: STAFF & RBAC
    // ==========================================
    public function test_24_staff_and_rbac(): void
    {
        $response = $this->actingAs($this->adminUser)->get('/admin/staff');
        $response->assertStatus(200);

        // Create Staff User
        $createRes = $this->actingAs($this->adminUser)->post('/admin/staff', [
            'name' => 'Accounts Officer Kabir',
            'email' => 'kabir.staff@rongdhonu.test',
            'phone' => '01711223399',
            'password' => 'staff_pass_123',
            'user_type' => 'staff',
            'status' => 'active',
        ]);
        $createRes->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['email' => 'kabir.staff@rongdhonu.test', 'status' => 'active']);

        // Roles list
        $roleRes = $this->actingAs($this->adminUser)->get('/admin/roles');
        $roleRes->assertStatus(200);
    }

    // ==========================================
    // WORKFLOW 25: GLOBAL BRANDING & SETTINGS
    // ==========================================
    public function test_25_global_branding_and_settings(): void
    {
        $getRes = $this->actingAs($this->adminUser)->get('/admin/settings');
        $getRes->assertStatus(200);
        $getRes->assertSee('Rongdhonu.net');
        $getRes->assertSee('© Tarek Rahaman');

        // Update settings
        $updateRes = $this->actingAs($this->adminUser)->post('/admin/settings', [
            'system_name' => 'Rongdhonu.net',
            'isp_name' => 'Rongdhonu.net',
            'developer_credit' => '© Tarek Rahaman',
            'phone' => '+880 1700-000000',
            'email' => 'support@rongdhonu.net',
            'currency_symbol' => '৳',
            'footer_text' => '© 2026 Rongdhonu.net. All rights reserved.',
            'billing_grace_days' => 5,
        ]);
        $updateRes->assertSessionHasNoErrors();
    }

    // ==========================================
    // WORKFLOW 26: SMS GATEWAY
    // ==========================================
    public function test_26_sms_gateway(): void
    {
        $getRes = $this->actingAs($this->adminUser)->get('/admin/settings/sms');
        $getRes->assertStatus(200);

        // Unconfigured test send does not crash or fake success
        $sendRes = $this->actingAs($this->adminUser)->post('/admin/settings/sms/test', [
            'test_phone' => '01711000000',
        ]);
        $sendRes->assertStatus(302);
    }

    // ==========================================
    // WORKFLOW 27: STAFF NOTIFICATIONS
    // ==========================================
    public function test_27_staff_notifications(): void
    {
        // Create notification
        $notif = SystemNotification::create([
            'user_id' => $this->adminUser->id,
            'type' => 'payment_received',
            'title' => 'New Payment Received',
            'message' => 'Subscriber paid 1,000 via bKash',
            'is_read' => false,
        ]);

        $response = $this->actingAs($this->adminUser)->get('/admin/notifications');
        $response->assertStatus(200);
        $response->assertSee('New Payment Received');

        // Mark as read
        $readRes = $this->actingAs($this->adminUser)->post('/admin/notifications/'.$notif->id.'/read');
        $readRes->assertSessionHasNoErrors();
        $this->assertDatabaseHas('system_notifications', ['id' => $notif->id, 'is_read' => true]);
    }

    // ==========================================
    // WORKFLOW 28: REPORTS & ANALYTICS
    // ==========================================
    public function test_28_reports_and_analytics(): void
    {
        // Index
        $res = $this->actingAs($this->adminUser)->get('/admin/reports');
        $res->assertStatus(200);

        // CSV Export
        $exportRes = $this->actingAs($this->adminUser)->get('/admin/reports/export?type=customers');
        $exportRes->assertStatus(200);
        $exportRes->assertHeader('content-type', 'text/csv; charset=UTF-8');

        // Print layout
        $printRes = $this->actingAs($this->adminUser)->get('/admin/reports/print?type=customers');
        $printRes->assertStatus(200);
    }

    // ==========================================
    // WORKFLOW 29: AUDIT TRAIL
    // ==========================================
    public function test_29_audit_trail(): void
    {
        $log = AuditLog::record('test_action', 'Operational test audit event');

        // Canonical audit-logs.index
        $indexRes = $this->actingAs($this->adminUser)->get('/admin/audit-logs');
        $indexRes->assertStatus(200);

        // Show view
        $showRes = $this->actingAs($this->adminUser)->get('/admin/audit-logs/'.$log->id);
        $showRes->assertStatus(200);

        // Alias check
        $aliasRes = $this->actingAs($this->adminUser)->get('/admin/audit');
        $aliasRes->assertStatus(200);
    }

    // ==========================================
    // WORKFLOW 30: DATABASE BACKUP
    // ==========================================
    public function test_30_database_backup(): void
    {
        $response = $this->actingAs($this->adminUser)->get('/admin/settings/backup');
        $response->assertStatus(200);

        // Run backup
        $runRes = $this->actingAs($this->adminUser)->post('/admin/settings/backup/run');
        $runRes->assertSessionHasNoErrors();
    }

    // ==========================================
    // WORKFLOW 31: CUSTOMER PANEL & RBAC ISOLATION
    // ==========================================
    public function test_31_customer_panel_and_rbac(): void
    {
        // Customer dashboard loads
        $dashRes = $this->actingAs($this->customerUser)->get('/customer/dashboard');
        $dashRes->assertStatus(200);
        $dashRes->assertSee($this->customerUser->name);
        $dashRes->assertSee($this->customer->customer_code);

        // Customer CANNOT access admin dashboard (RBAC 403 / redirect)
        $unauthRes = $this->actingAs($this->customerUser)->get('/admin/dashboard');
        $this->assertTrue(in_array($unauthRes->status(), [403, 302]));
    }

    // ==========================================
    // WORKFLOW 32: CUSTOMER INTERNET STATUS
    // ==========================================
    public function test_32_customer_internet_status(): void
    {
        $response = $this->actingAs($this->customerUser)->get('/customer/internet/status');
        $response->assertStatus(200);
        $response->assertSee('PPPoE');
    }

    // ==========================================
    // WORKFLOW 33: CUSTOMER BILLS
    // ==========================================
    public function test_33_customer_bills(): void
    {
        $bill = Bill::create([
            'customer_id' => $this->customer->id,
            'bill_number' => 'INV-CUST-88',
            'billing_month' => now()->format('Y-m'),
            'amount' => 1200,
            'due_amount' => 1200,
            'paid_amount' => 0,
            'status' => 'unpaid',
            'due_date' => now()->addDays(5),
        ]);

        $listRes = $this->actingAs($this->customerUser)->get('/customer/bills');
        $listRes->assertStatus(200);
        $listRes->assertSee('INV-CUST-88');

        // Customer bill print
        $printRes = $this->actingAs($this->customerUser)->get('/customer/bills/'.$bill->id.'/print');
        $printRes->assertStatus(200);
    }

    // ==========================================
    // WORKFLOW 34: CUSTOMER MANUAL PAYMENT
    // ==========================================
    public function test_34_customer_manual_payment(): void
    {
        // View payment submission form
        $getRes = $this->actingAs($this->customerUser)->get('/customer/payments/create');
        $getRes->assertStatus(200);

        // Submit payment
        $postRes = $this->actingAs($this->customerUser)->post('/customer/payments', [
            'amount' => 1200,
            'payment_method' => 'bkash',
            'transaction_id' => 'TRX-CUST-BKASH-77',
            'sender_number' => '01711998877',
            'payment_date' => now()->toDateString(),
            'notes' => 'Paid via personal bKash',
        ]);
        $postRes->assertSessionHasNoErrors();
        $this->assertDatabaseHas('payments', [
            'customer_id' => $this->customer->id,
            'transaction_id' => 'TRX-CUST-BKASH-77',
            'status' => 'pending',
        ]);
    }

    // ==========================================
    // WORKFLOW 35: CUSTOMER PAYMENT HISTORY
    // ==========================================
    public function test_35_customer_payment_history(): void
    {
        $response = $this->actingAs($this->customerUser)->get('/customer/payments');
        $response->assertStatus(200);
    }

    // ==========================================
    // WORKFLOW 36: CUSTOMER INVOICE / RECEIPT
    // ==========================================
    public function test_36_customer_invoice_receipt(): void
    {
        $payment = Payment::create([
            'customer_id' => $this->customer->id,
            'amount' => 1200,
            'method' => 'bkash',
            'payment_date' => now(),
            'transaction_id' => 'TRX-RECEIPT-55',
            'status' => 'approved',
        ]);

        $receiptRes = $this->actingAs($this->customerUser)->get('/customer/payments/'.$payment->id.'/receipt');
        $receiptRes->assertStatus(200);
        $receiptRes->assertSee('MONEY RECEIPT');
    }

    // ==========================================
    // WORKFLOW 37: CUSTOMER COMPLAINTS
    // ==========================================
    public function test_37_customer_complaints(): void
    {
        // Index
        $indexRes = $this->actingAs($this->customerUser)->get('/customer/tickets');
        $indexRes->assertStatus(200);

        $category = ComplaintCategory::first();

        // Create Ticket
        $createRes = $this->actingAs($this->customerUser)->post('/customer/tickets', [
            'category_id' => $category->id,
            'subject' => 'Fiber Optical Red Light Blinking',
            'priority' => 'high',
            'description' => 'ONU shows LOS red alarm since 2 PM',
        ]);
        $createRes->assertSessionHasNoErrors();
        $this->assertDatabaseHas('complaints', ['customer_id' => $this->customer->id, 'subject' => 'Fiber Optical Red Light Blinking']);

        $ticket = Complaint::where('customer_id', $this->customer->id)->latest('id')->first();

        // Customer Reply
        $replyRes = $this->actingAs($this->customerUser)->post('/customer/tickets/'.$ticket->id.'/reply', [
            'message' => 'Cable physically checked, seems unbroken outside house.',
        ]);
        $replyRes->assertSessionHasNoErrors();
    }

    // ==========================================
    // WORKFLOW 38: CUSTOMER NOTIFICATIONS
    // ==========================================
    public function test_38_customer_notifications(): void
    {
        $notif = SystemNotification::create([
            'user_id' => $this->customerUser->id,
            'type' => 'invoice_generated',
            'title' => 'New Monthly Invoice',
            'message' => 'Your bill for this month is ready.',
            'is_read' => false,
        ]);

        $indexRes = $this->actingAs($this->customerUser)->get('/customer/notifications');
        $indexRes->assertStatus(200);
        $indexRes->assertSee('New Monthly Invoice');

        // Mark read
        $readRes = $this->actingAs($this->customerUser)->post('/customer/notifications/'.$notif->id.'/read');
        $readRes->assertSessionHasNoErrors();
        $this->assertDatabaseHas('system_notifications', ['id' => $notif->id, 'is_read' => true]);
    }

    // ==========================================
    // WORKFLOW 39: CUSTOMER PROFILE
    // ==========================================
    public function test_39_customer_profile(): void
    {
        $getRes = $this->actingAs($this->customerUser)->get('/customer/profile');
        $getRes->assertStatus(200);
        $getRes->assertSee($this->customer->customer_code);

        // Update profile
        $updateRes = $this->actingAs($this->customerUser)->put('/customer/profile', [
            'email' => 'tanvir.updated@rongdhonu.test',
            'alt_phone' => '01911000000',
            'billing_address' => 'House 99, Road 7, Block C',
        ]);
        $updateRes->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['id' => $this->customerUser->id, 'email' => 'tanvir.updated@rongdhonu.test']);
        $this->assertDatabaseHas('customers', ['id' => $this->customer->id, 'installation_address' => 'House 99, Road 7, Block C']);
    }

    // ==========================================
    // WORKFLOW 40: CUSTOMER PASSWORD CHANGE
    // ==========================================
    public function test_40_customer_password_change(): void
    {
        // Bad current password fails
        $badPassRes = $this->actingAs($this->customerUser)->post('/customer/profile/change-password', [
            'current_password' => 'wrong_pass',
            'password' => 'new_password_123',
            'password_confirmation' => 'new_password_123',
        ]);
        $badPassRes->assertSessionHasErrors(['current_password']);

        // Valid password change
        $goodPassRes = $this->actingAs($this->customerUser)->post('/customer/profile/change-password', [
            'current_password' => 'password123',
            'password' => 'new_password_123',
            'password_confirmation' => 'new_password_123',
        ]);
        $goodPassRes->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('new_password_123', $this->customerUser->fresh()->password));
    }
}
