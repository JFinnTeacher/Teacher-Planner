# GGC Teacher Planner: feature notes

Source / link: TODO
Version / format I use: TODO

## Elements I want (outline)
<!-- List each screen / feature from the GGC site. Short bullets are fine. -->
| Element | What it does | What I like | Priority (MVP / Later) |
|---|---|---|---|
| TODO | | | |

## Change (good idea, done badly)
| Feature | What should be different |
|---|---|
| TODO | |

## Skip (don't want)
- TODO

## Data structure (inferred from JSON export)
Export: `reference/ggc/export/ggc-teacher-planner-2026-10-16.json` (committed; planning data only. Student names were replaced with made-up ones on 2026-10-20 and removed from git history)
Analysed: 2026-10-16

### How it's stored
- A single JSON document with 37 top-level keys: the whole planner state in one object, like a browser app saving to local storage.
- Every record has a random string `id` (e.g. `imu9zu6tl6p9my`), and other records point to it by that id.
- `_tomb` maps deleted ids to deletion timestamps (ms). This is a sync mechanism: it lets two devices merge without bringing deleted items back.
- Numbers are stored as strings (`size`, `outOf`, `mins`, marks). Field names are often one or two letters (`d`, `p`, `t`, `c`, `s`, `e`).

### Entities
| GGC key | Count | Key fields | Links to | Maps to (our model) |
|---|---|---|---|---|
| `classes` | 13 | name, subject (text), year, room, size, notes, label, starts/ends | label → `labels` | `Class` |
| `subjects` | 13 | name, label | label → `labels` | **Not really subjects.** These are timetable group codes (e.g. `2Cod C`, `6 CSC 11.4`), paired with a class in each timetable slot. Probably `Class.code`. |
| `students` | 38 | name (first name + initial), no, note, cls | cls → class | `Student` (one class per student) |
| `periods` | 11 | id, name, s (start), e (end), brk (is break) | | `Period`: 08:20–15:40, 6 teaching periods plus S&S, tutor time and two breaks |
| `tt` | 22 slots | key `week\|dayIndex\|periodId` → {cls, subj, dbl?} | → class, subject, period | `TimetableSlot`; `dbl` = double period. Only week `A` used, days 0–4. |
| `lessons` | 44 | d, p, cls, subj, unit, title, obj, starter, main, plenary, crit, diff, res, refl, links[{t,url}], hw, hwDue, rating, taught, bumped, by, std | → class, subject, unit, period | `Lesson` (one dated instance of a slot plus its plan) |
| `units` | 4 | title, n, cls (often null) | → class | `Unit` / scheme of work |
| `assessments` | 2 | title, date, kind (`class`), outOf, mins, room, group, revision, cls, subj | → class, subject | `Assessment` |
| `marks` | 4 | key `assessmentId\|studentId` → mark (string) | → assessment, student | `Grade` |
| `homework` | 7 | what, set, due, mins, group, collected, `in` {studentId: true}, lesson, marking, ev | → lesson, marking task, event | `Homework` with per-student handed-in tracking |
| `marking` | 8 | what, due, n (scripts), mins (per script), done, assess? | → class, assessment | `MarkingTask` (n × mins gives a time estimate) |
| `events` | 10 | d, t, kind (`other` = all-day, `slot` = in a period), p, what (Duty/Cover), c (colour), rep (`weekly`), until, skip[] | → period | `Event` with recurrence |
| `tasks` | 10 | t, cat, when, done, doneOn | | `Task` (to-do list) |
| `terms` | 1 | t, start, end | | `Term` |
| `breaks` | 3 | t, start, end, kind (`holiday` / `closed`) | | `Closure` (holidays and days off) |
| `seats` | 2 classes | rows, cols, tables, per, layout (`grid`/`rect`), turn, map, free | keyed by class id | `SeatingPlan` |
| `labels` | 8 | name, c (Blush, Sage, Honey …) | | Colour palette for classes |

### Settings and other keys
- `fields`: school type (`secondary`), country (`ie`), 5 days, a 6-day cycle (`cycleDays`), `onClosure: pause` (the cycle pauses on closed days), 12-hour clock, and how names are shown.
- `cycleStart` (2026-09-14), `cycleNames`, `rotOrder`, `scheds`: timetable cycle settings, mostly unused so far.
- `theme` (mode, accent, paper style), `hiddenCards`, `dashOrder` (dashboard layout), `timerTotal` (1500 s = a 25-min lesson timer), `setup`, `gcalPrefs` (Google Calendar sync).
- Empty in this export: `trips`, `contacts`, `notes`, `lists`, `days`, `cover.notes`.

### Design takeaways
1. **Lesson plan template:** starter / main / plenary, objectives, success criteria, differentiation, resources, links, reflection and a rating. Only title, objectives and homework are used much so far, so all of these should be optional.
2. **Lessons come from the timetable:** each lesson is a date + period instance of a slot. `taught` and `bumped` support "didn't get to it, push it to the next lesson". This is worth keeping.
3. **Setting homework creates a homework record, a marking task and a calendar event, all linked.** This is worth keeping.
4. **Class vs subject is confusing.** In the new model, use one `Class` with a name, subject, year group and timetable code.
5. **Period ids don't match their names** (`br` = Period 2, `lu` = Period 3), probably renamed defaults. Keep stable ids separate from display names.
6. Store numbers as numbers, and use readable field names.
7. Multi-device sync with deletion tombstones is already built into GGC, so it's a requirement to plan for in the web vs Python decision.

## Import plan
**No** (decided 2026-10-20): start fresh and enter classes and the timetable by hand. Students can be pasted or imported from CSV instead. The bell schedule and colour palette were copied from the export as starting data.
