import { Clock, Repeat2 } from 'lucide-react';
import { type ReactNode, useState } from 'react';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuRadioGroup,
    DropdownMenuRadioItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { dayAtNine, toDateKey } from '@/lib/tasks';
import { cn } from '@/lib/utils';

const REPEAT_OPTIONS: { value: string; label: string }[] = [
    { value: '', label: 'Does not repeat' },
    { value: 'FREQ=DAILY', label: 'Daily' },
    { value: 'FREQ=WEEKLY', label: 'Weekly' },
    { value: 'FREQ=MONTHLY', label: 'Monthly' },
];

const isPresetRule = (rule: string): boolean =>
    REPEAT_OPTIONS.some(
        (option) => option.value !== '' && option.value === rule.trim(),
    );

function tomorrowKey(): string {
    const date = new Date();
    date.setDate(date.getDate() + 1);

    return toDateKey(date);
}

function keyAtNine(key: string): string {
    return key === '' ? '' : `${key}T09:00`;
}

interface TaskScheduleControlsProps {
    /** `datetime-local` value, the same shape the task forms submit. */
    expectedDate: string;
    recurrenceRule: string;
    onChange: (patch: {
        expected_date?: string;
        recurrence_rule?: string;
    }) => void;
    /** When provided, offers an escape hatch to the detail sheet's RRULE input. */
    onCustomRule?: (seed: string) => void;
    className?: string;
}

/**
 * Quick Today / Tomorrow / custom-date pills plus a repeat picker, shared by
 * the quick-add bar and the mobile capture dialog.
 */
export default function TaskScheduleControls({
    expectedDate,
    recurrenceRule,
    onChange,
    onCustomRule,
    className,
}: TaskScheduleControlsProps) {
    const [customOpen, setCustomOpen] = useState(false);
    const [customKey, setCustomKey] = useState('');

    const todayValue = dayAtNine(new Date());
    const tomorrowValue = keyAtNine(tomorrowKey());
    const isToday = expectedDate === todayValue;
    const isTomorrow = expectedDate === tomorrowValue;
    const isCustom = expectedDate !== '' && !isToday && !isTomorrow;
    const showCustomInput = isCustom || customOpen;
    const customValue = isCustom ? expectedDate.slice(0, 10) : customKey;

    const selectDay = (value: string) => {
        setCustomOpen(false);

        onChange({ expected_date: expectedDate === value ? '' : value });
    };

    const toggleCustom = () => {
        if (showCustomInput) {
            setCustomOpen(false);
            setCustomKey('');
            onChange({ expected_date: '' });

            return;
        }

        const key = customKey || toDateKey(new Date());

        setCustomKey(key);
        setCustomOpen(true);
        onChange({ expected_date: keyAtNine(key) });
    };

    const changeCustom = (key: string) => {
        setCustomKey(key);
        onChange({ expected_date: keyAtNine(key) });
    };

    const repeatLabel =
        REPEAT_OPTIONS.find((option) => option.value === recurrenceRule)
            ?.label ?? 'Custom';

    const customRuleSeed =
        recurrenceRule !== '' && !isPresetRule(recurrenceRule)
            ? recurrenceRule
            : 'FREQ=WEEKLY;INTERVAL=1';

    return (
        <div
            role="group"
            aria-label="Due date and repeat"
            className={cn('flex flex-wrap items-center gap-1.5', className)}
        >
            <Pill
                active={isToday && !showCustomInput}
                onClick={() => selectDay(todayValue)}
            >
                Today
            </Pill>
            <Pill
                active={isTomorrow && !showCustomInput}
                onClick={() => selectDay(tomorrowValue)}
            >
                Tomorrow
            </Pill>
            <Pill
                active={showCustomInput}
                onClick={toggleCustom}
                title="Pick another date"
                ariaLabel="Pick another date"
            >
                <Clock className="h-3.5 w-3.5" />
            </Pill>

            {showCustomInput && (
                <input
                    type="date"
                    value={customValue}
                    onChange={(e) => changeCustom(e.target.value)}
                    aria-label="Custom due date"
                    className="rounded-full border border-input bg-transparent px-3 py-1.5 text-xs text-foreground focus:border-primary focus:outline-none"
                />
            )}

            <div className="ml-auto">
                <DropdownMenu>
                    <DropdownMenuTrigger asChild>
                        <button
                            type="button"
                            title={
                                recurrenceRule === ''
                                    ? 'Make this task repeat'
                                    : `Repeats ${repeatLabel.toLowerCase()}`
                            }
                            aria-label="Repeat task"
                            className={cn(
                                'inline-flex items-center gap-1.5 rounded-full border px-3 py-1.5 text-xs font-medium transition',
                                recurrenceRule !== ''
                                    ? 'border-primary/40 bg-accent text-accent-foreground'
                                    : 'border-border text-muted-foreground hover:border-foreground/20 hover:text-foreground',
                            )}
                        >
                            <Repeat2 className="h-3.5 w-3.5" />
                            {recurrenceRule !== '' && (
                                <span>{repeatLabel}</span>
                            )}
                        </button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="end" className="w-44">
                        <DropdownMenuLabel className="text-xs text-muted-foreground">
                            Repeat
                        </DropdownMenuLabel>
                        <DropdownMenuRadioGroup
                            value={recurrenceRule}
                            onValueChange={(value) =>
                                onChange({ recurrence_rule: value })
                            }
                        >
                            {REPEAT_OPTIONS.map((option) => (
                                <DropdownMenuRadioItem
                                    key={option.value || 'none'}
                                    value={option.value}
                                >
                                    {option.label}
                                </DropdownMenuRadioItem>
                            ))}
                        </DropdownMenuRadioGroup>
                        {onCustomRule && (
                            <>
                                <DropdownMenuSeparator />
                                <DropdownMenuItem
                                    onSelect={() =>
                                        onCustomRule(customRuleSeed)
                                    }
                                >
                                    Custom rule…
                                </DropdownMenuItem>
                            </>
                        )}
                    </DropdownMenuContent>
                </DropdownMenu>
            </div>
        </div>
    );
}

function Pill({
    active,
    onClick,
    children,
    title,
    ariaLabel,
}: {
    active: boolean;
    onClick: () => void;
    children: ReactNode;
    title?: string;
    ariaLabel?: string;
}) {
    return (
        <button
            type="button"
            onClick={onClick}
            aria-pressed={active}
            aria-label={ariaLabel}
            title={title}
            className={cn(
                'inline-flex items-center gap-1.5 rounded-full border px-3 py-1.5 text-xs font-medium transition',
                active
                    ? 'border-foreground/30 bg-muted text-foreground'
                    : 'border-border text-muted-foreground hover:border-foreground/20 hover:text-foreground',
            )}
        >
            {children}
        </button>
    );
}