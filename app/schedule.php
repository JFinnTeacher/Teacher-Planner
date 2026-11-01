<?php
// The timetable laid out on real days: shared by the Home (day) and Week pages.

declare(strict_types=1);

// The Monday of the week holding $date.
function monday_of(DateTimeImmutable $date): DateTimeImmutable
{
    return $date->modify('-' . ((int) $date->format('N') - 1) . ' days');
}

// The nearest school day from $date, stepping $step days at a time (+1 forwards, -1 back).
// For now that just skips weekends; term dates and closures will be added here later.
function school_day(DateTimeImmutable $date, int $step): DateTimeImmutable
{
    while ((int) $date->format('N') >= 6) {
        $date = $date->modify("$step days");
    }
    return $date;
}

// $slots[weekday][period_id] = the timetable slot with its class's details.
function timetable_slots(): array
{
    $slots = [];
    foreach (db()->query(
        'SELECT s.weekday, s.period_id, s.room, c.id AS class_id, c.name, c.subject, c.colour
         FROM timetable_slot s JOIN class c ON c.id = s.class_id'
    ) as $s) {
        $slots[$s['weekday']][$s['period_id']] = $s;
    }
    return $slots;
}

// One day's periods as blocks, keyed by the index of the period each starts in.
// A double (the same class in back-to-back periods, no break between) is one block
// covering several periods; the periods it covers have no key of their own.
// Block: ['period' => first period, 'span' => periods covered, 'end_time' => …,
//         'slot' => the class's slot or null when free, 'rooms' => rooms used, without repeats]
function day_blocks(array $periods, array $daySlots): array
{
    $blocks = [];
    $start = null; // index of the block the previous period belongs to, if it was a class
    foreach ($periods as $i => $p) {
        $slot = $p['is_break'] ? null : ($daySlots[$p['id']] ?? null);
        if ($slot && $start !== null && $blocks[$start]['slot']['class_id'] === $slot['class_id']) {
            $blocks[$start]['span']++;
            $blocks[$start]['end_time'] = $p['end_time'];
            if ($slot['room'] !== '' && !in_array($slot['room'], $blocks[$start]['rooms'], true)) {
                $blocks[$start]['rooms'][] = $slot['room'];
            }
            continue;
        }
        $blocks[$i] = [
            'period' => $p,
            'span' => 1,
            'end_time' => $p['end_time'],
            'slot' => $slot,
            'rooms' => $slot && $slot['room'] !== '' ? [$slot['room']] : [],
        ];
        $start = $slot ? $i : null;
    }
    return $blocks;
}
