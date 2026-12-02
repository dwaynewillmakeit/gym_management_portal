<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('memberships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('clients');
            // Null for legacy memberships created from old payment records (plan unknown).
            $table->foreignId('membership_plan_id')->nullable()->constrained('membership_plans')->restrictOnDelete();

            // Snapshot of the plan terms at purchase, so later plan edits never change history.
            $table->string('plan_name', 100);
            $table->string('duration_unit', 10)->nullable();
            $table->unsignedSmallInteger('duration_value')->nullable();
            $table->decimal('standard_price', 10, 2)->nullable();
            $table->decimal('agreed_price', 10, 2);
            $table->string('price_override_reason', 500)->nullable();

            // Inclusive calendar dates in the gym's timezone.
            $table->date('start_date');
            $table->date('end_date');
            $table->boolean('end_date_adjusted')->default(false);
            // First day the membership counts as "expiring soon" (end_date minus the warning days).
            $table->date('warn_from_date');

            $table->string('source', 10); // purchase | renewal | legacy
            // Guards against double submission of the same purchase form.
            $table->string('idempotency_key', 64)->nullable()->unique();

            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users');
            $table->string('cancellation_reason', 500)->nullable();

            $table->foreignId('created_by')->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->timestamps();

            $table->index(['client_id', 'start_date', 'end_date']);
            $table->index(['end_date', 'cancelled_at']);
            $table->index(['start_date', 'cancelled_at']);
            $table->index(['source', 'created_at']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('memberships');
    }
};
