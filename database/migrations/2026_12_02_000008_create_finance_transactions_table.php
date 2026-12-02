<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Other income and expenses (MVP 03), single-entry (R21). Membership payments
 * stay in payment_records and are combined with these in the summary.
 */
return new class extends Migration
{
    public function up()
    {
        Schema::create('finance_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('type', 10); // income | expense
            $table->foreignId('finance_category_id')->constrained('finance_categories');
            $table->date('occurred_on');
            $table->decimal('amount', 10, 2);
            $table->string('method', 20)->nullable();
            $table->string('party', 150)->nullable(); // payer (income) or payee (expense)
            $table->string('reference', 100)->nullable();
            $table->string('description', 255);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->foreignId('deleted_by')->nullable()->constrained('users');
            $table->softDeletes();
            $table->timestamps();

            $table->index(['type', 'occurred_on']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('finance_transactions');
    }
};
