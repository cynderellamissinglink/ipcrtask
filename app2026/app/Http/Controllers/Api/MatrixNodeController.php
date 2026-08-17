<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MatrixNode;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MatrixNodeController extends Controller
{
    
    public function index()
    {
        return MatrixNode::orderBy('sort_order')->get([
            'id', 'parent_id', 'section_code', 'label', 'depth', 'sort_order',
        ]);
    }

    public function withMatrix()
    {
        return MatrixNode::where('depth', '>', 0)
            ->whereHas('standards')
            ->orderBy('label')
            ->get(['id', 'label', 'depth']);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'label' => ['required', 'string', 'max:255'],
            'parent_id' => ['nullable', 'integer', 'exists:matrix_nodes,id'],
            'section_code' => ['nullable', 'string', 'max:50'],
            'depth' => ['nullable', 'integer'],
        ]);

        $parent = $data['parent_id'] ? MatrixNode::findOrFail($data['parent_id']) : null;

        $siblingCount = MatrixNode::where('parent_id', $data['parent_id'] ?? null)->count();

        $node = MatrixNode::create([
            'label' => $data['label'],
            'parent_id' => $data['parent_id'] ?? null,
            'section_code' => $data['section_code'] ?? ($parent?->section_code),
            'depth' => $data['depth'] ?? ($parent ? $parent->depth + 1 : 0),
            'sort_order' => $siblingCount + 1,
        ]);

        return response()->json($node, 201);
    }

    public function update(Request $request, MatrixNode $matrixNode)
    {
        $data = $request->validate([
            'label' => ['sometimes', 'required', 'string', 'max:255'],
            'parent_id' => ['nullable', 'integer', 'exists:matrix_nodes,id'],
            'section_code' => ['nullable', 'string', 'max:50'],
        ]);

        if (array_key_exists('parent_id', $data)) {
            $parent = $data['parent_id'] ? MatrixNode::find($data['parent_id']) : null;
            if ($parent && $parent->section_code === 'LABEL') {
                // Label is a visual connector — child keeps its current depth
            } else {
                $data['depth'] = $parent ? $parent->depth + 1 : 0;
            }
        }

        $matrixNode->update($data);

        return $matrixNode;
    }

    public function destroy(MatrixNode $matrixNode)
    {
        $matrixNode->deleteWithDescendants();

        return response()->json(['message' => 'Deleted node and its sub-functions.']);
    }

    public function standards(MatrixNode $matrixNode)
    {
        return $matrixNode->standards()->orderBy('standard_type')->orderByDesc('rating')->get();
    }

    public function saveStandards(Request $request, MatrixNode $matrixNode)
    {
        if (! $matrixNode->hasMatrix()) {
            return response()->json([
                'message' => 'Core Functions cannot have a matrix — only Functions and Sub-functions.',
            ], 422);
        }

        $data = $request->validate([
            'rows' => ['required', 'array'],
            'rows.*.standard_type' => ['required', Rule::in(['quality', 'efficiency', 'time'])],
            'rows.*.rating' => ['required', 'integer', 'min:1', 'max:5'],
            'rows.*.min_value' => ['nullable', 'string', 'max:50'],
            'rows.*.max_value' => ['nullable', 'string', 'max:50'],
            'rows.*.description' => ['nullable', 'string'],
        ]);

        foreach ($data['rows'] as $row) {
            $matrixNode->standards()->updateOrCreate(
                ['standard_type' => $row['standard_type'], 'rating' => $row['rating']],
                [
                    'min_value' => $row['min_value'] ?? null,
                    'max_value' => $row['max_value'] ?? null,
                    'description' => $row['description'] ?? null,
                ]
            );
        }

        return response()->json(['message' => 'Standards saved.']);
    }
}