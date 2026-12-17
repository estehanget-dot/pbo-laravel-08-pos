<?php

return [
    'store_name' => env('POS_STORE_NAME', 'SmartCash POS'),
    'store_address' => env('POS_STORE_ADDRESS', 'Jl. Ahmad Yani No. 12, Pringsewu'),
    'store_phone' => env('POS_STORE_PHONE', '(0729) 21000'),
    'receipt_footer' => env('POS_RECEIPT_FOOTER', 'Terima kasih telah berbelanja di SmartCash.'),
    'timezone' => env('APP_TIMEZONE', 'Asia/Jakarta'),

    'low_stock_threshold' => (int) env('POS_LOW_STOCK_THRESHOLD', 5),
    'member_discount_rate' => (float) env('POS_MEMBER_DISCOUNT_RATE', 5),
    'point_rupiah_value' => (int) env('POS_POINT_RUPIAH_VALUE', 100),
    'point_earn_divisor' => (int) env('POS_POINT_EARN_DIVISOR', 10000),
];
