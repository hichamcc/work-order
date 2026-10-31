<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * History of inspections carried out on a truck.
 */
class TruckInspectionRecord extends Model
{
    protected $fillable = [
        'truck_number',
        'country',
        'inspection_date',
        'note',
        'work_order_id',
        'recorded_by',
        'inspected_at',
    ];

    protected $casts = [
        'inspection_date' => 'date',
        'inspected_at' => 'datetime',
    ];

    public function workOrder()
    {
        return $this->belongsTo(WorkOrder::class);
    }

    public function recordedBy()
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function getCountryNameAttribute(): ?string
    {
        if (! $this->country) {
            return null;
        }

        return TruckInspection::COUNTRIES[$this->country] ?? $this->country;
    }
}
