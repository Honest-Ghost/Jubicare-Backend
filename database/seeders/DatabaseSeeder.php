<?php

namespace Database\Seeders;

use App\Support\Dates;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Demo data: loads database/sql/seed.sql (= ../Jubicare/docs/handoff/seed.sql, synthetic only), then
 *  1. sets every account's password to the demo password (Argon2id),
 *  2. shifts all dates so the seed's "today" becomes the real today (Asia/Kolkata),
 *  3. writes placeholder SVGs for the seed attachments so /files/:id streams something.
 * Never run against a database holding real data (it refuses outside local/testing, unless a
 * throwaway test server opts in with ALLOW_DEMO_SEED=true).
 */
class DatabaseSeeder extends Seeder
{
    public const DEMO_PASSWORD = 'Demo@1234';

    public function run(): void
    {
        if (! app()->environment(['local', 'testing']) && ! config('jubicare.allow_demo_seed')) {
            throw new RuntimeException('The demo seed only runs with APP_ENV=local or testing (or ALLOW_DEMO_SEED=true).');
        }

        $sql = file_get_contents(database_path('sql/seed.sql'));
        $seedToday = $this->seedToday($sql);
        DB::unprepared(preg_replace('/^\s*USE\b[^;]*;\s*$/mi', '', $sql));

        // Cheaper Argon2id cost in tests only; production-strength defaults otherwise.
        $hash = app()->environment('testing')
            ? password_hash(self::DEMO_PASSWORD, PASSWORD_ARGON2ID, ['memory_cost' => 1024, 'time_cost' => 1, 'threads' => 1])
            : password_hash(self::DEMO_PASSWORD, PASSWORD_ARGON2ID);
        DB::table('users')->update(['password_hash' => $hash]);

        $this->shiftDates((int) round((strtotime(Dates::today()) - strtotime($seedToday)) / 86400));
        $this->writePlaceholders();
    }

    /** The seed is generated relative to its export day = the latest date that appears in it. */
    private function seedToday(string $sql): string
    {
        preg_match_all("/'(\d{4}-\d{2}-\d{2})/", $sql, $m);

        return max($m[1]);
    }

    /**
     * Adds $days to every DATE/DATETIME/TIMESTAMP column of every seeded table. Rows are updated
     * in date order away from the shift direction so per-day unique keys never collide mid-update.
     */
    private function shiftDates(int $days): void
    {
        if ($days === 0) {
            return;
        }
        $columns = DB::table('information_schema.columns')
            ->where('table_schema', DB::getDatabaseName())
            ->whereIn('data_type', ['date', 'datetime', 'timestamp'])
            ->whereNotIn('table_name', ['migrations', 'personal_access_tokens', 'refresh_tokens', 'captcha_challenges'])
            ->get(['table_name as t', 'column_name as c']);

        $order = $days > 0 ? 'DESC' : 'ASC';
        DB::statement('SET FOREIGN_KEY_CHECKS = 0');
        foreach ($columns as $col) {
            DB::update("UPDATE `{$col->t}` SET `{$col->c}` = DATE_ADD(`{$col->c}`, INTERVAL ? DAY) WHERE `{$col->c}` IS NOT NULL ORDER BY `{$col->c}` {$order}", [$days]);
        }
        DB::statement('SET FOREIGN_KEY_CHECKS = 1');
    }

    private function writePlaceholders(): void
    {
        $disk = Storage::disk(config('jubicare.uploads.disk'));
        foreach (DB::table('attachments')->get(['id', 'kind', 'storage_key']) as $a) {
            if ($disk->exists($a->storage_key)) {
                continue;
            }
            $label = htmlspecialchars(str_replace('_', ' ', $a->kind).' #'.$a->id, ENT_XML1);
            $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="320" height="200" viewBox="0 0 320 200">'
                .'<rect width="320" height="200" fill="#E8EEF7"/>'
                .'<text x="160" y="105" font-family="sans-serif" font-size="16" fill="#0B4F9E" text-anchor="middle">'.$label.'</text></svg>';
            $disk->put($a->storage_key, $svg);
            DB::table('attachments')->where('id', $a->id)->update(['size_bytes' => strlen($svg)]);
        }
    }
}
