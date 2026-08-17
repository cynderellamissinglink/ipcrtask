<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Employee extends Model
{
    use HasFactory;

    protected $fillable = ['full_name', 'email'];

    public function matrixNodes(): BelongsToMany
    {
        return $this->belongsToMany(MatrixNode::class, 'employee_matrix_node');
    }

    public function ipcrs(): HasMany
    {
        return $this->hasMany(Ipcr::class);
    }
}