# Decisions

Record each decision with the date, what was chosen, and why. Newest at the top.

<!-- Template:
## YYYY-MM-DD: <decision title>
**Decision:**
**Options considered:**
**Why:**
**Revisit if:**
-->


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
