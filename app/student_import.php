<?php
// Turning a pasted list or a CSV file into students.

declare(strict_types=1);

// Parse pasted text or CSV content into rows of ['first_name', 'last_name', 'note'].
// Handles Excel paste (tabs), CSV (commas or semicolons), one name per line, and an optional header row.
function parse_student_list(string $text): array
{
    $text = preg_replace('/^\xEF\xBB\xBF/', '', $text); // byte-order mark Excel adds to UTF-8 CSVs
    if (!mb_check_encoding($text, 'UTF-8')) {
        $text = mb_convert_encoding($text, 'UTF-8', 'Windows-1252'); // older Excel CSVs: keeps fadas (é, á…)
    }

    $lines = array_values(array_filter(preg_split('/\r\n|\r|\n/', $text), fn($line) => trim($line) !== ''));
    if (!$lines) {
        return [];
    }

    $delimiter = detect_delimiter($lines);
    $rows = array_map(
        fn($line) => $delimiter === null ? [$line] : str_getcsv($line, $delimiter, '"', ''),
        $lines
    );

    $columns = header_columns($rows[0]);
    if ($columns) {
        array_shift($rows);
    } else {
        $widest = max(array_map('count', $rows));
        $columns = $widest === 1 ? ['full'] : ['first_name', 'last_name', 'note'];
    }

    $students = [];
    foreach ($rows as $cells) {
        $student = ['first_name' => '', 'last_name' => '', 'note' => ''];
        foreach ($columns as $i => $field) {
            $value = trim(preg_replace('/\s+/u', ' ', (string) ($cells[$i] ?? '')));
            if ($field === 'full') {
                [$student['first_name'], $student['last_name']] = split_full_name($value);
            } elseif ($field !== null) {
                $student[$field] = $value;
            }
        }
        if ($student['first_name'] === '' && $student['last_name'] !== '') {
            [$student['first_name'], $student['last_name']] = [$student['last_name'], ''];
        }
        if ($student['first_name'] !== '') {
            $students[] = $student;
        }
    }
    return $students;
}

// Tab if pasted from Excel, otherwise comma or semicolon if most lines have one, otherwise none.
function detect_delimiter(array $lines): ?string
{
    $sample = array_slice($lines, 0, 10);
    // "Murphy, Aoife" on every line is a list of surname-first names, not a CSV.
    if (!array_filter($sample, fn($line) => !preg_match('/^[^,\t;]+, [^,\t;]+$/', trim($line)))) {
        return null;
    }
    foreach (["\t", ',', ';'] as $delimiter) {
        $hits = count(array_filter($sample, fn($line) => str_contains($line, $delimiter)));
        if ($hits > 0 && ($delimiter === "\t" || $hits >= count($sample) / 2)) {
            return $delimiter;
        }
    }
    return null;
}

// If the first row is a header, return which field each column holds (null = ignore). Otherwise null.
function header_columns(array $cells): ?array
{
    $columns = [];
    $recognised = 0;
    foreach ($cells as $cell) {
        $label = strtolower(trim((string) $cell));
        $field = match (true) {
            (bool) preg_match('/first|fore|given|christian/', $label) => 'first_name',
            (bool) preg_match('/last|surname|family/', $label) => 'last_name',
            (bool) preg_match('/note|comment/', $label) => 'note',
            in_array($label, ['name', 'names', 'student', 'students', 'student name', 'full name', 'pupil', 'pupil name'], true) => 'full',
            default => null,
        };
        $recognised += $field !== null ? 1 : 0;
        $columns[] = $field;
    }
    return $recognised > 0 ? $columns : null;
}

// "Aoife Murphy" → [Aoife, Murphy]; "Murphy, Aoife" → [Aoife, Murphy].
function split_full_name(string $name): array
{
    if (str_contains($name, ',')) {
        [$last, $first] = array_map('trim', explode(',', $name, 2));
        return [$first, $last];
    }
    $parts = explode(' ', $name, 2);
    return [$parts[0], $parts[1] ?? ''];
}

// Prepare import rows for the preview:
// - already in this class, or listed twice → flagged and unticked;
// - same name as a student in another class → 'matches' lists them, and 'match' defaults to
//   the first one (add the existing student) rather than 'new' (create a new student).
function annotate_import_rows(array $rows, array $inClass, array $everyone): array
{
    $key = fn($s) => mb_strtolower($s['first_name'] . '|' . $s['last_name']);
    $inClassKeys = array_flip(array_map($key, $inClass));
    $byName = [];
    foreach ($everyone as $s) {
        $byName[$key($s)][] = $s;
    }

    $seen = [];
    foreach ($rows as &$row) {
        $k = $key($row);
        $row['status'] = isset($inClassKeys[$k]) ? 'Already in this class' : (isset($seen[$k]) ? 'Listed twice' : '');
        $row['matches'] = isset($inClassKeys[$k]) ? [] : ($byName[$k] ?? []);
        $row['include'] ??= $row['status'] === '';
        $row['match'] ??= $row['matches'] ? (string) $row['matches'][0]['id'] : 'new';
        $seen[$k] = true;
    }
    return $rows;
}
