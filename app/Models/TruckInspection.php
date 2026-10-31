<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A truck flagged by the workshop as needing an inspection.
 *
 * One row per truck: it is either flagged or it is not, and completing an
 * inspection clears the flag and writes a record of what was done.
 */
class TruckInspection extends Model
{
    protected $fillable = [
        'truck_number',
        'needs_inspection',
        'country',
        'inspection_date',
        'note',
        'flagged_at',
        'flagged_by',
        'work_order_id',
        'last_inspected_at',
    ];

    protected $casts = [
        'needs_inspection' => 'boolean',
        'inspection_date' => 'date',
        'flagged_at' => 'datetime',
        'last_inspected_at' => 'datetime',
    ];

    /**
     * Countries the workshop inspects in. Kept here so the list is in one place.
     */
    const COUNTRIES = [
        'DK' => 'Denmark',
        'DE' => 'Germany',
        'PL' => 'Poland',
        'SE' => 'Sweden',
        'NO' => 'Norway',
        'NL' => 'Netherlands',
    ];

    public function workOrder()
    {
        return $this->belongsTo(WorkOrder::class);
    }

    public function flaggedBy()
    {
        return $this->belongsTo(User::class, 'flagged_by');
    }

    public function records()
    {
        return $this->hasMany(TruckInspectionRecord::class, 'truck_number', 'truck_number');
    }

    public function scopeNeedingInspection($query)
    {
        return $query->where('needs_inspection', true);
    }

    /**
     * The country spelled out, falling back to whatever was stored.
     */
    public function getCountryNameAttribute(): ?string
    {
        if (! $this->country) {
            return null;
        }

        return self::COUNTRIES[$this->country] ?? $this->country;
    }
}
