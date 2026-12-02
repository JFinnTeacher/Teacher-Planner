# Open questions

Decisions needed before (or during) the next steps in CLAUDE.md §10. When one is answered, move the answer
to [decisions.md](decisions.md) with the date and delete it here.

The planner questions (bump, lesson homework → gradebook, timetable changes, time format) were dropped with
the planner on 2026-12-02.

## Projects and exams

Absent and rounding answered 2026-12-02 (see decisions.md). Nothing open.

## Still open from before

3. **Archived classes.** `class.archived` exists but isn't used. Decide where archived classes appear when
   archiving is built (year end). *(Noted 2026-11-01.)*
4. **Big forms (All students).** PHP accepts at most 1,000 form fields per save (`max_input_vars`). The All
   students page sends ~3 per student, so past ~300 students, edits are silently ignored. Filters (Current /
   Not in any class / Archived) were added 2026-11-01. Claude's suggestion, waiting for Jim's OK: All
   students becomes a searchable list where each row saves on its own; class pages stay as they are (~30
   students). **The same applies to results grids:** save each cell (or each student's row) on its own, never
   the whole grid at once.
