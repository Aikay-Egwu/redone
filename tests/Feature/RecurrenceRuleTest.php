<?php

use App\Support\Recurrence\RecurrenceRule;
use Carbon\CarbonImmutable;

test('a daily rule advances one day at a time', function () {
    $rule = RecurrenceRule::parse('FREQ=DAILY');

    expect($rule->next(CarbonImmutable::parse('2026-01-01 09:00:00'))?->toDateTimeString())
        ->toBe('2026-01-02 09:00:00')
        ->and($rule->describe())->toBe('Daily');
});

test('an interval stretches the daily cadence', function () {
    $rule = RecurrenceRule::parse('freq=daily; interval=3');

    expect($rule->next(CarbonImmutable::parse('2026-01-01 09:00:00'))?->toDateTimeString())
        ->toBe('2026-01-04 09:00:00')
        ->and($rule->describe())->toBe('Every 3 days');
});

test('a plain weekly rule advances seven days', function () {
    $rule = RecurrenceRule::parse('FREQ=WEEKLY');

    expect($rule->next(CarbonImmutable::parse('2026-01-01 09:00:00'))?->toDateTimeString())
        ->toBe('2026-01-08 09:00:00')
        ->and($rule->describe())->toBe('Weekly');
});

test('a weekly rule with byday picks the next listed weekday', function () {
    // 2026-01-01 is a Thursday.
    $rule = RecurrenceRule::parse(' FREQ=WEEKLY ; BYDAY=MO,WE,FR ');

    expect($rule->next(CarbonImmutable::parse('2026-01-01 09:00:00'))?->toDateTimeString())
        ->toBe('2026-01-02 09:00:00')
        ->and($rule->next(CarbonImmutable::parse('2026-01-02 09:00:00'))?->toDateTimeString())
        ->toBe('2026-01-05 09:00:00')
        ->and($rule->describe())->toBe('Weekly on Mon, Wed, Fri');
});

test('a multi week interval anchors on whole weeks when byday is used', function () {
    $rule = RecurrenceRule::parse('FREQ=WEEKLY;INTERVAL=2;BYDAY=MO,FR');

    // Friday of the active week is the last matching day, so the next
    // occurrence skips the week in between: Monday two weeks later.
    expect($rule->next(CarbonImmutable::parse('2026-01-02 09:00:00'))?->toDateTimeString())
        ->toBe('2026-01-12 09:00:00')
        ->and($rule->describe())->toBe('Every 2 weeks on Mon, Fri');
});

test('a monthly rule uses the no overflow month arithmetic', function () {
    $rule = RecurrenceRule::parse('FREQ=MONTHLY');

    expect($rule->next(CarbonImmutable::parse('2026-01-31 09:00:00'))?->toDateTimeString())
        ->toBe('2026-02-28 09:00:00')
        ->and($rule->describe())->toBe('Monthly');
});

test('a monthly rule keeps its anchor day across short months', function () {
    $rule = RecurrenceRule::parse('FREQ=MONTHLY');

    expect($rule->next(CarbonImmutable::parse('2026-01-31 09:00:00'), 31)?->toDateTimeString())
        ->toBe('2026-02-28 09:00:00')
        ->and($rule->next(CarbonImmutable::parse('2026-02-28 09:00:00'), 31)?->toDateTimeString())
        ->toBe('2026-03-31 09:00:00');
});

test('a rule stops producing occurrences once until has passed', function () {
    $dateOnly = RecurrenceRule::parse('FREQ=DAILY;UNTIL=2026-01-02');

    expect($dateOnly->next(CarbonImmutable::parse('2026-01-01 09:00:00'))?->toDateTimeString())
        ->toBe('2026-01-02 09:00:00')
        ->and($dateOnly->next(CarbonImmutable::parse('2026-01-02 09:00:00')))->toBeNull();

    $withTime = RecurrenceRule::parse('FREQ=DAILY;UNTIL=2026-01-02T08:00:00');

    expect($withTime->next(CarbonImmutable::parse('2026-01-01 09:00:00')))->toBeNull();
});

test('unsupported rules are rejected', function (string $rule) {
    expect(fn () => RecurrenceRule::parse($rule))->toThrow(InvalidArgumentException::class);
})->with([
    'empty' => [''],
    'missing frequency' => ['INTERVAL=2'],
    'unknown frequency' => ['FREQ=HOURLY'],
    'count is unsupported' => ['FREQ=DAILY;COUNT=3'],
    'unknown option' => ['FREQ=DAILY;WKST=MO'],
    'byday outside weekly' => ['FREQ=DAILY;BYDAY=MO'],
    'unknown weekday' => ['FREQ=WEEKLY;BYDAY=XX'],
    'zero interval' => ['FREQ=DAILY;INTERVAL=0'],
    'huge interval' => ['FREQ=DAILY;INTERVAL=400'],
    'non numeric interval' => ['FREQ=DAILY;INTERVAL=soon'],
    'malformed until' => ['FREQ=DAILY;UNTIL=next-week'],
    'segment without value' => ['FREQ=DAILY;INTERVAL'],
]);
