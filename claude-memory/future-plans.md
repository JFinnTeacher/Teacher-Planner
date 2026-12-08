# Future plans: releasing Teacher Records to other teachers

_Discussed 2026-12-04. Not started. Come back to this when I'm happy with the app and ready for a beta or release candidate._

## Goal

Let other teachers use the app themselves, through GitHub. **No hosting by me:** I don't want to hold other schools' student data or support their copies. Two ways to get it:

1. **Standalone download (main route):** a zip on GitHub Releases for Windows. Unzip, double-click `start.bat`, and the browser opens.
2. **Own server:** install on their own web server (YunoHost or any PHP host), as I did (`docs/server-setup.md`).

## Packaging

- **Zip with PHP bundled.** PHP for Windows is a plain folder (~30 MB), with no installer. The release holds `php/`, `app/`, `www/`, `start.bat` and a ready-made `php.ini` (pdo_sqlite, sqlite3, mbstring, openssl, curl and zip switched on), so teachers edit nothing.
- **A GitHub Action** builds the zip and its SHA-256 checksum each time I tag a version (e.g. `v0.9.0-beta`).
- **Windows-only** for the double-click version. Mac users install PHP with Homebrew and run `php -S`.
- **PHP Desktop** (a single `.exe` with its own window) is an option later, if the zip feels too rough. More to maintain.

## The database (SQLite)

- SQLite is built into PHP: no database server to install. The data is one file.
- Own-server installs need PHP 8.4 with `pdo_sqlite` only. No MySQL.

## Safe updates

Already in place: numbered migrations (`PRAGMA user_version`), so skipping releases still upgrades in order; a backup in `data/backups/` before every schema change; each migration runs in a transaction and rolls back on failure.

To add before a release:

1. **Data outside the app folder** (most important). E.g. `Documents\Teacher Records\` by default, set in a small config file instead of the fixed `DB_FILE`. Updating then means replacing the whole app folder, with nothing to copy across.
2. **Refuse a database from a newer version.** If `user_version` is higher than the newest migration the code knows, stop with a clear message ("this data was saved by a newer version; update the app"). Today `migrate()` would carry on with the wrong schema. Also worth doing for my own copy.
3. **An update step in `start.bat`.** Check GitHub Releases for a newer version and ask first. Download it, check the SHA-256, and swap the app files **before** PHP starts (Windows can't replace files that are in use). Never touch the data. Migrations run on the first page load. The **Update app** button (git pull) is hidden in the zip version or becomes "check for a new release".
4. **Remove old backups automatically,** e.g. keep the last 10.
5. **Stop two requests from migrating at once** (servers): `BEGIN IMMEDIATE`, then re-read `user_version` inside the transaction.
6. **A minimum SQLite version check** at start-up (my server has 3.40; don't use SQL features newer than the minimum).

## Security

- **The app has no login of its own.** On my server, YunoHost SSO protects it. The local zip only listens on `localhost`, so that's fine.
- **Own-server installs need protection:** either a simple built-in login (password set on first run) or a hard requirement, in the install guide, to sit behind the host's own sign-in (SSO, basic auth). Student data must never be open to anyone with the link.

## Also needed

- **Backup / restore in Settings** (download the SQLite file, restore one). Essential when the data lives on one laptop, and the only way to move data between two laptops without a server.
- **README** (what it is, screenshots with fake data, install for both routes, how updates work) and a **licence** (e.g. MIT). When chosen, set `APP_LICENCE` in app/bootstrap.php (the About page then shows it) and add the LICENSE file. Also set `APP_SOURCE_URL` to the new public repo.
- **Irish specifics:** CBAs, JC descriptors and year groups are built in, which suits Irish teachers. Make them settings if it's ever shared beyond Ireland.
- ~~**Version number** shown in Settings and in release names, and a short changelog.~~ Done 2026-12-08: `APP_VERSION` (started 0.8.0), the About page, CHANGELOG.md. Release tags `vX.Y.Z`; first beta `v0.9.0-beta`.
- **Check the repo is clean:** no real student data in the history (`reference/ggc/export/` was scrubbed 2026-10-20; check again), no server secrets.

## Going public: a new repo, not this one

_Decided 2026-12-04: keep this repo private for now._ Going public gains nothing until there's a beta (Actions minutes, Releases and the deploy key all work on a private repo).

When ready, **don't make this repo public.** Make a **new public repo** (e.g. `teacher-records`) from one clean commit of the current code, leaving out:
- `reference/ggc/` (the GGC export).
- Server details in CLAUDE.md (domain, install paths, SFTP user, the note that the app relies on YunoHost SSO).
- Personal notes I'd rather keep private (session log, preferences).

Why: the real student names were removed and history rewritten on 2026-10-20, but GitHub can keep old commits reachable by direct link until GitHub Support purges them (the purge was optional and may not have been done). If this repo went public, those commits could become public. A fresh repo rules that out.

This repo stays private as my working copy and keeps deploying to my server; releases are pushed to the public one.

## Order when I pick this up

Backup / restore, then data outside the app folder and the newer-version guard, then the login question, then the zip build and the update step, then the README and licence, then the new public repo and a beta tag.
