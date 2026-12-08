# Decisions

Record each decision with the date, what was chosen, and why. Newest at the top.

<!-- Template:
## YYYY-MM-DD: <decision title>
**Decision:**
**Options considered:**
**Why:**
**Revisit if:**
-->


## 2026-12-02: Projects and exams built; topic and totals assumptions confirmed
**Confirmed:** topic progress is recorded per class (ticked with the date covered; a topic is done when all its sub-topics are), and there is no combined or weighted total across sections.
**How projects and exams work (Claude's defaults, Jim to correct as it's used):**
- One shared structure (`assessment` + `assessment_element` + `assessment_mark`, migration 9); Projects and Exams are separate tabs.
- Set-up: title, optional date, and one or more elements each with "marked out of". A single element with no name is called "Mark". Elements can be added, renamed or removed later (removing deletes that element's marks). A total can't be lowered below a mark already given.
- Marks can have decimals (12.5, or 12,5). Blank = not entered (not 0). A student's total and % appear only once every element has a mark or is absent.
- **Absent (Jim, 2026-12-02):** type A (or abs / absent) in a mark box. Absent is per element; absent elements are left out of that student's total and % (e.g. absent for Practical, 50/60 Written → "50 / 60", 83%). Absent for everything → "Absent", no %. Absences are left out of class averages. Stored as `assessment_mark.absent = 1` with `mark` NULL (migration 10).
- **% (Jim, 2026-12-02):** a whole number, rounded to the nearest (72.5 → 73, 72.4 → 72). Class average = average of students' %; per-element averages of entered marks.
- The marks grid works out totals and % as you type; the server works them out again when the page loads.
**Revisit if:** absent should count as 0 for some assessments.


## 2026-12-02: Homework marks, CBAs, topics, assessment setup; renamed Teacher Records
**Decision:**
- **Homework mark:** a whole number out of 10 (optional). A mark counts as done.
- **CBAs:** record only the outcome of CBA 1 and CBA 2 per student (the four JC descriptors). **LC coursework is not recorded** (I don't correct it).
- **Topics:** a **master list per subject**, with topics and sub-topics. A master list is applied to a class, and progress is recorded for that class.
- **Assessments (projects, exams):** when setting one up I choose how many elements and the marks (total) for each; marks are then entered per student per element.
- **Name:** the app is now **Teacher Records** (APP_NAME). The repo, folder and database file (`planner.sqlite`) keep their names so the server setup doesn't change.
- **Old data:** migration 8 dropped `period`, `timetable_slot`, `class.room` and `class.is_temporary` (the automatic backup before it keeps a copy).
**Not answered, assumed:** no combined or weighted total across sections; each section stands alone. Topic progress is per class (not per student). Confirm when building topics.


## 2026-12-02: How projects, homework and exams are recorded
**Decision:**
- **Projects:** each project has a total (out of N); each student gets a mark; the app works out the percentage.
- **Homework:** each piece is marked done / not done per student, with an optional grade and a "feedback given" tick box.
- **Exams:** one or more elements (e.g. Practical and Written), each with its own total. A mark per student per element; the app adds up the total mark for the exam and works out the final percentage. **No JC or LC grade bands**: the percentage is the result.
**How to apply:** Projects and exams share one structure: an assessment with one or more elements (a project is simply one element). Percent = sum of marks / sum of element totals; it's worked out when shown, never stored. A blank mark is "not entered", not zero.


## 2026-12-02: Record keeper only; timetable and planner dropped
**Decision:** The app becomes a record keeper for my classes. It keeps classes and class lists, and adds five kinds of record: classroom project results, homework completion, exam results (with calculations), CBA results and topic completion. The timetable, periods, Today / Week views, cover lessons and the lesson planner are dropped. Daily planning moves to a paper diary.
**Why:** Based on how I actually use my tools, the record keeping (the Additio side) is what I need on both laptops; planning works better on paper.
**Done the same day:** Periods, Timetable, Today and Week pages and `app/schedule.php` deleted. Home is now "My classes" (a card per class). "Usual room" removed from Classes; "Timetable code" renamed "Class code". The `period` and `timetable_slot` tables were left in the database, unused, until I confirm they can be dropped. Deleting a class clears its old timetable rows.
**No longer applies:** the open questions on bump, lesson homework → gradebook, mid-year timetable changes and time format; the Today dashboard plan (docs/dashboard-planning.md). Offline viewing (2026-11-20) was mainly for Today / Week, so it's now a "maybe".
**Revisit if:** the paper diary stops working for me. The removed code is in git history (last commit with it: d9db26a).


## 2026-11-20: Stay on the YunoHost server; OneDrive for backups only
**Decision:** Keep the current setup (PHP + SQLite on the YunoHost server) as the one place the data lives. No rewrite as a desktop app. Later: add offline *viewing* (a service worker that shows the last-seen pages when the server can't be reached). OneDrive gets a one-way daily copy of the database as a backup, never a live copy.
**Options considered:**
- Run the app only on the work laptop (`start.bat`), where I use it most. Simpler and works offline, but I'd lose the occasional evening use at home.
- Offline editing with sync later (like GGC): queued edits are fiddly here because the server builds every page; full offline means rewriting the app in JavaScript.
- Database in OneDrive / Google Drive, run locally on each laptop: file sync can create conflicting copies or a damaged SQLite file, and the work laptop's school OneDrive is a different account from my personal one.
**Why:** I mostly use the work laptop but still sometimes plan at home. The server already gives one copy of the data that every device can reach, with no conflicts. Student names only, so GDPR isn't a strong reason to move the data.
**Revisit if:** the server is often unreachable at school (then consider queued edits for quick actions like homework ticks), or I stop using it at home (then running it on the work laptop only is simpler).

## 2026-10-20: No real student names in the repo, including history
**Decision:** The GGC export's student names were replaced with made-up ones, and git history was rewritten (filter-branch + force-push) so no commit contains them.
**Why:** Security: the repo syncs to GitHub, the server and other laptops. Real student data belongs only in the server database (`data/`, git-ignored).
**How to apply:** Never commit real student names, including in reference files, test data or screenshots. Scrub any new export before committing it.

## 2026-10-20: Central student list, classes as memberships
**Decision:** Students are stored once (`student`) and linked to classes (`class_student`), not copied into each class. One note per student.
**Why:** The same student can be in more than one of my classes, and courses run for up to 3 years, so classes and their students carry over as year groups move up. Changed before the gradebook exists, so no marks had to move.
**How to apply:** Marks and homework results will reference `student_id` (plus the class/assessment), never a per-class copy. Importing matches existing names and lets me choose "new student, same name".

## 2026-10-20: SQLite confirmed; server layout = git clone in repo/ with www symlinked
**Decision:** Store data in SQLite (not JSON). On the server the repo is cloned to `/var/www/my_webapp__2/repo/`, `www` is a symlink to `repo/www`, and the database is `repo/data/` (git-ignored). Steps are in docs/server-setup.md.
**Why:** The server check showed pdo_sqlite works (SQLite 3.40.1), so JSON's main advantage was gone. Offline isn't needed. PHP can't write in `/var/www/my_webapp__2/` itself (it's root-owned because of the SFTP lock-in), so a one-time admin setup creates `repo/`. Paths are then the same locally and on the server.
**Revisit if:** a My Webapp upgrade keeps replacing the `www` symlink.

## 2026-10-20: Deploy updates with an "Update app" button
**Decision:** The server holds a git clone of this repo at `/var/www/my_webapp__2/repo/` (`www` is symlinked to `repo/www`). A button on the app's Settings page runs `git pull --ff-only` on the server. Workflow: change locally → commit + push → press the button.
**Why:** Manual and visible: I can see which version is live and when it changed. No GitHub secrets, and GitHub doesn't need to reach my server.
**Needs:** PHP allowed to run `exec`, git on the server, a read-only deploy key, and the files owned by the `my_webapp__2` user (checked by tools/server-check.php). Fallback if exec is blocked: download the repo zip from GitHub with a read-only token and copy only `www/` and `app/`.
**Rules:** never touch `data/`; only the fixed pull command runs (no input from the page); POST + CSRF token; show the output and the current commit; run any database migrations after a pull. One-time setup (clone + deploy key) needs admin SSH.

## 2026-10-20: Switch stack to PHP + SQLite in YunoHost's My Webapp
**Decision:** Plain PHP 8 (no framework) + SQLite (PDO) + HTMX, deployed by SFTP into the My Webapp app on YunoHost. My Webapp is set to private so YunoHost SSO handles login. Online-only.
**Options considered:** Flask as a systemd service behind the Redirect app; a custom YunoHost package; PHP in My Webapp.
**Why:** I want to host it in My Webapp, which serves static files and PHP but can't run Python. PHP needs no server-side setup beyond uploading files.
**Also decided:** SQLite tables rather than one JSON document (see CLAUDE.md §5). Gradebook keeps Homework and Assessment as separate sections. Fixed Mon–Fri weekly timetable. "Temporary classes" = one-off cover lessons. No GGC import: start fresh.
**Revisit if:** My Webapp's PHP lacks pdo_sqlite or blocks reading outside www/ (then use My Webapp's MySQL option or keep everything inside www/ with deny rules).

## 2026-10-16: Web app, self-hosted on my YunoHost server
**Decision:** Python web app (Flask + SQLite), self-hosted on my home YunoHost server, used in the browser on both Windows laptops (work and personal).
**Options considered:** Python desktop app (PySide6/Tkinter + SQLite, DB synced via OneDrive); local-first browser app with sync (like GGC); hosted web app.
**Why:**
- The main need is the same data on two laptops (school by day, home in the evening). A single server makes sync free, with no conflict or merge logic.
- A desktop app could be installed (I can install software on the work laptop), but it would need its own sync. A SQLite file in OneDrive risks conflicting copies or corruption.
- School Wi-Fi is reasonably reliable, so online-only is acceptable.
- I already run YunoHost at home, so there's no hosting cost and I control the data.
- Data is low sensitivity (student first names + planning), so self-hosting is fine.
**Open points:**
- How to deploy on YunoHost: a custom app package, or run the app as a service behind YunoHost's nginx (e.g. via the Redirect app as a reverse proxy).
- Login: use YunoHost's single sign-on, or the app's own login.
- Backups: include the SQLite DB in YunoHost backups and/or an export button.
**Revisit if:** the home server is often unreachable from school, or school Wi-Fi turns out to be unreliable. In that case, consider adding offline support (PWA cache + sync).

## Interface colours (2026-10-31)
Palette chosen by me: Imperial Blue #03256C (top bar), Egyptian Blue #14338F, Persian Blue #2541B2 (default accent), Ocean Deep #1768AC, Sky Surge #06BEE1 (highlight: current-page underline, top-bar edge), White. Light mode uses blue-tinted neutrals; dark mode is navy-based. Tokens live at the top of `www/assets/style.css`; the palette colours are the accent presets in Settings. Class colours come from a fixed bank of 14 pastels tuned to the blue scheme (`CLASS_COLOURS`, migration 6); no free colour picker for classes, so everything stays on-scheme. Settings only ticks which bank colours are offered.

## Site palettes (2026-10-31)
The free accent picker was replaced by four whole-site palettes: Blue (my original), Green, Purple, Red. Each has the same six roles as the blue one (bar, deep, accent, second, highlight, white) plus tinted light/dark neutrals. All colour values live in `www/assets/style.css` as `--p-*` variables under `[data-palette="…"]`; PHP only stores the palette name (`setting.palette`, list in `PALETTES`). To add a palette: one CSS block + one entry in `PALETTES`.

## Summary cards on the marks grids (2026-12-02)
Projects, Exams and Homework have summary cards above the grid (Average / Highest / Lowest / Not in; Homework: Done / Not done / Average mark / Feedback given), in a compact layout I chose from a screenshot. **CBAs get no summary cards**: the per-descriptor counts under the table are enough, so keep those and don't add cards there.

## Topics design details (2026-12-02)
- **Master lists are named, and chosen per class** (not matched by subject): e.g. "JC Engineering" and "LC Engineering" can both exist, and each class's Topics tab picks which list it follows.
- **Entering a list:** paste or type it in one box, a line per topic with its sub-topics indented (or starting with "-") underneath; edit, reorder or delete afterwards.
- **Recording:** tick a sub-topic (or a topic with no sub-topics) when covered, with the date filled in as today and changeable. A topic is done when all its sub-topics are, shown as a count (e.g. 3 / 5). Progress is per class.
- **Backup button deferred** until the app is in real use (not in production yet).

## 2026-12-08: students are set up only on the class set-up screen
Students are added to and removed from a class only on Classes → Edit (with the class details). The Students
tab and All students are read-only lists whose names open the student's page. A name can be fixed on the
set-up screen or the student's page; archive / restore / delete are on the student's page. This also ended
the All students `max_input_vars` problem (open question 4), since that list no longer posts a form.

## 2026-12-08: learning outcomes in Topics (from the Theory Tracker spreadsheet)
Each topic list can have learning outcomes; a topic or sub-topic lists the outcomes it covers as `[1.1, 3.2]`
at the end of its line, so the whole list stays one pasteable text box. Coverage is worked out from the class's
ticks, never stored (as in the spreadsheet): an outcome is covered once any linked topic is done, and a topic
with sub-topics is done when all of them are. Strands come from the code (1.x = Strand 1), so they aren't stored.
The spreadsheet's lists were turned into paste-ready text rather than imported straight into the database, since
the live data is on the server and the spreadsheet's classes don't map one-to-one onto the app's.

## 2026-12-08: version numbers
`MAJOR.MINOR.PATCH`, starting at **0.8.0**: the MVP is complete but the release-prep steps in future-plans.md
(backup / restore, data outside the app folder, login) aren't done, so it's not 0.9 / 1.0 yet. A new feature adds 1 to
MINOR, a fix-only release adds 1 to PATCH. The first test release to other teachers is `0.9.0-beta`; `1.0.0` is the
first public release. The database keeps its own number (migrations), since several app versions can share one schema.

## 2026-12-08: MIT licence
The app is released under the MIT licence (LICENSE, © 2026 Jim Finn), as planned in future-plans.md: other teachers
may use, change and share it freely, keeping the notice; no warranty. It covers the code only; student data stays in
the git-ignored data/ folder. Shown on the About page (`APP_LICENCE` in app/bootstrap.php).

## 2026-12-08: outcome codes kept on topics as typed
Codes in `[ ]` are stored on the topic (`topic.outcome_codes`, migration 18) rather than as links to outcomes, so a list
can be saved before its outcomes are pasted in (the Learning outcomes box is optional) and codes link up later.
Codes with no matching outcome are shown as a notice, not an error, so typos are still visible.
