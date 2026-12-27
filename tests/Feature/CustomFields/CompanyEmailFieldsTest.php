<?php

declare(strict_types=1);

use App\Enums\CustomFieldType;
use App\Enums\CustomFields\CompanyField;
use App\Models\Company;
use App\Models\CustomField;
use App\Models\User;

it('labels the company email fields as Email 1, Email 2 and Email 3', function (): void {
    expect(CompanyField::EMAIL->getDisplayName())->toBe('Email 1')
        ->and(CompanyField::EMAIL_2->value)->toBe('email_2')
        ->and(CompanyField::EMAIL_2->getDisplayName())->toBe('Email 2')
        ->and(CompanyField::EMAIL_3->value)->toBe('email_3')
        ->and(CompanyField::EMAIL_3->getDisplayName())->toBe('Email 3');

    expect(CompanyField::EMAIL_2->getFieldType())->toBe(CustomFieldType::EMAIL->value)
        ->and(CompanyField::EMAIL_3->getFieldType())->toBe(CustomFieldType::EMAIL->value);

    $values = array_map(
        static fn (CompanyField $case): string => $case->value,
        CompanyField::cases(),
    );

    expect(array_search('email_2', $values, true))
        ->toBe(array_search('email', $values, true) + 1)
        ->and(array_search('email_3', $values, true))
        ->toBe(array_search('email_2', $values, true) + 1);
});

it('creates the Email 1, Email 2 and Email 3 company fields for a new team', function (): void {
    $user = User::factory()->withTeam()->create();
    $team = $user->currentTeam;

    $names = CustomField::query()
        ->withoutGlobalScopes()
        ->where('tenant_id', $team->getKey())
        ->where('entity_type', (new Company)->getMorphClass())
        ->whereIn('code', ['email', 'email_2', 'email_3'])
        ->pluck('name', 'code');

    expect($names->get('email'))->toBe('Email 1')
        ->and($names->get('email_2'))->toBe('Email 2')
        ->and($names->get('email_3'))->toBe('Email 3');
});
