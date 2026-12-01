<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTeamCreator;
use App\Models\Concerns\HasCreator;
use App\Models\Concerns\HasTeam;
use Database\Factories\InstallerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property string $name
 * @property string|null $email
 * @property string|null $phone
 * @property string|null $type
 * @property string|null $status
 */
#[Fillable([
    'name',
    'email',
    'phone',
    'type',
    'partita_iva',
    'codice_fiscale',
    'pec',
    'address',
    'city',
    'postal_code',
    'province',
    'country',
    'website',
    'phone_secondary',
    'contact_name',
    'contact_phone',
    'contact_email',
    'iban',
    'payment_terms',
    'hourly_rate',
    'rea',
    'zones',
    'radius_km',
    'capacity_per_week',
    'specializations',
    'certifications',
    'insurance_expires_at',
    'durc_expires_at',
    'documents',
    'document_file_names',
    'status',
    'rating',
    'internal_notes',
    'availability',
])]
final class Installer extends Model
{
    use BelongsToTeamCreator;
    use HasCreator;

    /** @use HasFactory<InstallerFactory> */
    use HasFactory;

    use HasTeam;
    use HasUlids;
    use SoftDeletes;

    /**
     * The attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'zones' => 'array',
            'specializations' => 'array',
            'certifications' => 'array',
            'documents' => 'array',
            'document_file_names' => 'array',
            'insurance_expires_at' => 'date',
            'durc_expires_at' => 'date',
            'hourly_rate' => 'decimal:2',
            'radius_km' => 'integer',
            'capacity_per_week' => 'integer',
            'rating' => 'integer',
        ];
    }
}
