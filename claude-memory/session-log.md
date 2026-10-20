# Session log

Newest at the top. Note the device for each entry so it's clear where work happened.

<!-- Template:
## YYYY-MM-DD (device)
**Did:**
**Next:**
**Open questions:**
-->

## 2026-10-20 (laptop): server checked, first app pages
**Did:** Ran tools/server-check.php on YunoHost (my_webapp__2): PHP 8.4, SQLite works, exec + git work, SSO passes the username. Chose SQLite. Wrote docs/server-setup.md (clone into repo/, symlink www → repo/www). Built the first skeleton: www/index.php front controller, app/ (bootstrap, deploy, pages, views), Settings page with Check for updates / Update app buttons (git pull --ff-only, same-origin check, opcache reset). Tested locally and against a scratch git repo.
**Next:** Push, run the server setup, and test the Update button from start to finish. Then enable pdo_sqlite locally and start on the data model (periods, classes, timetable).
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
