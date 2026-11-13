@php
    $checkNote = app(\Hwkdo\IntranetAppWorkflows\Support\SupervisorBrief::class)->noteForCheck($flow, $checkKey);
@endphp
@if($checkNote !== null)
    <flux:callout icon="information-circle">
        <flux:callout.heading>{{ $checkNote['label'] }}</flux:callout.heading>
        <flux:callout.text>
            <span class="whitespace-pre-wrap">{{ $checkNote['value'] }}</span>
        </flux:callout.text>
    </flux:callout>
@endif
