<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->string('city')->nullable();
            $table->string('postal_code')->nullable();
            $table->string('country')->nullable()->default('SK');
            $table->string('business_id')->nullable();
            $table->string('vat_id')->nullable();
            $table->string('iban')->nullable();
            $table->string('swift')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->dropColumn([
                'city',
                'postal_code',
                'country',
                'business_id',
                'vat_id',
                'iban',
                'swift',
            ]);
        });
    }
};
