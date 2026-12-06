<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTeamCreator;
use App\Models\Concerns\HasCreator;
use App\Models\Concerns\HasTeam;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property string $name
 * @property string|null $description
 */
#[Fillable([
    'name',
    'description',
    'supplier_id',
])]
final class Product extends Model
{
    use BelongsToTeamCreator;
    use HasCreator;

    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    use HasTeam;
    use HasUlids;
    use SoftDeletes;

    /**
     * @return BelongsTo<Supplier, $this>
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }
}
