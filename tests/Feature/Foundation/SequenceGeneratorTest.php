<?php

use App\Support\SequenceGenerator;
use Illuminate\Support\Facades\DB;

test('sequence generator produces incrementing ids', function () {
    $generator = app(SequenceGenerator::class);

    expect($generator->next('PAT'))->toBe('PAT000001');
    expect($generator->next('PAT'))->toBe('PAT000002');
    expect($generator->next('OPD'))->toBe('OPD000001');
});

test('sequence generator is atomic under repeated increments', function () {
    $generator = app(SequenceGenerator::class);

    $ids = [];
    for ($i = 0; $i < 20; $i++) {
        $ids[] = $generator->next('INV');
    }

    expect($ids)->toHaveCount(20);
    expect($ids[0])->toBe('INV000001');
    expect($ids[19])->toBe('INV000020');
    expect(DB::table('sequences')->where('prefix', 'INV')->value('last_number'))->toBe(20);
});
