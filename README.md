# Teacher Planner

A personal planner and tracker for an Irish secondary school teacher. It combines the lesson planning I like from **GGC Teacher Planner** with the flexible mark recording of **Additio**, and drops the features of both that I don't use.

It's a small PHP web app, self-hosted on my YunoHost server, so the same data is available on my work and home laptops.

## Features

**Built**
- **Periods:** the bell schedule, including breaks and lunch.
- **Classes:** name, subject, year group (1st Year … TY … 6th Year), room, timetable code and colour.
- **Students:** one central list, with students linked to one or more classes so they carry over from year to year. Paste a list from Excel or import a CSV, with a preview before anything is saved. Names you already have are matched, not duplicated, and Irish names with fadas are handled correctly.
- **Timetable:** a fixed Monday–Friday grid. A double is the same class in back-to-back periods.
- **Today and Week:** the timetable on real dates, with doubles joined, breaks, rooms and the current period marked.
- **Settings:** light, dark or match-Windows mode, a site palette (blue, green, purple or red), which class colours to offer, and an **Update app** button that pulls the latest version from GitHub.

**Planned for the alpha**
- One-off cover lessons for a temporary class.
- A lesson planner: title, objectives, homework and due date, resources and links. Mark lessons as taught, or bump them to the next lesson.
- A gradebook with separate **Homework** (handed in / late / missing) and **Assessment** sections (marks out of N, or JC descriptors for CBAs).

**Later:** schemes of work, a to-do list, term dates and closures, and CSV / print exports.

Up-to-date status and next steps are in [CLAUDE.md §9–§10](CLAUDE.md#9-current-status).

## Tech

- **PHP 8.4** with no framework, and **SQLite** for the database.
- Server-rendered pages with plain HTML forms and one stylesheet. There's no build step and nothing to install from npm or Composer.
- Hosted in YunoHost's **My Webapp**. YunoHost's single sign-on handles login, so the app has none of its own.

## Running it locally (Windows)

1. Install PHP 8.4 (for example `winget install PHP.PHP.8.4`).
2. In PHP's install folder, copy `php.ini-development` to `php.ini`. Then remove the `;` from these lines: `extension_dir = "ext"`, and `extension=` for `pdo_sqlite`, `sqlite3`, `mbstring`, `openssl`, `curl` and `zip`. Check with `php -m`.
3. From the project folder, run:
   ```
   php -S localhost:8000 -t www
   ```
4. Open http://localhost:8000.

The database (`data/planner.sqlite`) is created automatically on first use, with the bell schedule preloaded. Schema changes are applied automatically too, after a copy of the database is saved in `data/backups/`.

## Deploying

The server holds a git clone of this repo. To release a change:

1. Commit and push to `main`.
2. On the live site, open **Settings → App updates** and press **Update app**.

The one-time server setup (deploy key, clone and web root symlink) is in [docs/server-setup.md](docs/server-setup.md).

## Project layout

```
www/            Public web root: index.php (every page goes through it) and assets/style.css
app/            PHP code, not public
  bootstrap.php   Shared helpers and constants
  db.php          Database connection and numbered schema migrations
  pages/          One file per page: handles the form, loads data
  views/          The HTML for each page, plus the shared layout
data/           The SQLite database (git-ignored)
docs/           Server setup notes
tools/          One-off server check script
claude-memory/  Project notes and decisions, shared across devices
CLAUDE.md       Full project brief: scope, data model, conventions, status
```

## Data and privacy

- Student data lives only in the database on my server (`data/`), which is **never committed**. Tests use made-up names.
- `reference/ggc/export/` holds a GGC export kept for reference. Its student names were replaced with made-up ones, and the originals were removed from git history (2026-10-20). Keep the repo private anyway: it describes my school setup.
- No passwords or keys are stored in the repo.
