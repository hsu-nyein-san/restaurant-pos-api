<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrderRequest;
use App\Http\Requests\UpdateOrderRequest;
use App\Http\Requests\UpdateOrderStatusRequest;
use App\Http\Resources\OrderResource;
use App\Http\Resources\PaymentResource;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class OrderController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $validated=$request->validate([
            'sort_by'=>[
                'sometimes','string','in:id,order_number,restaurant_table_id,status,subtotal,discount,tax,total,created_at,updated_at'
            ],
            'sort_direction'=>['sometimes', 'string', 'in:asc,desc'],
            'per_page'=>['sometimes', 'integer', 'min:1', 'max:100'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'search' => ['sometimes', 'string', 'max:255'],
            'status' => ['sometimes','string','in:pending,preparing,ready,completed,cancelled'],
            'restaurant_table_id' => ['sometimes','integer','exists:restaurant_tables,id'],
            'from_date' => ['sometimes', 'date'],
            'to_date' => ['sometimes', 'date', 'after_or_equal:from_date'],
        ]);

        $sortBy = $validated['sort_by'] ?? 'created_at';
        $sortDirection = $validated['sort_direction'] ?? 'desc';
        $perPage = $validated['per_page'] ?? 10;

        $query=Order::with('items.product');

        if(! empty($validated['search']))
        {
            $search=$validated['search'];
            $query->where(function ($q) use ($search) {
                $q->where('status','LIKE',"%{$search}%")
                  ->orwhere('order_number','LIKE',"%{$search}%");
            });
        }

        if(isset($validated['status']))
        {
            $query->where('status',$validated['status']);
        }

        if(isset($validated['restaurant_table_id']))
        {
            $query->where('restaurant_table_id',$validated['restaurant_table_id']);
        }

        if(isset($validated['from_date']))
        {
            $query->whereDate('created_at','>=',$validated['from_date']);
        }

        if(isset($validated['to_date']))
        {
            $query->whereDate('created_at','<=',$validated['to_date']);
        }

        $orders=$query->orderBy($sortBy,$sortDirection)
                ->paginate($perPage);

    

        return OrderResource::collection($orders);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreOrderRequest $request)
    {
        Gate::authorize('viewAny',Order::class);
        $validated=$request->validated();

        $userId=$request->user()->id;

        $order=DB::transaction(function() use ($validated,$userId){
            $subtotal=0;

            foreach($validated['items'] as $item)
                {
                    $product=\App\Models\Product::findOrFail($item['product_id']);

                    $subtotal +=$product->price * $item['quantity'];

                }

            $discount=$validated['discount'] ?? 0;
            $tax=$validated['tax'] ?? 0;
            $total=$subtotal - $discount + $tax;

            $order=Order::create(
                [
                    'user_id'=>$userId,
                    'order_number'=>'ORD' . now()->format('YmdHis'),
                    'restaurant_table_id'=>$validated['restaurant_table_id'] ?? null,
                    'status'=>'pending',
                    'subtotal'=>$subtotal,
                    'discount'=>$discount,
                    'tax'=>$tax,
                    'total'=>$total,
                ]
            );

            foreach ($validated['items'] as $items)
                {
                    $product=\App\Models\Product::findOrFail($items['product_id']);
                    $quantity=$items['quantity'];
                    $unitPrice=$product->price;

                    $order->items()->create([
                        'product_id'=>$product->id,
                        'quantity'=>$quantity,
                        'unit_price'=>$unitPrice,
                        'subtotal'=>$quantity*$unitPrice
                    ]);
                }

            

            return $order;

        });


        return response()->json([
            'message'=>'Order created successfully',
            'data'=>new OrderResource($order)
        ]);
    }

    /**
     * Display the specified resource.
     */
    public function show(Order $order)
    {
        Gate::authorize('update',$order);
        return new OrderResource($order);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateOrderRequest $request, Order $order)
    {
        Gate::authorize('update',$order);
        $validated=$request->validated();

        $order->update($validated);

        return response()->json([
            'message'=>'Order updated successfully',
            'data'=>new OrderResource($order->load('items.product'))
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Order $order)
    {
        Gate::authorize('delete',$order);
        $order->delete();

        return response()->json([
            'message'=>'Order delete successfully'
        ]);
    }

    public function payments(String $id)
    {
        $order=Order::findOrFail($id);

        $payment=$order->payments()
                ->latest()
                ->get();
        
        return PaymentResource::collection($payment);
    }

    public function updateStatus(UpdateOrderStatusRequest $request,Order $order)
    {
        Gate::authorize('update', $order);
        $validated=$request->validated();

        $result=DB::transaction(function () use ($order,$validated)
        {
            $order=Order::where('id',$order->id)
                  ->lockForUpdate()
                  ->firstOrFail();

            $allowedTransitions=[
            'pending'=>['preparing','cancelled'],
            'preparing'=>['ready','cancelled'],
            'ready'=>['completed'],
            'completed'=>[],
            'cancelled'=>[]
            ];

            $currentStatus=$order->status;
            $newStatus=$validated['status'];

            if($newStatus === 'cancelled')
            {
                $hasPaidPayment=$order->payments()
                               ->where('status','paid')
                               ->exists();

                if($hasPaidPayment)
                {
                    return [
                        'success'=>false,
                        'message'=>'Cannot cancel an order with paid payment. Refund is required.'
                    ];
                }
            }

            if(! in_array($newStatus,$allowedTransitions[$currentStatus]))
            {
                return [
                    'success'=>false,
                    'message'=>"Cannot change order status from {$currentStatus} to {$newStatus}."
                ];
            }

            $order->update([
            'status'=>$newStatus
            ]);

            return [
                'success'=>true,
                'order'=>$order
            ];

        });

        if(! $result['success'])
        {
            return response()->json([
                'message'=>$result['message']
            ],422);
        }

        return response()->json([
            'message'=>'Order status updated successfully.',
            'data' => new OrderResource(
                $result['order']->load('items.product')
            )
        ]);
    }
}
