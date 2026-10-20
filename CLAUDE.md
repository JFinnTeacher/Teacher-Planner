# CLAUDE.md — Teacher Planner

> Project instructions for Claude Code. Fill in the `TODO` sections as decisions are made.
> Shared memory lives in [claude-memory/](claude-memory/) and is committed to git, so it syncs to every device you clone this repo on.

## Shared memory (loaded every session)

@claude-memory/MEMORY.md

When Claude learns something worth keeping (a decision, a preference, a feature spec), it should write it to a file in `claude-memory/` and add a one-line pointer to `claude-memory/MEMORY.md`, **not** to the per-device memory under `~/.claude/`. That way it travels with the repo.

---

## 1. Project overview

**What:** A personal teacher planner and tracker combining the features I like from **GGC Teacher Planner** and **Additio**.

**Who it's for:** Just for me
**Problem it solves:** I want to combine the planner aspect of GGC Teacher with the flexibility of the assignment recorder from Additio.
I want to drop the features of both that I dont use or need

## 2. Platform decision: web or Python standalone

Status: **Decided 2026-10-16: web app, self-hosted on my YunoHost server. Stack changed 2026-10-20 to PHP + SQLite so it runs in YunoHost's My Webapp.** Reasoning in `claude-memory/decisions.md`.

Context: used mainly on two Windows laptops (work by day, personal in the evening), so the same data must be on both. School Wi-Fi is reasonably reliable.

| Requirement | Matters? (Y/N) | Favours |
|---|---|---|
| Use on phone / tablet in class | N | Web |
| Access from several devices (home, school) | Y | Web |
| Works fully offline / no internet in school |N (online-only is fine, decided 2026-10-20) | Python desktop (or PWA) |
| Student data must stay on my machine (GDPR) | Maybe | Python desktop / local-first |
| No hosting costs or server maintenance |Y | Python desktop or static web + local storage |
| Share with colleagues |N | Web |
| Print / export to PDF, Excel, CSV | Y| Either |

**Candidate stacks**
-Will be vibe coding with Claude so this is at the discretion but preference is the simplest and easiest to maintain or add to later

**Chosen stack:** Plain PHP 8 (no framework) + SQLite via PDO, server-rendered pages, HTMX for in-place edits (one vendored JS file, no build step). Hosted in the **My Webapp** app on my YunoHost server, uploaded over SFTP. Login comes from YunoHost SSO (My Webapp set to private), so the app has no login of its own. Developed locally on Windows with PHP's built-in server.

## 3. Feature sources

Full notes: [claude-memory/features-ggc.md](claude-memory/features-ggc.md) and [claude-memory/features-additio.md](claude-memory/features-additio.md)

| Feature | Function summary | Include? | Priority (MVP / Later / No) |
|---|---|---|---|
| Timetable / weekly view | Set the periods and which class is in each slot (doubles included), then show the week as a grid of those lessons. Include the ability to add temporary Classes | Yes |MVP |
| Lesson planning (per class / per day) | Each timetable slot on a date becomes a lesson with a plan (title, objectives, homework, resources, links); mark it taught, or bump it to the next lesson. Include date homework is due | Yes|MVP |
| Schemes of work / unit plans | Group lessons into units for each class so I can see what's covered and what's next | Maybe |Later |
| Class lists & student profiles | Classes (name, subject, year, room, timetable code, colour), each with a student list (first name + last name) and a short note per student | Yes |MVP |
| Attendance | Not needed | No | |
| Gradebook / assessment tracking | Additio-style flexible grid: add any column (test, homework, project) per class, record marks or ticks per student, with optional weighting and totals. Include a category for Junior Cert Grade Structure for CBA REcords | Yes |Later |
| Rubrics | Not needed | No | |
| Student notes / behaviour log | Dated notes on a student (behaviour, effort, follow-up), viewable on their profile | No| |
| To-do list / reminders | Tasks with a category and due date; setting homework or an assessment also creates the matching marking task | Yes |Later |
| Calendar / school year & term dates | Term dates, holidays and closures (the timetable pauses on them), plus one-off or weekly events like duties and cover | Yes |Later |
| Reports / export | Export class lists and gradebook marks to CSV/Excel, and print a week's plan | Maybe |Later |
| TODO: add your own | | | |

## 4. MVP scope

