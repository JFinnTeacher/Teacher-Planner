# Changelog

What changed in each version of Teacher Records, newest first.

Version numbers are `MAJOR.MINOR.PATCH`: a new feature adds 1 to the middle number, a fix-only release
adds 1 to the last. Versions before 1.0.0 are not yet released to other teachers.
The About page shows the top section of this file as "What's new", so keep each entry short and plain.

## 0.8.4 (2026-12-08)

- Fixed: a topic list with outcome codes like [1.2, 1.7] couldn't be saved until its learning outcomes were added, even though the outcomes box is optional. Codes are now kept on the topics either way and link up once the outcomes are pasted in.
- Codes that don't match an outcome in the list are listed under the boxes after saving, so typos are easy to spot.
- The menu stands out more: each item is a tinted band, darker when you point at it, and the page you're on is a solid band. Setup and About start folded up, and open by themselves when you're on one of their pages.

## 0.8.3 (2026-12-08)

- Released under the MIT licence (the LICENSE file). The About page shows it, in plain English.

## 0.8.2 (2026-12-08)

- A new About section in the menu, with two pages: About (version, what's new, what the app is built with, source code link and copyright) and App updates (moved from Settings).
- Settings now holds just Appearance and Class colours.

## 0.8.1 (2026-12-08)

- Setup → Topics: a "How to add learning outcomes" guide above the boxes, with examples. It opens by itself until a list has outcomes.
- A class's Topics tab points to the guide when its list has no learning outcomes yet.

## 0.8.0 (2026-12-08)

The first numbered version. Everything built so far:

- Classes and students: a central student list; students added on each class's set-up screen (type, pick, or paste / import a CSV).
- A page per student: project and exam results, CBAs and notes across all their classes.
- Homework: done, mark out of 10 and feedback given, per piece set.
- Projects and exams: marks per element, totals and percentages worked out, A for absent, class averages.
- CBAs: CBA 1 and CBA 2 descriptors for 1st to 3rd Year, including Not Reported.
- Topics: master lists with sub-topics, ticked off per class with the date.
- Learning outcomes: linked to topics, with outcomes covered worked out for each class.
- Notes per student per class, saved as you type.
- Settings: light / dark, colour palettes, class colours, and this About section.

## Before 0.8.0

Built from October to December 2026 without version numbers (see the git history). The timetable, lesson planner
and calendar were removed on 2026-12-02 when the app became a record keeper.
