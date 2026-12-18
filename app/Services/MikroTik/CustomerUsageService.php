<?php

namespace App\Services\MikroTik;

use App\Models\Customer;
use App\Models\CustomerDailyUsage;
use App\Models\CustomerUsageRecord;
use App\Models\Router;
use App\Services\Tenancy\TenantContext;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CustomerUsageService
{
    public const TIMEZONE = 'Asia/Dhaka';

    public function __construct(
        protected RouterConnectionService $connectionService
    ) {}

    /**
     * Resolve the active application timezone (defaults to Asia/Dhaka).
     */
    public function getTimezone(): string
    {
        return config('app.timezone') ?: self::TIMEZONE;
    }

    /**
     * Record a persistent usage snapshot and update daily aggregates using counter deltas.
     *
     * Rule:
     * - First reading establishes baseline without generating fake usage (delta = 0).
     * - Subsequent readings add (Current - Previous) delta.
     * - Counter reset (reboot, reconnect, underflow) establishes new baseline (delta = 0).
     * - NEVER generates negative usage or huge corrupted deltas.
     */
    public function recordCustomerUsage(
        Customer $customer,
        Router $router,
        int $rawTxBytes,
        int $rawRxBytes,
        ?string $interfaceName = null,
        ?string $sessionUptime = null,
        ?Carbon $recordedAt = null
    ): ?CustomerUsageRecord {
        $tz = $this->getTimezone();
        $recordedAt = $recordedAt ? $recordedAt->copy()->setTimezone($tz) : Carbon::now($tz);

        // Fetch last snapshot for this customer
        $lastRecord = CustomerUsageRecord::where('customer_id', $customer->id)
            ->latest('recorded_at')
            ->first();

        // Idempotency: Prevent duplicate accounting for identical reading within 60 seconds
        if ($lastRecord &&
            $lastRecord->raw_tx_bytes === $rawTxBytes &&
            $lastRecord->raw_rx_bytes === $rawRxBytes &&
            $lastRecord->recorded_at->diffInSeconds($recordedAt) < 60
        ) {
            return $lastRecord;
        }

        $downloadDelta = 0;
        $uploadDelta = 0;

        if ($lastRecord === null) {
            // First reading: Establish baseline, delta = 0
            $downloadDelta = 0;
            $uploadDelta = 0;
        } else {
            $isReset = false;

            // Counter underflow check: if current is less than previous, router counters reset
            if ($rawTxBytes < $lastRecord->raw_tx_bytes || $rawRxBytes < $lastRecord->raw_rx_bytes) {
                $isReset = true;
            } elseif ($sessionUptime && $lastRecord->session_uptime) {
                // If session uptime is lower than previous session uptime, subscriber reconnected
                $prevUptime = self::parseRouterOSUptime($lastRecord->session_uptime);
                $currUptime = self::parseRouterOSUptime($sessionUptime);
                if ($prevUptime !== null && $currUptime !== null && $currUptime < $prevUptime) {
                    $isReset = true;
                }
            }

            if ($isReset) {
                // Counters reset to near-zero or new PPPoE session established.
                // Establish new baseline to prevent huge/negative deltas and avoid double counting after reconnect.
                $downloadDelta = 0;
                $uploadDelta = 0;
            } else {
                // Normal progressive transfer
                $downloadDelta = $rawTxBytes - $lastRecord->raw_tx_bytes;
                $uploadDelta = $rawRxBytes - $lastRecord->raw_rx_bytes;
            }
        }

        // Safety floor: Guarantee non-negative
        $downloadDelta = max(0, $downloadDelta);
        $uploadDelta = max(0, $uploadDelta);

        return DB::transaction(function () use (
            $customer,
            $router,
            $rawTxBytes,
            $rawRxBytes,
            $downloadDelta,
            $uploadDelta,
            $interfaceName,
            $sessionUptime,
            $recordedAt
        ) {
            $record = CustomerUsageRecord::create([
                'customer_id' => $customer->id,
                'router_id' => $router->id,
                'pppoe_username' => $customer->pppoe_username ?: 'unknown',
                'interface_name' => $interfaceName,
                'recorded_at' => $recordedAt,
                'raw_rx_bytes' => $rawRxBytes,
                'raw_tx_bytes' => $rawTxBytes,
                'download_delta' => $downloadDelta,
                'upload_delta' => $uploadDelta,
                'session_uptime' => $sessionUptime,
            ]);

            $dateString = $recordedAt->toDateString();

            // Find or create daily aggregate row
            $daily = CustomerDailyUsage::firstOrCreate(
                [
                    'customer_id' => $customer->id,
                    'usage_date' => $dateString,
                ],
                [
                    'router_id' => $router->id,
                    'download_bytes' => 0,
                    'upload_bytes' => 0,
                    'total_bytes' => 0,
                ]
            );

            if ($downloadDelta > 0 || $uploadDelta > 0) {
                $daily->download_bytes = (int) $daily->download_bytes + $downloadDelta;
                $daily->upload_bytes = (int) $daily->upload_bytes + $uploadDelta;
                $daily->total_bytes = (int) $daily->download_bytes + (int) $daily->upload_bytes;
                $daily->router_id = $router->id;
                $daily->save();
            }

            return $record;
        });
    }

    /**
     * Poll real PPPoE interface byte counters from a RouterOS device and record deltas.
     * Batches router API calls: 1 call for sessions, 1 call for interface counters.
     */
    public function collectFromRouter(Router $router): array
    {
        $client = $this->connectionService->getClient($router);
        if (! $client) {
            return [
                'success' => false,
                'router_id' => $router->id,
                'router_name' => $router->name,
                'message' => 'Router unreachable: '.($router->last_error ?: 'Connection timeout'),
                'processed' => 0,
            ];
        }

        try {
            // 1. Get all active PPPoE sessions
            $activeResp = $client->comm('/ppp/active/print');
            $sessions = $activeResp['data'] ?? [];

            if (empty($sessions)) {
                return [
                    'success' => true,
                    'router_id' => $router->id,
                    'router_name' => $router->name,
                    'message' => 'No active PPPoE sessions on router.',
                    'processed' => 0,
                ];
            }

            // 2. Fetch all interface counters in ONE batch call
            $ifaceResp = $client->comm('/interface/print');
            $interfaces = $ifaceResp['data'] ?? [];

            $ifaceMap = [];
            foreach ($interfaces as $iface) {
                $name = $iface['name'] ?? '';
                if ($name !== '') {
                    $ifaceMap[$name] = $iface;
                }
            }

            // 3. Match active sessions to database customers
            $sessionUsernames = array_filter(array_column($sessions, 'name'));
            $customers = Customer::whereIn('pppoe_username', $sessionUsernames)
                ->get()
                ->keyBy('pppoe_username');

            $processed = 0;
            $now = Carbon::now($this->getTimezone());

            foreach ($sessions as $session) {
                $username = $session['name'] ?? null;
                if (! $username || ! isset($customers[$username])) {
                    continue;
                }

                $customer = $customers[$username];
                $uptime = $session['uptime'] ?? null;

                // Match interface counter by dynamic session interface name
                // RouterOS PPPoE virtual interfaces are typically named "<pppoe-username>" or "pppoe-username"
                $candidates = [
                    "<pppoe-{$username}>",
                    "pppoe-{$username}",
                    $username,
                ];

                $matchedIface = null;
                foreach ($candidates as $cand) {
                    if (isset($ifaceMap[$cand])) {
                        $matchedIface = $ifaceMap[$cand];
                        break;
                    }
                }

                // Fallback: check interfaces matching pppoe-in type and username
                if (! $matchedIface) {
                    foreach ($interfaces as $iface) {
                        $name = $iface['name'] ?? '';
                        $type = $iface['type'] ?? '';
                        if ($type === 'pppoe-in' && stripos($name, $username) !== false) {
                            $matchedIface = $iface;
                            break;
                        }
                    }
                }

                if (! $matchedIface) {
                    continue;
                }

                // RouterOS convention:
                // rx-byte: received from client = customer Upload
                // tx-byte: transmitted to client = customer Download
                $rxBytes = isset($matchedIface['rx-byte']) ? (int) $matchedIface['rx-byte'] : (isset($matchedIface['rx_byte']) ? (int) $matchedIface['rx_byte'] : 0);
                $txBytes = isset($matchedIface['tx-byte']) ? (int) $matchedIface['tx-byte'] : (isset($matchedIface['tx_byte']) ? (int) $matchedIface['tx_byte'] : 0);

                try {
                    $this->recordCustomerUsage(
                        customer: $customer,
                        router: $router,
                        rawTxBytes: $txBytes,
                        rawRxBytes: $rxBytes,
                        interfaceName: $matchedIface['name'] ?? null,
                        sessionUptime: $uptime,
                        recordedAt: $now
                    );
                    $processed++;
                } catch (\Throwable $e) {
                    Log::warning("Failed to record usage for customer {$customer->id} ({$username}): {$e->getMessage()}");
                }
            }

            return [
                'success' => true,
                'router_id' => $router->id,
                'router_name' => $router->name,
                'message' => "Successfully processed {$processed} subscriber usage delta(s).",
                'processed' => $processed,
            ];

        } catch (\Throwable $e) {
            Log::error("Router {$router->name} usage collection exception: {$e->getMessage()}");

            return [
                'success' => false,
                'router_id' => $router->id,
                'router_name' => $router->name,
                'message' => 'Collection error: '.$e->getMessage(),
                'processed' => 0,
            ];
        }
    }

    /**
     * Collect usage from all online and configured MikroTik routers.
     */
    public function collectAllActiveRouters(): array
    {
        $routers = Router::withoutTenant()->where('is_active', true)->get();
        $results = [];
        $totalProcessed = 0;
        $tenantContext = app(TenantContext::class);

        foreach ($routers as $router) {
            $res = $tenantContext->runInTenantContext($router->tenant_id ?: 1, function () use ($router) {
                return $this->collectFromRouter($router);
            });
            $results[] = $res;
            $totalProcessed += ($res['processed'] ?? 0);
        }

        return [
            'total_routers' => $routers->count(),
            'total_processed' => $totalProcessed,
            'details' => $results,
        ];
    }

    /**
     * Get Today's persistent usage totals for a customer.
     * Uses SUM aggregation and prefix resilience so multiple daily records
     * or records with legacy datetime strings are completely and accurately aggregated.
     */
    public function getTodayUsage(Customer $customer, Carbon|string|null $date = null): array
    {
        $tz = $this->getTimezone();
        if (is_string($date)) {
            $date = Carbon::parse($date, $tz);
        }
        $date = $date ? $date->copy()->setTimezone($tz) : Carbon::now($tz);
        $dateString = $date->toDateString();

        $totals = CustomerDailyUsage::where('customer_id', $customer->id)
            ->where(function ($q) use ($dateString) {
                $q->where('usage_date', $dateString)
                    ->orWhere('usage_date', 'like', $dateString.'%');
            })
            ->selectRaw('COALESCE(SUM(download_bytes), 0) as total_dl, COALESCE(SUM(upload_bytes), 0) as total_ul, COALESCE(SUM(total_bytes), 0) as total_all')
            ->first();

        $dl = (int) ($totals?->total_dl ?? 0);
        $ul = (int) ($totals?->total_ul ?? 0);
        $total = (int) ($totals?->total_all ?: ($dl + $ul));

        return [
            'download_bytes' => $dl,
            'upload_bytes' => $ul,
            'total_bytes' => $total,
            'download_human' => $this->formatBytes($dl),
            'upload_human' => $this->formatBytes($ul),
            'total_human' => $this->formatBytes($total),
            'has_data' => ($dl > 0 || $ul > 0),
        ];
    }

    /**
     * Get Current Month's persistent usage totals for a customer.
     */
    public function getCurrentMonthUsage(Customer $customer, Carbon|string|null $date = null): array
    {
        $tz = $this->getTimezone();
        if (is_string($date)) {
            $date = Carbon::parse($date, $tz);
        }
        $date = $date ? $date->copy()->setTimezone($tz) : Carbon::now($tz);

        return $this->getMonthlyUsage($customer, (int) $date->year, (int) $date->month);
    }

    /**
     * Get Monthly persistent usage totals for any specific year and month.
     */
    public function getMonthlyUsage(Customer $customer, int $year, int $month): array
    {
        $totals = CustomerDailyUsage::where('customer_id', $customer->id)
            ->whereYear('usage_date', $year)
            ->whereMonth('usage_date', $month)
            ->selectRaw('COALESCE(SUM(download_bytes), 0) as total_dl, COALESCE(SUM(upload_bytes), 0) as total_ul, COALESCE(SUM(total_bytes), 0) as total_all')
            ->first();

        $dl = (int) ($totals?->total_dl ?? 0);
        $ul = (int) ($totals?->total_ul ?? 0);
        $total = (int) ($totals?->total_all ?: ($dl + $ul));

        return [
            'year' => $year,
            'month' => $month,
            'month_name' => Carbon::createFromDate($year, $month, 1)->format('F Y'),
            'download_bytes' => $dl,
            'upload_bytes' => $ul,
            'total_bytes' => $total,
            'download_human' => $this->formatBytes($dl),
            'upload_human' => $this->formatBytes($ul),
            'total_human' => $this->formatBytes($total),
            'has_data' => ($dl > 0 || $ul > 0),
        ];
    }

    /**
     * Get daily usage collection for a given month (ordered by date desc for tables).
     */
    public function getDailyUsageForMonth(Customer $customer, int $year, int $month): Collection
    {
        return CustomerDailyUsage::where('customer_id', $customer->id)
            ->whereYear('usage_date', $year)
            ->whereMonth('usage_date', $month)
            ->orderBy('usage_date', 'desc')
            ->get();
    }

    /**
     * Get Chart.js formatted daily trend data for a given month.
     * Groups multiple records per calendar day and fills missing days with 0.
     */
    public function getDailyUsageChartData(Customer $customer, int $year, int $month): array
    {
        $tz = $this->getTimezone();
        $startDate = Carbon::createFromDate($year, $month, 1, $tz)->startOfDay();
        $daysInMonth = $startDate->daysInMonth;

        $today = Carbon::now($tz)->startOfDay();
        $isCurrentMonth = ($today->year === $year && $today->month === $month);
        $maxDay = $isCurrentMonth ? $today->day : $daysInMonth;

        $dbRecords = CustomerDailyUsage::where('customer_id', $customer->id)
            ->whereYear('usage_date', $year)
            ->whereMonth('usage_date', $month)
            ->get()
            ->groupBy(function ($item) {
                return Carbon::parse($item->usage_date)->format('Y-m-d');
            })
            ->map(function ($dayRecords) {
                return [
                    'download_bytes' => (int) $dayRecords->sum('download_bytes'),
                    'upload_bytes' => (int) $dayRecords->sum('upload_bytes'),
                    'total_bytes' => (int) $dayRecords->sum('total_bytes'),
                ];
            });

        $labels = [];
        $downloadMb = [];
        $uploadMb = [];
        $totalMb = [];

        for ($day = 1; $day <= $maxDay; $day++) {
            $curr = Carbon::createFromDate($year, $month, $day, $tz);
            $key = $curr->format('Y-m-d');
            $labels[] = $curr->format('d M');

            $rec = $dbRecords->get($key);
            $dlBytes = $rec ? (int) $rec['download_bytes'] : 0;
            $ulBytes = $rec ? (int) $rec['upload_bytes'] : 0;

            // Convert to MB (with 2 decimal precision) for chart plotting
            $dlMbVal = round($dlBytes / (1024 * 1024), 2);
            $ulMbVal = round($ulBytes / (1024 * 1024), 2);

            $downloadMb[] = $dlMbVal;
            $uploadMb[] = $ulMbVal;
            $totalMb[] = round($dlMbVal + $ulMbVal, 2);
        }

        return [
            'labels' => $labels,
            'download_mb' => $downloadMb,
            'upload_mb' => $uploadMb,
            'total_mb' => $totalMb,
            'has_data' => array_sum($totalMb) > 0,
        ];
    }

    /**
     * Get distinct months where this customer has recorded usage data (for month dropdown selector).
     * 100% database-agnostic (works identically on SQLite, MySQL, and PostgreSQL).
     */
    public function getAvailableMonths(Customer $customer): array
    {
        $dates = CustomerDailyUsage::where('customer_id', $customer->id)
            ->orderByDesc('usage_date')
            ->pluck('usage_date');

        $records = $dates->map(function ($d) {
            return Carbon::parse($d)->format('Y-m');
        })->unique()->values()->toArray();

        // Always include current month
        $currentMonth = Carbon::now(self::TIMEZONE)->format('Y-m');
        if (! in_array($currentMonth, $records)) {
            array_unshift($records, $currentMonth);
        }

        $formatted = [];
        foreach ($records as $ym) {
            if (empty($ym)) {
                continue;
            }
            $parts = explode('-', $ym);
            if (count($parts) === 2) {
                $y = (int) $parts[0];
                $m = (int) $parts[1];
                $carbon = Carbon::createFromDate($y, $m, 1);
                $formatted[] = [
                    'value' => $ym,
                    'year' => $y,
                    'month' => $m,
                    'label' => $carbon->format('F Y'),
                ];
            }
        }

        return $formatted;
    }

    /**
     * Collect usage on-demand for a single subscriber.
     */
    public function collectForCustomer(Customer $customer): array
    {
        if (! $customer->router_id || empty($customer->pppoe_username)) {
            return [
                'success' => false,
                'message' => 'Subscriber has no router or PPPoE username configured.',
            ];
        }

        $router = $customer->router;
        if (! $router || ! $router->is_active) {
            return [
                'success' => false,
                'message' => 'Assigned router is inactive or offline.',
            ];
        }

        $client = $this->connectionService->getClient($router);
        if (! $client) {
            return [
                'success' => false,
                'message' => 'Router unreachable: '.($router->last_error ?: 'Connection timeout'),
            ];
        }

        try {
            $username = $customer->pppoe_username;

            // Query active PPPoE session
            $activeResp = $client->comm('/ppp/active/print', ['?name='.$username]);
            $session = $activeResp['data'][0] ?? null;
            if (! $session) {
                return [
                    'success' => false,
                    'message' => 'Subscriber is not currently connected (no active PPPoE session).',
                ];
            }

            $uptime = $session['uptime'] ?? null;

            /** @var PPPoEService $pppoeService */
            $pppoeService = app(PPPoEService::class);
            $iface = $pppoeService->findDynamicInterface($client, $username);

            if (! $iface) {
                return [
                    'success' => false,
                    'message' => "Dynamic interface not found for subscriber {$username}.",
                ];
            }

            $rxBytes = (int) ($iface['rx_byte'] ?? ($iface['rx-byte'] ?? ($iface['rx_bytes'] ?? 0)));
            $txBytes = (int) ($iface['tx_byte'] ?? ($iface['tx-byte'] ?? ($iface['tx_bytes'] ?? 0)));

            $now = Carbon::now($this->getTimezone());
            $record = $this->recordCustomerUsage(
                customer: $customer,
                router: $router,
                rawTxBytes: $txBytes,
                rawRxBytes: $rxBytes,
                interfaceName: $iface['name'] ?? null,
                sessionUptime: $uptime,
                recordedAt: $now
            );

            return [
                'success' => true,
                'message' => 'Usage successfully updated from RouterOS interface '.($iface['name'] ?? ''),
                'record' => $record,
            ];
        } catch (\Throwable $e) {
            Log::error("Single subscriber usage collection error for {$customer->code}: {$e->getMessage()}");

            return [
                'success' => false,
                'message' => 'Collection error: '.$e->getMessage(),
            ];
        }
    }

    /**
     * Determine customer accounting configuration and data availability status.
     * Complies with STEP 7:
     * 1. Real usage available
     * 2. Accounting just started / baseline exists but no delta yet
     * 3. Router/API unavailable (honest offline/stale state)
     * 4. Subscriber has no RouterOS mapping ("Not Configured / No Usage Data Available")
     */
    public function getAccountingStatus(Customer $customer): array
    {
        if (! $customer->router_id || empty($customer->pppoe_username) || $customer->connection_type !== 'pppoe') {
            return [
                'state' => 'not_configured',
                'badge_class' => 'badge-neutral',
                'label' => 'Not Configured',
                'message' => 'Subscriber has no PPPoE username or assigned RouterOS device configured for automated traffic accounting.',
                'can_sync' => false,
                'last_synced_human' => null,
            ];
        }

        $router = $customer->router;
        if (! $router || ! $router->is_active || $router->status === 'offline') {
            $lastRecord = CustomerUsageRecord::where('customer_id', $customer->id)->latest('recorded_at')->first();

            return [
                'state' => 'router_offline',
                'badge_class' => 'badge-warning',
                'label' => 'Router Offline',
                'message' => 'Assigned MikroTik router is offline or unreachable. Displaying persisted accounting records.',
                'can_sync' => false,
                'last_synced_human' => $lastRecord?->recorded_at?->diffForHumans(),
            ];
        }

        $lastRecord = CustomerUsageRecord::where('customer_id', $customer->id)->latest('recorded_at')->first();

        if (! $lastRecord) {
            return [
                'state' => 'awaiting_baseline',
                'badge_class' => 'badge-info',
                'label' => 'Awaiting Baseline',
                'message' => 'Traffic accounting is enabled. Baseline reading will be established on the next collection cycle.',
                'can_sync' => true,
                'last_synced_human' => null,
            ];
        }

        $hasData = CustomerDailyUsage::where('customer_id', $customer->id)
            ->where('total_bytes', '>', 0)
            ->exists();

        if (! $hasData) {
            return [
                'state' => 'baseline_established',
                'badge_class' => 'badge-info',
                'label' => 'Baseline Active (0 B)',
                'message' => 'Initial baseline counter recorded. Awaiting subscriber traffic transfer.',
                'can_sync' => true,
                'last_synced_human' => $lastRecord->recorded_at->diffForHumans(),
            ];
        }

        return [
            'state' => 'active',
            'badge_class' => 'badge-success',
            'label' => 'Accounting Active',
            'message' => 'Real RouterOS byte accounting active.',
            'can_sync' => true,
            'last_synced_human' => $lastRecord->recorded_at->diffForHumans(),
            'interface_name' => $lastRecord->interface_name,
        ];
    }

    /**
     * Parse RouterOS uptime strings (e.g., '1w2d3h4m5s', '1h54m6s', '37m56s', '45s') into seconds.
     */
    public static function parseRouterOSUptime(?string $uptime): ?int
    {
        if (! $uptime || ! is_string($uptime)) {
            return null;
        }

        $uptime = trim($uptime);

        if (preg_match('/^(?:(\d+)w)?(?:(\d+)d)?(?:(\d+)h)?(?:(\d+)m)?(?:(\d+)s)?$/i', $uptime, $matches)) {
            $weeks = ! empty($matches[1]) ? (int) $matches[1] : 0;
            $days = ! empty($matches[2]) ? (int) $matches[2] : 0;
            $hours = ! empty($matches[3]) ? (int) $matches[3] : 0;
            $minutes = ! empty($matches[4]) ? (int) $matches[4] : 0;
            $secs = ! empty($matches[5]) ? (int) $matches[5] : 0;

            if ($weeks > 0 || $days > 0 || $hours > 0 || $minutes > 0 || $secs > 0) {
                return ($weeks * 604800) + ($days * 86400) + ($hours * 3600) + ($minutes * 60) + $secs;
            }
        }

        return null;
    }

    /**
     * Format raw byte integers into human-readable string (B, KB, MB, GB, TB).
     */
    public function formatBytes(int|float $bytes, int $precision = 2): string
    {
        $bytes = (float) $bytes;
        if ($bytes <= 0) {
            return '0 B';
        }

        $units = ['B', 'KB', 'MB', 'GB', 'TB', 'PB'];
        $power = min((int) floor(log($bytes, 1024)), count($units) - 1);
        $value = $bytes / pow(1024, $power);

        return number_format($value, $power === 0 ? 0 : $precision).' '.$units[$power];
    }
}
