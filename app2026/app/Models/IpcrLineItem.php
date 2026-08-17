<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IpcrLineItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'ipcr_id', 'type', 'output', 'success_indicator', 'actual_accomplishment',
        'quality', 'efficiency', 'time', 'average', 'remarks', 'sort_order',
    ];

    protected $casts = [
        'quality' => 'integer',
        'efficiency' => 'integer',
        'time' => 'integer',
        'average' => 'decimal:2',
        'sort_order' => 'integer',
    ];

    public function ipcr(): BelongsTo
    {
        return $this->belongsTo(Ipcr::class);
    }

    public function recalculateAverage(): void
    {
        $values = array_filter([$this->quality, $this->efficiency, $this->time], fn ($v) => $v !== null);

        $this->average = count($values) > 0
            ? round(array_sum($values) / count($values), 2)
            : null;
    }
}