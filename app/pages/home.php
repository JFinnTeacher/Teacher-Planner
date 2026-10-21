<?php
// Home: the day planner. One school day, period by period, with the class in each.

require_once ROOT . '/app/schedule.php';

$today = new DateTimeImmutable('today');

// The nearest school day from $date, stepping $step days at a time (+1 forwards, -1 back).
function school_day(DateTimeImmutable $date, int $step): DateTimeImmutable
{
    while ((int) $date->format('N') >= 6) {
        $date = $date->modify("$step days");
    }
    return $date;
}

// ?date=YYYY-MM-DD picks the day. With no date, show today, or Monday at the weekend.
$picked = DateTimeImmutable::createFromFormat('!Y-m-d', (string) ($_GET['date'] ?? ''));
$day = school_day($picked ?: $today, 1);
$weekday = (int) $day->format('N') - 1;

$periods = db()->query('SELECT * FROM period ORDER BY start_time')->fetchAll();
$slots = timetable_slots();

// The period happening now, so it can be highlighted (only when looking at today).
$now = date('H:i');
$isToday = $day == $today;

$daysAway = (int) round(($day->getTimestamp() - $today->getTimestamp()) / 86400);

render('home', [
    'title' => 'Today',
    'day' => $day,
    'today' => $today,
    'daysAway' => $daysAway,
    'prevDay' => school_day($day->modify('-1 day'), -1),
    'nextDay' => school_day($day->modify('+1 day'), 1),
    'blocks' => day_blocks($periods, $slots[$weekday] ?? []),
    'now' => $isToday ? $now : null,
    'hasTimetable' => (bool) $slots,
]);
