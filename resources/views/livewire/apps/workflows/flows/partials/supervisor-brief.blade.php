@php
    $briefLines = app(\Hwkdo\IntranetAppWorkflows\Support\SupervisorBrief::class)->lines($flow);
@endphp
@if($briefLines !== [])
    <div class="rounded-lg border border-zinc-200 p-4 dark:border-zinc-700">
        <flux:heading size="sm" class="mb-3">Angaben des Vorgesetzten</flux:heading>
        <dl class="space-y-3">
            @foreach($briefLines as $line)
                <div wire:key="supervisor-brief-{{ $loop->index }}">
                    <dt class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ $line['label'] }}</dt>
                    <dd class="mt-0.5 whitespace-pre-wrap text-sm text-zinc-900 dark:text-zinc-100">{{ $line['value'] }}</dd>
                </div>
            @endforeach
        </dl>
    </div>
@endif
