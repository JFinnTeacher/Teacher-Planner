<?php
// SQLite database: connection and schema changes (migrations).

declare(strict_types=1);

define('DB_FILE', ROOT . '/data/planner.sqlite');

// The shared database connection. Creates the database and applies any new migrations on first use.
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        if (!is_dir(dirname(DB_FILE))) {
            mkdir(dirname(DB_FILE), 0700, true);
        }
        $pdo = new PDO('sqlite:' . DB_FILE, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $pdo->exec('PRAGMA busy_timeout = 5000');
        migrate($pdo);
        $pdo->exec('PRAGMA foreign_keys = ON');
    }
    return $pdo;
}

// Schema changes, numbered in order. Never edit one that has already run on the server:
// add a new number instead. The database remembers the last number applied (PRAGMA user_version).
function migrations(): array
{
    return [
        1 => <<<'SQL'
            CREATE TABLE period (
                id         INTEGER PRIMARY KEY,
                name       TEXT    NOT NULL,
                start_time TEXT    NOT NULL,          -- 'HH:MM'
                end_time   TEXT    NOT NULL,
                is_break   INTEGER NOT NULL DEFAULT 0
            );

            CREATE TABLE class (
                id           INTEGER PRIMARY KEY,
                name         TEXT    NOT NULL,
                subject      TEXT    NOT NULL DEFAULT '',
                year_group   TEXT    NOT NULL DEFAULT '',
                room         TEXT    NOT NULL DEFAULT '',
                tt_code      TEXT    NOT NULL DEFAULT '',
                colour       TEXT    NOT NULL DEFAULT 'sage',
                is_temporary INTEGER NOT NULL DEFAULT 0,  -- one-off cover class
                archived     INTEGER NOT NULL DEFAULT 0
            );

            -- The fixed weekly timetable. A double is the same class in back-to-back periods.
            CREATE TABLE timetable_slot (
                weekday   INTEGER NOT NULL CHECK (weekday BETWEEN 0 AND 4),  -- 0 = Monday
                period_id INTEGER NOT NULL REFERENCES period(id) ON DELETE CASCADE,
                class_id  INTEGER NOT NULL REFERENCES class(id),
                PRIMARY KEY (weekday, period_id)
            );

            -- Starting bell schedule (from my GGC setup); edit it on the Periods page.
            INSERT INTO period (name, start_time, end_time, is_break) VALUES
                ('Morning S&S', '08:20', '08:35', 0),
                ('Period 1',    '08:35', '09:33', 0),
                ('Period 2',    '09:33', '10:31', 0),
                ('Tutor Time',  '10:31', '10:43', 0),
                ('Small Break', '10:43', '10:58', 1),
                ('Period 3',    '10:58', '11:56', 0),
                ('Period 4',    '11:56', '12:54', 0),
                ('Lunch',       '12:54', '13:29', 1),
                ('Period 5',    '13:29', '14:27', 0),
                ('Period 6',    '14:27', '15:25', 0),
                ('After S&S',   '15:25', '15:40', 0);
            SQL,

        2 => <<<'SQL'
            -- Palette offered for classes. class.colour holds the slug.
            CREATE TABLE colour (
                slug TEXT    PRIMARY KEY,
                name TEXT    NOT NULL,
                hex  TEXT    NOT NULL,              -- '#rrggbb'
                sort INTEGER NOT NULL DEFAULT 0
            );
            INSERT INTO colour (slug, name, hex, sort) VALUES
                ('blush',      'Blush',      '#f6d5d5', 1),
                ('cornflower', 'Cornflower', '#d3defa', 2),
                ('sage',       'Sage',       '#d7e6d2', 3),
                ('apricot',    'Apricot',    '#fbdcc4', 4),
                ('lilac',      'Lilac',      '#e3d7f3', 5),
                ('eucalyptus', 'Eucalyptus', '#c9e5dc', 6),
                ('honey',      'Honey',      '#f8e7b5', 7),
                ('rosewood',   'Rosewood',   '#ecc7cf', 8);

            -- App-wide settings (theme, accent, …) as name/value pairs.
            CREATE TABLE setting (
                name  TEXT PRIMARY KEY,
                value TEXT NOT NULL
            );
            SQL,

        3 => <<<'SQL'
            CREATE TABLE student (
                id         INTEGER PRIMARY KEY,
                class_id   INTEGER NOT NULL REFERENCES class(id),
                first_name TEXT    NOT NULL,
                last_name  TEXT    NOT NULL DEFAULT '',
                note       TEXT    NOT NULL DEFAULT ''
            );
            CREATE INDEX student_class ON student (class_id);
            SQL,

        4 => <<<'SQL'
            -- One central list of students; a class is a set of memberships.
            -- Existing students keep their id and become members of the class they were in.
            CREATE TABLE membership_tmp AS SELECT class_id, id AS student_id FROM student;

            CREATE TABLE student_new (
                id         INTEGER PRIMARY KEY AUTOINCREMENT,  -- ids are never reused
                first_name TEXT    NOT NULL,
                last_name  TEXT    NOT NULL DEFAULT '',
                note       TEXT    NOT NULL DEFAULT ''
            );
            INSERT INTO student_new (id, first_name, last_name, note)
                SELECT id, first_name, last_name, note FROM student;
            DROP TABLE student;
            ALTER TABLE student_new RENAME TO student;

            CREATE TABLE class_student (
                class_id   INTEGER NOT NULL REFERENCES class(id),
                student_id INTEGER NOT NULL REFERENCES student(id) ON DELETE CASCADE,
                PRIMARY KEY (class_id, student_id)
            );
            CREATE INDEX class_student_student ON class_student (student_id);
            INSERT INTO class_student (class_id, student_id) SELECT class_id, student_id FROM membership_tmp;
            DROP TABLE membership_tmp;
            SQL,

        5 => <<<'SQL'
            -- A class can be in different rooms on different days, so the room belongs to the slot.
            -- class.room stays as the usual room, used to fill in new slots.
            ALTER TABLE timetable_slot ADD COLUMN room TEXT NOT NULL DEFAULT '';
            UPDATE timetable_slot SET room = (SELECT room FROM class WHERE class.id = timetable_slot.class_id);
            SQL,

        6 => <<<'SQL'
            -- Class colours now come from a fixed bank (CLASS_COLOURS in app/bootstrap.php);
            -- the colour table just lists which ones are offered. Classes on a custom colour
            -- move to Cornflower, and the original eight keep their slug with a retuned tint.
            UPDATE class SET colour = 'cornflower' WHERE colour NOT IN
                ('cornflower','ice','sky','aqua','eucalyptus','sage','honey','apricot','coral','blush','rosewood','orchid','lilac','slate');
            DELETE FROM colour WHERE slug NOT IN
                ('cornflower','ice','sky','aqua','eucalyptus','sage','honey','apricot','coral','blush','rosewood','orchid','lilac','slate');
            INSERT OR IGNORE INTO colour (slug, name, hex) VALUES ('cornflower', 'Cornflower', '');
            UPDATE colour SET hex = '';  -- unused: the hex comes from the bank
            SQL,

        7 => <<<'SQL'
            -- Students who have left (e.g. after the Leaving Cert). Only a student in no class can be
            -- archived; they're hidden from the lists, Add existing and import matching until restored.
            ALTER TABLE student ADD COLUMN archived INTEGER NOT NULL DEFAULT 0;
            SQL,

        8 => <<<'SQL'
            -- The timetable and planner were dropped (2026-12-02): the app now only keeps records.
            -- The automatic backup made before this runs keeps a copy of the old data.
            DROP TABLE timetable_slot;
            DROP TABLE period;
            ALTER TABLE class DROP COLUMN room;
            ALTER TABLE class DROP COLUMN is_temporary;

            -- A piece of homework set for a class.
            CREATE TABLE homework (
                id       INTEGER PRIMARY KEY AUTOINCREMENT,
                class_id INTEGER NOT NULL REFERENCES class(id) ON DELETE CASCADE,
                title    TEXT    NOT NULL,
                set_date TEXT    NOT NULL,             -- 'YYYY-MM-DD'
                due_date TEXT    NOT NULL DEFAULT ''   -- 'YYYY-MM-DD', or '' if none
            );
            CREATE INDEX homework_class ON homework (class_id, set_date);

            -- Each student's record for a piece of homework. No row = nothing recorded yet.
            CREATE TABLE homework_result (
                homework_id    INTEGER NOT NULL REFERENCES homework(id) ON DELETE CASCADE,
                student_id     INTEGER NOT NULL REFERENCES student(id) ON DELETE CASCADE,
                done           INTEGER NOT NULL DEFAULT 0,
                mark           INTEGER CHECK (mark BETWEEN 0 AND 10),  -- out of 10, NULL = no mark
                feedback_given INTEGER NOT NULL DEFAULT 0,
                PRIMARY KEY (homework_id, student_id)
            );
            CREATE INDEX homework_result_student ON homework_result (student_id);
            SQL,

        9 => <<<'SQL'
            -- A project or exam for a class, made of one or more elements (e.g. Practical, Written),
            -- each marked out of its own total. Totals and percentages are worked out, never stored.
            CREATE TABLE assessment (
                id       INTEGER PRIMARY KEY AUTOINCREMENT,
                class_id INTEGER NOT NULL REFERENCES class(id) ON DELETE CASCADE,
                kind     TEXT    NOT NULL CHECK (kind IN ('project', 'exam')),
                title    TEXT    NOT NULL,
                date     TEXT    NOT NULL DEFAULT ''   -- 'YYYY-MM-DD', or '' if none
            );
            CREATE INDEX assessment_class ON assessment (class_id, kind, date);

            CREATE TABLE assessment_element (
                id            INTEGER PRIMARY KEY AUTOINCREMENT,
                assessment_id INTEGER NOT NULL REFERENCES assessment(id) ON DELETE CASCADE,
                name          TEXT    NOT NULL,
                out_of        REAL    NOT NULL CHECK (out_of > 0),
                sort          INTEGER NOT NULL DEFAULT 0
            );
            CREATE INDEX assessment_element_assessment ON assessment_element (assessment_id, sort);

            -- A student's mark for one element. No row = not entered yet (not the same as 0).
            CREATE TABLE assessment_mark (
                element_id INTEGER NOT NULL REFERENCES assessment_element(id) ON DELETE CASCADE,
                student_id INTEGER NOT NULL REFERENCES student(id) ON DELETE CASCADE,
                mark       REAL    NOT NULL CHECK (mark >= 0),
                PRIMARY KEY (element_id, student_id)
            );
            CREATE INDEX assessment_mark_student ON assessment_mark (student_id);
            SQL,

        10 => <<<'SQL'
            -- A student can be absent for an element (e.g. missed the practical): no mark, and the
            -- element is left out of their total and percentage. SQLite can't relax NOT NULL on a
            -- column, so the table is rebuilt with its rows copied across.
            CREATE TABLE assessment_mark_new (
                element_id INTEGER NOT NULL REFERENCES assessment_element(id) ON DELETE CASCADE,
                student_id INTEGER NOT NULL REFERENCES student(id) ON DELETE CASCADE,
                mark       REAL    CHECK (mark >= 0),        -- NULL only when absent
                absent     INTEGER NOT NULL DEFAULT 0,
                PRIMARY KEY (element_id, student_id),
                CHECK ((absent = 1 AND mark IS NULL) OR (absent = 0 AND mark IS NOT NULL))
            );
            INSERT INTO assessment_mark_new (element_id, student_id, mark) SELECT element_id, student_id, mark FROM assessment_mark;
            DROP TABLE assessment_mark;
            ALTER TABLE assessment_mark_new RENAME TO assessment_mark;
            CREATE INDEX assessment_mark_student ON assessment_mark (student_id);
            SQL,

        11 => <<<'SQL'
            -- The outcome of CBA 1 and CBA 2 for a student in a Junior Cycle class, as a JC descriptor
            -- (key from CBA_DESCRIPTORS in app/bootstrap.php). No row = not recorded yet.
            CREATE TABLE cba_result (
                class_id   INTEGER NOT NULL REFERENCES class(id) ON DELETE CASCADE,
                student_id INTEGER NOT NULL REFERENCES student(id) ON DELETE CASCADE,
                cba        INTEGER NOT NULL CHECK (cba IN (1, 2)),
                descriptor TEXT    NOT NULL CHECK (descriptor IN ('exceptional', 'above', 'in_line', 'yet_to_meet')),
                PRIMARY KEY (class_id, student_id, cba)
            );
            CREATE INDEX cba_result_student ON cba_result (student_id);
            SQL,

        12 => <<<'SQL'
            -- My own order for classes (dragged on the Classes page). 0 everywhere = no order chosen,
            -- so classes fall back to school order (year group, then name).
            ALTER TABLE class ADD COLUMN sort INTEGER NOT NULL DEFAULT 0;
            SQL,

        13 => <<<'SQL'
            -- A note about a student that belongs to one class (Notes tab), separate from student.note,
            -- which is general. Kept if the student leaves the class, like their other records.
            CREATE TABLE class_note (
                class_id   INTEGER NOT NULL REFERENCES class(id) ON DELETE CASCADE,
                student_id INTEGER NOT NULL REFERENCES student(id) ON DELETE CASCADE,
                note       TEXT    NOT NULL,
                updated    TEXT    NOT NULL,          -- 'YYYY-MM-DD', when the note last changed
                PRIMARY KEY (class_id, student_id)
            );
            CREATE INDEX class_note_student ON class_note (student_id);
            SQL,

        14 => <<<'SQL'
            -- Feedback given to a student on a project (ticked on the marks grid). A row = given;
            -- no row = not yet. Separate from marks so it can be ticked before or after marking.
            CREATE TABLE assessment_feedback (
                assessment_id INTEGER NOT NULL REFERENCES assessment(id) ON DELETE CASCADE,
                student_id    INTEGER NOT NULL REFERENCES student(id) ON DELETE CASCADE,
                PRIMARY KEY (assessment_id, student_id)
            );
            CREATE INDEX assessment_feedback_student ON assessment_feedback (student_id);
            SQL,
        15 => <<<'SQL'
            -- Topics: named master lists (e.g. "JC Engineering") of topics and their sub-topics.
            -- Each class chooses the list it follows (class.topic_list_id) and ticks off what it has
            -- covered, with the date (topic_done). Ticks are kept by topic, so switching a class to
            -- another list and back loses nothing.
            CREATE TABLE topic_list (
                id   INTEGER PRIMARY KEY,
                name TEXT NOT NULL
            );
            CREATE TABLE topic (
                id        INTEGER PRIMARY KEY,
                list_id   INTEGER NOT NULL REFERENCES topic_list(id) ON DELETE CASCADE,
                parent_id INTEGER REFERENCES topic(id) ON DELETE CASCADE,  -- NULL = a topic, else a sub-topic
                title     TEXT NOT NULL,
                sort      INTEGER NOT NULL DEFAULT 0
            );
            CREATE INDEX topic_list_order ON topic (list_id, sort);
            ALTER TABLE class ADD COLUMN topic_list_id INTEGER REFERENCES topic_list(id) ON DELETE SET NULL;
            CREATE TABLE topic_done (
                class_id  INTEGER NOT NULL REFERENCES class(id) ON DELETE CASCADE,
                topic_id  INTEGER NOT NULL REFERENCES topic(id) ON DELETE CASCADE,
                done_date TEXT NOT NULL,  -- 'YYYY-MM-DD'
                PRIMARY KEY (class_id, topic_id)
            );
            CREATE INDEX topic_done_topic ON topic_done (topic_id);
            SQL,

        16 => <<<'SQL'
            -- Allow 'not_reported' as a CBA outcome. SQLite can't change a CHECK, so rebuild the table.
            CREATE TABLE cba_result_new (
                class_id   INTEGER NOT NULL REFERENCES class(id) ON DELETE CASCADE,
                student_id INTEGER NOT NULL REFERENCES student(id) ON DELETE CASCADE,
                cba        INTEGER NOT NULL CHECK (cba IN (1, 2)),
                descriptor TEXT    NOT NULL CHECK (descriptor IN ('exceptional', 'above', 'in_line', 'yet_to_meet', 'not_reported')),
                PRIMARY KEY (class_id, student_id, cba)
            );
            INSERT INTO cba_result_new (class_id, student_id, cba, descriptor) SELECT class_id, student_id, cba, descriptor FROM cba_result;
            DROP TABLE cba_result;
            ALTER TABLE cba_result_new RENAME TO cba_result;
            CREATE INDEX cba_result_student ON cba_result (student_id);
            SQL,

        17 => <<<'SQL'
            -- Learning outcomes: a topic list's outcomes (e.g. "1.1 Understand the concepts…"), and which
            -- outcomes each topic or sub-topic covers. Whether a class has covered an outcome is worked out
            -- from its topic ticks, never stored. The strand is the number before the first dot of the code.
            CREATE TABLE outcome (
                id      INTEGER PRIMARY KEY,
                list_id INTEGER NOT NULL REFERENCES topic_list(id) ON DELETE CASCADE,
                code    TEXT NOT NULL,  -- e.g. '1.10'
                title   TEXT NOT NULL,
                sort    INTEGER NOT NULL DEFAULT 0,
                UNIQUE (list_id, code)
            );
            CREATE TABLE topic_outcome (
                topic_id   INTEGER NOT NULL REFERENCES topic(id) ON DELETE CASCADE,
                outcome_id INTEGER NOT NULL REFERENCES outcome(id) ON DELETE CASCADE,
                PRIMARY KEY (topic_id, outcome_id)
            );
            CREATE INDEX topic_outcome_outcome ON topic_outcome (outcome_id);
            SQL,

        18 => <<<'SQL'
            -- Keep a topic's outcome codes as typed (e.g. '1.2, 3.1') on the topic itself, instead of links to
            -- outcomes, so a list can be saved with codes before its learning outcomes are pasted in. Codes are
            -- matched to the list's outcomes when shown. Existing links are copied across, in outcome order.
            ALTER TABLE topic ADD COLUMN outcome_codes TEXT NOT NULL DEFAULT '';
            UPDATE topic SET outcome_codes = COALESCE((
                SELECT GROUP_CONCAT(code, ', ') FROM (
                    SELECT o.code FROM topic_outcome tou JOIN outcome o ON o.id = tou.outcome_id
                    WHERE tou.topic_id = topic.id ORDER BY o.sort, o.id
                )
            ), '');
            DROP TABLE topic_outcome;
            SQL,
    ];
}

