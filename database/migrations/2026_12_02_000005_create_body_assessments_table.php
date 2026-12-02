<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One numeric history of a client's body measurements (decisions C26, C29).
 * Units: weight, muscle, bone in lb; waist, thigh, leg, arm, bust in inches;
 * body_fat and water in %. Every measurement is optional.
 *
 * legacy_source / legacy_id point at the row the assessment was copied from
 * ("client_initial" = clients.id, "progress_report" = progress_reports.id);
 * the unique index makes the backfill idempotent. legacy_unparsed keeps the
 * original text of values that could not be converted.
 */
return new class extends Migration
{
    public function up()
    {
        Schema::create('body_assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('clients');
            $table->date('assessed_on');
            $table->boolean('is_initial')->default(false);

            $table->decimal('weight', 6, 2)->nullable();
            $table->decimal('bmi', 5, 2)->nullable();
            $table->decimal('body_fat', 5, 2)->nullable();
            $table->decimal('muscle', 6, 2)->nullable();
            $table->decimal('bone', 5, 2)->nullable();
            $table->decimal('water', 5, 2)->nullable();
            $table->decimal('waist', 5, 2)->nullable();
            $table->decimal('thigh', 5, 2)->nullable();
            $table->decimal('leg', 5, 2)->nullable();
            $table->decimal('arm', 5, 2)->nullable();
            $table->decimal('bust', 5, 2)->nullable();
            $table->text('notes')->nullable();

            $table->string('legacy_source', 20)->nullable();
            $table->unsignedBigInteger('legacy_id')->nullable();
            $table->json('legacy_unparsed')->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->foreignId('deleted_by')->nullable()->constrained('users');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['client_id', 'assessed_on']);
            $table->unique(['legacy_source', 'legacy_id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('body_assessments');
    }
};
