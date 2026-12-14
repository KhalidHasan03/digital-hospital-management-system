<?php

use App\Support\Dashboard\WidgetRegistry;

test('dashboard widget registry stores and sorts widgets', function () {
    $registry = new WidgetRegistry;
    $registry->register('b', 'B', fn () => 2, 'dashboard.view', 20);
    $registry->register('a', 'A', fn () => 1, 'dashboard.view', 10);

    $widgets = $registry->all();

    expect($widgets)->toHaveCount(2);
    expect($widgets[0]['key'])->toBe('a');
    expect($widgets[1]['title'])->toBe('B');
});
