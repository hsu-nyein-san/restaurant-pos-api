<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRestaurantTableRequest;
use App\Http\Requests\UpdateRestaurantTableRequest;
use App\Http\Resources\RestaurantTableResource;
use App\Models\RestaurantTable;
use Illuminate\Http\Request;

class RestaurantTableController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $validated=$request->validate([
            'sort_by'=>['sometimes','string','in:table_number,capacity,status,created_at,updated_at'],
            'sort_direction' => ['sometimes', 'string', 'in:asc,desc'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'search' => ['sometimes', 'string', 'max:255'],
            'status' => ['sometimes','string','in:available'],
            'capacity'=>['sometimes','integer','min:0'],
            'min_capacity' => ['sometimes', 'numeric', 'min:1','nullable'],
            'max_capacity' => ['sometimes', 'numeric', 'min:1', 'nullable'],


        ]);

        $sortBy = $validated['sort_by'] ?? 'created_at';
        $sortDirection = $validated['sort_direction'] ?? 'desc';
        $perPage = $validated['per_page'] ?? 10;

        $query=RestaurantTable::query();

        if(! empty($validated['search']))
        {
            $search=$validated['search'];
            $query->where(function ($q) use ($search){
                $q->where('table_number','LIKE',"%{$search}%");
            });

        }

        if(isset($validated['status']))
            {
                $query->where('status',$validated['status']);
            }

        if(isset($validated['capacity']))
            {
                $query->where('capacity',$validated['capacity']);
            }

        if(isset($validated['min_capacity']))
            {
                $query->where('capacity','>=',$validated['min_capacity']);
            }

        if(isset($validated['max_capacity']))
            {
                $query->where('capacity','<=',$validated['max_capacity']);
            }

        if(isset($validated['min_capacity']) && isset($validated['max_capacity']) && $validated['max_capacity'] < $validated['min_capacity'])
            {
                return response()->json([
                    'message' => 'Max capacity must be greater than or equal to min capacity.',
                ],422);
            }

        

        $tables=$query->orderBy($sortBy,$sortDirection)->paginate($perPage);


        return RestaurantTableResource::collection($tables);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreRestaurantTableRequest $request)
    {
        $validated=$request->validated();

        $table=RestaurantTable::create($validated);

        return response()->json([
            'message' => 'Table created successfully',
            'data' => new RestaurantTableResource($table),
        ], 201);
 
    }

    /**
     * Display the specified resource.
     */
    public function show(RestaurantTable $restaurantTable)
    {
        return new RestaurantTableResource($restaurantTable);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateRestaurantTableRequest $request, RestaurantTable $restaurantTable)
    {
        $validated=$request->validated();

        $restaurantTable->update($validated);

        return response()->json([
            'message' => 'Table updated successfully',
            'data' => new RestaurantTableResource($restaurantTable),
        ],200);

    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(RestaurantTable $restaurantTable)
    {
        $restaurantTable->delete();

        return response()->json([
            'message' => 'Table deleted successfully',
        ],200);

    }
}
