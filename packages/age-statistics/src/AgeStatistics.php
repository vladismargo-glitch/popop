<?php
declare(strict_types=1);

namespace Popop\Statistics;

use DateTimeImmutable;
use Popop\Collections\Collect;

final class AgeStatistics
{
    public static function birthDate(string $value): ?DateTimeImmutable
    {
        if (!preg_match('/\A\d{4}-\d{2}-\d{2}\z/D', $value)) {
            return null;
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        return $date && $date->format('Y-m-d') === $value && (int) $date->format('Y') > 0
            ? $date : null;
    }

    public function summarize(array $birthDates, DateTimeImmutable $today): array
    {
        $ages = (new Collect($birthDates))
            ->map(static function (mixed $value) use ($today): ?int {
                $date = is_string($value) ? self::birthDate($value) : null;
                return $date && $date <= $today ? $date->diff($today)->y : null;
            })
            ->filter(static fn (?int $age): bool => $age !== null);

        $average = $ages->average();
        return ['count' => $ages->count(), 'average' => $average === null ? null : round($average, 1)];
    }
}
