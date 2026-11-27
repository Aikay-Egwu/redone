<?php

namespace App\Support\Calendar;

use App\Models\CalendarFeed;
use App\Models\Task;

/**
 * Builds a read-only iCalendar document for a feed's deadline scope.
 */
final class IcsFeedBuilder
{
    public static function build(CalendarFeed $feed): string
    {
        $tasks = Task::query()
            ->visibleTo($feed->user)
            ->where('status', '!=', 'done')
            ->whereNotNull('expected_date')
            ->when($feed->project_id !== null, fn ($query) => $query->where('project_id', $feed->project_id))
            ->when($feed->team_id !== null, fn ($query) => $query->where('team_id', $feed->team_id))
            ->with(['project:id,name', 'team:id,name'])
            ->orderBy('expected_date')
            ->get(['id', 'title', 'notes', 'status', 'priority', 'expected_date', 'project_id', 'team_id']);

        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//'.self::escape((string) config('app.name')).'//Task Deadlines//EN',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'X-WR-CALNAME:'.self::escape($feed->name),
            'X-WR-CALDESC:'.self::escape('Open task deadlines'),
        ];

        foreach ($tasks as $task) {
            $lines = [...$lines, ...self::event($task)];
        }

        $lines[] = 'END:VCALENDAR';

        return implode("\r\n", $lines)."\r\n";
    }

    /**
     * @return array<int, string>
     */
    private static function event(Task $task): array
    {
        $context = collect([
            $task->project?->name,
            $task->team?->name,
            ucfirst(str_replace('_', ' ', $task->status)),
            ucfirst($task->priority),
        ])->filter()->implode(' · ');

        return [
            'BEGIN:VEVENT',
            'UID:task-'.$task->id.'@'.parse_url((string) config('app.url'), PHP_URL_HOST),
            'DTSTAMP:'.now()->utc()->format('Ymd\THis\Z'),
            'DTSTART:'.$task->expected_date?->utc()->format('Ymd\THis\Z'),
            'SUMMARY:'.self::escape($task->title),
            'DESCRIPTION:'.self::escape($context.($task->notes !== null ? "\n".$task->notes : '')),
            'URL:'.url('/tasks?task='.$task->id),
            'STATUS:CONFIRMED',
            'END:VEVENT',
        ];
    }

    /**
     * Escape free text per RFC 5545 and fold long lines at 75 octets.
     */
    private static function escape(string $value): string
    {
        $escaped = str_replace(
            ['\\', ';', ',', "\r\n", "\n"],
            ['\\\\', '\\;', '\\,', '\\n', '\\n'],
            $value,
        );

        return self::fold($escaped);
    }

    private static function fold(string $value): string
    {
        if (strlen($value) <= 73) {
            return $value;
        }

        $folded = substr($value, 0, 73);
        $rest = substr($value, 73);

        while ($rest !== '') {
            $folded .= "\r\n ".substr($rest, 0, 72);
            $rest = substr($rest, 72);
        }

        return $folded;
    }
}
