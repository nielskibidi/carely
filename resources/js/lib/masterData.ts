const DAY_LABELS: Record<number, string> = {
    1: 'Senin',
    2: 'Selasa',
    3: 'Rabu',
    4: 'Kamis',
    5: 'Jumat',
    6: 'Sabtu',
    7: 'Minggu',
};

export const dayOptions: { value: number; label: string }[] = Object.entries(
    DAY_LABELS,
).map(([value, label]) => ({ value: Number(value), label }));

export function dayLabel(day: number): string {
    return DAY_LABELS[day] ?? '-';
}

/**
 * SQL TIME values arrive as "08:00:00"; people read them as "08.00".
 */
export function formatTime(value: string): string {
    return value.slice(0, 5).replace(':', '.');
}

export function formatTimeRange(start: string, end: string): string {
    return `${formatTime(start)}\u2013${formatTime(end)}`;
}

/**
 * <input type="time"> expects "HH:MM" rather than a SQL TIME string.
 */
export function timeInputValue(value: string): string {
    return value.slice(0, 5);
}
