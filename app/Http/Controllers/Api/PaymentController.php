<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePaymentRequest;
use App\Http\Resources\PaymentResource;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Services\TwoC2pService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {

        $validated=$request->validate([
            'sort_by'=>[
                'sometimes','string','in:order_id,payment_method,amount,status,invoice_no,transaction_id,paid_at,created_at,updated_at'
            ],
            'sort_direction' => ['sometimes', 'string', 'in:asc,desc'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'search' => ['sometimes', 'string', 'max:255'],
            'status' => ['sometimes','string','in:paid,pending,failed,refunded'],
            'payment_method' => ['sometimes','string','in:cash,online'],
            'from_date' => ['sometimes', 'date'],
            'to_date' => ['sometimes', 'date', 'after_or_equal:from_date'],

        ]);

        $sortBy = $validated['sort_by'] ?? 'created_at';
        $sortDirection = $validated['sort_direction'] ?? 'desc';
        $perPage = $validated['per_page'] ?? 10;

        $query=Payment::query();

        if(! empty($validated['search']))
        {
            $search=$validated['search'];
            $query->where(function ($q) use ($search) {
                $q->where('invoice_no','LIKE',"%{$search}%")
                ->orWhere('transaction_id','LIKE',"%{$search}%");
            });
        }

        if(isset($validated['status']))
        {
            $query->where('status',$validated['status']);
        }

        if(isset($validated['payment_method']))
        {
            $query->where('payment_method',$validated['payment_method']);
        }
        if(isset($validated['from_date']))
        {
            $query->whereDate('created_at','>=',$validated['from_date']);
        }

        if(isset($validated['to_date']))
        {
            $query->whereDate('created_at','<=',$validated['to_date']);
        }
        
        $payments=$query->orderBy($sortBy,$sortDirection)->paginate($perPage);

        return PaymentResource::collection($payments);
        
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StorePaymentRequest $request)
    {
        $validated=$request->validated();

        if($validated['payment_method'] != 'cash')
        {
            return response()->json([
                'message' => 'This endpoint only accepts cash payments.',

            ],422);

        }

        $payment=DB::transaction(function() use ($validated)
        {
            $order=Order::where('id',$validated['order_id'])
                        ->lockForUpdate()
                        ->firstOrFail();

            $alreadyPaid=$order->payments()
                        ->where('status','paid')
                        ->exists();

            if($alreadyPaid)
                {
                    throw ValidationException::withMessages([
                        'order_id' => ['This order has already been paid.'],
                    ]);
                }

            if(bccomp((string) $validated['amount'],(string) $order->total,2) !==0)
                {
                    throw ValidationException::withMessages([
                        'message' => 'Invalid payment amount.'
                    ]);

                }

            $payment=$order->payments()->create([
                'payment_method'=>'cash',
                'amount'=>$order->total,
                'status'=>'paid',
                'paid_at'=>now(),
            ]);

            return $payment;

            
        });

        return response()->json([
            'message' => 'Cash payment successful.',
            'data' => new PaymentResource($payment),
        ],201);

    }

    public function createOnlinePayment(StorePaymentRequest $request,TwoC2pService $twoC2p)
    {
        $validated=$request->validated();

        if($validated['payment_method'] != 'online')
        {
            return response()->json([
                'message'=>'Only online payments are acccepted',
            ],422);
        }

        $order=Order::findOrFail($validated['order_id']);

        if(number_format((float) $validated['amount'],2,'.','') !== number_format((float) $order->total,2,'.',''))
        {
            return response()->json([
            'message' => 'Invalid payment amount.',
                ], 422);

        }

        if ($order->payments()->where('status', 'paid')->exists()) {
        return response()->json([
            'message' => 'This order has already been paid.',
        ], 422);
        }

        $payment=$order->payments()->create([
            'payment_method'=>'online',
            'amount'=>$order->total,
            'status'=>'pending'
        ]);

        $payment->update([
            'invoice_no'=>'POS' . now()->format('Ymd') . str_pad((string) $payment->id,8,'0',STR_PAD_LEFT)
        ]);

        try {
            $payload=$twoC2p->createPaymentPayload($order,$payment);

            $paymentResponse=$twoC2p->requestPaymentToken($payload);

            if(($paymentResponse['respCode'] ?? null) !== '0000')
            {
                throw new \RuntimeException('2C2P payment token was unsuccessful.');
            }

            return response()->json([
                'message' => 'Payment session created.',
                'data' => [
                    'payment' => new PaymentResource($payment),
                    'checkout_url' => $paymentResponse['webPaymentUrl'] ?? null,
            ],

            ]);
        } catch (\Throwable $th) {
            $payment->update([
                'status'=>'failed'
            ]);

            throw $th;
        }

    }

    public function twoC2pCallback(Request $request,TwoC2pService $twoC2p)
    {
        $request->validate(['payload'=>'required|string']);

        try {
            $data=$twoC2p->decodeBackendResponse($request->input('payload'));

            if(($data['merchantID'] ?? null) !== config('services.two_c2p.merchant_id'))
                {
                    return response()->json([
                    'message' => 'Invalid merchant.',
                ], 400);

                }

            $payment=Payment::where(
                'invoice_no',
                $data['invoiceNo'] ?? ''
            )->first();

            if(!$payment)
            {
                return response()->json([
                    'message'=>'Payment not found.'
                ],404);
            }

            if (number_format((float) $data['amount'], 2, '.', '') !== number_format((float) $payment->amount, 2, '.', '') || ($data['currencyCode'] ?? null) !== config('services.two_c2p.currency')) 
                {
                return response()->json([
                    'message' => 'Invalid payment amount or currency.',
                ], 400);

            


            }

            DB::transaction(function () use ($payment,$data){
                $payment=Payment::whereKey($payment->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if($payment->status==='paid')
                {
                    return;
                }

                if (!empty($payment->transaction_id) && $payment->transaction_id !== ($data['tranRef'] ?? null))
                {
                    throw new \RuntimeException('Transaction reference mismatch.');
                }

                if(($data['respCode'] ?? null) === '0000')
                    {
                        $isSuccessful =(($data['respCode'] ?? null) === '0000') && (($data['paymentStatus'] ?? null) === 'AUTHORIZED');
                        
                        if($isSuccessful)
                        {
                            $payment->update([
                                'status'=>'paid',
                                'transaction_id'=>$data['tranRef'] ?? null,
                                'paid_at'=>now(),
                            ]);
                        }
                        else
                        {
                            $payment->update([
                                'status'=>'failed'
                            ]);
                        }
                        
                    }
                    else
                        {
                            $payment->update([
                                'status'=>'failed'
                            ]);
                        }
            });

            

            return response()->json([
            'message' => 'Payment callback processed.',
        ], 200);

        } catch (\Throwable $th) {
            report($th);

            return response()->json([
            'message' => 'Invalid payment callback.',
        ], 400);

        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Payment $payment)
    {
        return new PaymentResource($payment);
    }

    public function refund(Payment $payment)
    {
        $result=DB::transaction(function () use ($payment){
            $payment=Payment::whereKey($payment->id)
                    ->lockForUpdate()
                    ->firstOrFail();

            if($payment->status !== 'paid')
            {
                return [
                    'success'=>false,
                    'message' => 'Only paid payments can be refunded.',
                ];
            }


            $payment->update([
                'status'=>'refunded'
            ]);

            return [
                'success'=>true,
                'payment'=>$payment
            ];
        });

        if(! $result['success'])
        {
            return response()->json([
                'message'=>$result['message']
            ],422);
        }

        return response()->json([
            'message'=>'Payment refunded successfully',
            'data'=>new PaymentResource($result['payment'])
        ]);
    }
}
