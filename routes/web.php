<?php

use App\Http\Controllers\Admin\AreaController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\BackupController;
use App\Http\Controllers\Admin\Bandwidth\BandwidthBuyController;
use App\Http\Controllers\Admin\Bandwidth\BandwidthSaleController;
use App\Http\Controllers\Admin\BannerController;
use App\Http\Controllers\Admin\BillController;
use App\Http\Controllers\Admin\ComplaintController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\CustomerImportController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ExpenseController;
use App\Http\Controllers\Admin\ExportController;
use App\Http\Controllers\Admin\Finance\AccountStatementController;
use App\Http\Controllers\Admin\Finance\BillCollectionController;
use App\Http\Controllers\Admin\Finance\FundTransferController;
use App\Http\Controllers\Admin\FinanceSummaryController;
use App\Http\Controllers\Admin\IncomeController;
use App\Http\Controllers\Admin\InstallationController;
use App\Http\Controllers\Admin\InventoryController;
use App\Http\Controllers\Admin\ManagerController;
use App\Http\Controllers\Admin\Network\HotspotController;
use App\Http\Controllers\Admin\Network\LiveMonitoringController;
use App\Http\Controllers\Admin\Network\PPPoEController;
use App\Http\Controllers\Admin\Network\RouterController;
use App\Http\Controllers\Admin\Network\RouterProfileMappingController;
use App\Http\Controllers\Admin\Network\SubscriberTrafficController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\OltController;
use App\Http\Controllers\Admin\OnuController;
use App\Http\Controllers\Admin\PackageChangeRequestController;
use App\Http\Controllers\Admin\PackageController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\PopController;
use App\Http\Controllers\Admin\RechargeController;
use App\Http\Controllers\Admin\RentalBillingController;
use App\Http\Controllers\Admin\RentalPartnerController;
use App\Http\Controllers\Admin\Report\EnterpriseReportController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\SmsController;
use App\Http\Controllers\Admin\StaffController;
use App\Http\Controllers\Admin\TechnicianController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Customer\CustomerBillController;
use App\Http\Controllers\Customer\CustomerDashboardController;
use App\Http\Controllers\Customer\CustomerInternetController;
use App\Http\Controllers\Customer\CustomerLiveTrafficController;
use App\Http\Controllers\Customer\CustomerNotificationController;
use App\Http\Controllers\Customer\CustomerPackageController;
use App\Http\Controllers\Customer\CustomerPaymentController;
use App\Http\Controllers\Customer\CustomerProfileController;
use App\Http\Controllers\Customer\CustomerRechargeController;
use App\Http\Controllers\Customer\CustomerTicketController;
use App\Http\Controllers\Customer\CustomerUsageController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\Onboarding\OnboardingController;
use App\Http\Controllers\Platform\PlatformAuditLogController;
use App\Http\Controllers\Platform\PlatformAuthController;
use App\Http\Controllers\Platform\PlatformBackupController;
use App\Http\Controllers\Platform\PlatformBrandingController;
use App\Http\Controllers\Platform\PlatformDashboardController;
use App\Http\Controllers\Platform\PlatformNotificationController;
use App\Http\Controllers\Platform\PlatformPlanController;
use App\Http\Controllers\Platform\PlatformProfileController;
use App\Http\Controllers\Platform\PlatformRevenueController;
use App\Http\Controllers\Platform\PlatformSettingsController;
use App\Http\Controllers\Platform\PlatformSubscriptionController;
use App\Http\Controllers\Platform\PlatformTenantControlController;
use App\Http\Controllers\Platform\PlatformTenantController;
use Illuminate\Support\Facades\Route;

// Global Language Switcher Route
Route::post('/locale', [LocaleController::class, 'switch'])->name('locale.switch');

// Guest & Root Redirection
Route::get('/', function () {
    if (auth('platform')->check()) {
        return redirect()->route('platform.dashboard');
    }

    if (auth()->check()) {
        return auth()->user()->isCustomer()
            ? redirect()->route('customer.dashboard')
            : redirect()->route('admin.dashboard');
    }

    return redirect()->route('login');
});

// Authentication Routes
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:20,1');

// Legacy login entry point compatibility redirects
Route::redirect('/admin/login', '/login', 301);
Route::redirect('/customer/login', '/login', 301);
Route::redirect('/subscriber/login', '/login', 301);
Route::redirect('/staff/login', '/login', 301);

Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Phase 4: ISP Onboarding Workflow
Route::middleware(['auth', 'admin', 'tenant.active'])->prefix('onboarding')->as('onboarding.')->group(function () {
    Route::get('/', [OnboardingController::class, 'index'])->name('index');
    Route::get('/step/1', [OnboardingController::class, 'step1'])->name('step.1');
    Route::post('/step/1', [OnboardingController::class, 'saveStep1'])->name('step.1.save');
    Route::get('/step/2', [OnboardingController::class, 'step2'])->name('step.2');
    Route::post('/step/2', [OnboardingController::class, 'saveStep2'])->name('step.2.save');
    Route::get('/step/3', [OnboardingController::class, 'step3'])->name('step.3');
    Route::post('/step/3', [OnboardingController::class, 'saveStep3'])->name('step.3.save');
    Route::get('/step/4', [OnboardingController::class, 'step4'])->name('step.4');
    Route::post('/complete', [OnboardingController::class, 'complete'])->name('complete');
});

