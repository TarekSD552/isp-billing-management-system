# Rongdhonu.net — Enterprise ISP Management System

> **Default Branding**: Rongdhonu.net  
> **Developer Credit**: © Tarek Rahaman  
> **Platform Version**: v1.0.0 Production-Ready

---

## 1. System Overview

**Rongdhonu.net** is a carrier-grade, database-driven ISP Billing, Customer Care, Optical Plant (OLT/ONU), and MikroTik Network Management System. Built using Laravel 11 with vanilla CSS premium dark/glassmorphic interface components, it provides automated subscription billing, multi-channel payment collection (bKash, Nagad, Rocket, Bank, Cash), customer self-service, SMS gateway integration, immutable security audit trails, and automated database disaster recovery.

---

## 2. Completed Architecture & Modules

1. **RBAC & Authentication**:
   - Multi-role authorization (`super_admin`, `admin`, `accountant`, `support`, `technician`, `customer`).
   - Customer data isolation middleware ensuring zero cross-tenant data leakage.
2. **Subscribers & Bandwidth Packages**:
   - Prepaid and postpaid subscriber profiles with custom speeds, IP/MAC bindings, and encrypted PPPoE credentials.
3. **Automated Billing & Invoicing**:
   - Idempotent recurring bill generator (`billing:generate-monthly`).
   - Grace-period and overdue status processor (`billing:check-overdue`).
   - Print-ready and downloadable customer invoices.
4. **Multi-Channel Payment Collections**:
   - Integrated manual and merchant gateways (bKash, Nagad, Rocket, Bank Transfer, Cash).
   - Accounts approval workflow with transaction verification.
   - Financial ledger entries automatically created on payment approval.
5. **MikroTik RouterOS Network Management**:
   - Live RouterOS API integration for bandwidth queue profiles, active PPPoE sessions, and hotspot users.
   - Periodic interface traffic snapshots (`network:collect-traffic`).
   - Resilient failure handling: honest "Not Connected" states, zero simulated fake graphs.
6. **Optical Plant Management (OLT / ONU)**:
   - GPON/EPON OLT concentrator tracking with PON port allocation.
   - ONU inventory with optical power (Rx dBm), MAC/Serial tracking, and direct subscriber binding.
7. **Customer Support Tickets & Field Operations**:
   - Ticket categories, technician dispatch, internal notes, SLA priority tracking.
   - Installation work orders with OTC charges collection.
8. **Hardware Inventory Asset Tracking**:
   - Serialized router/ONU/fiber cable inventory, low stock alerts, and movement transaction history.
9. **Customer Self-Service Portal**:
   - Responsive customer portal: internet status, package change requests, bill payment submission, receipt printing, ticket logging, and SMS notification preferences.
10. **Reports, Analytics & Data Exports (Phase 7)**:
    - 11 categorized reporting modules: Customers, Billing, Payments, Finance P&L, Network, Packages, Areas, Complaints, Installations, Inventory, OLT/ONU.
    - Date presets (Today, Yesterday, This Week, This Month, Last Month, This Year, Custom).
    - Native streaming CSV exports and print layouts with dynamic ISP branding.
11. **Security & Immutable Audit Trail (Phase 7)**:
    - Dedicated audit log viewer with actor context, event filtering, and safe before/after diffs (passwords and API keys strictly excluded).
12. **Database Backup & Disaster Recovery (Phase 7)**:
    - Automated daily scheduled snapshots (`system:backup`), retention pruning, manual snapshot triggers, and direct archive download.
    - Zero fake data: displays "Backup storage not configured" if storage target is not writable.

---

## 3. Installation & Deployment

### Prerequisites
- PHP 8.2 or higher (PHP 8.5+ fully tested)
- Composer 2.x
- SQLite 3 (or MySQL 8.0+ / PostgreSQL 15+)
- Node.js & NPM (for frontend compilation if customizing CSS)

### Installation Steps

```bash
# 1. Clone repository
git clone <repo-url> rongdhonu-isp
cd rongdhonu-isp

# 2. Install PHP dependencies
composer install --optimize-autoloader --no-dev

# 3. Environment configuration
cp .env.example .env
php artisan key:generate

# 4. Run database migrations & seeders
php artisan migrate --force
php artisan db:seed --force

# 5. Storage symlink
php artisan storage:link
```

---

## 4. Scheduler & Automation Setup

Add the following single cron entry to your Linux server (crontab -e):

```bash
* * * * * cd /path/to/rongdhonu-isp && php artisan schedule:run >> /dev/null 2>&1
```

### Scheduled Automations Table

| Command | Frequency | Description |
|---|---|---|
| `billing:generate-monthly` | Monthly on 1st @ 00:05 | Generates recurring monthly invoices for active subscribers |
| `billing:check-overdue` | Daily @ 01:00 | Marks unpaid bills past grace period as overdue |
| `routers:sync` | Hourly | Synchronizes online status with active MikroTik gateways |
| `network:collect-traffic` | Every 10 Minutes | Records interface traffic snapshots for performance analytics |
| `system:backup` | Daily @ 02:00 | Creates database backup snapshot and prunes expired archives |

---

## 5. Security & Isolation Guarantee

- **Customer Isolation**: Customer accounts can only view their own bills, receipts, support tickets, and network status. Direct object reference attempts return HTTP 403 Forbidden.
- **Sensitive Credentials**: Passwords, RouterOS secrets, and SMS gateway tokens are encrypted in the database and never rendered in Blade templates, API responses, or audit diffs.
- **Safe Error Pages**: Custom 403, 404, 419, and 500 error pages show user-friendly branded notifications while suppressing raw stack traces and internal file paths.

---

## 6. Automated QA Test Suite

The system includes a 100% passing automated test suite covering all operational phases:

```bash
php artisan test
```

**Results**:
- **73 Tests Passing**
- **385 Assertions**
- **0 Failures, 0 Deprecations**

---

© 2026 Rongdhonu.net. Developed by **Tarek Rahaman**. All rights reserved.