The smallest version I would actually use:
**Alpha (decided 2026-10-20):**
1. **Setup:** periods (the bell schedule), classes (name, subject, year, room, timetable code, colour) and students (first + last name, short note).
2. **Timetable + weekly view:** a fixed Mon–Fri timetable, the same every week, with doubles. Plus **one-off cover lessons**: a temporary class placed in a single period on a single date.
3. **Lesson planner:** each slot on a date is a lesson with title, objectives, homework + due date, resources and links. Mark it taught, or bump it to the next lesson.
4. **Gradebook, with separate Homework and Assessment sections per class:**
   - Homework: one entry per piece set, with a per-student handed-in status (and an optional mark).
   - Assessment: a test, project or CBA, recorded either as a mark out of N or as a JC descriptor (Exceptional / Above Expectations / In Line with Expectations / Yet to Meet Expectations), with optional weighting.

**Out of scope for the alpha:** units / schemes of work, to-do list, calendar (terms, closures, events), exports, student behaviour notes, attendance, rubrics, seating plans, offline mode, importing from GGC (start fresh).

## 5. Data model (draft)

**SQLite tables, not one JSON document.** GGC stores everything as one JSON blob because it lives in browser storage. On a server, tables make questions like "next lesson for this class" or "who hasn't handed in" simple, keep edits safe when both laptops are in use, and make CSV export easy. JSON is used only inside a field where that's simpler (a lesson's list of links). A JSON backup/export can be added later.

| Table | Key fields | Notes |
|---|---|---|
| `period` | name, start, end, is_break, sort | The bell schedule. A stable id separate from the display name. |
| `class` | name, subject, year_group, room, tt_code, colour, is_temporary, archived | `is_temporary` = a cover/sub class |
| `student` | class_id, first_name, last_name, note | One class per student |
| `timetable_slot` | weekday (0–4), period_id, class_id, is_double | Fixed weekly timetable |
| `lesson` | class_id, date, period_id, title, objectives, homework, hw_due, resources, links (JSON), taught | Rows are only created when a lesson is planned; empty slots are worked out from the timetable. A cover lesson is a lesson for a temporary class with no slot. |
| `homework` | class_id, lesson_id?, title, set_date, due_date | Created automatically when a lesson's homework is filled in |
| `homework_result` | homework_id, student_id, status (in / late / missing / excused), mark? | |
| `assessment` | class_id, title, date, kind (test / project / CBA / other), scale (`marks` / `jc_descriptor`), out_of, weight | |
| `assessment_result` | assessment_id, student_id, mark, descriptor | |

## 6. Project structure

The layout copies My Webapp's folders, so deploying is just uploading `app/` and `www/` over SFTP. Only `www/` is public; code and the database sit next to it, out of reach of the web.

```
Teacher-Planner/
├── CLAUDE.md
├── claude-memory/        # shared Claude memory (committed)
├── www/                  # web root → /var/www/my_webapp/www on the server
│   ├── index.php         # front controller: every request comes through here
│   └── assets/           # CSS, htmx.min.js
├── app/                  # PHP code (not public) → /var/www/my_webapp/app
│   ├── db.php            # PDO connection + schema / migrations
│   ├── pages/            # one file per page (week, lesson, classes, gradebook…)
│   └── views/            # HTML templates
├── data/                 # SQLite database (git-ignored) → /var/www/my_webapp/data
├── tests/
└── docs/                 # e.g. deploy steps for YunoHost
```
To check on the server: My Webapp's PHP has `pdo_sqlite`, and PHP may read `../app` and `../data` from the web root (open_basedir).

## 7. Commands

| Task | Command |
|---|---|
| Install | TODO |
| Run | TODO |
| Test | TODO |
| Lint / format | TODO |

## 8. Conventions & rules for Claude

- Real student data must never be committed. Keep databases and exports in a git-ignored `data/` folder and use fake sample data for tests.
- Spelling: Irish/UK English ("colour", "organise", "timetable").
- School context: Irish secondary school (JC / LC, CBAs). Mon–Fri timetable, the same every week. Day runs 08:20–15:40 with 58-min periods, plus S&S, tutor time and two breaks (from my GGC setup).
- Code style: TODO
- Keep it simple: prefer fewer dependencies and avoid frameworks I'd have to learn unless they clearly pay off.
- At the end of a work session, append a short entry to `claude-memory/session-log.md`.
