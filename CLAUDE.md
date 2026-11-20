# CLAUDE.md — Teacher Planner

> Project instructions for Claude Code. Fill in the `TODO` sections as decisions are made.
> Shared memory lives in [claude-memory/](claude-memory/) and is committed to git, so it syncs to every device you clone this repo on.
> **Where things stand:** see [§9 Current status](#9-current-status) and [§10 Next steps](#10-next-steps).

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

**Chosen stack:** Plain PHP 8.4 (no framework) + SQLite via PDO, server-rendered pages with plain HTML forms. HTMX (one vendored JS file, no build step) is planned for in-place edits where it pays off, e.g. gradebook cells; not used yet. Hosted in the **My Webapp** app on my YunoHost server as a git clone, updated with the **Update app** button (Settings). Login comes from YunoHost SSO (My Webapp set to private), so the app has no login of its own. Developed locally on Windows with PHP's built-in server.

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
| Student import | Paste from Excel / a list, or upload a CSV; preview before saving; matches students already in my list | Yes | MVP (built) |
| Appearance | Light / dark / match Windows, site palette (Blue / Green / Purple / Red), class colours from a fixed bank of compatible pastels | Yes | MVP (built) |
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

## 5. Data model

**SQLite tables, not one JSON document.** Schema lives in `app/db.php` as numbered migrations (never edit one that has run; add a new number). GGC stores everything as one JSON blob because it lives in browser storage. On a server, tables make questions like "next lesson for this class" or "who hasn't handed in" simple, keep edits safe when both laptops are in use, and make CSV export easy. JSON is used only inside a field where that's simpler (a lesson's list of links). A JSON backup/export can be added later.

**Built** (migrations 1–7): `period`, `class`, `colour`, `setting`, `student`, `class_student`, `timetable_slot`. **Planned:** `lesson`, `homework`, `homework_result`, `assessment`, `assessment_result`. Results tables must reference `student_id` and cascade on delete.

| Table | Key fields | Notes |
|---|---|---|
| `period` | name, start_time, end_time, is_break | The bell schedule, sorted by start time. A stable id separate from the display name. |
| `class` | name, subject, year_group, room, tt_code, colour, is_temporary, archived | `is_temporary` = a cover/sub class. `colour` = a `colour.slug`. `year_group` is one of 1st Year, 2nd Year, 3rd Year, TY, 5th Year, 6th Year (`YEAR_GROUPS` in app/bootstrap.php); classes sort in that order. |
| `colour` | slug, name | Which class colours are offered. The colours themselves are a fixed bank of 14 pastels matched to the blue interface (`CLASS_COLOURS` in app/bootstrap.php); Settings ticks which to offer. A colour in use stays offered. (`hex` / `sort` columns unused since migration 6.) |
| `setting` | name, value | App settings: `theme` (light / dark / auto) and `palette` (blue / green / purple / red; colours in style.css). An old `accent` row may exist; it's no longer used. |
| `student` | first_name, last_name, note, archived | **One central list** (decided 2026-10-20): a student can be in several classes and carries over year to year. One note per student. `archived` = has left the school (e.g. after the LC): only a student in no class can be archived; hidden from lists, Add existing and import matching until restored. |
| `class_student` | class_id, student_id | Who is in which class. Removing from a class keeps the student; deleting (All students view) removes them everywhere. |
| `timetable_slot` | weekday (0–4), period_id, class_id, room | Fixed weekly timetable. `room` is per slot (a class can move rooms); `class.room` is the usual room that fills new slots. A double = the same class in back-to-back periods (worked out, not stored). |
| `lesson` | class_id, date, period_id, title, objectives, homework, hw_due, resources, links (JSON), taught | Rows are only created when a lesson is planned; empty slots are worked out from the timetable. A cover lesson is a lesson for a temporary class with no slot. |
| `homework` | class_id, lesson_id?, title, set_date, due_date | Created automatically when a lesson's homework is filled in |
| `homework_result` | homework_id, student_id, status (in / late / missing / excused), mark? | |
| `assessment` | class_id, title, date, kind (test / project / CBA / other), scale (`marks` / `jc_descriptor`), out_of, weight | |
| `assessment_result` | assessment_id, student_id, mark, descriptor | |

## 6. Project structure

The same layout is used locally and on the server: the server holds a git clone in `repo/` and updates with `git pull` (Update app button). Only `www/` is public; code and the database sit next to it, out of reach of the web. One-time setup: [docs/server-setup.md](docs/server-setup.md).