// Runs with foreign keys off (db() turns them on afterwards). With them on, rebuilding a table
// (create new, copy, DROP old, rename) would cascade-delete every row that points at it,
// e.g. all class memberships when the student table is rebuilt.
function migrate(PDO $pdo): void
{
    $current = (int) $pdo->query('PRAGMA user_version')->fetchColumn();
    $pending = array_filter(migrations(), fn($version) => $version > $current, ARRAY_FILTER_USE_KEY);
    if (!$pending) {
        return;
    }
    if ($current > 0) {
        backup_before_migrating($pdo, $current);
    }
    foreach ($pending as $version => $sql) {
        $pdo->beginTransaction();
        $pdo->exec($sql);
        $broken = $pdo->query('PRAGMA foreign_key_check')->fetchAll();
        if ($broken) {
            $pdo->rollBack();
            throw new RuntimeException("Migration $version left rows pointing at missing rows in table {$broken[0]['table']}.");
        }
        $pdo->exec('PRAGMA user_version = ' . (int) $version);
        $pdo->commit();
    }
}

// A copy of the database as it was before a schema change, in data/backups/ (git-ignored with data/).
function backup_before_migrating(PDO $pdo, int $version): void
{
    $dir = dirname(DB_FILE) . '/backups';
    if (!is_dir($dir)) {
        mkdir($dir, 0700, true);
    }
    $file = $dir . '/planner-v' . $version . '-' . date('Y-m-d-His') . '.sqlite';
    $pdo->prepare('VACUUM INTO ?')->execute([$file]);
}