// Admin & Staff Management Panel
Route::middleware(['auth', 'admin', 'tenant.active', 'onboarded'])->prefix('admin')->as('admin.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/switch-to-platform', [DashboardController::class, 'switchToPlatform'])->name('switch-to-platform');

    // Customer Management & Safe MikroTik PPPoE Import
    Route::get('/customers/import-mikrotik', [CustomerImportController::class, 'index'])->name('customers.import-mikrotik.index')->middleware('permission:customers.create');
    Route::get('/customers/import-mikrotik/create', [CustomerImportController::class, 'create'])->name('customers.import-mikrotik.create')->middleware('permission:customers.create');
    Route::post('/customers/import-mikrotik', [CustomerImportController::class, 'store'])->name('customers.import-mikrotik.store')->middleware('permission:customers.create');

    // Customer Management Enhancements (Batch 2)
    Route::get('/customers/search', [CustomerController::class, 'searchPage'])->name('customers.search')->middleware('permission:customers.view');
    Route::get('/customers/billing-cycle-change', [CustomerController::class, 'billingCycleChange'])->name('customers.billing-cycle-change')->middleware('permission:customers.edit');
    Route::post('/customers/billing-cycle-change', [CustomerController::class, 'updateBillingCycleChange'])->name('customers.billing-cycle-change.update')->middleware('permission:customers.edit');
    Route::get('/customers/bulk-date-extend', [CustomerController::class, 'bulkDateExtend'])->name('customers.bulk-date-extend')->middleware('permission:customers.edit');
    Route::post('/customers/bulk-date-extend', [CustomerController::class, 'processBulkDateExtend'])->name('customers.bulk-date-extend.process')->middleware('permission:customers.edit');

    Route::post('/customers/{customer}/status', [CustomerController::class, 'updateStatus'])->name('customers.status')->middleware('permission:customers.edit');
    Route::post('/customers/{customer}/toggle-connection', [CustomerController::class, 'toggleConnection'])->name('customers.toggle-connection')->middleware('permission:customers.edit');
    Route::post('/customers/{customer}/send-sms', [CustomerController::class, 'sendSms'])->name('customers.send-sms')->middleware('permission:customers.edit');
    Route::post('/customers/{customer}/apply-mapped-package', [CustomerController::class, 'applyMappedPackage'])->name('customers.apply-mapped-package')->middleware('permission:customers.edit');
    Route::post('/customers/{customer}/refresh-onu', [CustomerController::class, 'refreshOnu'])->name('customers.refresh-onu')->middleware('permission:customers.view');
    Route::post('/customers/{customer}/sync-usage', [CustomerController::class, 'syncUsage'])->name('customers.sync-usage')->middleware('permission:customers.edit');
    Route::get('/customers/{customer}/export', [CustomerController::class, 'exportProfile'])->name('customers.export')->middleware('permission:customers.view');
    Route::resource('customers', CustomerController::class);

    // Package Management (Phase 2)
    Route::resource('packages', PackageController::class)->middleware('permission:packages.manage');

    // Area Management (Phase 2)
    Route::resource('areas', AreaController::class)->middleware('permission:areas.manage');

    // Staff & RBAC Management (Phase 2 & Batch 3)
    Route::resource('staff', StaffController::class)->except(['show'])->middleware('permission:staff.manage');
    Route::get('/roles', [RoleController::class, 'index'])->name('roles.index')->middleware('permission:staff.manage');
    Route::get('/roles/create', [RoleController::class, 'create'])->name('roles.create')->middleware('permission:staff.manage');
    Route::post('/roles', [RoleController::class, 'store'])->name('roles.store')->middleware('permission:staff.manage');
    Route::get('/roles/permissions', [RoleController::class, 'permissions'])->name('roles.permissions')->middleware('permission:staff.manage');
    Route::get('/roles/{role}/edit', [RoleController::class, 'edit'])->name('roles.edit')->middleware('permission:staff.manage');
    Route::put('/roles/{role}', [RoleController::class, 'update'])->name('roles.update')->middleware('permission:staff.manage');

    // User Management & Marketing Users (Batch 3)
    Route::get('/users', [UserController::class, 'index'])->name('users.index')->middleware('permission:staff.manage');
    Route::get('/users/create', [UserController::class, 'create'])->name('users.create')->middleware('permission:staff.manage');
    Route::post('/users', [UserController::class, 'store'])->name('users.store')->middleware('permission:staff.manage');
    Route::get('/marketing-users', [UserController::class, 'marketingUsers'])->name('marketing-users.index')->middleware('permission:staff.manage');

    // Central Data / File Exports (Batch 3)
    Route::get('/exports', [ExportController::class, 'index'])->name('exports.index')->middleware('permission:reports.view');
    Route::get('/exports/download', [ExportController::class, 'download'])->name('exports.download')->middleware('permission:reports.view');

    // Settings & Global Branding
    Route::get('/settings', [SettingController::class, 'index'])->name('settings.index')->middleware('permission:settings.manage');
    Route::post('/settings', [SettingController::class, 'update'])->name('settings.update')->middleware('permission:settings.manage');

    // Billing & Invoices (Phase 3)
    Route::post('/bills/generate', [BillController::class, 'generate'])->name('bills.generate')->middleware('permission:billing.create');
    Route::get('/bills/{bill}/print', [BillController::class, 'print'])->name('bills.print')->middleware('permission:billing.view');
    Route::get('/bills/{bill}/receipt', [BillController::class, 'print'])->name('bills.receipt')->middleware('permission:billing.view');
    Route::resource('bills', BillController::class)->middleware('permission:billing.view');

    // Manual Payment Verification & Collections (Phase 3)
    Route::post('/payments/{payment}/approve', [PaymentController::class, 'approve'])->name('payments.approve')->middleware('permission:billing.verify_payment');
    Route::post('/payments/{payment}/reject', [PaymentController::class, 'reject'])->name('payments.reject')->middleware('permission:billing.verify_payment');
    Route::post('/payments/{payment}/send-receipt-sms', [PaymentController::class, 'sendReceiptSms'])->name('payments.send-receipt-sms')->middleware('permission:billing.verify_payment');
    Route::get('/payments/{payment}/receipt', [PaymentController::class, 'receipt'])->name('payments.receipt')->middleware('permission:billing.view');
    Route::get('/payments/{payment}/screenshot', [PaymentController::class, 'screenshot'])->name('payments.screenshot')->middleware('permission:billing.view');
    Route::resource('payments', PaymentController::class)->middleware('permission:billing.view');

    // Customer Recharge / Renewal Management
    Route::post('/recharges/calculate', [RechargeController::class, 'calculate'])->name('recharges.calculate')->middleware('permission:recharge.view');
    Route::resource('recharges', RechargeController::class)->only(['index', 'create', 'store', 'show'])->middleware('permission:recharge.view');

    // Financial Ledgers, Statements & Summary (Phase 3 & Batch 4)
    Route::get('/finance/summary', [FinanceSummaryController::class, 'index'])->name('finance.summary')->middleware('permission:finance.view');
    Route::get('/finance/statements', [AccountStatementController::class, 'index'])->name('finance.statements')->middleware('permission:finance.view');
    Route::get('/finance/statements/export', [AccountStatementController::class, 'exportCsv'])->name('finance.statements.export')->middleware('permission:finance.view');
    Route::get('/finance/statements/print', [AccountStatementController::class, 'print'])->name('finance.statements.print')->middleware('permission:finance.view');
    Route::get('/finance/collections', [BillCollectionController::class, 'index'])->name('finance.collections')->middleware('permission:billing.view');
    Route::get('/finance/collections/export', [BillCollectionController::class, 'exportCsv'])->name('finance.collections.export')->middleware('permission:billing.view');
    Route::get('/finance/transfers', [FundTransferController::class, 'index'])->name('finance.transfers.index')->middleware('permission:finance.view');
    Route::post('/finance/transfers', [FundTransferController::class, 'store'])->name('finance.transfers.store')->middleware('permission:finance.manage');
    Route::get('/finance/transfers/{transfer}/attachment', [FundTransferController::class, 'attachment'])->name('finance.transfers.attachment')->middleware('permission:finance.view');

    Route::get('/income', [IncomeController::class, 'index'])->name('income.index')->middleware('permission:finance.view');
    Route::post('/income', [IncomeController::class, 'store'])->name('income.store')->middleware('permission:finance.manage');
    Route::delete('/income/{income}', [IncomeController::class, 'destroy'])->name('income.destroy')->middleware('permission:finance.manage');

    Route::get('/expense', [ExpenseController::class, 'index'])->name('expense.index')->middleware('permission:finance.view');
    Route::post('/expense', [ExpenseController::class, 'store'])->name('expense.store')->middleware('permission:finance.manage');
    Route::put('/expense/{expense}', [ExpenseController::class, 'update'])->name('expense.update')->middleware('permission:finance.manage');
    Route::delete('/expense/{expense}', [ExpenseController::class, 'destroy'])->name('expense.destroy')->middleware('permission:finance.manage');
    Route::get('/expense/{expense}/receipt', [ExpenseController::class, 'receipt'])->name('expense.receipt')->middleware('permission:finance.view');

    // Bandwidth Buy & Sale (Procurement & Wholesale) (Batch 3)
    Route::middleware('module:bandwidth')->group(function () {
        Route::prefix('bandwidth-buy')->as('bandwidth-buy.')->group(function () {
            Route::get('/providers', [BandwidthBuyController::class, 'providerIndex'])->name('providers.index');
            Route::post('/providers', [BandwidthBuyController::class, 'providerStore'])->name('providers.store');
            Route::put('/providers/{provider}', [BandwidthBuyController::class, 'providerUpdate'])->name('providers.update');
            Route::delete('/providers/{provider}', [BandwidthBuyController::class, 'providerDestroy'])->name('providers.destroy');

            Route::get('/services', [BandwidthBuyController::class, 'serviceIndex'])->name('services.index');
            Route::post('/services', [BandwidthBuyController::class, 'serviceStore'])->name('services.store');
            Route::put('/services/{service}', [BandwidthBuyController::class, 'serviceUpdate'])->name('services.update');
            Route::delete('/services/{service}', [BandwidthBuyController::class, 'serviceDestroy'])->name('services.destroy');

            Route::get('/bills', [BandwidthBuyController::class, 'billIndex'])->name('bills.index');
            Route::post('/bills', [BandwidthBuyController::class, 'billStore'])->name('bills.store');
            Route::post('/bills/{bill}/payment', [BandwidthBuyController::class, 'billPayment'])->name('bills.payment');
            Route::delete('/bills/{bill}', [BandwidthBuyController::class, 'billDestroy'])->name('bills.destroy');

            Route::get('/report', [BandwidthBuyController::class, 'report'])->name('report');
        });

        Route::prefix('bandwidth-sale')->as('bandwidth-sale.')->group(function () {
            Route::get('/customers', [BandwidthSaleController::class, 'customerIndex'])->name('customers.index');
            Route::post('/customers', [BandwidthSaleController::class, 'customerStore'])->name('customers.store');
            Route::put('/customers/{customer}', [BandwidthSaleController::class, 'customerUpdate'])->name('customers.update');
            Route::delete('/customers/{customer}', [BandwidthSaleController::class, 'customerDestroy'])->name('customers.destroy');

            Route::get('/invoices', [BandwidthSaleController::class, 'invoiceIndex'])->name('invoices.index');
            Route::get('/invoices/create', [BandwidthSaleController::class, 'invoiceCreate'])->name('invoices.create');
            Route::post('/invoices', [BandwidthSaleController::class, 'invoiceStore'])->name('invoices.store');
            Route::post('/invoices/{invoice}/payment', [BandwidthSaleController::class, 'invoicePayment'])->name('invoices.payment');
            Route::get('/invoices/{invoice}/print', [BandwidthSaleController::class, 'invoicePrint'])->name('invoices.print');
            Route::delete('/invoices/{invoice}', [BandwidthSaleController::class, 'invoiceDestroy'])->name('invoices.destroy');

            Route::get('/report', [BandwidthSaleController::class, 'report'])->name('report');
        });
    });

    // Network Management & MikroTik Integration (Phase 4)
    Route::get('/network', [LiveMonitoringController::class, 'index'])->name('network.index')->middleware('permission:network.view');
    Route::post('/routers/{router}/test', [RouterController::class, 'testConnection'])->name('routers.test')->middleware('permission:network.manage');
    Route::post('/routers/{router}/reboot', [RouterController::class, 'reboot'])->name('routers.reboot')->middleware('permission:network.reboot');
    Route::prefix('routers/{router}/profile-mappings')->as('routers.profile-mappings.')->group(function () {
        Route::get('/', [RouterProfileMappingController::class, 'index'])->name('index')->middleware('permission:network.manage');
        Route::post('/', [RouterProfileMappingController::class, 'store'])->name('store')->middleware('permission:network.manage');
        Route::put('/{mapping}', [RouterProfileMappingController::class, 'update'])->name('update')->middleware('permission:network.manage');
        Route::delete('/{mapping}', [RouterProfileMappingController::class, 'destroy'])->name('destroy')->middleware('permission:network.manage');
    });
    Route::get('/routers', [RouterController::class, 'index'])->name('routers.index')->middleware('permission:network.view');
    Route::get('/routers/create', [RouterController::class, 'create'])->name('routers.create')->middleware('permission:network.manage');
    Route::post('/routers', [RouterController::class, 'store'])->name('routers.store')->middleware('permission:network.manage');
    Route::get('/routers/{router}', [RouterController::class, 'show'])->name('routers.show')->middleware('permission:network.view');
    Route::get('/routers/{router}/edit', [RouterController::class, 'edit'])->name('routers.edit')->middleware('permission:network.manage');
    Route::put('/routers/{router}', [RouterController::class, 'update'])->name('routers.update')->middleware('permission:network.manage');
    Route::get('/routers/{router}/telemetry', [RouterController::class, 'telemetry'])->name('routers.telemetry')->middleware('permission:network.view');
    Route::delete('/routers/{router}', [RouterController::class, 'destroy'])->name('routers.destroy')->middleware('permission:network.manage');

    Route::prefix('network')->as('network.')->group(function () {
        Route::get('/telemetry', [RouterController::class, 'telemetry'])->name('telemetry')->middleware('permission:network.view');
        // PPPoE — view requires network.view, write/control requires network.manage
        Route::get('/pppoe', [PPPoEController::class, 'index'])->name('pppoe.index')->middleware('permission:network.view');
        Route::get('/pppoe/create', [PPPoEController::class, 'create'])->name('pppoe.create')->middleware('permission:network.manage');
        Route::post('/pppoe', [PPPoEController::class, 'store'])->name('pppoe.store')->middleware('permission:network.manage');
        Route::get('/pppoe/{router}/{username}/edit', [PPPoEController::class, 'edit'])->name('pppoe.edit')->middleware('permission:network.manage');
        Route::put('/pppoe/{router}/{username}', [PPPoEController::class, 'update'])->name('pppoe.update')->middleware('permission:network.manage');
        Route::post('/pppoe/{router}/{username}/toggle', [PPPoEController::class, 'toggle'])->name('pppoe.toggle')->middleware('permission:network.manage');
        Route::post('/pppoe/{router}/{username}/disconnect', [PPPoEController::class, 'disconnect'])->name('pppoe.disconnect')->middleware('permission:network.manage');
        Route::post('/pppoe/{router}/{username}/link-customer', [PPPoEController::class, 'linkCustomer'])->name('pppoe.link-customer')->middleware('permission:network.manage');
        Route::post('/pppoe/{router}/{username}/unlink-customer', [PPPoEController::class, 'unlinkCustomer'])->name('pppoe.unlink-customer')->middleware('permission:network.manage');
        Route::get('/pppoe/{router}/{username}/traffic', [PPPoEController::class, 'traffic'])->name('pppoe.traffic')->middleware('permission:network.view');
        Route::get('/pppoe/{router}/{username}', [PPPoEController::class, 'show'])->name('pppoe.show')->middleware('permission:network.view');

        // Hotspot — view requires network.view, write/control requires network.manage
        Route::get('/hotspot', [HotspotController::class, 'index'])->name('hotspot.index')->middleware('permission:network.view');
        Route::get('/hotspot/create', [HotspotController::class, 'create'])->name('hotspot.create')->middleware('permission:network.manage');
        Route::post('/hotspot', [HotspotController::class, 'store'])->name('hotspot.store')->middleware('permission:network.manage');
        Route::get('/hotspot/{router}/{username}/edit', [HotspotController::class, 'edit'])->name('hotspot.edit')->middleware('permission:network.manage');
        Route::put('/hotspot/{router}/{username}', [HotspotController::class, 'update'])->name('hotspot.update')->middleware('permission:network.manage');
        Route::post('/hotspot/{router}/{username}/toggle', [HotspotController::class, 'toggle'])->name('hotspot.toggle')->middleware('permission:network.manage');
        Route::post('/hotspot/{router}/{username}/disconnect', [HotspotController::class, 'disconnect'])->name('hotspot.disconnect')->middleware('permission:network.manage');

        // Live Monitoring — view + disconnect action
        Route::get('/monitoring', [LiveMonitoringController::class, 'index'])->name('monitoring.index')->middleware('permission:network.view');
        Route::get('/monitoring/traffic', [LiveMonitoringController::class, 'traffic'])->name('monitoring.traffic')->middleware('permission:network.view');
        Route::get('/monitoring/graph', [LiveMonitoringController::class, 'graph'])->name('monitoring.graph')->middleware('permission:network.view');
        Route::post('/monitoring/disconnect', [LiveMonitoringController::class, 'disconnectSession'])->name('monitoring.disconnect')->middleware('permission:network.manage');

        // Subscriber Live Traffic API (Admin) — secure model binding, no credential exposure
        Route::get('/subscriber-traffic/{customer}', [SubscriberTrafficController::class, 'show'])->name('subscriber-traffic.show')->middleware('permission:network.view|customers.view');
        Route::get('/aggregate-traffic', [SubscriberTrafficController::class, 'aggregate'])->name('aggregate-traffic')->middleware('permission:network.view');
    });

    // OLT & ONU Fiber Operations (Phase 5)
    Route::middleware('module:olt')->group(function () {
        Route::post('/olt/{olt}/test', [OltController::class, 'testConnection'])->name('olt.test')->middleware('permission:olt.manage');
        Route::post('/olt/{olt}/sync-pons', [OltController::class, 'syncPons'])->name('olt.sync-pons')->middleware('permission:olt.manage');
        Route::resource('olt', OltController::class)->middleware('permission:olt.manage');

        Route::post('/onus/{onu}/assign', [OnuController::class, 'assignCustomer'])->name('onus.assign')->middleware('permission:olt.manage');
        Route::post('/onus/{onu}/unassign', [OnuController::class, 'unassignCustomer'])->name('onus.unassign')->middleware('permission:olt.manage');
        Route::post('/onus/{onu}/refresh-optical', [OnuController::class, 'refreshOptical'])->name('onus.refresh-optical')->middleware('permission:olt.manage');
        Route::resource('onus', OnuController::class)->middleware('permission:olt.manage');
    });

    // Field Installations & Technician Dispatch (Phase 5)
    Route::post('/installations/{installation}/status', [InstallationController::class, 'updateStatus'])->name('installations.status')->middleware('permission:installations.manage');
    Route::resource('installations', InstallationController::class)->middleware('permission:installations.manage');
    Route::resource('technicians', TechnicianController::class)->except(['show'])->middleware('permission:technicians.manage');
    Route::get('/technicians/{technician}', [TechnicianController::class, 'show'])->name('technicians.show');

    // Inventory & Equipment Management (Phase 5)
    Route::middleware('module:inventory')->group(function () {
        Route::post('/inventory/{inventory}/transaction', [InventoryController::class, 'stockTransaction'])->name('inventory.transaction')->middleware('permission:inventory.manage');
        Route::post('/inventory/{inventory}/assign', [InventoryController::class, 'assignEquipment'])->name('inventory.assign')->middleware('permission:inventory.manage');
        Route::post('/inventory/{inventory}/reconcile', [InventoryController::class, 'reconcileDevices'])->name('inventory.reconcile')->middleware('permission:inventory.manage');
        Route::post('/inventory/{inventory}/repair', [InventoryController::class, 'repairEquipment'])->name('inventory.repair')->middleware('permission:inventory.manage');
        Route::post('/equipment-assignments/{assignment}/return', [InventoryController::class, 'returnEquipment'])->name('equipment.return')->middleware('permission:inventory.manage');
        Route::resource('inventory', InventoryController::class)->middleware('permission:inventory.manage');
    });

    // Helpdesk, Complaints & SLA Tracking (Phase 5)
    Route::middleware('module:tickets')->group(function () {
        Route::post('/tickets/{ticket}/reply', [ComplaintController::class, 'reply'])->name('tickets.reply')->middleware('permission:tickets.manage');
        Route::post('/tickets/{ticket}/assign', [ComplaintController::class, 'assignTechnician'])->name('tickets.assign')->middleware('permission:tickets.manage');
        Route::post('/tickets/{ticket}/status', [ComplaintController::class, 'updateStatus'])->name('tickets.status')->middleware('permission:tickets.manage');
        Route::get('/tickets/attachments/{reply}', [ComplaintController::class, 'downloadAttachment'])->name('tickets.attachment')->middleware('permission:tickets.manage');
        Route::resource('tickets', ComplaintController::class)->middleware('permission:tickets.manage');
    });

    // Package Change Requests (Phase 6)
    Route::get('/package-requests', [PackageChangeRequestController::class, 'index'])->name('package-requests.index')->middleware('permission:packages.manage');
    Route::post('/package-requests/{packageChangeRequest}/approve', [PackageChangeRequestController::class, 'approve'])->name('package-requests.approve')->middleware('permission:packages.manage');
    Route::post('/package-requests/{packageChangeRequest}/reject', [PackageChangeRequestController::class, 'reject'])->name('package-requests.reject')->middleware('permission:packages.manage');

    // SMS Gateway Integration, Balance, Quick & Alert Broadcast (Phase 6 & Enhancements)
    Route::middleware('module:sms')->group(function () {
        Route::get('/sms/balance', [SmsController::class, 'balance'])->name('sms.balance')->middleware('permission:settings.manage');
        Route::get('/sms/send', [SmsController::class, 'sendForm'])->name('sms.send')->middleware('permission:settings.manage');
        Route::post('/sms/send', [SmsController::class, 'sendSubmit'])->name('sms.send.submit')->middleware('permission:settings.manage');
        Route::get('/sms/alerts', [SmsController::class, 'alertsForm'])->name('sms.alerts')->middleware('permission:settings.manage');
        Route::post('/sms/alerts', [SmsController::class, 'dispatchAlerts'])->name('sms.alerts.dispatch')->middleware('permission:settings.manage');
        Route::get('/settings/sms', [SmsController::class, 'settings'])->name('sms.settings')->middleware('permission:settings.manage');
        Route::post('/settings/sms', [SmsController::class, 'updateSettings'])->name('sms.update')->middleware('permission:settings.manage');
        Route::post('/settings/sms/test', [SmsController::class, 'testSend'])->name('sms.test')->middleware(['throttle:10,1', 'permission:settings.manage']);
        Route::get('/settings/sms/logs', [SmsController::class, 'logs'])->name('sms.logs')->middleware('permission:settings.manage');
    });

    // Rental Partners & Infrastructure Billing (OLT Management Extension)
    Route::resource('rentals/partners', RentalPartnerController::class)->names('rentals.partners')->middleware('permission:olt.manage');
    Route::get('/rentals/billing', [RentalBillingController::class, 'index'])->name('rentals.billing.index')->middleware('permission:olt.manage');
    Route::get('/rentals/billing/create', [RentalBillingController::class, 'create'])->name('rentals.billing.create')->middleware('permission:olt.manage');
    Route::post('/rentals/billing', [RentalBillingController::class, 'store'])->name('rentals.billing.store')->middleware('permission:olt.manage');
    Route::post('/rentals/billing/{bill}/payment', [RentalBillingController::class, 'recordPayment'])->name('rentals.billing.payment')->middleware('permission:olt.manage');
    Route::get('/rentals/billing/{bill}', [RentalBillingController::class, 'show'])->name('rentals.billing.show')->middleware('permission:olt.manage');

    // POP (Point of Presence) Infrastructure Nodes
    Route::get('/pop', [PopController::class, 'index'])->name('pop.index')->middleware('permission:network.view');
    Route::resource('pop', PopController::class)->except(['index'])->middleware('permission:network.manage');

    // Manager & Balance Management
    Route::get('/managers', [ManagerController::class, 'index'])->name('managers.index')->middleware('permission:staff.manage');
    Route::get('/managers/create', [ManagerController::class, 'create'])->name('managers.create')->middleware('permission:staff.manage');
    Route::post('/managers', [ManagerController::class, 'store'])->name('managers.store')->middleware('permission:staff.manage');
    Route::get('/managers/balance', [ManagerController::class, 'balance'])->name('managers.balance')->middleware('permission:staff.manage');
    Route::post('/managers/balance', [ManagerController::class, 'updateBalance'])->name('managers.balance.update')->middleware('permission:staff.manage');
    Route::get('/managers/sub-managers', [ManagerController::class, 'subManagers'])->name('managers.sub-managers')->middleware('permission:staff.manage');

    // Admin & Staff Notification Center (Phase 6)
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');

    // Enterprise Reports, Filters, CSV & Print Layouts (Phase 7 & Batch 4)
    Route::middleware('module:reports')->group(function () {
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index')->middleware('permission:reports.view');
        Route::get('/reports/export', [ReportController::class, 'exportCsv'])->name('reports.export')->middleware('permission:reports.view');
        Route::get('/reports/print', [ReportController::class, 'print'])->name('reports.print')->middleware('permission:reports.view');

        Route::prefix('reports')->as('reports.')->middleware('permission:reports.view')->group(function () {
            Route::get('/advanced-balance', [EnterpriseReportController::class, 'advancedBalance'])->name('advanced-balance');
            Route::get('/bill-generate', [EnterpriseReportController::class, 'billGenerate'])->name('bill-generate');
            Route::get('/btrc-export', [EnterpriseReportController::class, 'btrcExport'])->name('btrc-export');
            Route::get('/btrc-export/download', [EnterpriseReportController::class, 'btrcDownloadCsv'])->name('btrc-export.download');
            Route::get('/cash-in-hand', [EnterpriseReportController::class, 'cashInHand'])->name('cash-in-hand');
            Route::get('/due-by-month', [EnterpriseReportController::class, 'dueByMonth'])->name('due-by-month');
            Route::get('/expired-extended', [EnterpriseReportController::class, 'expiredExtended'])->name('expired-extended');
            Route::get('/expenses', [EnterpriseReportController::class, 'expenseReport'])->name('expenses');
            Route::get('/incomes', [EnterpriseReportController::class, 'incomeReport'])->name('incomes');
            Route::get('/payment-history', [EnterpriseReportController::class, 'paymentHistory'])->name('payment-history');
            Route::get('/running-month-due', [EnterpriseReportController::class, 'runningMonthDue'])->name('running-month-due');
            Route::get('/receipt-search', [EnterpriseReportController::class, 'receiptSearch'])->name('receipt-search');
            Route::get('/manager-balance-log', [EnterpriseReportController::class, 'managerBalanceLog'])->name('manager-balance-log');
        });
    });

    // Security & Compliance Audit Logs (Phase 7)
    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index')->middleware('permission:audit.view');
    Route::get('/audit-logs/{auditLog}', [AuditLogController::class, 'show'])->name('audit-logs.show')->middleware('permission:audit.view');
    Route::get('/audit', [AuditLogController::class, 'index'])->name('audit.index')->middleware('permission:audit.view');
    Route::get('/audit/{auditLog}', [AuditLogController::class, 'show'])->name('audit.show')->middleware('permission:audit.view');

    // System Backups & Disaster Recovery (Phase 7)
    Route::get('/settings/backup', [BackupController::class, 'index'])->name('settings.backup')->middleware('permission:backup.manage|settings.manage');
    Route::post('/settings/backup/run', [BackupController::class, 'runBackup'])->name('settings.backup.run')->middleware('permission:backup.manage|settings.manage');
    Route::get('/settings/backup/download/{filename}', [BackupController::class, 'download'])->name('settings.backup.download')->middleware('permission:backup.manage|settings.manage');
    Route::delete('/settings/backup/{filename}', [BackupController::class, 'destroy'])->name('settings.backup.destroy')->middleware('permission:backup.manage|settings.manage');
    Route::post('/settings/backup/restore/{filename}', [BackupController::class, 'restore'])->name('settings.backup.restore')->middleware('permission:backup.manage|settings.manage');
    Route::post('/settings/backup/upload', [BackupController::class, 'upload'])->name('settings.backup.upload')->middleware('permission:backup.manage|settings.manage');
    Route::post('/settings/backup/settings', [BackupController::class, 'updateSettings'])->name('settings.backup.update')->middleware('permission:backup.manage|settings.manage');

    // Promotional Banners (Phase 7)
    Route::get('/banners', [BannerController::class, 'index'])->name('banners.index')->middleware('permission:banners.view|banners.manage|settings.manage');
    Route::post('/banners/{banner}/toggle', [BannerController::class, 'toggle'])->name('banners.toggle')->middleware('permission:banners.manage|settings.manage');
    Route::resource('banners', BannerController::class)->except(['index'])->middleware('permission:banners.manage|settings.manage');
});

