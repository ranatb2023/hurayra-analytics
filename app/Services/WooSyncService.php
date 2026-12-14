<?php

namespace App\Services;

use App\Support\Clock;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

/**
 * Incremental, READ-ONLY sync from the live WooCommerce database.
 *
 * Runs the very queries the CSV path is built on (database/export/
 * 04-export-with-net-revenue.sql and 05-export-status-history.sql), so a
 * synced row and an uploaded row are the same row. Each run reads only what
 * changed since the last one: orders and subscriptions by `date_updated_gmt`,
 * status notes by `comment_date_gmt`.
 *
 * Nothing is ever written to WooCommerce. The connection should use a
 * SELECT-only MySQL user, and every session is additionally set READ ONLY
 * before the first query, so even a misconfigured user cannot write through
 * this class.
 */
class WooSyncService
{
    public const ORDERS_SQL = 'database/export/04-export-with-net-revenue.sql';

    public const NOTES_SQL = 'database/export/05-export-status-history.sql';

    public const SURVEYS_SQL = 'database/export/07-export-cancellation-form.sql';

    /** The cancellation form is re-read in full, so at most this often. */
    public const SURVEYS_EVERY_SECONDS = 3600;

    /**
     * sync_state keys for the cancellation form: when it was last read, how
     * that went (ok, failed, missing = the store plugin is not installed),
     * the error, and how many rows it had.
     */
    public const SURVEYS_CHECKED_AT = 'cancel_surveys_checked_at';

    public const SURVEYS_STATUS = 'cancel_surveys_status';

    public const SURVEYS_ERROR = 'cancel_surveys_error';

    public const SURVEYS_ROWS = 'cancel_surveys_rows';

    public function __construct(
        private readonly CsvImportService $records,
        private readonly StatusHistoryImportService $history,
        private readonly CancellationSurveyImportService $surveys,
    ) {}

    public function isConfigured(): bool
    {
        return (bool) config('woocommerce.enabled');
    }

