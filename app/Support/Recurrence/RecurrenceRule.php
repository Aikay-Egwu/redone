<?php

namespace App\Support\Recurrence;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use InvalidArgumentException;
use LogicException;

/**
 * A small, dependency-free subset of the iCalendar RRULE syntax.
 *
 * Supports `FREQ=DAILY|WEEKLY|MONTHLY`, `INTERVAL`, `BYDAY` (weekly only)
 * and `UNTIL`. Anything else is rejected so the API never silently accepts
 * a rule it cannot honour.
 */
final class RecurrenceRule
{
    private const FREQUENCIES = ['DAILY', 'WEEKLY', 'MONTHLY'];

    /** ISO weekday numbers, Monday = 1, exactly as Carbon reports them. */
    private const WEEKDAYS = [
        'MO' => 1,
        'TU' => 2,
        'WE' => 3,
        'TH' => 4,
        'FR' => 5,
        'SA' => 6,
        'SU' => 7,
    ];

    private const WEEKDAY_LABELS = [
        1 => 'Mon',
        2 => 'Tue',
        3 => 'Wed',
        4 => 'Thu',
        5 => 'Fri',
        6 => 'Sat',
        7 => 'Sun',
    ];

    private const OPTIONS = ['FREQ', 'INTERVAL', 'BYDAY', 'UNTIL'];

    /**
     * @param  list<int>  $byDay  ISO weekday numbers, ascending.
     */
    private function __construct(
        private readonly string $frequency,
        private readonly int $interval,
        private readonly array $byDay,
        private readonly ?CarbonImmutable $until,
    ) {}

    /**
     * Parse a user supplied rule, rejecting anything outside the subset.
     *
     * @throws InvalidArgumentException when the rule is malformed or unsupported
     */
    public static function parse(string $rule): self
    {
        $rule = trim($rule);

        if ($rule === '') {
            throw new InvalidArgumentException('A recurrence rule cannot be empty.');
        }

        $parts = [];

        foreach (explode(';', $rule) as $segment) {
            $segment = trim($segment);

            if ($segment === '') {
                continue;
            }

            $pair = explode('=', $segment, 2);

            if (count($pair) !== 2) {
                throw new InvalidArgumentException(
                    sprintf('Recurrence option [%s] must look like KEY=VALUE.', $segment),
                );
            }

            $parts[strtoupper(trim($pair[0]))] = trim($pair[1]);
        }

        foreach (array_keys($parts) as $key) {
            if (! in_array($key, self::OPTIONS, true)) {
                throw new InvalidArgumentException(sprintf('Unsupported recurrence option [%s].', $key));
            }
        }

        $frequency = strtoupper($parts['FREQ'] ?? '');

        if ($frequency === '') {
            throw new InvalidArgumentException('A recurrence rule must define FREQ=DAILY, FREQ=WEEKLY or FREQ=MONTHLY.');
        }

        if (! in_array($frequency, self::FREQUENCIES, true)) {
            throw new InvalidArgumentException(
                sprintf('Unsupported recurrence frequency [%s]. Use DAILY, WEEKLY or MONTHLY.', $frequency),
            );
        }

        return new self(
            $frequency,
            self::parseInterval($parts['INTERVAL'] ?? '1'),
            self::parseByDay($parts['BYDAY'] ?? null, $frequency),
            self::parseUntil($parts['UNTIL'] ?? null),
        );
    }

    /**
     * The first occurrence strictly after the given moment, or null once UNTIL
     * has passed.
     *
     * Monthly rules may pass the day-of-month the cadence was anchored to, so
     * a 31st task returns to the 31st after a shorter month has clamped it.
     */
    public function next(CarbonInterface $after, ?int $anchorDay = null): ?CarbonImmutable
    {
        $base = CarbonImmutable::instance($after);

        $candidate = match ($this->frequency) {
            'DAILY' => $base->addDays($this->interval),
            'WEEKLY' => $this->nextWeekly($base),
            'MONTHLY' => $this->nextMonthly($base, $anchorDay ?? $base->day),
            default => throw new LogicException('Unsupported recurrence frequency.'),
        };

        if ($this->until !== null && $candidate->greaterThan($this->until)) {
            return null;
        }

        return $candidate;
    }

