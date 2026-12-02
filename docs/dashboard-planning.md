# Teacher Planner: dashboard planning

> **Out of date (2026-12-02):** the timetable, Today view and lesson planner were dropped; the app is now a record keeper. Kept for history only. See CLAUDE.md §1 and §10.

_Summary from 20 November 2026. Review it, tick boxes and fill in the blanks, then draw the wireframe with Excalidraw in Section 4._

---

## 1. Decisions made today

| Question | Decision | Why |
|---|---|---|
| Web app or desktop app? | **Keep the web app on the YunoHost server.** No rewrite. | I mostly use the work laptop but still plan at home sometimes. The server keeps one copy of the data that both laptops can reach, with no sync conflicts. |
| Offline use? | **Later: offline viewing only.** Today, Week and recently opened pages still show (read-only) if the server can't be reached. | Offline *editing* means rewriting most of the app. Viewing covers the realistic case: a Wi-Fi blip in class. |
| OneDrive / Google Drive? | **Backups only.** Daily one-way copy of the database to OneDrive. | Drive can't run the app. A shared database file in OneDrive can end up as conflicting copies or a damaged file. |
| GDPR | Not a deciding factor. | Only student names are stored. |

**Revisit if:** the server is often unreachable at school, or I stop using it at home. (In that case, run it on the work laptop only.)

### Build order (CLAUDE.md §10)

1. Design and layout tweaks *(in progress, and where this wireframe fits)*
2. Cover lessons
3. Lesson planner
4. Gradebook: Homework
5. Gradebook: Assessment
6. Backup (download button + daily OneDrive copy)
7. Offline viewing
8. Later: units, to-do list, calendar, exports, year-end archiving

---

## 2. What the dashboard (Today) does now

```
┌────────────────────────────────────────────────────────────┐
│ ☰  Teacher Planner                                         │
├──────────┬─────────────────────────────────────────────────┤
│ Menu     │  Friday 20 November   Today     [‹] [›] [Week]  │
│ (folds   │ ┌─────────────────────────────────────────────┐ │
│  away)   │ │ 8:20  │ S&S / Tutor                         │ │
│          │ │ 8:35  ▌ 2nd Yr Engineering · Rm 12   Double │ │
│          │ │ 10:31 │ Break                               │ │
│          │ │ 10:46 ▌ 5th Yr Coding · Rm 4         [Now]  │ │
│          │ │ 11:44 │ Free                                │ │
│          │ │  ...                                        │ │
│          │ └─────────────────────────────────────────────┘ │
└──────────┴─────────────────────────────────────────────────┘
```

- Each period: time, class (colour bar, subject, room), doubles joined, breaks, free periods
- The current period is marked **Now**
- Previous / next school day; button to the Week view
- **Not there yet:** lesson titles or plans, homework, marking, to-dos

---

## 3. Wireframe checklist

### 3a. My day: what do I do, and when?

Write the real moments. Each one tells us what the screen must show and what I must be able to click.

| Moment | What I need to see | What I need to click / do |
|---|---|---|
| Arriving in the morning | | |
| Walking into a class | | |
| During the lesson | | |
| End of the lesson | | |
| Free period | | |
| Evening planning (home) | | |
| _(add more)_ | | |

### 3b. Elements on the dashboard

Mark each one **A** = must have for the alpha, **L** = later, **N** = nice idea / maybe.

| Element | A / L / N | Notes (where it goes, what a click does) |
|---|---|---|
| Day timeline (as now) | A | |
| Lesson title on each period (like GGC) | | |
| Open a lesson's plan from its period | | |
| Mark lesson taught / bump it | | |
| Homework due today (per class) | | |
| Homework handed in: quick ticks | | |
| Marking still to do | | |
| Upcoming assessments / CBAs | | |
| To-do list | | |
| Next free period / time left in period | | |
| Week at a glance (mini) | | |
| Add cover lesson | | |
| Header info (e.g. date, term week) | | |
| _(add more)_ | | |

### 3c. Click behaviour

What happens when I click:

- A lesson on Today → _______________________
- An empty (unplanned) lesson → _______________________
- A homework item → _______________________
- A free period → _______________________
- The class name → _______________________

### 3d. Awkward cases to show in the drawing

- [ ] Double period
- [ ] Free period
- [ ] Cover lesson (temporary class)
- [ ] Lesson with no plan yet
- [ ] Bumped lesson
- [ ] Day with no classes (weekend, holiday)
- [ ] Phone-width screen: matters / doesn't matter (circle one)

---

## 4. Wireframe

_Draw the dashboard here with Excalidraw. Keep it rough: boxes and labels, no colours or fonts. Arrows or notes for what a click does._

> (Excalidraw drawing)

---

## 5. Open questions the wireframe may answer

These block the lesson planner. Jot an answer if the drawing makes it obvious.

1. **Bump:** when a lesson is bumped, do all later plans for that class shift along by one (like GGC), or does only that plan move?
   Answer: _______________________
2. **Homework → gradebook:** when I fill in homework on a lesson plan, should it automatically create the homework entry in the gradebook?
   Answer: _______________________
3. **Timetable changes mid-year:** lessons planned in a slot that no longer exists. Claude suggests: keep them and list them as "needs a new slot", never delete.
   Answer: _______________________
4. **Time format:** "8:35 am" (Today) or "08:35" (Week, Timetable), the same everywhere?
   Answer: _______________________

---

## 6. When it's done

Share the drawing (export it as a PNG, or a photo) plus this note with Claude. Claude will:

- check it against the open questions and the data model, and flag anything that needs a new table or a decision
- turn it into a clickable mock-up to try before building
- split it into build steps and add them to CLAUDE.md §10
