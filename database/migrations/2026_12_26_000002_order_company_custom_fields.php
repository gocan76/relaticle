<?php

declare(strict_types=1);

use App\Enums\CustomFields\CompanyField;
use App\Models\Company;
use App\Models\CustomField;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $order = array_flip(array_map(
            static fn (CompanyField $case): string => $case->value,
            CompanyField::cases(),
        ));

        CustomField::query()
            ->withoutGlobalScopes()
            ->where('entity_type', Company::class)
            ->whereNull('sort_order')
            ->get()
            ->each(function (CustomField $field) use ($order): void {
                $position = $order[$field->code] ?? null;

                if ($position === null) {
                    return;
                }

                $field->update(['sort_order' => $position + 1]);
            });
    }

    public function down(): void
    {
        CustomField::query()
            ->withoutGlobalScopes()
            ->where('entity_type', Company::class)
            ->update(['sort_order' => null]);
    }
};
