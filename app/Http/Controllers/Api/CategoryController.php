<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {

        $validated=$request->validate([
            'sort_by'=>[
                'sometimes','string','in:name,description,created_at,updated_at'
            ],
            'sort_direction'=>[
                'sometimes','string','in:asc,desc'
            ],
            'per_page'=>['sometimes','integer','min:1','max:100'],
            'page'=>['sometimes','integer','min:1'],
            'search' => ['sometimes', 'string', 'max:255'],

        
        ]);
        $sortBy=$validated['sort_by'] ?? 'created_at';
        $sortDirection=$validated['sort_direction'] ?? 'desc';
        $perPage=$validated['per_page'] ?? 10;

        $query=Category::query();

        if(! empty($validated['search']))
        {
            $search=$validated['search'];

            $query->where(function ($q) use ($search) {
                $q->where('name','LIKE',"%{$search}%")
                  ->orWhere('description','LIKE',"%{$search}%");
            });
        }

        $categories=$query->orderBy($sortBy,$sortDirection)->paginate($perPage);

        return CategoryResource::collection($categories);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(CategoryRequest $request)
    {
        $validated=$request->validated();
        $category=Category::create($validated);

        return response()->json([
            'message'=>'Category stored successfully',
            'data'=>new CategoryResource($category)
        ],200);
    }

    /**
     * Display the specified resource.
     */
    public function show(Category $category)
    {
        return new CategoryResource($category);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(CategoryRequest $request, Category $category)
    {
        $validated=$request->validated();

        $category->update($validated);

        return response()->json([
            'message'=>'Category updated successfully',
            'data'=>new CategoryResource($category->fresh())
        ],200);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Category $category)
    {
        $category->delete();

        return response()->json([
            'message'=>'Category deleted successfully'
        ],200);
    }
}
