<?php

declare(strict_types=1);

namespace App\Actions\Quotation;

use App\Enums\QuotationStatus;
use App\Jobs\SendQuotationEmailJob;
use App\Models\Quotation;
use App\Models\User;
use App\Support\CompanyEmailResolver;

final readonly class SendQuotation
{
    private const DEFAULT_BCC = ['info@onupservice.com'];

    public function execute(User $user, Quotation $quotation, string $message, array $cc = [], array $bcc = []): Quotation
    {
        abort_unless($user->can('send', $quotation), 403);

        if ($quotation->status !== QuotationStatus::Draft) {
            return $quotation;
        }

        $quotation->loadMissing('company.customFieldValues.customField');

        $email = $quotation->company === null
            ? null
            : CompanyEmailResolver::resolve($quotation->company);

        abort_if(! is_string($email) || $email === '', 422, __('filament/resources/quotation.actions.send.no_email'));

        $quotation->update([
            'status' => QuotationStatus::Sent,
            'sent_at' => now(),
        ]);

        SendQuotationEmailJob::dispatch(
            $quotation->getKey(),
            $email,
            $message,
            self::validAddresses($cc),
            self::validAddresses([...$bcc, ...self::DEFAULT_BCC]),
        );

        return $quotation->refresh();
    }

    /**
     * @param  array<int, string>  $addresses
     * @return array<int, string>
     */
    private static function validAddresses(array $addresses): array
    {
        return collect($addresses)
            ->map(fn (mixed $address): string => trim((string) $address))
            ->filter(fn (string $address): bool => filter_var($address, FILTER_VALIDATE_EMAIL) !== false)
            ->unique()
            ->values()
            ->all();
    }
}
