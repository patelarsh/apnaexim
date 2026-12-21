<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Models;

use App\Support\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

final class Branch extends Model
{
    use BelongsToTenant;
    use HasUuids;

    /** @var list<string> */
    protected $fillable = [
        'organization_id',
        'code',
        'name',
        'address',
        'state',
        'gstin',
        'is_head_office',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_head_office' => 'boolean',
            'is_active' => 'boolean',
        ];
    }
}
