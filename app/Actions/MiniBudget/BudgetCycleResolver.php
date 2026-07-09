<?php

namespace App\Actions\MiniBudget;

use Carbon\CarbonImmutable;

class BudgetCycleResolver
{
    public function resolveMonthId(CarbonImmutable $date, int $startDay): string
    {
        $clampedStartDay = $this->clampStartDay($startDay);
        $anchorDate = $date->day >= $clampedStartDay ? $date : $date->subMonth();

        return $anchorDate->format('Y-m');
    }

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public function resolveRange(string $monthId, int $startDay): array
    {
        $clampedStartDay = $this->clampStartDay($startDay);
        $startDate = CarbonImmutable::createFromFormat('Y-m', $monthId)
            ->startOfMonth()
            ->addDays($clampedStartDay - 1);
        $endDate = $startDate->addMonth()->subDay();

        return [$startDate, $endDate];
    }

    public function resolveCurrentMonthId(?CarbonImmutable $today = null, int $startDay = 1): string
    {
        return $this->resolveMonthId($today ?? CarbonImmutable::today(), $startDay);
    }

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public function resolveCycleRange(string $monthId, int $startDay): array
    {
        return $this->resolveRange($monthId, $startDay);
    }

    /**
     * @return array{month_id: string, start: CarbonImmutable, end: CarbonImmutable}
     */
    public function resolveCurrentCycle(?CarbonImmutable $today = null, int $startDay = 1): array
    {
        $today ??= CarbonImmutable::today();
        $monthId = $this->resolveMonthId($today, $startDay);
        [$start, $end] = $this->resolveCycleRange($monthId, $startDay);

        return [
            'month_id' => $monthId,
            'start' => $start,
            'end' => $end,
        ];
    }

    private function clampStartDay(int $startDay): int
    {
        return max(1, min(28, $startDay));
    }
}
