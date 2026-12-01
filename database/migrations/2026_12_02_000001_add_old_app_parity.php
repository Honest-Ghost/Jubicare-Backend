<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Old-app parity (client's previous mobile app):
 * - Requisition lines carry a dosage form and dosage (mg), and may name a medicine that is not in
 *   the master list (medicine_id NULL + custom_medicine_name).
 * - Field staff self check-in ("My Attendance"): one row per user per day, with a selfie and an
 *   optional GPS tag.
 * - Terms and Conditions acceptance on first sign-in (users.terms_accepted_at).
 * - Camp activity venue (activities.venue); the camp date may now be chosen (not only today).
 *
 * Each step checks what already exists, so a partly applied run can simply be re-run.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'terms_accepted_at')) {
            DB::statement('ALTER TABLE users ADD COLUMN terms_accepted_at DATETIME(3) NULL AFTER last_login_at');
        }
        if (! Schema::hasColumn('activities', 'venue')) {
            DB::statement('ALTER TABLE activities ADD COLUMN venue VARCHAR(200) NULL AFTER topic');
        }
        // One change per statement: TiDB (MySQL-compatible, used by the free test environment)
        // cannot refer to a column added earlier in the same ALTER (AFTER dosage_form).
        if (! Schema::hasColumn('medicine_request_items', 'custom_medicine_name')) {
            DB::statement('ALTER TABLE medicine_request_items MODIFY medicine_id BIGINT UNSIGNED NULL');
            DB::statement('ALTER TABLE medicine_request_items ADD COLUMN custom_medicine_name VARCHAR(100) NULL AFTER medicine_id');
        }
        if (! Schema::hasColumn('medicine_request_items', 'dosage_form')) {
            DB::statement('ALTER TABLE medicine_request_items ADD COLUMN dosage_form VARCHAR(20) NULL AFTER quantity');
        }
        if (! Schema::hasColumn('medicine_request_items', 'dosage_mg')) {
            DB::statement('ALTER TABLE medicine_request_items ADD COLUMN dosage_mg DECIMAL(9,2) NULL AFTER dosage_form');
        }
        if (! Schema::hasTable('staff_checkins')) {
            DB::statement('CREATE TABLE staff_checkins (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                partner_id BIGINT UNSIGNED NOT NULL,
                user_id BIGINT UNSIGNED NOT NULL,
                check_date DATE NOT NULL,
                checked_in_at DATETIME(3) NOT NULL,
                photo_attachment_id BIGINT UNSIGNED NULL,
                latitude DECIMAL(9,6) NULL,
                longitude DECIMAL(9,6) NULL,
                UNIQUE KEY uq_checkin_user_date (user_id, check_date),
                CONSTRAINT fk_checkin_partner FOREIGN KEY (partner_id) REFERENCES partners(id),
                CONSTRAINT fk_checkin_user FOREIGN KEY (user_id) REFERENCES users(id),
                CONSTRAINT fk_checkin_photo FOREIGN KEY (photo_attachment_id) REFERENCES attachments(id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_checkins');
        if (Schema::hasColumn('users', 'terms_accepted_at')) {
            DB::statement('ALTER TABLE users DROP COLUMN terms_accepted_at');
        }
        if (Schema::hasColumn('activities', 'venue')) {
            DB::statement('ALTER TABLE activities DROP COLUMN venue');
        }
        if (Schema::hasColumn('medicine_request_items', 'dosage_form')) {
            DB::table('medicine_request_items')->whereNull('medicine_id')->delete();
            DB::statement('ALTER TABLE medicine_request_items
                DROP COLUMN dosage_mg, DROP COLUMN dosage_form, DROP COLUMN custom_medicine_name,
                MODIFY medicine_id BIGINT UNSIGNED NOT NULL');
        }
    }
};
