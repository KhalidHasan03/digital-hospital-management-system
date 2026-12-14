<?php

namespace App\Modules\Billing\Services;

class BillCalculator
{
    private int $scale = 2;

    public function calculate(array $items, string $discountPercent = '0', string $taxPercent = '0'): array
    {
        $subtotal = '0.00';
        $normalizedItems = [];

        foreach ($items as $item) {
            $qty = $this->toMoney((string) ($item['quantity'] ?? '1'), 4);
            $unit = $this->toMoney((string) ($item['unit_price'] ?? '0'));
            $amount = $this->mul($qty, $unit);
            $subtotal = $this->add($subtotal, $amount);
            $normalizedItems[] = [
                'charge_id' => $item['charge_id'] ?? null,
                'description' => $item['description'] ?? 'Item',
                'quantity' => $this->toMoney($qty, 2),
                'unit_price' => $unit,
                'amount' => $amount,
            ];
        }

        $discountPercent = $this->clampPercent($discountPercent);
        $taxPercent = $this->clampPercent($taxPercent);

        $discountAmount = $this->percentOf($subtotal, $discountPercent);
        $grossAmount = $this->sub($subtotal, $discountAmount);
        if (bccomp($grossAmount, '0', 2) === -1) {
            $grossAmount = '0.00';
        }
        $taxAmount = $this->percentOf($grossAmount, $taxPercent);
        $netAmount = $this->add($grossAmount, $taxAmount);

        return [
            'items' => $normalizedItems,
            'subtotal' => $subtotal,
            'discount_percent' => $this->toMoney($discountPercent),
            'discount_amount' => $discountAmount,
            'tax_percent' => $this->toMoney($taxPercent),
            'tax_amount' => $taxAmount,
            'gross_amount' => $grossAmount,
            'net_amount' => $netAmount,
        ];
    }

    public function add(string $a, string $b): string
    {
        return $this->toMoney(bcadd($this->toMoney($a), $this->toMoney($b), 6));
    }

    public function sub(string $a, string $b): string
    {
        return $this->toMoney(bcsub($this->toMoney($a), $this->toMoney($b), 6));
    }

    public function mul(string $a, string $b): string
    {
        return $this->toMoney(bcmul($a, $b, 6));
    }

    public function percentOf(string $amount, string $percent): string
    {
        return $this->toMoney(bcdiv(bcmul($this->toMoney($amount), $this->toMoney($percent), 6), '100', 6));
    }

    public function toMoney(string $value, int $scale = 2): string
    {
        $value = trim($value) === '' ? '0' : trim($value);
        if (! preg_match('/^-?\d+(\.\d+)?$/', $value)) {
            $value = '0';
        }
        $factor = bcpow('10', (string) $scale, 0);
        $shifted = bcmul($value, $factor, $scale + 6);
        $rounded = bcadd($shifted, bccomp($shifted, '0', 10) >= 0 ? '0.5' : '-0.5', 0);
        $rounded = bcadd($rounded, '0', 0); // truncate decimals
        $int = explode('.', $rounded, 2)[0];
        $negative = str_starts_with($int, '-');
        $int = ltrim($int, '-');
        $int = bcdiv($int, '1', 0);
        $padded = str_pad($int, $scale + 1, '0', STR_PAD_LEFT);
        $whole = substr($padded, 0, -$scale);
        $frac = substr($padded, -$scale);

        return ($negative ? '-' : '').$whole.($scale > 0 ? '.'.$frac : '');
    }

    private function clampPercent(string $percent): string
    {
        $p = $this->toMoney($percent);
        if (bccomp($p, '0', 2) === -1) {
            return '0.00';
        }
        if (bccomp($p, '100', 2) === 1) {
            return '100.00';
        }

        return $p;
    }
}
