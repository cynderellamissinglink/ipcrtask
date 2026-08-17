<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MatrixNode extends Model
{
    use HasFactory;

    protected $fillable = ['parent_id', 'section_code', 'label', 'depth', 'sort_order'];

    protected $casts = [
        'depth' => 'integer',
        'sort_order' => 'integer',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(MatrixNode::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(MatrixNode::class, 'parent_id')->orderBy('sort_order');
    }

    public function standards(): HasMany
    {
        return $this->hasMany(MatrixStandard::class);
    }

    public function employees(): BelongsToMany
    {
        return $this->belongsToMany(Employee::class, 'employee_matrix_node');
    }

    public function scopeRoots($query)
    {
        return $query->whereNull('parent_id');
    }

    public function hasMatrix(): bool
    {
        return $this->depth > 0;
    }

    public function badgeLabel(): string
    {
        return match (true) {
            $this->depth === 0 => 'Core Function',
            $this->depth === 1 => 'Function',
            default => 'Sub-function',
        };
    }

    public function deleteWithDescendants(): void
    {
        $this->children->each(fn (MatrixNode $child) => $child->deleteWithDescendants());
        $this->delete();
    }

    public function updateDepths(): void
    {
        $this->children->each(function (MatrixNode $child) {
            $child->depth = $this->depth + 1;
            $child->save();
            $child->updateDepths();
        });
    }
}