<?php

namespace App\Support\Dashboard;

class WidgetRegistry
{
    /** @var array<int, array<string, mixed>> */
    private array $widgets = [];

    public function register(string $key, string $title, callable $resolver, string $permission = '', int $order = 100): void
    {
        $this->widgets[$key] = [
            'key' => $key,
            'title' => $title,
            'resolver' => $resolver,
            'permission' => $permission,
            'order' => $order,
        ];
    }

    /** @return array<int, array<string, mixed>> */
    public function all(): array
    {
        $widgets = array_values($this->widgets);
        usort($widgets, fn ($a, $b) => $a['order'] <=> $b['order']);

        return $widgets;
    }
}
