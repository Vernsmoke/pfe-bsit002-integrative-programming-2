<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use Illuminate\Http\Request;

class EmployeeController extends Controller
{
    // GET /api/employees
    public function index(Request $request)
    {
        $query = Employee::with('department');

        // Search by first name or last name
        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                  ->orWhere('last_name', 'like', "%{$search}%");
            });
        }

        // Filter by department
        if ($request->filled('department_id')) {
            $query->where('department_id', $request->department_id);
        }

        // Pagination: 10 employees per page
        return response()->json(
            $query->paginate(10)
        );
    }

    // GET /api/employees/{id}
    public function show($id)
    {
        $employee = Employee::with('department')->findOrFail($id);

        return response()->json($employee);
    }

    // POST /api/employees
    public function store(Request $request)
    {
        $validated = $request->validate([
            'first_name'   => 'required|string|max:100',
            'last_name'    => 'required|string|max:100',
            'email'        => 'required|email|unique:employees,email',
            'department_id' => 'required|exists:departments,id',
            'position'     => 'required|string|max:100',
        ]);

        $employee = Employee::create($validated);

        return response()->json(
            Employee::with('department')->find($employee->id),
            201
        );
    }

    // PUT /api/employees/{id}
    public function update(Request $request, $id)
    {
        $employee = Employee::findOrFail($id);

        $validated = $request->validate([
            'first_name'    => 'sometimes|string|max:100',
            'last_name'     => 'sometimes|string|max:100',
            'email'         => 'sometimes|email|unique:employees,email,' . $id,
            'department_id' => 'sometimes|exists:departments,id',
            'position'      => 'sometimes|string|max:100',
        ]);

        $employee->update($validated);

        return response()->json(
            Employee::with('department')->find($employee->id)
        );
    }

    // DELETE /api/employees/{id}
    public function destroy($id)
    {
        Employee::findOrFail($id)->delete();

        return response()->json([
            'message' => 'Employee deleted successfully'
        ]);
    }
}