    /**
     * Pull everything changed since the last sync (or everything, on the
     * first run or with $full) and upsert it.
     *
     * The cancellation form is read too (hourly, or on a full read); its
     * failure is recorded but never fails the orders sync.
     *
     * @return array{records:int, changes:int, surveys:?int, since:?string, synced_at:string}
     */
    public function sync(bool $full = false): array
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('WooCommerce sync is not configured: set WC_API_URL, WC_API_KEY and WC_API_SECRET (or WC_DB_HOST, WC_DB_NAME, WC_DB_USER and WC_DB_PASS).');
        }

        // Taken before reading, so anything updated during the run is picked
        // up next time rather than lost.
        $startedAt = Clock::gmt(Clock::now());
        // A migration that adds a synced column sets full_sync_requested, so
        // the next scheduled run backfills every row without anyone having
        // to run `woo:sync --full` by hand after a deploy.
        $requested = $this->fullSyncRequested();
        $since = $full || $requested ? null : $this->since();

        try {
            $records = $this->syncRecords($since);
            $changes = $this->syncStatusNotes($since);
        } catch (Throwable $e) {
            $this->putState('last_sync_status', 'failed');
            $this->putState('last_sync_error', $e->getMessage());

            throw $e;
        }

        $this->putState('last_sync_at', $startedAt);
        $this->putState('last_sync_status', 'ok');
        $this->putState('last_sync_error', null);
        $this->putState('last_sync_rows', (string) ($records + $changes));

        if ($since === null && $requested) {
            DB::table('sync_state')->where('key', self::FULL_SYNC_REQUESTED)->delete();
        }

        $surveys = $this->syncCancellationSurveys($since === null);

        return ['records' => $records, 'changes' => $changes, 'surveys' => $surveys, 'since' => $since, 'synced_at' => $startedAt];
    }

    /**
     * Every cancellation form row, shaped like the CSV export.
     *
     * @return iterable<int, array<string, mixed>>
     */
    public function fetchCancellationSurveys(): iterable
    {
        if ($this->usesApi()) {
            return $this->api()->cancelSurveys();
        }

        return $this->select($this->load(self::SURVEYS_SQL));
    }

    /** True once the cancellation form has been read from the store successfully. */
    public function surveysSynced(): bool
    {
        return DB::table('sync_state')->where('key', self::SURVEYS_STATUS)->value('value') === 'ok';
    }

    /**
     * Read the whole cancellation form and make the table match it.
     *
     * @return int|null rows read; null when skipped or the read failed
     */
    private function syncCancellationSurveys(bool $force): ?int
    {
        $checked = DB::table('sync_state')->where('key', self::SURVEYS_CHECKED_AT)->value('value');

        if (! $force && $checked !== null
            && Clock::toLocal((string) $checked)->addSeconds(self::SURVEYS_EVERY_SECONDS)->isAfter(Clock::now())) {
            return null;
        }

        $this->putState(self::SURVEYS_CHECKED_AT, Clock::gmt(Clock::now()));

        try {
            $rows = [];

            foreach ($this->fetchCancellationSurveys() as $raw) {
                $raw = array_change_key_case((array) $raw, CASE_LOWER);
                $row = $this->surveys->normaliseRow(array_values($raw), array_flip(array_keys($raw)), null);

                if ($row !== null) {
                    $rows[$row['source_key']] = $row;
                }
            }

            $count = $this->surveys->replaceAll($rows);
        } catch (WooEndpointMissing) {
            $this->putState(self::SURVEYS_STATUS, 'missing');
            $this->putState(self::SURVEYS_ERROR, 'The store does not have the cancellation survey endpoint yet: install wordpress/mu-plugins/hurayra-dashboard-cancel-surveys.php. Until then, upload the CSV.');

            return null;
        } catch (Throwable $e) {
            report($e);
            $this->putState(self::SURVEYS_STATUS, 'failed');
            $this->putState(self::SURVEYS_ERROR, $e->getMessage());

            return null;
        }

        $this->putState(self::SURVEYS_STATUS, 'ok');
        $this->putState(self::SURVEYS_ERROR, null);
        $this->putState(self::SURVEYS_ROWS, (string) $count);

        return $count;
    }

    /**
     * Orders and subscriptions changed since $since, as rows shaped exactly
     * like the CSV export (one associative array per row).
     *
     * @return iterable<int, array<string, mixed>>
     */
    public function fetchOrders(?string $since): iterable
    {
        if ($this->usesApi()) {
            return $this->api()->orders($since);
        }

        return $this->select($this->ordersSql($since !== null), $since !== null ? [$since] : []);
    }

    /**
     * Subscription status-change notes written since $since.
     *
     * @return iterable<int, array<string, mixed>>
     */
    public function fetchStatusNotes(?string $since): iterable
    {
        if ($this->usesApi()) {
            return $this->api()->statusNotes($since);
        }

        return $this->select($this->notesSql($since !== null), $since !== null ? [$since] : []);
    }

    /** The orders export query, with this store's prefix and an optional "changed since" bound. */
    public function ordersSql(bool $incremental): string
    {
        $sql = $this->load(self::ORDERS_SQL);
        $where = "WHERE o.type IN ('shop_order', 'shop_subscription')";

        if (! str_contains($sql, $where)) {
            throw new RuntimeException('The orders export query no longer has the WHERE clause the sync extends.');
        }

        return $incremental ? str_replace($where, $where."\n  AND o.date_updated_gmt > ?", $sql) : $sql;
    }

    /** The status-history export query, prefixed, with an optional "written since" bound. */
    public function notesSql(bool $incremental): string
    {
        $sql = $this->load(self::NOTES_SQL);
        $where = "WHERE c.comment_type = 'order_note'";

        if (! str_contains($sql, $where)) {
            throw new RuntimeException('The status history query no longer has the WHERE clause the sync extends.');
        }

        return $incremental ? str_replace($where, $where."\n  AND c.comment_date_gmt > ?", $sql) : $sql;
    }

    /**
     * Orders in WooCommerce right now, as WP Admin's "All" counts them before
     * it hides anything: every order that is not deleted or a draft. Null
     * when the sync is not configured or the database cannot be reached.
     */
    public function sourceOrderCount(): ?int
    {
        if (! $this->isConfigured()) {
            return null;
        }

        try {
            if ($this->usesApi()) {
                return $this->api()->orderCount();
            }

            $p = $this->prefix();
            $row = $this->select(
                "SELECT COUNT(*) AS n FROM {$p}wc_orders WHERE type = 'shop_order'"
                ." AND status NOT IN ('trash', 'draft', 'checkout-draft', 'auto-draft')",
            );

            return (int) ($row[0]['n'] ?? 0);
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Live row counts per type and status, for the Data Health reconciliation.
     *
     * @return array<string, array<string, int>>|null
     */
    public function sourceStatusCounts(): ?array
    {
        if (! $this->isConfigured()) {
            return null;
        }

        try {
            if ($this->usesApi()) {
                return $this->api()->statusCounts();
            }

            $p = $this->prefix();
            $counts = [];

            foreach ($this->select(
                "SELECT type, status, COUNT(*) AS n FROM {$p}wc_orders"
                ." WHERE type IN ('shop_order', 'shop_subscription') GROUP BY type, status ORDER BY type, status",
            ) as $r) {
                $status = (string) $r['status'];
                $counts[(string) $r['type']][str_starts_with($status, 'wc-') ? substr($status, 3) : $status] = (int) $r['n'];
            }

            return $counts;
        } catch (Throwable) {
            return null;
        }
    }

    /** @return int records upserted */
    private function syncRecords(?string $since): int
    {
        $buffer = [];
        $count = 0;
        $index = null;

        foreach ($this->fetchOrders($since) as $row) {
            $row = array_change_key_case((array) $row, CASE_LOWER);
            $index ??= array_flip(array_keys($row));

            $record = $this->records->normaliseRow(array_values($row), $index, null);

            if ($record === null) {
                continue;
            }

            $buffer[] = $record;

            if (count($buffer) >= 500) {
                $this->records->upsert($buffer);
                $count += count($buffer);
                $buffer = [];
            }
        }

        if ($buffer !== []) {
            $this->records->upsert($buffer);
            $count += count($buffer);
        }

        return $count;
    }

    /** @return int status changes upserted */
    private function syncStatusNotes(?string $since): int
    {
        $changes = [];
        $index = null;

        foreach ($this->fetchStatusNotes($since) as $row) {
            $row = array_change_key_case((array) $row, CASE_LOWER);
            $index ??= array_flip(array_keys($row));

            $change = $this->history->normaliseRow(array_values($row), $index, null);

            if ($change !== null) {
                $changes[] = $change;
            }
        }

        return $changes === [] ? 0 : $this->history->upsert($changes);
    }

    /** True when the REST API is configured; it then takes precedence over the database. */
    public function usesApi(): bool
    {
        return WooApiSource::isConfigured();
    }

    private function api(): WooApiSource
    {
        return $this->apiSource ??= app(WooApiSource::class);
    }

    private ?WooApiSource $apiSource = null;

    /** sync_state key: set (by a migration) to make the next sync a full read. */
    public const FULL_SYNC_REQUESTED = 'full_sync_requested';

    private function fullSyncRequested(): bool
    {
        return DB::table('sync_state')->where('key', self::FULL_SYNC_REQUESTED)->exists();
    }

    /** When to read from: the last sync, less a small overlap. Null = read everything. */
    private function since(): ?string
    {
        $last = DB::table('sync_state')->where('key', 'last_sync_at')->value('value');

        if ($last === null) {
            return null;
        }

        return Clock::gmt(Clock::toLocal((string) $last)->subSeconds((int) config('woocommerce.overlap_seconds', 300)));
    }

    /**
     * Run a SELECT on the WooCommerce connection, in a READ ONLY session.
     *
     * @return array<int, array<string, mixed>>
     */
    private function select(string $sql, array $bindings = []): array
    {
        $db = $this->connection();

        return array_map(fn ($r) => (array) $r, $db->select($sql, $bindings));
    }

    private function connection(): Connection
    {
        $db = DB::connection('woocommerce');

        if ($db->getDriverName() === 'mysql') {
            // Belt and braces on top of a SELECT-only user.
            $db->unprepared('SET SESSION TRANSACTION READ ONLY');
        }

        return $db;
    }

    /** A query file, comments stripped, with this store's table prefix. */
    private function load(string $path): string
    {
        $lines = array_filter(
            explode("\n", (string) file_get_contents(base_path($path))),
            fn (string $l) => ! str_starts_with(ltrim($l), '--'),
        );

        $sql = rtrim(trim(implode("\n", $lines)), ';');

        return preg_replace('/\bwp_(?=[a-z])/', $this->prefix(), $sql);
    }

    private function prefix(): string
    {
        $prefix = (string) config('woocommerce.table_prefix', 'wp_');

        // Interpolated into SQL, so only what a table prefix can contain.
        if (! preg_match('/^[A-Za-z0-9_]*$/', $prefix)) {
            throw new RuntimeException('WC_TABLE_PREFIX may only contain letters, digits and underscores.');
        }

        return $prefix;
    }

    private function putState(string $key, ?string $value): void
    {
        $now = Clock::gmt(Clock::now());

        DB::table('sync_state')->upsert(
            [['key' => $key, 'value' => $value, 'created_at' => $now, 'updated_at' => $now]],
            ['key'],
            ['value', 'updated_at'],
        );
    }
}
