<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class ApiPaymentController extends Controller
{
     public function initiate(Request $request)
    {
        $tran_id = uniqid();

        $post_data = [
            'store_id' => env('SSLCZ_STORE_ID'),
            'store_passwd' => env('SSLCZ_STORE_PASSWORD'),
            'total_amount' => 10,
            'currency' => 'BDT',
            'tran_id' => $tran_id,
            'success_url' => route('payment.success'),
            'fail_url' => route('payment.fail'),
            'cancel_url' => route('payment.cancel'),
            'cus_name' => 'Customer Name',
            'cus_email' => 'customer@mail.com',
            'cus_add1' => 'Dhaka',
            'cus_city' => 'Dhaka',
            'cus_country' => 'Bangladesh',
            'cus_phone' => '8801XXXXXXXXX',
            'shipping_method' => 'NO',
            'product_name' => 'Test Product',
            'product_category' => 'General',
            'product_profile' => 'general',
        ];

        // Save order
        DB::table('orders')->updateOrInsert(
            ['transaction_id' => $tran_id],
            [
                'name' => $post_data['cus_name'],
                'email' => $post_data['cus_email'],
                'phone' => $post_data['cus_phone'],
                'amount' => $post_data['total_amount'],
                'status' => 'Pending',
                'address' => $post_data['cus_add1'],
                'currency' => $post_data['currency'],
            ]
        );

        // Call API
        $base_url = env('SSLCZ_TESTMODE') == 'true'
            ? 'https://sandbox.sslcommerz.com/gwprocess/v4/api.php'
            : 'https://securepay.sslcommerz.com/gwprocess/v4/api.php';

        $response = Http::asForm()->post($base_url, $post_data);

        if ($response->successful()) {
            $res = $response->json();
            if (isset($res['GatewayPageURL'])) {
                return response()->json([
                    'status' => 'success',
                    'url' => $res['GatewayPageURL'],
                    'sessionkey' => $res['sessionkey']
                ]);
            }
        }

        return response()->json(['status' => 'fail', 'message' => 'Failed to create payment session.'], 500);
    }

    // 2️⃣ SUCCESS CALLBACK
    public function success(Request $request)
    {
        $tran_id = $request->input('tran_id');
        $amount = $request->input('amount');
        $currency = $request->input('currency');

        $validation = $this->validatePayment($tran_id, $amount, $currency);

        if ($validation['status'] === 'VALID') {
            DB::table('orders')->where('transaction_id', $tran_id)->update(['status' => 'Processing']);
            return response()->json(['message' => 'Payment Successful']);
        }

        return response()->json(['message' => 'Payment validation failed'], 400);
    }

    // 3️⃣ FAIL CALLBACK
    public function fail(Request $request)
    {
        $tran_id = $request->input('tran_id');
        DB::table('orders')->where('transaction_id', $tran_id)->update(['status' => 'Failed']);
        return response()->json(['message' => 'Payment Failed']);
    }

    // 4️⃣ CANCEL CALLBACK
    public function cancel(Request $request)
    {
        $tran_id = $request->input('tran_id');
        DB::table('orders')->where('transaction_id', $tran_id)->update(['status' => 'Canceled']);
        return response()->json(['message' => 'Payment Canceled']);
    }

    // 5️⃣ IPN HANDLER
    public function ipn(Request $request)
    {
        $tran_id = $request->input('tran_id');
        if (!$tran_id) {
            return response()->json(['message' => 'Invalid IPN Data'], 400);
        }

        $order = DB::table('orders')->where('transaction_id', $tran_id)->first();

        if (!$order || $order->status !== 'Pending') {
            return response()->json(['message' => 'Transaction already processed']);
        }

        $validation = $this->validatePayment($tran_id, $order->amount, $order->currency);

        if ($validation['status'] === 'VALID') {
            DB::table('orders')->where('transaction_id', $tran_id)->update(['status' => 'Processing']);
            return response()->json(['message' => 'IPN Success']);
        }

        return response()->json(['message' => 'IPN Validation Failed'], 400);
    }

    // 6️⃣ VALIDATE PAYMENT WITH SSL API
    private function validatePayment($tran_id, $amount, $currency)
    {
        $base_url = env('SSLCZ_TESTMODE') == 'true'
            ? 'https://sandbox.sslcommerz.com/validator/api/validationserverAPI.php'
            : 'https://securepay.sslcommerz.com/validator/api/validationserverAPI.php';

        $response = Http::get($base_url, [
            'val_id' => request('val_id'),
            'store_id' => env('SSLCZ_STORE_ID'),
            'store_passwd' => env('SSLCZ_STORE_PASSWORD'),
            'format' => 'json',
        ]);

        if ($response->successful()) {
            return $response->json();
        }

        return ['status' => 'FAILED'];
    }
}
