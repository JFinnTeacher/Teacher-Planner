<?php
// Turning a pasted list or a CSV file into students.

declare(strict_types=1);

const IMPORT_MAX_BYTES = 1_000_000;

// The contents of an uploaded class list, or an error message saying what went wrong and what to try.
// $file is one entry from $_FILES. Returns ['text' => …] or ['error' => …].
function read_uploaded_list(array $file): array
{
    $name = '“' . ($file['name'] ?? 'the file') . '”';
    $error = match ($file['error']) {
        UPLOAD_ERR_OK => null,
        UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE =>
            "$name is bigger than the server accepts (its upload limit is " . ini_get('upload_max_filesize') . ').',
        UPLOAD_ERR_PARTIAL => "Only part of $name arrived; the connection may have dropped. Try again.",
        UPLOAD_ERR_NO_TMP_DIR => "The server has no temporary folder for uploads, so $name couldn't be received "
            . '(PHP setting upload_tmp_dir). This is a server setup problem; paste the names instead for now.',
        UPLOAD_ERR_CANT_WRITE => "The server couldn't store $name while receiving it (its disk may be full, "
            . 'or PHP can\'t write to its temporary folder).',
        UPLOAD_ERR_EXTENSION => "A PHP extension on the server blocked the upload of $name.",
        default => "$name couldn't be uploaded (PHP upload error {$file['error']}).",
    };
    if ($error) {
        return ['error' => $error];
    }
    if ($file['size'] > IMPORT_MAX_BYTES) {
        return ['error' => sprintf('%s is %.1f MB; a class list should be well under 1 MB. Check it\'s the right file.',
            $name, $file['size'] / 1_000_000)];
    }
    $text = file_get_contents($file['tmp_name']);
    if ($text === false) {
        return ['error' => "$name arrived but couldn't be read on the server. Try again, or paste the names instead."];
    }
    // An .xlsx file is a zip archive, which starts with "PK".
    if (str_starts_with($text, "PK\x03\x04") || preg_match('/\.xlsx?$/i', $file['name'] ?? '')) {
        return ['error' => "$name is an Excel workbook, not a CSV. In Excel, use File → Save As → “CSV UTF-8”, "
            . 'or copy the cells and paste them in the box instead.'];
    }
    return ['text' => $text];
}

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
