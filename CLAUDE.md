# CLAUDE.md — Teacher Planner

> Project instructions for Claude Code. Fill in the `TODO` sections as decisions are made.
> Shared memory lives in [claude-memory/](claude-memory/) and is committed to git, so it syncs to every device you clone this repo on.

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

Status: **Decided 2026-10-16: web app, self-hosted on my YunoHost server.** Reasoning in `claude-memory/decisions.md`.

Context: used mainly on two Windows laptops (work by day, personal in the evening), so the same data must be on both. School Wi-Fi is reasonably reliable.

| Requirement | Matters? (Y/N) | Favours |
|---|---|---|
| Use on phone / tablet in class | N | Web |
| Access from several devices (home, school) | Y | Web |
| Works fully offline / no internet in school |Y | Python desktop (or PWA) |
| Student data must stay on my machine (GDPR) | Maybe | Python desktop / local-first |
| No hosting costs or server maintenance |Y | Python desktop or static web + local storage |
| Share with colleagues |N | Web |
| Print / export to PDF, Excel, CSV | Y| Either |

**Candidate stacks**
-Will be vibe coding with Claude so this is at the discretion but preference is the simplest and easiest to maintain or add to later

**Chosen stack:** Python + Flask + SQLite, server-rendered pages (HTMX optional, TBC). Hosted on my home YunoHost server. Developed locally on Windows.

## 3. Feature sources

Full notes: [claude-memory/features-ggc.md](claude-memory/features-ggc.md) and [claude-memory/features-additio.md](claude-memory/features-additio.md)

| Feature | Function summary | Include? | Priority (MVP / Later / No) |
|---|---|---|---|
| Timetable / weekly view | Set the periods and which class is in each slot (doubles included), then show the week as a grid of those lessons | Yes | |
| Lesson planning (per class / per day) | Each timetable slot on a date becomes a lesson with a plan (title, objectives, homework, plus optional starter/main/plenary, resources, links); mark it taught, or bump it to the next lesson | Yes | |
| Schemes of work / unit plans | Group lessons into units for each class so I can see what's covered and what's next | Maybe | |
| Class lists & student profiles | Classes (name, subject, year, room, timetable code, colour), each with a student list (first name + initial) and a short note per student | Yes | |
| Attendance | Not needed | No | |
| Gradebook / assessment tracking | Additio-style flexible grid: add any column (test, homework, project) per class, record marks or ticks per student, with optional weighting and totals | Yes | |
| Rubrics | Not needed | No | |
| Student notes / behaviour log | Dated notes on a student (behaviour, effort, follow-up), viewable on their profile | Yes | |
| To-do list / reminders | Tasks with a category and due date; setting homework or an assessment also creates the matching marking task | Yes | |
| Calendar / school year & term dates | Term dates, holidays and closures (the timetable pauses on them), plus one-off or weekly events like duties and cover | Yes | |
| Reports / export | Export class lists and gradebook marks to CSV/Excel, and print a week's plan | Maybe | |
| TODO: add your own | | | |

## 4. MVP scope

The smallest version I would actually use:
1. TODO
2. TODO
3. TODO

**Out of scope for v1:** TODO

## 5. Data model (draft)

Infer it from the GGC JSON export in `reference/ggc/export/` (structure notes in `claude-memory/features-ggc.md`). The export holds only student first names and planning data, and the repo is private. If the repo ever goes public, remove the export first.

TODO: core entities and how they relate. Only include what's chosen in §3 Feature sources.

## 6. Project structure

TODO: fill in once the stack is chosen. Example for a Python web app:

```
Teacher-Planner/
├── CLAUDE.md
├── claude-memory/        # shared Claude memory (committed)
├── app/                  # application code
├── tests/
├── data/                 # local database (git-ignored)
└── docs/
```

## 7. Commands

| Task | Command |
|---|---|
| Install | TODO |
| Run | TODO |
| Test | TODO |
| Lint / format | TODO |

## 8. Conventions & rules for Claude

- Real student data must never be committed. Keep databases and exports in a git-ignored `data/` folder and use fake sample data for tests.
- Spelling: TODO (e.g. Irish/UK English: "colour", "organise")
- School context: TODO (e.g. Irish secondary school, JC / LC, 40-min periods, 6-day timetable?)
- Code style: TODO
- Keep it simple: prefer fewer dependencies and avoid frameworks I'd have to learn unless they clearly pay off.
- At the end of a work session, append a short entry to `claude-memory/session-log.md`.
