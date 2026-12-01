<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The handoff DDL (database/sql/schema.mysql.sql = ../Jubicare/docs/handoff/schema.mysql.sql) is the
 * single source of truth for the domain tables, so it is loaded verbatim instead of being re-typed
 * as Blueprint code. CREATE DATABASE / USE are stripped: the connection already picks the database.
 */
return new class extends Migration
{
    public function up(): void
    {
        $sql = file_get_contents(database_path('sql/schema.mysql.sql'));
        $sql = preg_replace('/^\s*(CREATE DATABASE|USE)\b[^;]*;\s*$/mi', '', $sql);

        DB::unprepared($sql);
    }

    public function down(): void
    {
        $sql = file_get_contents(database_path('sql/schema.mysql.sql'));
        preg_match_all('/CREATE TABLE\s+`?(\w+)`?/i', $sql, $m);

        DB::statement('SET FOREIGN_KEY_CHECKS = 0');
        foreach (array_reverse($m[1]) as $table) {
            DB::statement("DROP TABLE IF EXISTS `{$table}`");
        }
        DB::statement('SET FOREIGN_KEY_CHECKS = 1');
    }
};