```
Teacher-Planner/
├── CLAUDE.md
├── claude-memory/          # shared Claude memory (committed)
├── www/                    # web root (public) → /var/www/my_webapp__2/www is a symlink to repo/www
│   ├── index.php           # front controller: every page is index.php?page=<name>; list of allowed pages
│   └── assets/style.css    # all styles; light/dark tokens on :root; linked with ?v=<mtime> (asset())
├── app/                    # PHP code (not public)
│   ├── bootstrap.php       # constants (YEAR_GROUPS, THEMES…), helpers: e(), url(), asset(), render(),
│   │                       #   redirect(), require_same_origin(), setting(), colours(), class_order()
│   ├── db.php              # db() connection + numbered migrations (PRAGMA user_version)
│   ├── deploy.php          # git helpers for the Update app button
│   ├── student_import.php  # paste/CSV parsing and import matching
│   ├── schedule.php        # timetable on real days: day_blocks() joins doubles (used by Today + Week)
│   ├── pages/              # one file per page: handles POST, loads data, calls render()
│   └── views/              # HTML templates; layout.php wraps every page; _errors.php, _setup.php partials
├── data/                   # planner.sqlite + backups/ (auto copy before each migration); git-ignored, never committed
├── docs/server-setup.md    # one-time YunoHost setup (done 2026-10-20)
├── tools/server-check.php  # one-off server capability check (not deployed to www)
└── reference/ggc/export/   # GGC JSON export (reference only; student names scrubbed 2026-10-20)
```
On the server the repo is cloned to `/var/www/my_webapp__2/repo/`; `www` → `repo/www`; the database is `repo/data/planner.sqlite`.

### Server (YunoHost, installed 2026-10-20)
| Item | Value |
|---|---|
| YunoHost app | My Webapp, app id `my_webapp__2` |
| Domain | `bawnaree.nohost.me` (SSH/SFTP on port 22) |
| Install folder | `/var/www/my_webapp__2/` (web root: `www/`) |
| SFTP user | `my_webapp__2` |
| PHP | 8.4.26 (local is 8.4 too). Extensions: pdo_sqlite, sqlite3, json, zip, curl. No open_basedir. Runs as `my_webapp__2`. |
| SQLite | 3.40.1 on the server (newer locally). Don't use SQL features added after 3.40. |
| Server check (2026-10-20) | PHP can write inside `www/` but **not** in `/var/www/my_webapp__2/` itself (root-owned because of the SFTP lock-in), so a one-time admin SSH setup is needed for `data/` and the git copy. exec + git 2.39 work and GitHub is reachable, so the update button can run `git pull`. YunoHost SSO passes the username to PHP. |
| Database | MySQL (MariaDB). Database name `my_webapp__2`, user `my_webapp__2`, host `localhost`. A fallback in case SQLite isn't available; not used otherwise. |
| DB password | **Never stored in this repo.** Keep it in a password manager. To look it up on the server: `sudo yunohost app setting my_webapp__2 db_pwd` |

If the app ever needs the MySQL password, it goes in a git-ignored config file on the server (e.g. `data/config.php`), never in committed code.

## 7. Commands

| Task | Command |
|---|---|
| Install | PHP 8.4 (winget). Each laptop needs a `php.ini` in PHP's folder (copy `php.ini-development`, then uncomment `extension_dir = "ext"` and `extension=` pdo_sqlite, sqlite3, mbstring, openssl, curl, zip). Done on this laptop; check with `php -m`. |
| Run | Double-click `start.bat` (starts the server and opens the browser), or `php -S localhost:8000 -t www`, then open http://localhost:8000 |
| Deploy | Commit + push, then **Settings → Update app** on the server (one-time setup: docs/server-setup.md) |
| Test | No automated tests yet. Claude tests changes against a copy of `app/` + `www/` in its scratchpad (own `php -S` on another port, fake names), never against `data/`. |
| Lint | `php -l <file>` on each changed PHP file |

## 8. Conventions & rules for Claude

- Real student data must never be committed. Keep databases and exports in a git-ignored `data/` folder and use fake sample data for tests.
- Spelling: Irish/UK English ("colour", "organise", "timetable").
- School context: Irish secondary school (JC / LC, CBAs). Mon–Fri timetable, the same every week. Day runs 08:20–15:40 with 58-min periods, plus S&S, tutor time and two breaks (from my GGC setup).
- Code style (as built):
  - Each page = `app/pages/<name>.php` (logic) + `app/views/<name>.php` (HTML), registered in `www/index.php`; add to the menu in `app/views/layout.php`.
  - Forms POST to the same page, call `require_same_origin()` first, then `redirect()` with `msg=saved` (POST → redirect → GET). Errors re-render with what was typed.
  - Always escape output with `e()`. Prepared statements for anything from the request.
  - Schema changes = a new numbered migration in `app/db.php`; never edit one that has already run on the server.
  - Plain PHP and a little inline JS; no frameworks or build step. Comments explain *why*, in plain English.