    /**
     * Human readable label for the UI.
     */
    public function describe(): string
    {
        if ($this->frequency === 'DAILY') {
            return $this->interval === 1 ? 'Daily' : sprintf('Every %d days', $this->interval);
        }

        if ($this->frequency === 'MONTHLY') {
            return $this->interval === 1 ? 'Monthly' : sprintf('Every %d months', $this->interval);
        }

        $days = implode(', ', array_map(
            fn (int $weekday): string => self::WEEKDAY_LABELS[$weekday] ?? '',
            $this->byDay,
        ));

        if ($days !== '') {
            return $this->interval === 1
                ? sprintf('Weekly on %s', $days)
                : sprintf('Every %d weeks on %s', $this->interval, $days);
        }

        return $this->interval === 1 ? 'Weekly' : sprintf('Every %d weeks', $this->interval);
    }

    /**
     * Jump INTERVAL months, clamping to the month's length only when needed.
     */
    private function nextMonthly(CarbonImmutable $base, int $anchorDay): CarbonImmutable
    {
        $month = $base->startOfMonth()->addMonthsNoOverflow($this->interval);
        $day = min(max($anchorDay, 1), $month->daysInMonth);

        return $month
            ->setDay($day)
            ->setTime($base->hour, $base->minute, $base->second);
    }

    /**
     * Advance within the current week first, then jump INTERVAL weeks.
     *
     * Anchoring on the Monday of the base week keeps `INTERVAL > 1` stable:
     * active weeks are base week + n * INTERVAL, never "the next day that
     * happens to match".
     */
    private function nextWeekly(CarbonImmutable $base): CarbonImmutable
    {
        if ($this->byDay === []) {
            return $base->addWeeks($this->interval);
        }

        $timeOfDay = $base->format('H:i:s');
        $weekStart = $base->startOfWeek(CarbonInterface::MONDAY);

        foreach ($this->byDay as $weekday) {
            $candidate = $weekStart->addDays($weekday - 1)->setTimeFromTimeString($timeOfDay);

            if ($candidate->greaterThan($base)) {
                return $candidate;
            }
        }

        $firstWeekday = $this->byDay[0];

        return $weekStart
            ->addWeeks($this->interval)
            ->addDays($firstWeekday - 1)
            ->setTimeFromTimeString($timeOfDay);
    }

    private static function parseInterval(string $value): int
    {
        if (preg_match('/^\d+$/', $value) !== 1) {
            throw new InvalidArgumentException('INTERVAL must be a whole number between 1 and 365.');
        }

        $interval = (int) $value;

        if ($interval < 1 || $interval > 365) {
            throw new InvalidArgumentException('INTERVAL must be a whole number between 1 and 365.');
        }

        return $interval;
    }

    /**
     * @return list<int>
     */
    private static function parseByDay(?string $value, string $frequency): array
    {
        if ($value === null || $value === '') {
            return [];
        }

        if ($frequency !== 'WEEKLY') {
            throw new InvalidArgumentException('BYDAY is only supported for weekly recurrences.');
        }

        $days = [];

        foreach (explode(',', $value) as $day) {
            $code = strtoupper(trim($day));

            if (! isset(self::WEEKDAYS[$code])) {
                throw new InvalidArgumentException(
                    sprintf('Unsupported weekday [%s]. Use MO, TU, WE, TH, FR, SA or SU.', $code),
                );
            }

            $days[self::WEEKDAYS[$code]] = true;
        }

        $weekdays = array_keys($days);
        sort($weekdays);

        return $weekdays;
    }

    private static function parseUntil(?string $value): ?CarbonImmutable
    {
        if ($value === null || $value === '') {
            return null;
        }

        $matches = [];

        if (preg_match('/^(\d{4}-\d{2}-\d{2})(?:[T ](\d{2}:\d{2}(?::\d{2})?)(?:Z|[+-]\d{2}:?\d{2})?)?$/', $value, $matches) !== 1) {
            throw new InvalidArgumentException('UNTIL must be an ISO date or date-time such as 2026-12-31.');
        }

        try {
            $until = CarbonImmutable::parse($value);
        } catch (\Throwable) {
            throw new InvalidArgumentException('UNTIL must be a valid ISO date or date-time such as 2026-12-31.');
        }

        // A date-only UNTIL means "through the end of that day".
        return ($matches[2] ?? '') !== '' ? $until : $until->endOfDay();
    }
}
