<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Data-preserving: every existing client keeps all values and becomes "active".
 *
 * - email becomes optional (the unique index stays, so a given email is still unique).
 * - The old initial-measurement columns become nullable: new clients store their
 *   measurements in body_assessments. Existing values are kept for at least one
 *   release (decisions R9) and copied by `assessments:backfill-legacy`.
 * - Manual Active / Inactive status with who/when/why (decisions C27).
 */
return new class extends Migration
{
    private const LEGACY_MEASUREMENTS = ['bmi', 'bone', 'muscle', 'fat', 'water'];

    public function up()
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->string('email')->nullable()->change();
            foreach (self::LEGACY_MEASUREMENTS as $column) {
                $table->string($column)->nullable()->change();
            }
        });

        Schema::table('clients', function (Blueprint $table) {
            $table->string('status', 10)->default('active')->after('name')->index();
            $table->timestamp('status_changed_at')->nullable()->after('status');
            $table->foreignId('status_changed_by')->nullable()->after('status_changed_at')->constrained('users');
            $table->string('inactive_reason', 255)->nullable()->after('status_changed_by');
        });
    }

    public function down()
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->dropConstrainedForeignId('status_changed_by');
            $table->dropIndex(['status']);
            $table->dropColumn(['status', 'status_changed_at', 'inactive_reason']);
        });
        // email and the legacy measurement columns stay nullable: restoring NOT NULL
        // would fail once clients without them exist.
    }
};
