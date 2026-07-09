<?php

namespace App\Actions\MiniBudget;

use App\Models\Enums\RecoveryXpEventType;
use App\Models\GamificationEvent;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

class RecordRecoveryXpEvent
{
    public function __construct(
        public RebuildGamificationProfile $rebuildGamificationProfile,
    ) {
    }

    public function handle(
        RecoveryXpEventType $eventType,
        CarbonImmutable|string $occurredOn,
        string $sourceType,
        ?int $sourceId,
        string $message,
    ): GamificationEvent {
        $occurredOn = $occurredOn instanceof CarbonImmutable
            ? $occurredOn
            : CarbonImmutable::parse($occurredOn);
        $eventKey = $sourceId === null
            ? "{$sourceType}:".Str::uuid().":{$eventType->value}"
            : "{$sourceType}:{$sourceId}:{$eventType->value}";
        $event = GamificationEvent::query()->updateOrCreate(
            ['event_key' => $eventKey],
            [
                'event_type' => $eventType,
                'xp_earned' => $eventType->xp(),
                'occurred_on' => $occurredOn->toDateString(),
                'message' => trim($message),
                'source_type' => $sourceType,
                'related_id' => $sourceId,
            ],
        );

        $this->rebuildGamificationProfile->handle();

        return $event;
    }

    public function forget(RecoveryXpEventType $eventType, string $sourceType, int $sourceId): void
    {
        GamificationEvent::query()
            ->where('event_key', "{$sourceType}:{$sourceId}:{$eventType->value}")
            ->delete();

        $this->rebuildGamificationProfile->handle();
    }
}
