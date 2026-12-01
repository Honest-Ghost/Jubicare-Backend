<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Bytes for the "database" filesystem disk (UPLOADS_DISK=database), used where the server disk is
 * wiped on restart (Render free tier). Unused on hosts with a persistent disk.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('stored_files')) {
            DB::statement('CREATE TABLE stored_files (
                path VARCHAR(255) NOT NULL PRIMARY KEY,
                contents LONGBLOB NOT NULL,
                size_bytes INT UNSIGNED NOT NULL,
                created_at DATETIME(3) NOT NULL,
                updated_at DATETIME(3) NOT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('stored_files');
    }
};
