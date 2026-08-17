<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use Illuminate\Http\Request;

class EmployeeController extends Controller
{
    public function index()
    {
        return Employee::orderByDesc('id')->get();
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
        ]);

        $employee = Employee::create($data);

        return response()->json([
            'message' => "{$employee->full_name} was added to the records.",
            'employee' => $employee,
        ], 201);
    }

    public function show(Employee $employee)
    {
        return $employee;
    }

    public function update(Request $request, Employee $employee)
    {
        $data = $request->validate([
            'full_name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
        ]);

        $employee->update($data);

        return $employee;
    }

    public function destroy(Employee $employee)
    {
        $employee->delete();

        return response()->json(['message' => 'Employee deleted.']);
    }

    public function matrix(Employee $employee)
    {
        return $employee->matrixNodes()->pluck('matrix_nodes.id');
    }

    public function syncMatrix(Request $request, Employee $employee)
    {
        $data = $request->validate([
            'matrix_node_ids' => ['array'],
            'matrix_node_ids.*' => ['integer', 'exists:matrix_nodes,id'],
        ]);

        $employee->matrixNodes()->sync($data['matrix_node_ids'] ?? []);

        return response()->json([
            'message' => count($data['matrix_node_ids'] ?? []) . ' matrix item(s) saved.',
        ]);
    }
}