// Customer Self-Service Portal
Route::middleware(['auth', 'customer', 'tenant.active'])->prefix('customer')->as('customer.')->group(function () {
    Route::get('/dashboard', [CustomerDashboardController::class, 'index'])->name('dashboard');

    // Internet Status (Phase 6)
    Route::get('/internet/status', [CustomerInternetController::class, 'status'])->name('internet.status');

    // Package Browsing & Change Requests (Phase 6)
    Route::get('/packages', [CustomerPackageController::class, 'index'])->name('packages.index');
    Route::post('/packages/request', [CustomerPackageController::class, 'requestChange'])->name('packages.request');
    Route::post('/packages/requests/{packageChangeRequest}/cancel', [CustomerPackageController::class, 'cancel'])->name('packages.cancel');

    // Customer Invoices & Billing (Phase 3 & 6)
    Route::get('/bills', [CustomerBillController::class, 'index'])->name('bills.index');
    Route::get('/bills/{bill}', [CustomerBillController::class, 'show'])->name('bills.show');
    Route::get('/bills/{bill}/print', [CustomerBillController::class, 'print'])->name('bills.print');

    // Customer Manual Payments (Phase 3 & 6)
    Route::get('/payments', [CustomerPaymentController::class, 'index'])->name('payments.index');
    Route::get('/payments/create', [CustomerPaymentController::class, 'create'])->name('payments.create');
    Route::post('/payments', [CustomerPaymentController::class, 'store'])->name('payments.store');
    Route::get('/payments/{payment}/receipt', [CustomerPaymentController::class, 'receipt'])->name('payments.receipt');
    Route::get('/payments/{payment}/screenshot', [CustomerPaymentController::class, 'screenshot'])->name('payments.screenshot');

    // Customer Recharge History (Phase 6 & Recharge)
    Route::get('/recharges', [CustomerRechargeController::class, 'index'])->name('recharges.index');

    // Bandwidth & Session Usage (Phase 6)
    Route::get('/usage', [CustomerUsageController::class, 'index'])->name('usage.index');

    // Live Traffic API (Customer) — always resolves from authenticated session, never by ID param
    Route::get('/live-traffic', [CustomerLiveTrafficController::class, 'show'])->name('live-traffic')->middleware('throttle:60,1');

    // Customer Support & Trouble Tickets (Phase 5 & 6)
    Route::get('/tickets', [CustomerTicketController::class, 'index'])->name('tickets.index');
    Route::get('/tickets/create', [CustomerTicketController::class, 'create'])->name('tickets.create');
    Route::post('/tickets', [CustomerTicketController::class, 'store'])->name('tickets.store');
    Route::get('/tickets/{ticket}', [CustomerTicketController::class, 'show'])->name('tickets.show');
    Route::post('/tickets/{ticket}/reply', [CustomerTicketController::class, 'reply'])->name('tickets.reply');
    Route::post('/tickets/{ticket}/reopen', [CustomerTicketController::class, 'reopen'])->name('tickets.reopen');
    Route::get('/tickets/attachments/{reply}', [CustomerTicketController::class, 'downloadAttachment'])->name('tickets.attachment');

    // Customer In-App Notification Center (Phase 6)
    Route::get('/notifications', [CustomerNotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{notification}/read', [CustomerNotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [CustomerNotificationController::class, 'markAllAsRead'])->name('notifications.read-all');

    // Customer Profile & Security (Phase 6)
    Route::get('/profile', [CustomerProfileController::class, 'index'])->name('profile.index');
    Route::put('/profile', [CustomerProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/change-password', [CustomerProfileController::class, 'changePassword'])->name('profile.change-password')->middleware('throttle:10,1');
});

// =========================================================================
// SaaS PLATFORM OWNER & TENANT MANAGEMENT ROUTES (PHASE 1)
// =========================================================================

Route::prefix('platform')->name('platform.')->group(function () {
    // Guest Platform Owner Routes
    Route::middleware('guest:platform')->group(function () {
        Route::get('/login', [PlatformAuthController::class, 'showLoginForm'])->name('login');
        Route::post('/login', [PlatformAuthController::class, 'login'])->name('login.submit')->middleware('throttle:15,1');
    });

    // Authenticated & Protected Platform Owner Routes
    Route::middleware('platform.auth')->group(function () {
        Route::post('/logout', [PlatformAuthController::class, 'logout'])->name('logout');
        Route::get('/back-to-isp', [PlatformAuthController::class, 'backToIsp'])->name('back-to-isp');

        // Dashboard
        Route::get('/dashboard', [PlatformDashboardController::class, 'index'])->name('dashboard');

        // ISP Tenant Fleet Management
        Route::get('/tenants', [PlatformTenantController::class, 'index'])->name('tenants.index');
        Route::get('/tenants/create', [PlatformTenantController::class, 'create'])->name('tenants.create');
        Route::post('/tenants', [PlatformTenantController::class, 'store'])->name('tenants.store');
        Route::get('/tenants/active', [PlatformTenantController::class, 'active'])->name('tenants.active');
        Route::get('/tenants/pending', [PlatformTenantController::class, 'pending'])->name('tenants.pending');
        Route::get('/tenants/expired', [PlatformTenantController::class, 'expired'])->name('tenants.expired');
        Route::get('/tenants/suspended', [PlatformTenantController::class, 'suspended'])->name('tenants.suspended');
        Route::get('/tenants/{tenant}', [PlatformTenantController::class, 'show'])->name('tenants.show');
        Route::get('/tenants/{tenant}/edit', [PlatformTenantController::class, 'edit'])->name('tenants.edit');
        Route::put('/tenants/{tenant}', [PlatformTenantController::class, 'update'])->name('tenants.update');
        Route::post('/tenants/{tenant}/activate', [PlatformTenantController::class, 'activate'])->name('tenants.activate');
        Route::post('/tenants/{tenant}/suspend', [PlatformTenantController::class, 'suspend'])->name('tenants.suspend');
        Route::put('/tenants/{tenant}/owner', [PlatformTenantController::class, 'updateOwner'])->name('tenants.owner.update');
        Route::post('/tenants/{tenant}/owner/toggle-status', [PlatformTenantController::class, 'toggleOwnerStatus'])->name('tenants.owner.toggle-status');
        Route::put('/tenants/{tenant}/owner/password', [PlatformTenantController::class, 'resetOwnerPassword'])->name('tenants.owner.password')->middleware('throttle:15,1');

        // SaaS Commercial Subscription & Fleet Rental Management
        Route::get('/subscriptions', [PlatformSubscriptionController::class, 'index'])->name('subscriptions.index');
        Route::get('/subscriptions/create', [PlatformSubscriptionController::class, 'create'])->name('subscriptions.create');
        Route::post('/subscriptions', [PlatformSubscriptionController::class, 'store'])->name('subscriptions.store');
        Route::get('/subscriptions/expiring', [PlatformSubscriptionController::class, 'expiring'])->name('subscriptions.expiring');
        Route::get('/subscriptions/history', [PlatformSubscriptionController::class, 'history'])->name('subscriptions.history');
        Route::get('/subscriptions/{subscription}', [PlatformSubscriptionController::class, 'show'])->name('subscriptions.show');
        Route::post('/subscriptions/{subscription}/renew', [PlatformSubscriptionController::class, 'renew'])->name('subscriptions.renew');
        Route::post('/subscriptions/{subscription}/suspend', [PlatformSubscriptionController::class, 'suspend'])->name('subscriptions.suspend');
        Route::post('/subscriptions/{subscription}/resume', [PlatformSubscriptionController::class, 'resume'])->name('subscriptions.resume');
        Route::post('/subscriptions/{subscription}/cancel', [PlatformSubscriptionController::class, 'cancel'])->name('subscriptions.cancel');
        Route::post('/subscriptions/{subscription}/lifetime', [PlatformSubscriptionController::class, 'lifetime'])->name('subscriptions.lifetime');
        Route::post('/subscriptions/{subscription}/payments', [PlatformSubscriptionController::class, 'recordPayment'])->name('subscriptions.payments.store');

        // SaaS Rental Payments & Revenue Summary
        Route::get('/revenue', [PlatformRevenueController::class, 'index'])->name('revenue.index');
        Route::get('/revenue/payments', [PlatformRevenueController::class, 'payments'])->name('revenue.payments');
        Route::post('/revenue/payments', [PlatformRevenueController::class, 'storePayment'])->name('revenue.payments.store');
        Route::get('/revenue/due', [PlatformRevenueController::class, 'due'])->name('revenue.due');

        // Reusable Subscription Plan Templates
        Route::resource('plans', PlatformPlanController::class)->except(['show']);

        // Tenant Control: Module Access & Resource Limits
        Route::get('/tenant-control/modules', [PlatformTenantControlController::class, 'modules'])->name('tenant-control.modules');
        Route::put('/tenant-control/modules/{tenant}', [PlatformTenantControlController::class, 'updateModules'])->name('tenant-control.modules.update');
        Route::get('/tenant-control/limits', [PlatformTenantControlController::class, 'limits'])->name('tenant-control.limits');
        Route::put('/tenant-control/limits/{tenant}', [PlatformTenantControlController::class, 'updateLimits'])->name('tenant-control.limits.update');

        // Platform Global Settings & Branding
        Route::get('/settings', [PlatformSettingsController::class, 'index'])->name('settings');
        Route::put('/settings', [PlatformSettingsController::class, 'update'])->name('settings.update');
        Route::get('/branding', [PlatformBrandingController::class, 'index'])->name('branding');
        Route::post('/branding', [PlatformBrandingController::class, 'update'])->name('branding.update');
        Route::delete('/branding/logo', [PlatformBrandingController::class, 'destroyLogo'])->name('branding.logo.destroy');
        Route::delete('/branding/favicon', [PlatformBrandingController::class, 'destroyFavicon'])->name('branding.favicon.destroy');
        Route::post('/branding/reset', [PlatformBrandingController::class, 'resetDefaults'])->name('branding.reset');

        // Platform Profile & Security
        Route::get('/profile', [PlatformProfileController::class, 'index'])->name('profile');
        Route::put('/profile', [PlatformProfileController::class, 'updateProfile'])->name('profile.update');
        Route::get('/profile/security', [PlatformProfileController::class, 'security'])->name('profile.security');
        Route::put('/profile/password', [PlatformProfileController::class, 'updatePassword'])->name('profile.password');

        // Platform Audit Logs
        Route::get('/audit-logs', [PlatformAuditLogController::class, 'index'])->name('audit-logs');

        // Platform Backup & Maintenance Diagnostics
        Route::get('/backup', [PlatformBackupController::class, 'index'])->name('backup');
        Route::post('/backup', [PlatformBackupController::class, 'create'])->name('backup.create');
        Route::get('/backup/download/{filename}', [PlatformBackupController::class, 'download'])->name('backup.download');

        // Platform Owner In-App Notifications (Phase 7)
        Route::get('/notifications', [PlatformNotificationController::class, 'index'])->name('notifications.index');
        Route::post('/notifications/{notification}/read', [PlatformNotificationController::class, 'markAsRead'])->name('notifications.read');
        Route::post('/notifications/read-all', [PlatformNotificationController::class, 'markAllAsRead'])->name('notifications.read-all');
        Route::delete('/notifications/{notification}', [PlatformNotificationController::class, 'destroy'])->name('notifications.destroy');
        Route::get('/notifications/unread-count', [PlatformNotificationController::class, 'unreadCount'])->name('notifications.unread-count');
    });
});
