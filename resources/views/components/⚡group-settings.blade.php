<?php

use Livewire\Component;

new class extends Component
{
    public string $title = 'Group Settings';
};
?>

<div class="group-settings">
    <h4>{{ $title }}</h4>
    <div class="group-body">
        {{ $slot }}
    </div>
</div>
