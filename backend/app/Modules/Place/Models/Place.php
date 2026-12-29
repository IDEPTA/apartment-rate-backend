<?php

namespace App\Modules\Place\Models;

use App\Enums\OsmType;
use App\Modules\Address\Models\Address;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Place extends Model
{
    use HasUuids;

    protected $fillable = [
        'osm_type',
        'osm_id',
        'name',
        'place_category_id',
        'brand_id',
        'address_id',
        'location',
        'is_active',
    ];

    protected $casts = [
        'osm_type' => OsmType::class,
        'is_active' => 'boolean',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(PlaceCategory::class, 'place_category_id');
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function address(): BelongsTo
    {
        return $this->belongsTo(Address::class);
    }
}
