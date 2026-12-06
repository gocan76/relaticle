<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTeamCreator;
use App\Models\Concerns\HasCreator;
use App\Models\Concerns\HasTeam;
use Database\Factories\SupplierFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property string $name
 * @property string|null $description
 * @property string|null $email
 */
#[Fillable([
    'name',
    'description',
    'email',
    'address',
    'city',
    'postal_code',
    'province',
    'country',
])]
final class Supplier extends Model
{
    use BelongsToTeamCreator;
    use HasCreator;

    /** @use HasFactory<SupplierFactory> */
    use HasFactory;

    use HasTeam;
    use HasUlids;
    use SoftDeletes;
}
