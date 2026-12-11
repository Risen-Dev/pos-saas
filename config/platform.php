<?php

return [
    /*
     * GrowPOS takes no commission on automatic (Midtrans) QRIS. The only amount that may be
     * deducted from a store's wallet is the payment gateway's own fee, passed through at cost.
     * 0 means GrowPOS absorbs it. Example: 0.007 for a 0.7% gateway fee.
     */
    'qris_gateway_fee_rate' => (float) env('QRIS_GATEWAY_FEE_RATE', 0),
];
