<?php
// Week: the timetable on real dates, with previous / next week.

require_once ROOT . '/app/schedule.php';

$today = new DateTimeImmutable('today');

// ?week=YYYY-MM-DD picks the week holding that date. With no date, show this week,
// or the coming week at the weekend (Saturday and Sunday are for planning Monday).
$picked = DateTimeImmutable::createFromFormat('!Y-m-d', (string) ($_GET['week'] ?? ''));
$ref = $picked ?: ((int) $today->format('N') >= 6 ? $today->modify('+2 days') : $today);
$monday = monday_of($ref);

$days = [];
foreach (WEEKDAYS as $d => $name) {
    $days[$d] = $monday->modify("+$d days");
}

$periods = db()->query('SELECT * FROM period ORDER BY start_time')->fetchAll();
$slots = timetable_slots();

$cells = [];
foreach (WEEKDAYS as $d => $name) {
    $cells[$d] = day_blocks($periods, $slots[$d] ?? []);
}

$weeksAway = (int) round(($monday->getTimestamp() - monday_of($today)->getTimestamp()) / (7 * 86400));

render('week', [
    'title' => 'Week',
    'periods' => $periods,
    'days' => $days,
    'cells' => $cells,
    'today' => $today,
    'now' => date('H:i'), // to highlight the period happening now
    'monday' => $monday,
    'weeksAway' => $weeksAway,
    'hasTimetable' => (bool) $slots,
]);
