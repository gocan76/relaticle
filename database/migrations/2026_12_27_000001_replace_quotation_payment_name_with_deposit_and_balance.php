<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quotations', function (Blueprint $table): void {
            $table->decimal('deposit_percentage', 5, 2)->nullable()->after('notes');
            $table->string('balance_terms', 30)->nullable()->after('deposit_percentage');
        });

        DB::table('quotations')
            ->where('payment_name', 'Acconto 50% alla conferma - saldo alla consegna B.B.')
            ->update([
                'deposit_percentage' => 50,
                'balance_terms' => 'alla consegna',
            ]);

        Schema::table('quotations', function (Blueprint $table): void {
            $table->dropColumn('payment_name');
        });
    }

    public function down(): void
    {
        Schema::table('quotations', function (Blueprint $table): void {
            $table->string('payment_name', 100)->nullable()->after('notes');
        });

        Schema::table('quotations', function (Blueprint $table): void {
            $table->dropColumn(['deposit_percentage', 'balance_terms']);
        });
    }
};
