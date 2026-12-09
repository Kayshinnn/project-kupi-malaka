<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class MidtransController extends Controller
{
    private function setupMidtrans()
    {
        $serverKey = config('midtrans.server_key') ?: env('MIDTRANS_SERVER_KEY', 'SB-Mid-server-UG4Fv~f.r2868AOvC9Qnh-lw');
        $clientKey = config('midtrans.client_key') ?: env('MIDTRANS_CLIENT_KEY', 'Mid-client-0SeiXJpm_vP6mXOj');
        $isProduction = config('midtrans.is_production', false);

        \Midtrans\Config::$serverKey = $serverKey;
        \Midtrans\Config::$clientKey = $clientKey;
        \Midtrans\Config::$isProduction = (bool) $isProduction;
        \Midtrans\Config::$isSanitized = (bool) config('midtrans.is_sanitized', true);
        \Midtrans\Config::$is3ds = (bool) config('midtrans.is_3ds', true);
    }

    /**
     * Internal helper: Generate QRIS and save to DB, returns array
     */
    public function generateQrisForOrder($orderId, $orderNumber, $totalAmount, $customerName): array
    {
        $this->setupMidtrans();

        $params = [
            'payment_type' => 'qris',
            'transaction_details' => [
                'order_id'     => preg_replace('/[^a-zA-Z0-9\-_.~]/', '', $orderNumber) . '-' . time(),
                'gross_amount' => (int) $totalAmount,
            ],
            'customer_details' => [
                'first_name' => $customerName ?? 'Pelanggan',
            ],
            'qris' => [
                'acquirer' => 'gopay',
            ],
        ];

        // Coba acquirer gopay terlebih dahulu, jika belum aktif coba airpay shopee
        $acquirers = ['gopay', 'airpay shopee'];
        $response = null;
        $lastException = null;

        foreach ($acquirers as $acq) {
            try {
                $params['qris']['acquirer'] = $acq;
                $res = \Midtrans\CoreApi::charge($params);
                if ($res && (isset($res->transaction_id) || isset($res->actions))) {
                    $response = $res;
                    break;
                }
            } catch (\Exception $e) {
                $lastException = $e;
                if (str_contains($e->getMessage(), '402') || str_contains($e->getMessage(), 'not activated')) {
                    continue; // Coba acquirer berikutnya
                }
                throw $e;
            }
        }

        if (!$response && $lastException) {
            throw $lastException;
        }

        $transactionId = $response->transaction_id ?? null;
        $qrCodeUrl     = null;

        if (isset($response->actions)) {
            foreach ($response->actions as $action) {
                if ($action->name === 'generate-qr-code') {
                    $qrCodeUrl = $action->url;
                    break;
                }
            }
        }

        if (!$qrCodeUrl && $transactionId) {
            $baseApi = \Midtrans\Config::$isProduction ? 'https://api.midtrans.com' : 'https://api.sandbox.midtrans.com';
            $qrCodeUrl = "{$baseApi}/v2/qris/{$transactionId}/qr-code";
        }

        DB::table('orders')->where('id', $orderId)->update([
            'midtrans_transaction_id' => $transactionId,
            'qr_code_url'             => $qrCodeUrl,
        ]);

        return [
            'qr_code_url'             => $qrCodeUrl,
            'midtrans_transaction_id' => $transactionId,
        ];
    }

    /**
     * Generate QRIS for a given order
     */
    public function generateQris($orderId)
    {
        $order = DB::table('orders')->where('id', $orderId)->first();
        if (!$order) {
            return response()->json(['error' => 'Order tidak ditemukan', 'success' => false], 404);
        }

        // If already has QR, return existing
        if ($order->qr_code_url) {
            return response()->json([
                'success'                 => true,
                'qr_code_url'             => $order->qr_code_url,
                'midtrans_transaction_id' => $order->midtrans_transaction_id,
            ]);
        }

        $this->setupMidtrans();

        $params = [
            'payment_type' => 'qris',
            'transaction_details' => [
                'order_id'     => preg_replace('/[^a-zA-Z0-9\-_.~]/', '', $order->order_number) . '-' . time(),
                'gross_amount' => (int) $order->total_amount,
            ],
            'customer_details' => [
                'first_name' => $order->customer_name ?? 'Pelanggan',
            ],
            'qris' => [
                'acquirer' => 'gopay',
            ],
        ];

        try {
            $acquirers = ['gopay', 'airpay shopee'];
            $response = null;
            $lastException = null;

            foreach ($acquirers as $acq) {
                try {
                    $params['qris']['acquirer'] = $acq;
                    $res = \Midtrans\CoreApi::charge($params);
                    if ($res && (isset($res->transaction_id) || isset($res->actions))) {
                        $response = $res;
                        break;
                    }
                } catch (\Exception $e) {
                    $lastException = $e;
                    if (str_contains($e->getMessage(), '402') || str_contains($e->getMessage(), 'not activated')) {
                        continue;
                    }
                    throw $e;
                }
            }

            if (!$response && $lastException) {
                throw $lastException;
            }

            $transactionId = $response->transaction_id ?? null;
            $qrCodeUrl     = null;

            // Extract QR code URL from actions
            if (isset($response->actions)) {
                foreach ($response->actions as $action) {
                    if ($action->name === 'generate-qr-code') {
                        $qrCodeUrl = $action->url;
                        break;
                    }
                }
            }

            // Fallback: build URL manually
            if (!$qrCodeUrl && $transactionId) {
                $baseApi = \Midtrans\Config::$isProduction ? 'https://api.midtrans.com' : 'https://api.sandbox.midtrans.com';
                $qrCodeUrl = "{$baseApi}/v2/qris/{$transactionId}/qr-code";
            }

            // Save to DB
            DB::table('orders')->where('id', $orderId)->update([
                'midtrans_transaction_id' => $transactionId,
                'qr_code_url'             => $qrCodeUrl,
            ]);

            return response()->json([
                'success'                 => true,
                'qr_code_url'             => $qrCodeUrl,
                'midtrans_transaction_id' => $transactionId,
                'qr_string'               => $response->qr_string ?? null,
            ]);
        } catch (\Exception $e) {
            Log::error('Midtrans QRIS error: ' . $e->getMessage());

            $msg = $e->getMessage();
            $isChannelNotActive = str_contains($msg, '402') || str_contains($msg, 'not activated');

            if ($isChannelNotActive) {
                $userFriendlyMsg = "Layanan QRIS belum aktif di akun Midtrans Production Anda (Error 402: Payment channel is not activated). Harap aktifkan metode pembayaran QRIS di Dashboard Midtrans (menu Payment Methods) atau pilih Bayar Tunai di Kasir.";
            } else {
                $userFriendlyMsg = "Gagal membuat QRIS: " . $msg;
            }

            return response()->json([
                'error'               => $userFriendlyMsg,
                'raw_error'           => $msg,
                'is_channel_inactive' => $isChannelNotActive,
                'success'             => false,
            ], 200);
        }
    }

    /**
     * Handle Midtrans webhook notification
     */
    public function notification(Request $request)
    {
        $this->setupMidtrans();

        try {
            $notif = new \Midtrans\Notification();

            $orderId          = $notif->order_id;          // e.g. "ORD-001-1716000000"
            $statusCode       = $notif->status_code;
            $grossAmount      = $notif->gross_amount;
            $transactionStatus = $notif->transaction_status;
            $paymentType      = $notif->payment_type;
            $fraudStatus      = $notif->fraud_status ?? null;
            $signatureKey     = $notif->signature_key;

            // Verify signature
            $serverKey         = \Midtrans\Config::$serverKey ?: env('MIDTRANS_SERVER_KEY');
            $expectedSignature = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);

            if ($signatureKey !== $expectedSignature) {
                Log::warning('Midtrans: invalid signature for order ' . $orderId);
                return response()->json(['message' => 'Invalid signature'], 403);
            }

            // Find order by midtrans_transaction_id or order_number prefix
            $orderNumber = explode('-', $orderId);
            // order_number format: ORD-YYYYMMDD-XXXX, midtrans order_id: ORD-YYYYMMDD-XXXX-timestamp
            // So we match midtrans_transaction_id directly
            $order = DB::table('orders')
                ->where('midtrans_transaction_id', $notif->transaction_id ?? null)
                ->orWhere(function ($q) use ($orderId) {
                    // Try matching order_number by stripping last segment (timestamp)
                    $parts = explode('-', $orderId);
                    if (count($parts) > 1) {
                        array_pop($parts); // remove timestamp
                        $q->where('order_number', implode('-', $parts));
                    }
                })
                ->first();

            if (!$order) {
                Log::warning('Midtrans notification: order not found for ' . $orderId);
                return response()->json(['message' => 'Order not found'], 404);
            }

            // Determine new status
            $newStatus = null;
            if ($transactionStatus === 'settlement' || $transactionStatus === 'capture') {
                if ($paymentType === 'credit_card' && $fraudStatus !== 'accept') {
                    // skip fraud
                } else {
                    $newStatus = 'Sudah Dibayar';
                }
            } elseif (in_array($transactionStatus, ['cancel', 'deny', 'expire'])) {
                $newStatus = 'Dibatalkan';
            } elseif ($transactionStatus === 'pending') {
                $newStatus = 'Menunggu Pembayaran';
            }

            if ($newStatus) {
                $updateData = ['status' => $newStatus];
                if ($newStatus === 'Sudah Dibayar') {
                    $updateData['paid_at'] = now();
                }
                DB::table('orders')->where('id', $order->id)->update($updateData);

                // Log to activity_logs if table exists
                try {
                    DB::table('activity_logs')->insert([
                        'description' => "Midtrans webhook: Order #{$order->order_number} -> {$newStatus} ({$transactionStatus})",
                        'created_at'  => now(),
                        'updated_at'  => now(),
                    ]);
                } catch (\Exception $e) {
                    // activity_logs table may not exist or have different schema
                }

                Log::info("Midtrans: Order #{$order->order_number} updated to {$newStatus}");
            }

            return response()->json(['message' => 'OK']);
        } catch (\Exception $e) {
            Log::error('Midtrans notification error: ' . $e->getMessage());
            return response()->json(['message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Check QRIS payment status (polling endpoint)
     */
    public function checkStatus($orderId)
    {
        $order = DB::table('orders')->where('id', $orderId)->first();
        if (!$order) {
            return response()->json(['error' => 'Order tidak ditemukan'], 404);
        }

        // If already paid, return immediately
        if ($order->status === 'Sudah Dibayar') {
            return response()->json(['status' => 'Sudah Dibayar', 'paid' => true]);
        }

        // Check live status from Midtrans if we have a transaction_id
        if ($order->midtrans_transaction_id) {
            $this->setupMidtrans();
            try {
                $status = \Midtrans\Transaction::status($order->midtrans_transaction_id);
                $transactionStatus = $status->transaction_status ?? 'unknown';

                if ($transactionStatus === 'settlement') {
                    DB::table('orders')->where('id', $orderId)->update([
                        'status'  => 'Sudah Dibayar',
                        'paid_at' => now(),
                    ]);
                    return response()->json(['status' => 'Sudah Dibayar', 'paid' => true]);
                } elseif (in_array($transactionStatus, ['cancel', 'deny', 'expire'])) {
                    DB::table('orders')->where('id', $orderId)->update(['status' => 'Dibatalkan']);
                    return response()->json(['status' => 'Dibatalkan', 'paid' => false]);
                }
            } catch (\Exception $e) {
                Log::info('Midtrans status check error: ' . $e->getMessage());
            }
        }

        return response()->json(['status' => $order->status, 'paid' => false]);
    }

    /**
     * Download QRIS image as PNG so customers can open it directly in DANA/GoPay/OVO/m-Banking
     */
    public function downloadQris($orderId)
    {
        $order = DB::table('orders')->where('id', $orderId)->first();
        if (!$order || empty($order->qr_code_url)) {
            abort(404, 'Kode QRIS tidak ditemukan.');
        }

        $safeNum = preg_replace('/[^a-zA-Z0-9\-]/', '', $order->order_number);
        $filename = 'QRIS-KupiMalaka-' . ($safeNum ?: $orderId) . '.png';

        $ch = curl_init($order->qr_code_url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_SSL_VERIFYPEER => false,
        ]);
        $imageData = curl_exec($ch);
        $httpCode  = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $contentType = curl_getinfo($ch, CURLINFO_CONTENT_TYPE) ?: 'image/png';
        curl_close($ch);

        if (!$imageData || $httpCode >= 400) {
            return redirect()->away($order->qr_code_url);
        }

        return response($imageData, 200, [
            'Content-Type'        => $contentType,
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control'       => 'no-store, no-cache',
        ]);
    }
}
