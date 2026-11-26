<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProductController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {

        $validated=$request->validate([
            'sort_by'=>['sometimes','string','in:name,price,create_at'],
            'sort_direction'=>['sometimes','string','in:asc,desc'],
            'per_page'=>['sometimes','integer','min:1']
        ]);

        $sortBy=$validated['sort_by'] ?? 'created_at';
        $sortDirection=$validated['sort_direction'] ?? 'desc';
        $perPage=$validated['per_page'] ?? 10;

        $products=Product::with('category')
                ->orderBy($sortBy,$sortDirection)
                ->paginate($perPage);

        return ProductResource::collection($products);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(ProductRequest $request)
    {
        $validated=$request->validated();

        if($request->hasFile('image'))
            {
                $validated['image']=$request->file('image')->store('products','public');
            }


        $product=Product::create($validated);

        return response()->json([
            'message'=>'Product Created Successfully',
            'data'=>new ProductResource($product->load('category'))
        ],200);
    }

    /**
     * Display the specified resource.
     */
    public function show(Product $product)
    {
        return new ProductResource($product->load('category'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(ProductRequest $request, Product $product)
    {
        $validated=$request->validated();

        if($request->hasFile('image'))
        {
            if($product->image && Storage::disk('public')->exists($product->image))
                {
                    Storage::disk('public')->delete($product->image);
                }

            $validated['image']=$request->file('image')->store('products','public');
        }

        

        $product->update($validated);

        return response()->json([
            'message'=>'Product Updated Successfully',
            'data'=>new ProductResource($product->load('category')->fresh())
        ],200);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Product $product)
    {
        $product->delete();

        return response()->json([
            'message'=>'Product Deleted Successfully'
        ],200);
    }
}
