# CLAUDE.md — Teacher Records

> Project instructions for Claude Code. Fill in the `TODO` sections as decisions are made.
> Shared memory lives in [claude-memory/](claude-memory/) and is committed to git, so it syncs to every device you clone this repo on.
> **Where things stand:** see [§9 Current status](#9-current-status) and [§10 Next steps](#10-next-steps).

## Shared memory (loaded every session)

@claude-memory/MEMORY.md

When Claude learns something worth keeping (a decision, a preference, a feature spec), it should write it to a file in `claude-memory/` and add a one-line pointer to `claude-memory/MEMORY.md`, **not** to the per-device memory under `~/.claude/`. That way it travels with the repo.

---

## 1. Project overview

**What:** A personal **record keeper** for my classes: class lists plus the results of homework, classroom projects, exams and CBAs, and which topics each class has covered. Flexible recording in the style of **Additio**, without the parts I don't use.

**Who it's for:** Just for me.
**Problem it solves:** One place, on both laptops, for every mark and record I keep about my classes.

**Direction change (2026-12-02):** the timetable, Today / Week views and lesson planner were dropped, and the app was renamed **Teacher Records** (repo, folders and `planner.sqlite` keep their old names). Day-to-day planning is done in a paper diary. See `claude-memory/decisions.md`.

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

Full notes: [claude-memory/features-additio.md](claude-memory/features-additio.md) (and [features-ggc.md](claude-memory/features-ggc.md), now mostly historical).

| Feature | Function summary | Include? | Priority (MVP / Later / No) |
|---|---|---|---|
| Class lists & student profiles | Classes (name, subject, year, class code, colour), each with a student list (first name + last name) and a short note per student | Yes | MVP (built) |
| Student import | Paste from Excel / a list, or upload a CSV; preview before saving; matches students already in my list | Yes | MVP (built) |
| Appearance | Light / dark / match Windows, site palette (Blue / Green / Purple / Red), class colours from a fixed bank of compatible pastels | Yes | MVP (built) |
| Homework completion | One entry per piece of homework set; per student: done / not done, optional mark out of 10, feedback-given tick | Yes | MVP (built) |
| Classroom projects | A total per element; a mark per student; percentage worked out; feedback-given tick per student | Yes | MVP (built) |
| Exams | One or more elements (e.g. Practical, Written) set up with their marks; a mark per student per element; total and percentage worked out (no grade bands) | Yes | MVP (built) |
| CBAs | The outcome of CBA 1 and CBA 2 per student as a JC descriptor (Exceptional / Above Expectations / In Line with Expectations / Yet to Meet Expectations). Only for 1st–3rd Year classes. LC coursework not recorded | Yes | MVP (built) |
| Topic completion | Named master lists (topics and sub-topics), one chosen per class; progress ticked per class with the date. Learning outcomes per list, linked to topics; outcomes covered worked out per class (from my old Theory Tracker spreadsheet, 2026-12-08) | Yes | MVP (built) |
| Reports / export | Export class lists and results to CSV/Excel | Maybe | Later |
| Timetable / weekly view, lesson planner, cover lessons | **Dropped 2026-12-02** (paper diary instead) | No | |
| Schemes of work, to-do list, calendar | Dropped with the planner | No | |
| Attendance, rubrics, behaviour log | Not needed | No | |

## 4. MVP scope

**Alpha (revised 2026-12-02): a record keeper.**
1. **Setup (built):** classes (name, subject, year group, class code, colour) and students (first + last name, short note), with paste / CSV import.
2. **A page per class** with a section for each kind of record:
   - **Homework (built):** one entry per piece set; per student: done / not done, an optional mark out of 10, and a "feedback given" tick.
   - **Projects (built):** a total for the project and a mark per student; the percentage is worked out.
   - **Exams (built):** one or more elements (e.g. Practical, Written), each with its own total; a mark per student per element; the total mark and final percentage are worked out (no JC / LC grade bands).
   - **CBAs (built):** the outcome of CBA 1 and CBA 2 per student (JC descriptor). Tab shown for 1st, 2nd and 3rd Year classes only. No LC coursework.
   - **Topics (built):** named master lists (topics + sub-topics), pasted as an indented list; each class chooses one; tick progress for that class with the date.

All decided 2026-12-02: see [claude-memory/open-questions.md](claude-memory/open-questions.md).

**Out of scope:** timetable, lesson planning, cover lessons, calendar, to-do list, attendance, rubrics, behaviour notes, seating plans, offline editing, importing from GGC.

## 5. Data model

**SQLite tables, not one JSON document.** Schema lives in `app/db.php` as numbered migrations (never edit one that has run; add a new number). Tables make questions like "who hasn't handed in" simple, keep edits safe when both laptops are in use, and make CSV export easy.

**Built** (migrations 1–18): `class`, `colour`, `setting`, `student`, `class_student`, `homework`, `homework_result`, `assessment`, `assessment_element`, `assessment_mark`, `assessment_feedback`, `cba_result`, `class_note`, `topic_list`, `topic`, `topic_done`, `outcome`. Migration 8 dropped the planner's `period` and `timetable_slot` tables and `class.room` / `class.is_temporary`. Results tables reference `student_id` and cascade on delete.

| Table | Key fields | Notes |
|---|---|---|
| `class` | name, subject, year_group, tt_code, colour, sort, archived | `tt_code` is shown as "Class code". `colour` = a `colour.slug`. `year_group` is one of 1st Year, 2nd Year, 3rd Year, TY, 5th Year, 6th Year (`YEAR_GROUPS` in app/bootstrap.php). `sort` = my own order, dragged on the Classes page (migration 12); all 0 = none chosen. Classes sort by `sort`, then year group, then name (`class_order()`); new classes go to the end. |
| `colour` | slug, name | Which class colours are offered. The colours themselves are a fixed bank of 14 pastels (`CLASS_COLOURS` in app/bootstrap.php); Settings ticks which to offer. A colour in use stays offered. (`hex` / `sort` columns unused since migration 6.) |
| `setting` | name, value | App settings: `theme` (light / dark / auto) and `palette` (blue / green / purple / red; colours in style.css). |
| `student` | first_name, last_name, note, archived | **One central list** (decided 2026-10-20): a student can be in several classes and carries over year to year. `archived` = has left the school: only a student in no class can be archived; hidden from lists, Add existing and import matching until restored. |
| `class_student` | class_id, student_id | Who is in which class. Removing from a class keeps the student (and their records); deleting (All students view) removes them everywhere. |
| `homework` | class_id, title, set_date, due_date ('' = none) | Deleted with its class. |
| `homework_result` | homework_id, student_id, done (0/1), mark (0–10 or NULL), feedback_given (0/1) | No row = nothing recorded. A mark counts as done. Counts on the list only include students in the class now. |
| `assessment` | class_id, kind (project / exam), title, date ('' = none) | Projects and exams share it; separate tabs. Deleted with its class. Logic in `app/assessments.php`. |
| `assessment_element` | assessment_id, name, out_of (REAL > 0), sort | E.g. Practical / Written; a project usually has one (unnamed = "Mark"). Removing one deletes its marks; out_of can't go below a mark already given. |
| `assessment_mark` | element_id, student_id, mark (REAL ≥ 0, NULL only when absent), absent (0/1) | No row = not entered (not 0). Absent (typed as A) leaves that element out of the student's total and %. Total and % worked out when shown, once every element is marked or absent; % rounded to the nearest whole number. No grade bands. Rebuilt in migration 10 to allow absent. |
| `assessment_feedback` | assessment_id, student_id | Feedback given on a project (migration 14). A row = given; no row = not yet. Projects only (`'feedback' => true` in `ASSESSMENT_KINDS`). Saved with the marks; only current class members are touched. |
| `cba_result` | class_id, student_id, cba (1 / 2), descriptor | descriptor = a key of `CBA_DESCRIPTORS` (exceptional / above / in_line / yet_to_meet / not_reported; Not Reported shows in red, migration 16). No row = not recorded. Only for classes in `CBA_YEARS` (1st–3rd Year; `has_cbas()`). Page: `cbas`. |
| `class_note` | class_id, student_id, note, updated ('YYYY-MM-DD') | A note about a student for one class (Notes tab), separate from the general `student.note`. Only changed notes are saved (keeps the date); emptied = row deleted. Kept if the student leaves the class. Page: `notes`. |
| `topic_list` | name | A named master list (e.g. "JC Engineering"), made in Setup → Topics (page `topic-lists`). Deleting it cascades its topics and ticks; classes following it go back to none. |
| `topic` | list_id, parent_id (NULL = topic, else sub-topic), title, sort | Edited as text (a line per topic, sub-topics indented); saving matches lines to saved topics by title at the same level, so reordering keeps ticks; renaming / removing a ticked one asks first (`app/topics.php`). One running `sort` for the whole list. |
| `class.topic_list_id` | → topic_list (SET NULL) | The list a class follows, chosen on its Topics tab (migration 15). |
| `topic_done` | class_id, topic_id, done_date | A sub-topic (or a topic with no sub-topics) covered by a class, and when. No row = not yet. A topic is done when all its sub-topics are (worked out). Page: `topics`. |
| `outcome` | list_id, code (e.g. '1.10'), title, sort | A topic list's learning outcomes (migration 17), edited as text in Setup → Topics (a line each, code first). Matched by code on save, so rewording keeps links. Strand = the number before the first dot (worked out). |
| `topic.outcome_codes` | e.g. '1.1, 3.2' | Which outcomes a topic or sub-topic covers, as typed in `[1.1, 3.2]` at the end of its line (migration 18 replaced the `topic_outcome` link table from 17). Kept even if the list has no such outcome yet; matched to `outcome.code` when shown, and unmatched codes listed in Setup → Topics (`unknown_topic_codes()`). An outcome is covered by a class once any linked topic is done (worked out, `outcome_coverage()`). |

## 6. Project structure

The same layout is used locally and on the server: the server holds a git clone in `repo/` and updates with `git pull` (Update app button). Only `www/` is public; code and the database sit next to it, out of reach of the web. One-time setup: [docs/server-setup.md](docs/server-setup.md).

```
Teacher-Planner/
├── CLAUDE.md
├── LICENSE                 # MIT, © 2026 Jim Finn (added 0.8.3)
├── CHANGELOG.md            # what changed in each version; its top section shows on the About page
├── claude-memory/          # shared Claude memory (committed)
├── www/                    # web root (public) → /var/www/my_webapp__2/www is a symlink to repo/www
│   ├── index.php           # front controller: every page is index.php?page=<name>; list of allowed pages
│   └── assets/             # style.css (all styles; light/dark tokens on :root) and autosave.js; linked with ?v=<mtime> (asset())
├── app/                    # PHP code (not public)
│   ├── bootstrap.php       # APP_VERSION / APP_RELEASED, constants (YEAR_GROUPS, THEMES…), helpers: e(), url(), asset(), render(),
│   │                       #   redirect(), require_same_origin(), setting(), colours(), class_order()
│   ├── db.php              # db() connection + numbered migrations (PRAGMA user_version)
│   ├── deploy.php          # git helpers for the Update app button
│   ├── students.php        # central student list helpers (STUDENT_VIEWS, class_students(), add_to_class()…)
│   ├── student_import.php  # paste/CSV parsing and import matching
│   ├── assessments.php     # projects + exams: shared logic (pages/projects.php, pages/exams.php set the kind)
│   ├── topics.php          # topic lists: parse the indented text, save it keeping ticks (pages/topic-lists.php, pages/topics.php)
│   ├── pages/              # one file per page: handles POST, loads data, calls render()
│   └── views/              # HTML templates; layout.php wraps every page; partials _errors.php, _class_tabs.php (a class's record tabs), _assessment_setup.php, _class_students_setup.php
├── data/                   # planner.sqlite + backups/ (auto copy before each migration); git-ignored, never committed
├── docs/server-setup.md    # one-time YunoHost setup (done 2026-10-20)
├── tools/server-check.php  # one-off server capability check (not deployed to www)
├── reference/topic-lists/  # paste-ready topics + learning outcomes per subject (from my old Theory Tracker spreadsheet, removed 2026-12-08; no student data)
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
| Deploy | Commit + push, then **About → App updates → Update app** on the server (one-time setup: docs/server-setup.md) |
| Test | No automated tests yet. Claude tests changes against a copy of `app/` + `www/` in its scratchpad (own `php -S` on another port, fake names), never against `data/`. |
| Lint | `php -l <file>` on each changed PHP file |

## 8. Conventions & rules for Claude

- Real student data must never be committed. Keep databases and exports in a git-ignored `data/` folder and use fake sample data for tests.
- Spelling: Irish/UK English ("colour", "organise", "timetable").
- School context: Irish secondary school (JC / LC, CBAs with JC descriptors). Daily planning is on paper; this app only keeps records.
- Code style (as built):
  - Each page = `app/pages/<name>.php` (logic) + `app/views/<name>.php` (HTML), registered in `www/index.php`; add to the menu in `app/views/layout.php`.
  - Forms POST to the same page, call `require_same_origin()` first, then `redirect()` with `msg=saved` (POST → redirect → GET). Errors re-render with what was typed.
  - Always escape output with `e()`. Prepared statements for anything from the request.
  - Schema changes = a new numbered migration in `app/db.php`; never edit one that has already run on the server.
  - Plain PHP and a little inline JS; no frameworks or build step. Comments explain *why*, in plain English.
  - Results grids autosave a row at a time: `<form data-autosave>`, each student row `<tr data-row="id">`, the handler loops over `posted_rows($students)`. Totals the server works out are marked `data-live` with an id so they refresh after a save. The Save button stays as the no-JavaScript fallback.
- Keep it simple: prefer fewer dependencies and avoid frameworks I'd have to learn unless they clearly pay off.
- At the end of a work session, append a short entry to `claude-memory/session-log.md`, and update §9 / §10 below.
- I commit and push myself unless I ask Claude to. Deploying = push, then **About → App updates → Update app**.
- **Versions** (decided 2026-12-08): `MAJOR.MINOR.PATCH` in `APP_VERSION` (app/bootstrap.php), started at 0.8.0. A new feature adds 1 to MINOR, a fix-only release adds 1 to PATCH; 0.x = not released to others yet, `-beta` for test releases, 1.0.0 = first public release. When releasing: bump `APP_VERSION` and `APP_RELEASED`, add a short plain-English section at the top of CHANGELOG.md (shown on the About page), and tag the commit `vX.Y.Z`. The database version (migrations) is separate.

## 9. Current status

_Updated 2026-12-08._ **Version 0.8.4.** **Record keeper (Teacher Records). Setup, Homework, Projects, Exams, CBAs and Topics built: the MVP is complete.**

**Live** at https://bawnaree.nohost.me (YunoHost SSO), deployed from `main` via **Update app**. About → App updates shows what the server is running.

| Area | Status |
|---|---|
| Server + deploy | ✅ My Webapp `my_webapp__2`, git clone in `repo/`, read-only deploy key, Update app button (check / pull, cache-busted CSS) |
| Classes | ✅ Name, subject, year group (drop-down), class code, colour swatch; drag rows into my own order (used everywhere; Back to school order resets); can't delete if it has students. **Edit** = the class's set-up screen: details plus its students (the only place students are added to / removed from a class) |
| Students | ✅ Central list + class memberships. Set-up (Classes → Edit): names / notes edited in place, add new, paste / CSV import with preview and name matching, Add existing, remove from class. The Students tab and All students (filters Current / Not in any class / Archived) are read-only lists with clickable names (2026-12-08); fix a name, archive / restore or delete on the student's page |
| Settings | ✅ Light / dark / match Windows, site palette (Blue / Green / Purple / Red), class colours (tick from a fixed bank) |
| About (menu section) | ✅ (0.8.2) **About** page: version, database version, What's new (top of CHANGELOG.md), Built with (PHP, SQLite, HTML / CSS, plain JS, Git / GitHub, with running versions), source code link and copyright and licence (`APP_SOURCE_URL`, `APP_AUTHOR`, `APP_COPYRIGHT_YEARS`, `APP_LICENCE` in bootstrap.php; MIT since 0.8.3, LICENSE file). **App updates** page: live commit, Check for updates / Update app (moved from Settings). Version and © at the foot of the menu |
| Home | ✅ Today widget (day, date, live time) at the top; Homework to check (due today or earlier, no done tick / mark / feedback tick yet (blank saved rows don't count), oldest first, links to the homework) plus a Coming up list of homework not due yet; My classes: a card per class, opening its records |
| Class tabs | ✅ Students · Topics · Homework · Projects · Exams · CBAs · Notes (CBAs for 1st–3rd Year only; `_class_tabs.php`) |
| Autosave | ✅ Homework results, project / exam marks, CBAs and Notes save each student's row as it changes (`www/assets/autosave.js`); status line under the grid; warns before leaving with unsaved changes. Set-up forms keep their buttons |
| Notes | ✅ A note per student for this class, with the date last changed; general note shown in grey for context |
| Homework | ✅ List per class (set / due, done count, feedback count, average mark); per piece: done tick, mark / 10, feedback-given tick, tick-whole-column boxes; edit / delete |
| Projects + Exams | ✅ List per class (date, out of, fully marked count, class average %); set-up with any number of elements; summary cards (Average / Highest / Lowest / Not in, worked out as you type; Homework has Done / Not done / Average mark / Feedback); compact marks grid with live total and % bar, A = absent (left out of total and %), class averages; edit elements / delete. Projects also have a Feedback given tick per student (tick-all box, count on the list) |
| CBAs | ✅ CBA 1 and CBA 2 descriptor drop-downs per student (plus Not Reported, highlighted red), count per descriptor; 1st–3rd Year classes only |
| Student record | ✅ First version (2026-12-08): click a name on any results grid (or View on Students). A card per class (clicked class first; classes left but still holding records shown last): projects + exams with marks, total, % and class average, CBAs, class note. General and class notes editable (autosave). No homework yet |
| Topics | ✅ Setup → Topics: named master lists edited as an indented text box (paste a whole syllabus); keeps ticks when reordered, asks before removing ticked ones. Class Topics tab: choose the list, tick each sub-topic with the date (today by default, autosaves), progress bar, a count per topic |
| Learning outcomes | ✅ (2026-12-08) A second box in Setup → Topics for a list's outcomes; topics name theirs as `[1.1, 3.2]`. Class Topics tab: "X of Y outcomes covered" and a table by strand (✓, the topics covering each, "No topic covers this yet"). Lists from my Theory Tracker spreadsheet are ready to paste in reference/topic-lists/ |
| Timetable / planner | 🗑 Removed 2026-12-02; tables dropped in migration 8 |

**Known gaps:** no backup/download button yet (but a copy is saved in data/backups/ before every schema change); no automated tests; HTMX not added yet; `class.archived` unused; no overview grid of all homework per student yet.

## 10. Next steps

In order. Each step should leave a working app that can be pushed and deployed.

Suggested order (2026-12-02). Summary for my own plan: [docs/summary-2026-12-02.md](docs/summary-2026-12-02.md).

1. **Try it in real use:** paste the lists in reference/topic-lists/ into Setup → Topics on the server and tick what each class has done (reference/topic-lists/ticks-from-spreadsheet.md); mark a real exam and some homework with the new layout. Fix whatever comes up before adding more.
2. **CSV / Excel export:** a Download button on each exam, project and homework, and a whole-class sheet (students down the side, every piece across the top). Timely for Christmas exams and reports. CSV, no new library.
3. **A student's record:** first version built 2026-12-08 (page `student`). Still to do: homework on it, and a print-friendly view for parent-teacher meetings.
4. **Homework overview:** a grid of every piece for a class (students × homework), to spot who keeps missing it.
5. **Backup** (deferred 2026-12-02 until the app is in real use): a "Download backup" button in Settings (the SQLite file); confirm My Webapp is in YunoHost backups; a daily one-way copy to OneDrive (decided 2026-11-20).
6. **Topics overview** (from the Theory Tracker's Dashboard): every class's topics and outcomes progress side by side, maybe on Home.
7. **Later (year end):** archiving classes, "move everyone up a year". Offline viewing (decided 2026-11-20) is less useful without a daily planner; revisit.
8. **Beta / release for other teachers** (when I'm happy with the app): standalone Windows zip or install on their own server, safe updates, login for servers. Full plan: [claude-memory/future-plans.md](claude-memory/future-plans.md).

**Open questions for me:** kept in [claude-memory/open-questions.md](claude-memory/open-questions.md). Check it before starting each step.

**Housekeeping:**
- `php.ini` set up on the second laptop 2026-10-31 (PHP 8.5.12 there; the server is 8.4, so avoid 8.5-only features).
- Delete `/var/www/my_webapp__2/www.orig` on the server when happy.
- `docs/dashboard-planning.md` is out of date (it planned the Today dashboard); kept for history.
- After deploying migration 8, the server keeps a pre-change copy in `data/backups/planner-v7-…sqlite`.

