<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Additive only: existing payment rows keep every value. membership_id stays
 * null for legacy payments until the memberships:backfill-legacy command
 * links them. The unique index means a membership has at most one payment.
 */
return new class extends Migration
{
    public function up()
    {
        Schema::table('payment_records', function (Blueprint $table) {
            $table->foreignId('membership_id')->nullable()->after('client_id')->unique()->constrained('memberships');
            $table->string('method', 20)->nullable()->after('amount');
            $table->string('reference', 100)->nullable()->after('method');
            $table->text('notes')->nullable()->after('reference');
            $table->index('date_paid');
        });
    }

    public function down()
    {
        Schema::table('payment_records', function (Blueprint $table) {
            $table->dropIndex(['date_paid']);
            $table->dropConstrainedForeignId('membership_id');
            $table->dropColumn(['method', 'reference', 'notes']);
        });
    }
};
