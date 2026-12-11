<?php

use Livewire\Component;

new class extends Component
{
    public string $title = 'Page Header';
};
?>

<div class="page-header">
    <h1>{{ $title }}</h1>
    <div @class([
        'description-wrapper' => $slots->has('note')
    ])>
        <p class="description">
            {{ $slot }}
        </p>
        @if($slots->has('note'))
            <span class="note">
                {{ $slots['note'] }}
            </span>
        @endif
    </div>
</div>
