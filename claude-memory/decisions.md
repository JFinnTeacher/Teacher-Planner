# Decisions

Record each decision with the date, what was chosen, and why. Newest at the top.

<!-- Template:
## YYYY-MM-DD: <decision title>
**Decision:**
**Options considered:**
**Why:**
**Revisit if:**
-->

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
