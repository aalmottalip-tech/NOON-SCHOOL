<?php

namespace App\View\Components;

use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * Navigation Item Component
 */
class NavItem extends Component
{
    public function __construct(
        public string $route,
        public string $icon,
        public string $label,
    ) {}

    public function render(): View|Closure|string
    {
        return view('components.nav-item');
    }

    public function isActive(): bool
    {
        try {
            return request()->routeIs($this->route);
        } catch (\Exception) {
            return false;
        }
    }
}