- Keep it simple: prefer fewer dependencies and avoid frameworks I'd have to learn unless they clearly pay off.
- At the end of a work session, append a short entry to `claude-memory/session-log.md`, and update §9 / §10 below.
- I commit and push myself unless I ask Claude to. Deploying = push, then **Settings → Update app**.

## 9. Current status

_Updated 2026-10-31._ **Alpha in progress: setup is done and live; planning and gradebook not started.**

**Live** at https://bawnaree.nohost.me (YunoHost SSO), deployed from `main` via **Update app**. Everything below is pushed to GitHub (history rewritten 2026-10-20 to scrub student names, so older commit ids changed); Settings → Live version shows what the server is running.

| Area | Status |
|---|---|
| Server + deploy | ✅ My Webapp `my_webapp__2`, git clone in `repo/`, read-only deploy key, Update app button (check / pull, cache-busted CSS) |
| Periods | ✅ Bell schedule (preloaded from GGC), breaks, add / remove |
| Classes | ✅ Name, subject, year group (drop-down, school order), room, timetable code, colour swatch; can't delete if in timetable or has students |
| Students | ✅ Central list + class memberships; edit in place; paste / CSV import with preview and name matching; Add existing; All students view with filters (Current / Not in any class / Archived) and archive / restore / delete ticked |
| Timetable | ✅ Mon–Fri grid, the same every week; doubles = same class in back-to-back periods; room per slot (class has a usual room that fills it in) |
| Settings | ✅ Light / dark / match Windows, site palette (Blue / Green / Purple / Red), class colours (tick from a fixed bank), app updates |
| Today (Home) | ✅ GGC-style day planner: each period with its class (colour bar, subject, room), doubles joined, breaks, free periods, current period marked Now; prev / next school day (weekend shows Monday) |
| Week view | ✅ Week page: the week on real dates, prev / next / this week (weekend shows the coming week); doubles joined; breaks; rooms; today highlighted |
| Cover lessons | ⬜ Not started (`class.is_temporary` exists, unused) |
| Lesson planner | ⬜ Not started |
| Gradebook | ⬜ Not started |

**Known gaps:** no backup/download button yet (but a copy is saved in data/backups/ before every schema change); no automated tests; HTMX not added yet; `class.archived` unused.

## 10. Next steps

In order. Each step should leave a working app that can be pushed and deployed.

1. **Design and layout tweaks** (in progress: palettes and class colours done 2026-10-31; left-hand collapsible menu 2026-11-01, header kept free for a title and future info).
2. **Cover lessons:** add a one-off lesson for a temporary class in a single period on a date, from the week view.
3. **Lesson planner:** `lesson` table; show each lesson's title on Today (like GGC) and link Today / Week cells to it; plan per slot + date (title, objectives, homework + due date, resources, links); mark taught; bump to the next lesson. **Needs answers first** (see below).
4. **Gradebook (Homework section):** `homework` + `homework_result`; per-student status in / late / missing / excused, optional mark.
5. **Gradebook (Assessment section):** `assessment` + `assessment_result`; marks out of N or JC descriptors (CBAs); optional weighting; totals.
6. **Backup:** a "Download backup" button in Settings (the SQLite file); confirm My Webapp is in YunoHost backups; a daily one-way copy of the database to OneDrive (backup only, never edited there; decided 2026-11-20).
7. **Offline viewing:** a service worker so Today / Week and recently opened pages still show (read-only, with an "Offline" banner) if the server can't be reached. Viewing only, no offline editing (decided 2026-11-20).
8. **Later (from §3):** units / schemes of work, to-do list with marking tasks, calendar (terms, closures, events), CSV / print exports, archiving classes at year end, "move everyone up a year".

**Open questions for me:** kept in [claude-memory/open-questions.md](claude-memory/open-questions.md) (bump, homework → gradebook, timetable changes mid-year, time format, archived classes, splitting the All students form). Check it before starting each step.

**Housekeeping:**
- `php.ini` set up on the second laptop 2026-10-31 (PHP 8.5.12 there; the server is 8.4, so avoid 8.5-only features). Backup of the old ini: `php.ini.bak-2026-10-31` in PHP's folder.
- Delete `/var/www/my_webapp__2/www.orig` on the server when happy (holds the old default page and server-check.php).
