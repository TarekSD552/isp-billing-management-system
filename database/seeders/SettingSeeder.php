<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $settings = [
            // General & Branding
            ['key' => 'system_name', 'value' => 'Rongdhonu.net', 'group' => 'branding', 'type' => 'string', 'is_public' => true, 'description' => 'System Name displayed in header and titles'],
            ['key' => 'isp_name', 'value' => 'Rongdhonu.net', 'group' => 'branding', 'type' => 'string', 'is_public' => true, 'description' => 'Official ISP Organization Name'],
            ['key' => 'tagline', 'value' => 'Ultra Fast Optical Fiber Internet Service', 'group' => 'branding', 'type' => 'string', 'is_public' => true, 'description' => 'Brand Tagline'],
            ['key' => 'developer_credit', 'value' => '© Tarek Rahaman', 'group' => 'branding', 'type' => 'string', 'is_public' => true, 'description' => 'Developer Copyright Credit'],
            ['key' => 'logo_url', 'value' => '', 'group' => 'branding', 'type' => 'string', 'is_public' => true, 'description' => 'Custom Logo Path'],
            ['key' => 'favicon_url', 'value' => '', 'group' => 'branding', 'type' => 'string', 'is_public' => true, 'description' => 'Custom Favicon Path'],
            ['key' => 'footer_text', 'value' => '© 2026 Rongdhonu.net. All rights reserved. Developed by Tarek Rahaman', 'group' => 'branding', 'type' => 'string', 'is_public' => true, 'description' => 'Global Footer Credit'],

            // Contact & Location
            ['key' => 'phone', 'value' => '+880 1700-000000', 'group' => 'general', 'type' => 'string', 'is_public' => true, 'description' => 'Helpline Phone Number'],
            ['key' => 'email', 'value' => 'support@rongdhonu.net', 'group' => 'general', 'type' => 'string', 'is_public' => true, 'description' => 'Official Support Email'],
            ['key' => 'billing_email', 'value' => 'billing@rongdhonu.net', 'group' => 'general', 'type' => 'string', 'is_public' => false, 'description' => 'Billing department email'],
            ['key' => 'website', 'value' => 'https://rongdhonu.net', 'group' => 'general', 'type' => 'string', 'is_public' => true, 'description' => 'Official Website URL'],
            ['key' => 'address', 'value' => 'House 14, Road 5, Sector 3, Uttara, Dhaka-1230, Bangladesh', 'group' => 'general', 'type' => 'text', 'is_public' => true, 'description' => 'Office Address'],

            // Localization & Currency
            ['key' => 'currency_symbol', 'value' => '৳', 'group' => 'general', 'type' => 'string', 'is_public' => true, 'description' => 'Currency Symbol'],
            ['key' => 'currency_code', 'value' => 'BDT', 'group' => 'general', 'type' => 'string', 'is_public' => true, 'description' => 'Currency Code'],
            ['key' => 'timezone', 'value' => 'Asia/Dhaka', 'group' => 'general', 'type' => 'string', 'is_public' => false, 'description' => 'System Timezone'],
            ['key' => 'date_format', 'value' => 'd M, Y', 'group' => 'general', 'type' => 'string', 'is_public' => true, 'description' => 'Standard Date Format'],

            // Billing Rules
            ['key' => 'billing_grace_days', 'value' => '3', 'group' => 'billing', 'type' => 'integer', 'is_public' => false, 'description' => 'Days after due date before internet suspension'],
            ['key' => 'auto_invoice_day', 'value' => '1', 'group' => 'billing', 'type' => 'integer', 'is_public' => false, 'description' => 'Day of month to generate bills'],
            ['key' => 'bkash_merchant_number', 'value' => '01700000000', 'group' => 'billing', 'type' => 'string', 'is_public' => true, 'description' => 'bKash Merchant/Personal Number for payments'],
            ['key' => 'nagad_merchant_number', 'value' => '01700000000', 'group' => 'billing', 'type' => 'string', 'is_public' => true, 'description' => 'Nagad Merchant/Personal Number for payments'],
            ['key' => 'rocket_merchant_number', 'value' => '017000000008', 'group' => 'billing', 'type' => 'string', 'is_public' => true, 'description' => 'Rocket Number for payments'],
            ['key' => 'bank_payment_instructions', 'value' => 'Bank: City Bank | Account: Rongdhonu Net | Acc No: 1102938475001 | Branch: Uttara', 'group' => 'billing', 'type' => 'text', 'is_public' => true, 'description' => 'Bank Transfer Instructions'],
            ['key' => 'cash_instructions', 'value' => 'Pay in cash at our main customer care center or to authorized area collection agents. Always collect a printed receipt.', 'group' => 'billing', 'type' => 'text', 'is_public' => true, 'description' => 'Cash Payment Instructions'],

            // Network & Automation Switches
            ['key' => 'mikrotik_auto_sync', 'value' => '0', 'group' => 'network', 'type' => 'boolean', 'is_public' => false, 'description' => 'Auto-sync users to active MikroTik router'],
            ['key' => 'sms_notifications_enabled', 'value' => '0', 'group' => 'sms', 'type' => 'boolean', 'is_public' => false, 'description' => 'Global SMS Notification Switch'],
        ];

        foreach ($settings as $setting) {
            Setting::updateOrCreate(
                ['key' => $setting['key']],
                $setting
            );
        }
    }
}
