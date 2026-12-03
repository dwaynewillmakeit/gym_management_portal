<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Client message log (MVP 14, R53): every email sent or failed and every
 * WhatsApp link opened by staff. Rows are never edited or deleted.
 */
return new class extends Migration
{
    public function up()
    {
        Schema::create('client_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('clients');
            $table->foreignId('membership_id')->nullable()->constrained('memberships');
            $table->string('type', 20);     // receipt | progress | reminder | message
            $table->string('channel', 20);  // email | whatsapp
            $table->string('recipient', 255);
            $table->string('subject', 150)->nullable();
            $table->text('body');
            $table->string('attachment', 150)->nullable();
            $table->string('status', 20);   // sent | failed | opened
            $table->string('error', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->timestamps();

            $table->index(['client_id', 'created_at']);
            $table->index(['membership_id', 'type']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('client_messages');
    }
};
