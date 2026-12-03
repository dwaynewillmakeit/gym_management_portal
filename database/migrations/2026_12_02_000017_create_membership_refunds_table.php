<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Membership refunds (MVP 13, C66–C67): at most one per membership, recorded
 * when the membership is cancelled, up to the amount paid. A refund reduces
 * membership revenue on its refund date. Refunds are never edited or deleted.
 */
return new class extends Migration
{
    public function up()
    {
        Schema::create('membership_refunds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('membership_id')->unique()->constrained('memberships');
            $table->foreignId('payment_record_id')->constrained('payment_records');
            $table->foreignId('client_id')->constrained('clients');
            $table->decimal('amount', 10, 2);
            $table->date('refunded_on');
            $table->string('method', 20)->nullable();
            $table->string('reference', 100)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->timestamps();

            $table->index('refunded_on');
        });
    }

    public function down()
    {
        Schema::dropIfExists('membership_refunds');
    }
};
