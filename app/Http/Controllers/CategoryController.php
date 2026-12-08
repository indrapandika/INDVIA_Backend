<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function index()
    {
        $categories = Category::all();
        return response()->json($categories);
    }

    public function store(Request $request)
    {
        $request->validate([
            'category_name' => 'required|string|max:50|unique:categories,category_name',
        ]);

        $category = Category::create([
            'category_name' => $request->category_name,
        ]);

        return response()->json($category, 201);
    }

    public function show(string $id)
    {
        $category = Category::findOrFail($id);
        return response()->json($category);
    }

    public function update(Request $request, string $id)
    {
        $category = Category::findOrFail($id);

        $request->validate([
            'category_name' => 'required|string|max:50|unique:categories,category_name,' . $id . ',category_id',
        ]);

        $category->update([
            'category_name' => $request->category_name,
        ]);

        return response()->json($category);
    }

    public function destroy(string $id)
    {
        $category = Category::find($id);
        if (!$category) {
            return response()->json([
                'message' => 'Category not found',
            ], 404);
        }

        try {
            $category->delete();
            return response()->json([
                'message' => 'Category deleted successfully',
            ]);
        } catch (QueryException $e) {
            return response()->json([
                'message' => 'Kategori tidak dapat dihapus karena masih digunakan oleh acara.',
            ], 422);
        }
    }
}