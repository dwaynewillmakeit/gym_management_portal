<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Income and expense categories (MVP 03). Starter categories are inserted here
 * because deploys only run the permission seeder; staff can rename or
 * deactivate them. created_by is nullable because the starter rows have no author.
 */
return new class extends Migration
{
    private const STARTER = [
        'income' => [
            'Personal training',
            'Product sales',
            'Classes and events',
            'Rentals',
            'Other income',
        ],
        'expense' => [
            'Rent',
            'Utilities',
            'Internet and phone',
            'Staff wages',
            'Trainer pay',
            'Equipment purchase',
            'Equipment maintenance and repairs',
            'Cleaning and supplies',
            'Marketing',
            'Bank fees',
            'Taxes and government fees',
            'Other expenses',
        ],
    ];

    public function up()
    {
        Schema::create('finance_categories', function (Blueprint $table) {
            $table->id();
            $table->string('type', 10); // income | expense
            $table->string('name', 100);
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->timestamps();

            $table->unique(['type', 'name']);
            $table->index(['type', 'is_active']);
        });

        $now = now();
        foreach (self::STARTER as $type => $names) {
            foreach ($names as $name) {
                DB::table('finance_categories')->insertOrIgnore([
                    'type' => $type,
                    'name' => $name,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down()
    {
        Schema::dropIfExists('finance_categories');
    }
};
