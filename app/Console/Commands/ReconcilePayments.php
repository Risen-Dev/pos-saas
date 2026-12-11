<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Services\MidtransGateway;
use App\Services\OrderPaymentService;
use Illuminate\Console\Command;

class ReconcilePayments extends Command
{
    protected $signature = 'growpos:reconcile-payments {--limit=100}';

    protected $description = 'Poll existing QRIS references; never create new charges';

    public function handle(MidtransGateway $gateway, OrderPaymentService $payments): int
    {
        $limit = max(1, min(500, (int) $this->option('limit')));
        // Pending or flagged QRIS, plus QRIS cancelled in the last six hours: the customer may still
        // have paid the code. References older than three days are left to the manual review page,
        // so one broken reference cannot keep failing the scheduler forever.
        $orders = Order::withoutGlobalScopes()->where('payment_method', 'midtrans')->where('payment_status', 'unpaid')
            ->where(fn ($query) => $query->where('order_status', 'pending')->orWhere('payment_attention', true)
                ->orWhere(fn ($voided) => $voided->where('order_status', 'cancelled')->where('created_at', '>=', now()->subHours(6))->where('updated_at', '<', now()->subMinutes(10))))
            ->where('created_at', '<', now()->subMinute())->where('created_at', '>=', now()->subDays(3))
            ->orderBy('updated_at')->limit($limit)->get();
        $errors = 0;
        foreach ($orders as $order) {
            try {
                $payments->apply($order->id, $gateway->status($order->invoice_number));
                Order::withoutGlobalScopes()->whereKey($order->id)->update(['updated_at' => now()]);
            } catch (\Throwable $exception) {
                $errors++;
                // Conditional update cannot overwrite a concurrent successful settlement.
                Order::withoutGlobalScopes()->whereKey($order->id)->where('payment_status', 'unpaid')->update(['payment_attention' => true, 'updated_at' => now()]);
                report($exception);
            }
        }
        $this->line('Checked '.$orders->count().' existing references; '.$errors.' require another check.');

        return $errors ? self::FAILURE : self::SUCCESS;
    }
}
