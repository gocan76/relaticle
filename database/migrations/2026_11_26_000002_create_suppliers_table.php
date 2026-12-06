<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('suppliers', function (Blueprint $table): void {
            $table->ulid('id')->primary();

            $table->foreignUlid('team_id')->constrained('teams')->cascadeOnDelete();
            $table->foreignUlid('creator_id')->nullable()->constrained('users')->onDelete('set null');

            $table->string('name');
            $table->text('description')->nullable();
            $table->string('email')->nullable();

            $table->string('address')->nullable();
            $table->string('city', 100)->nullable();
            $table->string('postal_code', 20)->nullable();
            $table->string('province', 2)->nullable();
            $table->string('country', 100)->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['team_id', 'deleted_at', 'created_at'], 'idx_suppliers_team_activity');
        });
    }
};
