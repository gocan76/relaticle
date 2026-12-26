<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('email_campaign_recipients', function (Blueprint $table): void {
            $table->boolean('selected')->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('email_campaign_recipients', function (Blueprint $table): void {
            $table->dropColumn('selected');
        });
    }
};
