<?php

namespace App\Services;

use App\Models\EmailLog;
use App\Models\Order;
use App\Models\PremiumAccount;
use App\Mail\PremiumAccountMail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class PremiumAccountService
{
    /**
     * Assign premium accounts to an order and send them via email.
     * Called after payment is confirmed.
     */
    public function fulfillOrder(Order $order): void
    {
        DB::transaction(function () use ($order) {
            $accounts = PremiumAccount::where('product_id', $order->product_id)
                ->where('status', 'available')
                ->lockForUpdate()
                ->take($order->quantity)
                ->get();

            if ($accounts->count() < $order->quantity) {
                $order->update(['status' => 'out_of_stock']);
                Log::warning('Not enough premium accounts for order', ['order_id' => $order->id]);

                return;
            }

            // Mark accounts as sold and link to order
            foreach ($accounts as $account) {
                $account->update([
                    'status'   => 'sold',
                    'order_id' => $order->id,
                ]);
            }

            // Mark order as fulfilled
            $order->update(['status' => 'fulfilled']);

            // Send accounts via email
            $this->sendAccountEmail($order, $accounts->all());
        });
    }

    private function sendAccountEmail(Order $order, array $accounts): void
    {
        $to      = $order->customer->email;
        $subject = 'Your Premium Account - Order ' . $order->order_code;

        try {
            Mail::to($to)->send(new PremiumAccountMail($order, $accounts));

            EmailLog::create([
                'order_id' => $order->id,
                'to_email' => $to,
                'subject'  => $subject,
                'type'     => 'premium_account',
                'status'   => 'sent',
                'sent_at'  => now(),
            ]);
        } catch (\Throwable $e) {
            Log::error('Failed to send premium account email', [
                'order_id' => $order->id,
                'error'    => $e->getMessage(),
            ]);

            EmailLog::create([
                'order_id'      => $order->id,
                'to_email'      => $to,
                'subject'       => $subject,
                'type'          => 'premium_account',
                'status'        => 'failed',
                'sent_at'       => now(),
                'error_message' => $e->getMessage(),
            ]);
        }
    }
}
