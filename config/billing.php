<?php

return [
    // Paper width of the receipt printer in millimetres: 80 or 58.
    'receipt_width' => (int) env('RECEIPT_WIDTH_MM', 80),

    'methods' => ['cash' => 'Cash', 'card' => 'Card', 'bank_transfer' => 'Bank transfer', 'online' => 'Online', 'cheque' => 'Cheque'],

    // "discount" lines are taken off the bill.
    'charge_categories' => ['food' => 'Food and drinks', 'room' => 'Room extra', 'activity' => 'Activity', 'service' => 'Service charge or tax', 'damage' => 'Damage', 'fee' => 'Cancellation or other fee', 'other' => 'Other', 'discount' => 'Discount'],

    'expense_categories' => ['Food and drink supplies', 'Salaries', 'Electricity and water', 'Repairs and maintenance', 'Housekeeping supplies', 'Marketing', 'Commission', 'Taxes and fees', 'Other'],
];
