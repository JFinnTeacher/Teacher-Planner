# Teacher Records

A personal record keeper for an Irish secondary school teacher: class lists, plus the results of homework, classroom projects, exams and CBAs, and which topics each class has covered. Flexible recording in the style of **Additio**, without the parts I don't use. (Daily planning is done on paper; the timetable and lesson planner were dropped in December 2026.)

It's a small PHP web app, self-hosted on my YunoHost server, so the same data is available on my work and home laptops.

## Features

**Built**
- **My classes (Home):** a card for each class, opening its records in tabs.
- **Classes:** name, subject, year group (1st Year … TY … 6th Year), class code and colour.
- **Students:** one central list, with students linked to one or more classes so they carry over from year to year. Paste a list from Excel or import a CSV, with a preview before anything is saved. Names you already have are matched, not duplicated, and Irish names with fadas are handled correctly.
- **Settings:** light, dark or match-Windows mode, a site palette (blue, green, purple or red) and which class colours to offer.
- **About:** the version, what's new, what the app is built with, and copyright; **App updates** has the **Update app** button that pulls the latest version from GitHub.

- **Homework:** each piece set for a class, and per student: done or not, a mark out of 10 and whether feedback was given.
- **Projects** and **Exams:** set up with one or more elements (e.g. Practical and Written) and their marks; enter marks per student; the total and percentage are worked out, with class averages.

**Planned**
- **CBAs:** the outcome of CBA 1 and CBA 2 for each student (JC descriptors).
- **Topics:** a master list per subject, with topics and sub-topics, applied to classes to record progress.

**Later:** CSV / Excel exports, a backup button, year-end archiving.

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

The database (`data/planner.sqlite`) is created automatically on first use. Schema changes are applied automatically too, after a copy of the database is saved in `data/backups/`.

## Deploying

The server holds a git clone of this repo. To release a change:

1. Commit and push to `main`.
2. On the live site, open **About → App updates** and press **Update app**.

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

## Licence

[MIT](LICENSE) © 2026 Jim Finn. Anyone may use, copy, change and share the app, as long as the copyright notice and licence go with it. It comes with no warranty.

The licence covers the app's code. It doesn't make any student data public: that lives only in the git-ignored `data/` folder.
