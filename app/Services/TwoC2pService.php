<?php 

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Support\Facades\Http;

class TwoC2pService
{
    public function generateToken(array $payload): string
    {
        $secretKey=config('services.two_c2p.secret_key');

        return JWT::encode(
            $payload,
            $secretKey,
            'HS256'
        );
    }

    public function createPaymentPayload(Order $order,Payment $payment): array
    {
        return [
            'merchantID' =>config('services.two_c2p.merchant_id'),
            'invoiceNo'  =>$payment->invoice_no,
            'description'=>'Restaurant POS Order'.$order->order_number,
            'amount'     =>number_format((float) $order->total,2,'.',''),
            'currencyCode'=>config('services.two_c2p.currency'),
            'locale'    =>'en',
            'frontendReturnUrl' => config('services.two_c2p.frontend_url') . '/payment/return',
            'backendReturnUrl' =>config('services.two_c2p.backend_public_url') . '/api/payments/2c2p/callback',
            'nonceStr'=>bin2hex(random_bytes(16))

        ];
    }

    public function requestPaymentToken(array $payload): array
    {
        $jwt=$this->generateToken($payload);
        $response=Http::acceptJson()
                ->post(config('services.two_c2p.base_url').'/payment/4.5/paymentToken',
                [
                    'payload' => $jwt,
                ]);

        if($response->failed())
        {
            throw new \RuntimeException(
                '2CP request failed'. $response->body()
            );
        }

        $responseData=$response->json();
        if(!isset($responseData['payload']))
        {
            throw new \RuntimeException(
                'Invalid 2C2P response.'
            );
        }

        $decoded=JWT::decode(
            $responseData['payload'],
            new Key(
                config('services.two_c2p.secret_key'),
                'HS256'
            )
        );

        return (array) $decoded;
                
    }
    public function decodeBackendResponse(string $token): array
    {
        $decoded=JWT::decode(
            $token,
            new Key(
                config('services.two_c2p.secret_key'),
                'HS256'
            )
        );

        return (array) $decoded;
    }

   
}
