# Session log

Newest at the top. Note the device for each entry so it's clear where work happened.

<!-- Template:
## YYYY-MM-DD (device)
**Did:**
**Next:**
**Open questions:**
-->

## 2026-12-08 (laptop): 0.8.4, outcome codes no longer block saving
**Did:** Jim hit "no learning outcome … in this list" when pasting topics with codes but no outcomes, though the box says optional. Migration 18: codes now live on `topic.outcome_codes` as typed (link table `topic_outcome` dropped, links copied across), matched to outcomes when shown. Unmatched codes are a notice under the boxes, not an error. Tested the migration on a copy with 101 linked topics: no differences, coverage unchanged. Also restyled the menu (asked for items to look like buttons): tinted bands, deeper on hover, solid accent band for the current page; Setup / About start folded and open only for their own pages (no longer remembered per laptop).
**Next:** Deploy (Update app runs migration 18, backup first), then paste the lists in.

## 2026-12-08 (laptop): 0.8.3, MIT licence
**Did:** Added LICENSE (MIT, © 2026 Jim Finn), set `APP_LICENCE = 'MIT'`; the About page shows the licence with a plain-English summary and a link; README has a Licence section.
Removed the Theory Tracker spreadsheet and its converter script (no longer needed; in git history up to v0.8.2); the paste-ready lists in reference/topic-lists/ stay.
**Next:** When going public, copy LICENSE to the new repo and set `APP_SOURCE_URL`.

