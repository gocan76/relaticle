<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('installers', function (Blueprint $table): void {
            $table->string('type', 50)->nullable();
            $table->string('partita_iva', 64)->nullable();
            $table->string('codice_fiscale', 32)->nullable();
            $table->string('pec')->nullable();

            $table->string('address')->nullable();
            $table->string('city', 100)->nullable();
            $table->string('postal_code', 20)->nullable();
            $table->string('province', 2)->nullable();
            $table->string('country', 100)->nullable();

            $table->string('website')->nullable();
            $table->string('phone_secondary', 50)->nullable();
            $table->string('contact_name')->nullable();
            $table->string('contact_phone', 50)->nullable();
            $table->string('contact_email')->nullable();

            $table->string('iban', 64)->nullable();
            $table->string('payment_terms')->nullable();
            $table->decimal('hourly_rate', 10, 2)->nullable();
            $table->string('rea', 50)->nullable();

            $table->json('zones')->nullable();
            $table->unsignedInteger('radius_km')->nullable();
            $table->unsignedInteger('capacity_per_week')->nullable();

            $table->json('specializations')->nullable();
            $table->json('certifications')->nullable();

            $table->date('insurance_expires_at')->nullable();
            $table->date('durc_expires_at')->nullable();

            $table->json('documents')->nullable();
            $table->json('document_file_names')->nullable();

            $table->string('status', 50)->nullable();
            $table->unsignedTinyInteger('rating')->nullable();

            $table->text('internal_notes')->nullable();
            $table->text('availability')->nullable();
        });
    }
};
