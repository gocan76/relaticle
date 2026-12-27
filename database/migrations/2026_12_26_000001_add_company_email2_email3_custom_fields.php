<?php

declare(strict_types=1);

use App\Actions\CustomFields\CreateDefaultCustomField;
use App\Enums\CustomFields\CompanyField as CompanyCustomField;
use App\Models\Company;
use App\Models\CustomField;
use App\Models\Team;
use Illuminate\Database\Migrations\Migration;
use Relaticle\CustomFields\Models\Scopes\CustomFieldsActivableScope;
use Relaticle\CustomFields\Services\TenantContextService;

return new class extends Migration
{
    public function up(): void
    {
        // The primary email custom field is now displayed as "Email 1".
        CustomField::query()
            ->withoutGlobalScopes()
            ->where('entity_type', (new Company)->getMorphClass())
            ->where('code', 'email')
            ->update(['name' => 'Email 1']);

        $createDefault = app(CreateDefaultCustomField::class);
        $previousTenantId = TenantContextService::getCurrentTenantId();

        try {
            foreach (Team::query()->get() as $team) {
                $teamId = (string) $team->getKey();
                TenantContextService::setTenantId($teamId);

                foreach ([CompanyCustomField::EMAIL_2, CompanyCustomField::EMAIL_3] as $enum) {
                    $exists = CustomField::query()
                        ->withoutGlobalScope(CustomFieldsActivableScope::class)
                        ->where('tenant_id', $teamId)
                        ->where('entity_type', (new Company)->getMorphClass())
                        ->where('code', $enum->value)
                        ->exists();

                    if (! $exists) {
                        $createDefault->execute($teamId, Company::class, $enum);
                    }
                }
            }
        } finally {
            TenantContextService::setTenantId($previousTenantId);
        }
    }

    public function down(): void
    {
        CustomField::query()
            ->withoutGlobalScopes()
            ->where('entity_type', (new Company)->getMorphClass())
            ->where('code', 'email')
            ->update(['name' => 'Email']);
    }
};