## 2026-12-08 (laptop): 0.8.2, About menu section
**Did:** New About group in the menu: About page (version, what's new, Built with list, GitHub source link, copyright: © 2026 Jim Finn, all rights reserved until a licence is chosen) and App updates page, both moved out of Settings. Repo link / author / licence are constants in bootstrap.php (change `APP_SOURCE_URL` when the public repo exists). README and docs/server-setup.md point to About → App updates.
**Next:** Choose a licence before going public (MIT suggested in future-plans.md).

## 2026-12-08 (laptop): 0.8.1, learning outcomes guide
**Did:** "How to add learning outcomes" callout (app/views/_outcomes_help.php) on Setup → Topics, open while a list has no outcomes; a note on a class's Topics tab linking to it when its list has none. Version 0.8.1.
**Next:** Tag v0.8.1 once pushed.

## 2026-12-08 (laptop): version numbers and About
**Did:** Version numbering decided: `MAJOR.MINOR.PATCH`, starting at 0.8.0 (MVP complete, not released to others); feature = MINOR, fix = PATCH, 0.9.0-beta for the first test release to others, 1.0.0 public. `APP_VERSION` / `APP_RELEASED` in app/bootstrap.php, CHANGELOG.md at the root, Settings → About (version, release date, database version, PHP / SQLite, data file when local, What's new from the changelog), version at the foot of the menu.
**Next:** Tag the commit `v0.8.0` once pushed.

## 2026-12-08 (laptop): learning outcomes, Theory Tracker lists brought across
**Did:** Looked at Jim's old Theory Tracker spreadsheet (reference/). Added learning outcomes to Topics (migration 17: `outcome`, `topic_outcome`): a Learning outcomes box in Setup → Topics, codes in [ ] on topic lines, and an outcomes-covered count + table by strand on a class's Topics tab. tools/theory-tracker-to-text.py turned the spreadsheet into paste-ready text in reference/topic-lists/ (JC Engineering, JC Coding, LCCS; LC Engineering outcomes only). Tested on a scratch copy: with the spreadsheet's ticks, outcomes covered matched it for every class (2, 17, 16, 4, 39).
**Next:** Deploy, paste the lists into the live app, tick each class's progress. Then a topics overview across classes (the spreadsheet's Dashboard).

## 2026-12-08 (laptop): students set up only on Classes → Edit
**Did:** Jim's decision: students are added only on the class set-up screen. Classes → Edit now shows the class details plus its students (edit names / notes, new row, Add existing, paste / CSV import with preview, remove from class); saving stays on that screen and a new class opens it. The Students tab and All students are read-only lists (clickable name, other classes, general note). Name, archive / restore and delete for good are on the student's page (Details box) as well as names on the set-up screen. Shared helpers moved to app/students.php. "No students yet" hints and Home point to Setup → Classes. Open question 4 (max_input_vars on All students) no longer applies.
**Next:** Try it in real use.

## 2026-12-08 (laptop): student record page (first version)
**Did:** New page `student` (?id=…&from=class): one card per class (clicked class first, then current classes, then classes they've left that still hold marks / CBAs / a note), showing projects and exams (marks per element, total, %, class average, project feedback), CBAs (JC classes) and the class note. General note and class notes are editable here (autosave). Names link to it on the Homework, Projects, Exams, CBAs and Notes grids (`student_link()` in bootstrap.php); Students / All students have a View link. Homework deliberately left out of this first version (Jim's choice). app/assessments.php now stops before its page code when loaded only for its functions. Fixed: autosave's Save buttons never actually hid (`.buttons` display beat `hidden`); added `[hidden] { display: none !important; }`.
**Next:** Try it in real use; maybe add homework (done count, average) to the record, and a print view for parent-teacher meetings.

## 2026-12-02 (laptop): Home homework fixes, summary cards, Topics
**Did:** Home's homework panel: added a Coming up list (not due yet); unchecked homework no longer hidden by blank rows saved with the grid's Save button (only a done tick, mark or feedback tick counts). Classes with no students still skipped (Jim's choice). Projects / Exams / Homework grids: summary cards (Average / Highest / Lowest / Not in; Homework: Done / Not done / Average mark / Feedback), compact rows, % bar, cards update as you type; dropped "/ max" beside each mark box. CBAs keep their counts, no cards. Built Topics (migration 15): Setup → Topics (named lists as indented text, ticks kept by title match, confirm before removing ticked ones) and a class Topics tab (choose list, tick + date, autosave, progress). Backup deferred until the app is in real use. Tested on a scratch copy with fake names.
**Next:** use it for real (a real syllabus in Topics, a real exam); then CSV / Excel export (Christmas reports), a student's record page, Homework overview. Order and reasons in CLAUDE.md §10; summary for Jim's own plan in docs/summary-2026-12-02.md.

## 2026-12-02 (laptop): autosave on the record grids
**Did:** Homework results, project / exam marks, CBAs and Notes now save each student's row as soon as it changes (`www/assets/autosave.js`, `posted_rows()` in bootstrap). Totals refresh from the server after each save. Save buttons kept for no-JS. `.gitattributes` set to `eol=lf` to stop the CRLF warnings.
**Next:** Jim to try autosave in the browser; then Topics.

## 2026-12-02 (laptop): feedback tick on projects
**Did:** Added a Feedback given tick per student to a project's marks grid (tick-all box in the heading, count in the footer and on the projects list). New table `assessment_feedback` (migration 14). Exams don't show it (`'feedback'` flag in `ASSESSMENT_KINDS`).
**Next:** Topics (CLAUDE.md §10).

## 2026-12-02 (laptop): CBAs tab
**Did:** Added the CBAs tab (app/pages/cbas.php, app/views/cbas.php, migration 11 `cba_result`). A drop-down for CBA 1 and CBA 2 per student (four JC descriptors, blank = not recorded), with a count per descriptor at the bottom. The tab only shows for 1st, 2nd and 3rd Year classes (`CBA_YEARS`, `has_cbas()`); the CBAs class picker only lists those classes. Tested on a scratch copy with fake names.
**Then:** Tabs restyled as folder tabs (rounded tops, current one highlighted). Projects / Exams marks grid: each mark box shows "/ max" beside it, and Total always shows "x / max" (out of the parts sat if absent for some).
**Then:** Classes page: drag rows into my own order (migration 12 `class.sort`), used everywhere classes are listed; new classes go last; Back to school order resets it.
**Then:** Home: a Today widget at the top (day, date, time; ticks live in the browser).
**Then:** Notes tab on every class (migration 13 `class_note`): a note per student for that class, with the date it last changed.
**Then:** Home: Homework to check panel. "Not checked" = due today or earlier (set date if no due date) and no result saved for any current student; classes with no students left out.
**Next:** Topics.

## 2026-12-02 (laptop): direction change to a record keeper
**Did:** Jim decided to drop the timetable and planner (paper diary instead) and keep a record keeper: classes, class lists, project results, homework completion, exam results with calculations, CBA results, topic completion. Deleted Periods, Timetable, Today, Week pages, app/schedule.php and their styles/helpers. Home is now "My classes" (cards per class, linking to its students). Classes: removed Usual room and Per week, "Timetable code" now "Class code"; deleting a class clears its old timetable rows. Old tables left in the database. Rewrote CLAUDE.md §1, §3–§5, §9–§10; new decision; open questions replaced. Tested on a scratch copy with fake names.
**Then:** Jim answered projects (mark + total → %), homework (done / not done, optional grade, feedback-given tick) and exams (one or more elements, each with a total; total mark + final %; no JC/LC grades). Projects and exams will share one assessment + elements structure. CLAUDE.md §4, §5, §10 updated.
**Then:** Jim answered the rest: homework mark out of 10; CBAs = CBA 1 + CBA 2 outcome only, no LC coursework; topics = master list per subject (topics + sub-topics) applied to classes; assessments set up with chosen elements and marks; rename to Teacher Records and remove timetable data. Built: migration 8 (drops period, timetable_slot, class.room, class.is_temporary; adds homework + homework_result), APP_NAME "Teacher Records", class tabs partial (Students · Homework), Homework page (list + per-piece grid with done / mark / feedback, column tick-all, edit / delete). Tested on a scratch copy upgraded from v7 with fake names.
**Then:** Jim confirmed both assumptions. Built Projects and Exams: migration 9 (`assessment`, `assessment_element`, `assessment_mark`), shared logic in app/assessments.php, view assessment.php + _assessment_setup.php; tabs Projects · Exams. Moved pick_class(), class_members(), valid_date() into bootstrap (Homework uses them). Tested on a scratch copy (v8 → v9) with fake names: set-up errors, decimals, mark limits, typed marks kept on error, live totals, averages, editing / removing elements, delete.
**Then:** Absent option (type A; per element; left out of the student's total and %; all absent → "Absent"; left out of averages): migration 10 rebuilds `assessment_mark` with `absent`. % confirmed as nearest whole number. Tested v9 → v10 on a scratch copy (marks kept).
**Next:** CBAs, then topics.
**Open questions:** see open-questions.md (projects marking, homework statuses, exam calculations and grade scale, CBAs, topics per class or per student, overall totals, old tables + app name).


## 2026-11-01 (laptop): code review and tidy-up
**Did:** Reviewed all code before the planner/gradebook. Migrations now run with foreign keys off and check them before committing (with them on, rebuilding a table cascade-deleted every row pointing at it), and save a copy of the database to data/backups/ before any schema change. Added periods() helper, moved school_day() into schedule.php, shared _setup.php partial, prepared statement in classes.php, descriptive CSV upload errors (says what went wrong and what to try: Excel workbook, empty, too big, server limits), dark mode via CSS light-dark() (no duplicated tokens). Removed tools/index.html, Python lines in .gitignore; README features updated.
Then: student archiving (migration 7, `student.archived`): All students has filters Current / Not in any class / Archived, with Archive / Restore / Delete ticked; only students in no class can be archived; archived ones are hidden from Add existing and import matching. Fixed render() so a page variable called $view can't replace the template.
Then: menu moved from the top bar to a collapsible left sidebar (☰ in the header; open/closed and folded sections remembered per laptop in localStorage; overlays on narrow windows). Header now holds only the app name, an empty .header-info slot for later, and the user.
**Next:** Answer the open questions, then cover lessons.
**Open questions:** all in open-questions.md (new file).

## 2026-10-31 (second laptop): colours and palettes
**Did:** Enabled pdo_sqlite etc. in this laptop's php.ini (PHP 8.5.12 here). Applied the blue interface palette; added site palettes Blue / Green / Purple / Red (Settings → Appearance, replaces the free accent picker); class colours now come from a fixed bank of 14 pastels, ticked in Settings (migration 6 moves custom colours to Cornflower).
**Next:** More design and layout tweaks if wanted, then cover lessons.


## 2026-10-20 (laptop): rooms per timetable slot + week view
**Did:** Rooms moved to the timetable (migration 5: `timetable_slot.room`, filled from the class's room; class room is now the "usual room" that fills new slots; Room column removed from the Classes list). Built a Week page (real dates, prev / next / this week, doubles joined, breaks, rooms, today highlighted) and made Home a GGC-style Today planner (period list, class colour bar, subject + room, Now marker, prev / next school day). Doubles logic shared in app/schedule.php. Tested on a scratch copy with fake data.
**Next:** Design and layout tweaks, then cover lessons (CLAUDE.md §10).

## 2026-10-20 (laptop): student names scrubbed from GGC export + history
**Did:** Replaced the 38 student names in the GGC export (and 2 mentions in a task) with made-up names; ids and structure unchanged. Rewrote git history so no commit contains the real names, force-pushed to GitHub, purged old objects on this laptop. All commit ids changed.
**Next:** Reset the server clone (SSH: fetch + reset --hard origin/main + gc). Re-clone or reset the other laptop before using it. Optionally ask GitHub Support to purge cached views of the old commits.

## 2026-10-20 (laptop): status + next steps written up
**Did:** All work up to the colour change is pushed to GitHub. Added §9 Current status and §10 Next steps to CLAUDE.md, filled in the remaining TODOs (§6 structure, §7 commands, §8 code style), recorded preferences and the GGC import decision (no import).
**Next:** See CLAUDE.md §10. Start with the week view.

## 2026-10-20 (laptop): database + setup screens
**Did:** Created php.ini locally (pdo_sqlite, sqlite3, mbstring, openssl, curl, zip). Added app/db.php (SQLite, numbered migrations via PRAGMA user_version, bell schedule preloaded) and the Periods, Classes and Timetable pages. Doubles = same class in back-to-back periods (no flag). Removed the "Deployment tested" line.
**Then:** Menu now groups Periods / Classes / Timetable under a **Setup** drop-down. Settings gained Appearance (light / dark / match Windows, accent colour) and an editable Class colours palette (migration 2: `colour` + `setting` tables).
**Then:** Students page (Setup → Students, or the count on Classes): edit in a table, or paste / upload a CSV with a preview step (header detection, Excel tabs, surname-first, old Excel text format kept fadas, duplicates unticked, swap first/last). Migration 3: `student` table. Classes with students can't be deleted. Cache-busting `?v=` on style.css.
**Then:** Switched to a central student list (migration 4: `student` + `class_student`). Students page: Remove = leave this class; All students view (delete for good); Add existing student; import links matching names.
**Then:** Year group is a drop-down (1st–3rd Year, TY, 5th, 6th; classes sort in that order). Colour names hidden: class form shows swatches only; Settings → Class colours is a grid of pickers with Add colour.
**Next:** The week view (doubles joined, cover lessons), then the lesson planner.
**Open questions:** How should "bump" shift later lessons? Should a lesson's homework automatically create a gradebook entry? The other laptop needs php.ini too.

## 2026-10-20 (laptop): server checked, first app pages
**Did:** Ran tools/server-check.php on YunoHost (my_webapp__2): PHP 8.4, SQLite works, exec + git work, SSO passes the username. Chose SQLite. Wrote docs/server-setup.md (clone into repo/, symlink www → repo/www). Built the first skeleton: www/index.php front controller, app/ (bootstrap, deploy, pages, views), Settings page with Check for updates / Update app buttons (git pull --ff-only, same-origin check, opcache reset). Tested locally and against a scratch git repo.
**Deployed:** Ran docs/server-setup.md over SSH (as root): deploy key added on GitHub, repo cloned to /var/www/my_webapp__2/repo, www symlinked to repo/www. Tested from start to finish: push → Settings → Update app works.
**Next:** Remove the "Deployment tested" line from app/views/home.php. Enable pdo_sqlite locally, then start the data model (periods, classes, timetable).
**Open questions:** How should "bump" shift later lessons? Should a lesson's homework automatically create a gradebook entry?

## 2026-10-20 (laptop): CLAUDE.md review, alpha scope settled
**Did:** Reviewed CLAUDE.md. Decided: alpha = setup (periods, classes, students) + weekly timetable with cover lessons + lesson planner + gradebook (separate Homework / Assessment sections, JC descriptors for CBAs). Stack switched from Flask to PHP + SQLite for YunoHost My Webapp. Filled in CLAUDE.md §4–§6 and §8.
**Next:** Enable pdo_sqlite in local php.ini, scaffold www/ + app/, build the setup screens, then the week view.
**Open questions:** Does My Webapp's PHP have pdo_sqlite, and can it read ../app and ../data? How should "bump" shift later lessons?

## 2026-10-16 (home PC): platform decided
**Did:** Chose a Flask + SQLite web app, self-hosted on YunoHost (see decisions.md).
**Next:** GGC elements outline, Additio notes, MVP scope, then work out how to deploy on YunoHost.

## 2026-10-16 (home PC): GGC export analysed
**Did:** Analysed the GGC JSON export and wrote its data structure into features-ggc.md (for reference only, since not everything from GGC is wanted). The data model in CLAUDE.md §5 stays blank until features are chosen.
**Next:** Write the GGC elements outline, fill in the Additio notes, then decide web vs Python (multi-device sync is now a known requirement).

## 2026-10-16 (home PC)
**Did:** Created the CLAUDE.md template and the claude-memory/ folder.
**Next:** Fill in the GGC and Additio feature notes, then decide between web and Python.
**Open questions:** Which platform? What's the MVP?
