<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Department;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class DepartmentController extends Controller
{
    public function index()
    {
        $departments = Department::where('is_deleted', false)
            ->orderBy('name')
            ->get();

        return response()->json([
            'status' => true,
            'data'   => $departments,
        ]);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:150|unique:departments,name',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'Validation error',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $department = Department::create([
            'name' => $request->name,
        ]);

        return response()->json([
            'status'  => true,
            'message' => 'Department created successfully',
            'data'    => $department,
        ], 201);
    }

    public function show($id)
    {
        $department = Department::where('id', $id)
            ->where('is_deleted', false)
            ->first();

        if (!$department) {
            return response()->json([
                'status'  => false,
                'message' => 'Department not found',
            ], 404);
        }

        return response()->json([
            'status' => true,
            'data'   => $department,
        ]);
    }

    public function update(Request $request, $id)
    {
        $department = Department::where('id', $id)
            ->where('is_deleted', false)
            ->first();

        if (!$department) {
            return response()->json([
                'status'  => false,
                'message' => 'Department not found',
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:150|unique:departments,name,' . $id,
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'Validation error',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $department->update([
            'name' => $request->name,
        ]);

        return response()->json([
            'status'  => true,
            'message' => 'Department updated successfully',
            'data'    => $department,
        ]);
    }

    public function destroy($id)
    {
        $department = Department::where('id', $id)
            ->where('is_deleted', false)
            ->first();

        if (!$department) {
            return response()->json([
                'status'  => false,
                'message' => 'Department not found',
            ], 404);
        }

        $department->is_deleted = true;
        $department->save();

        return response()->json([
            'status'  => true,
            'message' => 'Department deleted successfully',
        ]);
    }
}
