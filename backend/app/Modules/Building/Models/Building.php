<?php

namespace App\Modules\Building\Models;

use App\Modules\Address\Models\Address;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Building extends Model
{
    use HasUuids;

    protected $fillable = [
        'gis_id',
        'address_id',
        'management_company_id',
        'type',
        'condition',
        'management_method',
        'cadastral_number',
        'total_area',
        'living_area',
        'is_regional_dormitory',
        'is_municipal_dormitory',
        'dormitory_type',
        'last_synced_at',
    ];

    protected function casts(): array
    {
        return [
            'total_area' => 'decimal:4',
            'living_area' => 'decimal:4',
            'is_regional_dormitory' => 'boolean',
            'is_municipal_dormitory' => 'boolean',
            'last_synced_at' => 'datetime',
        ];
    }

    public function address(): BelongsTo
    {
        return $this->belongsTo(Address::class);
    }

    public function managementCompany(): BelongsTo
    {
        return $this->belongsTo(ManagementCompany::class);
    }
}
