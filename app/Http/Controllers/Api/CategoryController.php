<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class CategoryController extends Controller
{
    public function index()
    {
        $categories = Category::where('is_deleted', false)
            ->orderBy('name')
            ->get();

        return response()->json([
            'status' => true,
            'data'   => $categories,
        ]);
    }

    public function store(Request $request)
    {

    Log::info('Creating category with data: ' . json_encode($request->all()));
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:150|unique:categories,name',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'Validation error',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $category = Category::create([
            'name' => $request->name,
        ]);

        return response()->json([
            'status'  => true,
            'message' => 'Category created successfully',
            'data'    => $category,
        ], 201);
    }

    public function show($id)
    {
        $category = Category::where('id', $id)
            ->where('is_deleted', false)
            ->first();

        if (!$category) {
            return response()->json([
                'status'  => false,
                'message' => 'Category not found',
            ], 404);
        }

        return response()->json([
            'status' => true,
            'data'   => $category,
        ]);
    }

    public function update(Request $request, $id)
    {
        $category = Category::where('id', $id)
            ->where('is_deleted', false)
            ->first();

        if (!$category) {
            return response()->json([
                'status'  => false,
                'message' => 'Category not found',
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:150|unique:categories,name,' . $id,
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'Validation error',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $category->update([
            'name' => $request->name,
        ]);

        return response()->json([
            'status'  => true,
            'message' => 'Category updated successfully',
            'data'    => $category,
        ]);
    }

    public function destroy($id)
    {
        $category = Category::where('id', $id)
            ->where('is_deleted', false)
            ->first();

        if (!$category) {
            return response()->json([
                'status'  => false,
                'message' => 'Category not found',
            ], 404);
        }

        $category->is_deleted = true;
        $category->save();

        return response()->json([
            'status'  => true,
            'message' => 'Category deleted successfully',
        ]);
    }
}
