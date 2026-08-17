<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MatrixStandard extends Model
{
    use HasFactory;

    protected $fillable = ['matrix_node_id', 'standard_type', 'rating', 'min_value', 'max_value', 'description'];

    protected $casts = [
        'rating' => 'integer',
    ];

    public function matrixNode(): BelongsTo
    {
        return $this->belongsTo(MatrixNode::class);
    }
}