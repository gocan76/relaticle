<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\QuotationBalanceTerm;
use App\Enums\QuotationItemUnit;
use App\Enums\QuotationStatus;
use App\Models\Concerns\HasTeam;
use Database\Factories\QuotationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * @property QuotationStatus $status
 * @property float|null $deposit_percentage
 * @property QuotationBalanceTerm|null $balance_terms
 * @property Carbon|null $issued_at
 * @property Carbon|null $valid_until
 * @property Carbon|null $sent_at
 * @property array<int, array{description: string, unit: string|null, quantity: string, unit_price: float}>|null $fornitura_items
 * @property-read float $fornitura_amount
 * @property-read float $subtotal_amount
 * @property-read float $iva_amount
 * @property-read float $total_amount
 * @property-read float $deposit_amount
 * @property-read string|null $deposit_percentage_label
 * @property-read string|null $payment_method
 */
#[Fillable([
    'number',
    'company_id',
    'status',
    'issued_at',
    'valid_until',
    'notes',
    'deposit_percentage',
    'balance_terms',
    'sent_at',
    'fornitura_items',
    'installazione_amount',
    'trasferta_amount',
    'trasporto_amount',
    'team_id',
])]
final class Quotation extends Model implements HasMedia
{
    /** @use HasFactory<QuotationFactory> */
    use HasFactory;

    use HasTeam;
    use HasUlids;
    use InteractsWithMedia;

    public const float IVA_RATE = 0.22;

    public const string ESECUTIVO_VERSION_PROPERTY = 'esecutivo_version';

    protected function casts(): array
    {
        return [
            'status' => QuotationStatus::class,
            'deposit_percentage' => 'float',
            'balance_terms' => QuotationBalanceTerm::class,
            'issued_at' => 'date',
            'valid_until' => 'date',
            'sent_at' => 'datetime',
            'fornitura_items' => 'array',
            'installazione_amount' => 'decimal:2',
            'trasferta_amount' => 'decimal:2',
            'trasporto_amount' => 'decimal:2',
        ];
    }

    public function registerMediaCollections(): void
    {
        $mimeTypes = [
            'application/pdf',
            'image/jpeg',
            'image/png',
            'image/webp',
        ];

        $this->addMediaCollection('attachments')->acceptsMimeTypes($mimeTypes);
        $this->addMediaCollection('esecutivo')->acceptsMimeTypes($mimeTypes);
        $this->addMediaCollection('storico')->acceptsMimeTypes($mimeTypes);
    }

    /**
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function getFornituraAmountAttribute(): float
    {
        return round(array_sum(array_map(
            fn (array $item): float => $this->parseQuantity($item['quantity'])
                * $this->parseDecimal($item['unit_price']),
            $this->fornitura_items ?? [],
        )), 2);
    }

    public function getSubtotalAmountAttribute(): float
    {
        return round(
            $this->fornitura_amount
            + (float) $this->installazione_amount
            + (float) $this->trasferta_amount
            + (float) $this->trasporto_amount,
            2,
        );
    }

    public function getIvaAmountAttribute(): float
    {
        return round($this->subtotal_amount * self::IVA_RATE, 2);
    }

    public function getTotalAmountAttribute(): float
    {
        return round($this->subtotal_amount + $this->iva_amount, 2);
    }

    public function getDepositAmountAttribute(): float
    {
        $percentage = (float) $this->deposit_percentage;

        if ($percentage <= 0.0) {
            return 0.0;
        }

        return round($this->total_amount * $percentage / 100, 2);
    }

    public function getDepositPercentageLabelAttribute(): ?string
    {
        if ($this->deposit_percentage === null) {
            return null;
        }

        return self::formatPercentage((float) $this->deposit_percentage);
    }

    public function getPaymentMethodAttribute(): ?string
    {
        $percentage = $this->deposit_percentage === null ? null : (float) $this->deposit_percentage;
        $balance = $this->balance_terms;

        $parts = [];

        if ($percentage !== null && $percentage > 0.0) {
            $parts[] = 'Acconto '.self::formatPercentage($percentage).'% alla conferma';
        }

        if ($balance !== null) {
            $parts[] = 'saldo '.$balance->getLabel();
        }

        if ($parts === []) {
            return null;
        }

        return implode(' - ', $parts).' B.B.';
    }

    /**
     * @return array<int, array{description: string, unit: string|null, unit_label: string|null, quantity: string, unit_price: float, line_total: float}>
     */
    public function getFornituraItemsWithTotalsAttribute(): array
    {
        return array_map(function (array $item): array {
            $unit = $item['unit'] ?? null;
            $unitPrice = $this->parseDecimal($item['unit_price']);

            return [
                'description' => (string) $item['description'],
                'unit' => $unit,
                'unit_label' => QuotationItemUnit::tryFrom((string) $unit)?->getLabel() ?? $unit,
                'quantity' => (string) $item['quantity'],
                'unit_price' => $unitPrice,
                'line_total' => round($this->parseQuantity($item['quantity']) * $unitPrice, 2),
            ];
        }, $this->fornitura_items ?? []);
    }

    private static function formatPercentage(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
    }

    private function parseDecimal(mixed $value): float
    {
        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }

        $normalized = str_replace(',', '.', (string) $value);

        return is_numeric($normalized) ? (float) $normalized : 0.0;
    }

    private function parseQuantity(mixed $value): float
    {
        if ($value === null || $value === '') {
            return 1.0;
        }

        return $this->parseDecimal($value);
    }
}
