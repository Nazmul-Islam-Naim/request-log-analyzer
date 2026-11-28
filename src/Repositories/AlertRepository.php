<?php

namespace NIN\RequestLogAnalyzer\Repositories;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use NIN\RequestLogAnalyzer\Contracts\AlertRepositoryInterface;

/**
 * AlertRepository — persists alert state in the rla_alert_states table.
 *
 * Stores the last time each alert type was sent so AlertChecker can honour
 * the configured cooldown. Persistent storage (rather than a TTL cache) means
 * the timestamp never silently expires and re-arms an alert early.
 *
 * Rows (alert_type):
 *   error — last time an error alert was sent
 *   slow  — last time a slow request alert was sent
 */
class AlertRepository implements AlertRepositoryInterface
{
    private const TABLE = 'rla_alert_states';

    private const TYPE_ERROR = 'error';

    private const TYPE_SLOW = 'slow';

    public function getLastErrorAlertTime(): ?int
    {
        return $this->getLastSentAt(self::TYPE_ERROR);
    }

    public function getLastSlowAlertTime(): ?int
    {
        return $this->getLastSentAt(self::TYPE_SLOW);
    }

    public function recordErrorAlert(): void
    {
        $this->record(self::TYPE_ERROR);
    }

    public function recordSlowAlert(): void
    {
        $this->record(self::TYPE_SLOW);
    }

    private function getLastSentAt(string $type): ?int
    {
        $value = DB::table(self::TABLE)
            ->where('alert_type', $type)
            ->value('last_sent_at');

        return $value === null ? null : Carbon::parse($value)->getTimestamp();
    }

    private function record(string $type): void
    {
        DB::table(self::TABLE)->upsert(
            [['alert_type' => $type, 'last_sent_at' => Carbon::now()]],
            ['alert_type'],
            ['last_sent_at']
        );
    }
}
