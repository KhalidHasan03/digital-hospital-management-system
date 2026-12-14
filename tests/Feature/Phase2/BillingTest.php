<?php

use App\Modules\Billing\Services\BillCalculator;

test('bill calculator matches manual acceptance case', function () {
    $calc = new BillCalculator;

    $result = $calc->calculate([
        ['description' => 'Service A', 'quantity' => '1', 'unit_price' => '312.00'],
    ], '10', '0');

    expect($result['subtotal'])->toBe('312.00')
        ->and($result['discount_amount'])->toBe('31.20')
        ->and($result['gross_amount'])->toBe('280.80')
        ->and($result['tax_amount'])->toBe('0.00')
        ->and($result['net_amount'])->toBe('280.80');

    $result2 = $calc->calculate([
        ['description' => 'Service A', 'quantity' => '1', 'unit_price' => '312.00'],
    ], '10', '18');

    expect($result2['subtotal'])->toBe('312.00')
        ->and($result2['discount_amount'])->toBe('31.20')
        ->and($result2['gross_amount'])->toBe('280.80')
        ->and($result2['tax_amount'])->toBe('50.54')
        ->and($result2['net_amount'])->toBe('331.34');
});
