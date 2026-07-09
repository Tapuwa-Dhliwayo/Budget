<section class="space-y-4">
    <flux:card class="p-5">
        <div class="flex items-start justify-between gap-4">
            <div>
                <p class="font-body text-xs font-semibold uppercase tracking-wide text-ra-primary-soft">Recovery progress</p>
                <p class="mt-2 font-display min-w-0 break-words text-base font-semibold tabular-nums text-ra-text">Recovery progress</p>
                <p class="mt-2 font-body text-sm text-ra-text-muted">XP and badges summarize real actions already recorded elsewhere in the app.</p>
            </div>

            <a href="{{ route('more.index') }}" wire:navigate class="rounded-full border border-ra-border bg-ra-bg/35 px-3 py-2 font-body text-xs font-semibold uppercase tracking-wide text-ra-text-muted transition hover:text-ra-text">
                Back
            </a>
        </div>

        <div class="mt-5 grid gap-3 md:grid-cols-4">
            <flux:card size="sm" class="min-w-0 p-4">
                <p class="font-body text-xs uppercase tracking-wider text-ra-text-subtle">Level</p>
                <p class="mt-2 font-display min-w-0 break-words text-base font-semibold tabular-nums text-ra-text">{{ $summary['level'] }}</p>
            </flux:card>
            <flux:card size="sm" class="min-w-0 p-4">
                <p class="font-body text-xs uppercase tracking-wider text-ra-text-subtle">Total XP</p>
                <p class="mt-2 font-display min-w-0 break-words text-base font-semibold tabular-nums text-ra-primary-soft">{{ $summary['profile']->total_xp }}</p>
            </flux:card>
            <flux:card size="sm" class="min-w-0 p-4">
                <p class="font-body text-xs uppercase tracking-wider text-ra-text-subtle">Current streak</p>
                <p class="mt-2 font-display min-w-0 break-words text-base font-semibold tabular-nums text-ra-success">{{ $summary['profile']->current_streak }} days</p>
            </flux:card>
            <flux:card size="sm" class="min-w-0 p-4">
                <p class="font-body text-xs uppercase tracking-wider text-ra-text-subtle">Expenses logged</p>
                <p class="mt-2 font-display min-w-0 break-words text-base font-semibold tabular-nums text-ra-text">{{ $summary['profile']->total_expenses_logged }}</p>
            </flux:card>
        </div>

        <div class="mt-5 rounded-2xl border border-ra-border bg-ra-bg/35 p-4">
            <div class="flex items-center justify-between font-body text-xs text-ra-text-muted">
                <span>Level {{ $summary['level'] }} progress</span>
                <span>{{ $summary['level_progress'] }}/100 XP</span>
            </div>
            <flux:progress class="mt-2" :value="$summary['level_progress']" max="100" />
            <p class="mt-2 font-body text-xs text-ra-text-muted">{{ $summary['xp_to_next_level'] }} XP to next level.</p>
        </div>
    </flux:card>

    <flux:card class="p-5">
        <p class="font-body text-xs font-semibold uppercase tracking-wide text-ra-accent">Badges</p>
        <p class="mt-2 font-display min-w-0 break-words text-base font-semibold text-ra-text">Earned and available milestones</p>

        <div class="mt-5 grid grid-cols-2 gap-3 md:grid-cols-3">
            @foreach ($summary['available_badges'] as $badge)
                <div wire:key="badge-{{ $badge['id'] }}" class="{{ $badge['earned'] ? 'border-ra-success/35 bg-ra-success/10' : 'border-ra-border bg-ra-bg/35 opacity-70' }} rounded-2xl border p-4">
                    <p class="{{ $badge['earned'] ? 'text-ra-success' : 'text-ra-text-subtle' }} font-display min-w-0 break-words text-base font-semibold">{{ $badge['label'] }}</p>
                    <p class="mt-2 font-body text-xs text-ra-text-muted">{{ $badge['earned'] ? 'Earned' : 'Locked' }}</p>
                </div>
            @endforeach
        </div>
    </flux:card>

    <flux:card class="p-5">
        <p class="font-body text-xs font-semibold uppercase tracking-wide text-ra-primary-soft">Event feed</p>
        <p class="mt-2 font-display min-w-0 break-words text-base font-semibold text-ra-text">Recent recovery XP</p>

        @if ($summary['events']->isEmpty())
            <p class="mt-4 rounded-2xl border border-dashed border-ra-border px-4 py-5 font-body text-sm text-ra-text-muted">
                No recovery XP events yet. Logging expenses currently creates the first progress events.
            </p>
        @else
            <div class="mt-4 space-y-3">
                @foreach ($summary['events'] as $event)
                    <flux:card size="sm" wire:key="recovery-event-{{ $event->id }}" class="min-w-0 p-4">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <p class="font-body text-sm font-semibold text-ra-text">{{ $event->message }}</p>
                                <p class="mt-1 font-body text-xs text-ra-text-muted">
                                    {{ str($event->event_type->value)->replace('_', ' ')->title() }} · {{ $event->occurred_on->format('j M Y') }}
                                </p>
                            </div>

                            <p class="font-display min-w-0 break-words text-base font-semibold tabular-nums text-ra-primary-soft">+{{ $event->xp_earned }} XP</p>
                        </div>
                    </flux:card>
                @endforeach
            </div>
        @endif
    </flux:card>
</section>
