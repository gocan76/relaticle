<?php

declare(strict_types=1);

use App\Enums\CustomFields\CompanyField;
use App\Models\Company;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * The custom_fields table stores entity_type using the morph-map alias
     * ("company"), not the fully-qualified class name.
     */
    private function entityType(): string
    {
        return (new Company)->getMorphClass();
    }

    public function up(): void
    {
        $table = config('custom-fields.database.table_names.custom_fields');
        $entityType = $this->entityType();

        // The primary email field is now displayed as "Email 1".
        DB::table($table)
            ->where('entity_type', $entityType)
            ->where('code', 'email')
            ->where('name', 'Email')
            ->update(['name' => 'Email 1']);

        // Email 2/3 were appended without a sort_order. Assign the enum's
        // canonical position so they sit right after Email.
        $order = array_flip(array_map(
            static fn (CompanyField $case): string => $case->value,
            CompanyField::cases(),
        ));

        $fields = DB::table($table)
            ->where('entity_type', $entityType)
            ->whereNull('sort_order')
            ->get(['id', 'code']);

        foreach ($fields as $field) {
            $position = $order[$field->code] ?? null;

            if ($position === null) {
                continue;
            }

            DB::table($table)
                ->where('id', $field->id)
                ->update(['sort_order' => $position + 1]);
        }
    }

    public function down(): void
    {
        $table = config('custom-fields.database.table_names.custom_fields');
        $entityType = $this->entityType();

        DB::table($table)
            ->where('entity_type', $entityType)
            ->update(['sort_order' => null]);

        DB::table($table)
            ->where('entity_type', $entityType)
            ->where('code', 'email')
            ->where('name', 'Email 1')
            ->update(['name' => 'Email']);
    }
};
