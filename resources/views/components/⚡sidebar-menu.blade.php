<?php

use Livewire\Component;

new class extends Component
{
    public string $name = '';
    public string $route = '';
    public string $icon = '';
};
?>

<a wire:navigate href="{{ route($route) }}" @class([
    'sidemenu',
    'menu-active' => request()->routeIs($route)
])>
    <i class="{{ $icon }}"></i>
    {{ $name }}
</a>
