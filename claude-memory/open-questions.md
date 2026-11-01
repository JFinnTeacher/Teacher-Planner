# Open questions

Decisions needed before (or during) the next steps in CLAUDE.md §10. When one is answered, move the answer
to [decisions.md](decisions.md) with the date and delete it here.

## Before the lesson planner (§10 step 3)

1. **Bump.** When a lesson is bumped, should all later plans for that class shift along by one (like GGC),
   or only that one plan move? *(Asked 2026-10-20, still open.)*
2. **Homework → gradebook.** Should filling in homework on a lesson plan automatically create the matching
   Homework entry in the gradebook? *(Asked 2026-10-20, still open.)*
3. **Timetable changes mid-year.** If a class moves to a different slot, or a period is removed, what happens to
   lessons already planned in the old slot? Claude's recommendation: keep them and list them as "needs a new
   slot", never delete. *(Asked 2026-11-01.)* Today, removing a period also removes its timetable slots, and
   saving the timetable rewrites all slots, so the lesson table must not depend on slot rows existing.
4. **Time format.** Today shows "8:35 am"; Week and Timetable show "08:35". Use one style everywhere? Which?
   *(Asked 2026-11-01.)*

## Before the gradebook / archiving (§10 steps 4–7)

5. **Archived classes.** Timetable hides archived classes but Classes doesn't, and saving the timetable drops
   an archived class's slots. Decide where archived classes appear when archiving is built. *(Noted 2026-11-01.)*
6. **Big forms (All students).** PHP accepts at most 1,000 form fields per save (`max_input_vars`). The All
   students page sends ~3 per student, so past ~300 students, edits are silently ignored. Class groups run
   for up to 3 years and archiving is coming, so the central list will keep growing.
   **Partly done 2026-11-01:** All students now has filters (Current / Not in any class / Archived), so the
   default view shrinks as leavers are archived. Still open: per-row saving and search.
   Claude's suggestion (2026-11-01), waiting for Jim's OK:
   - **Class pages stay as they are:** one class is ~30 students (~90 fields), well under the limit.
   - **All students becomes a list to find people, not a big form:** the filters (built) plus a search box.
     Each row saves on its own (small per-row form, or HTMX later), so there's no limit however big the list gets.
   - **Students in several classes** (e.g. Engineering, Applied Tech and Coding; already supported by
     `class_student`, confirmed as a requirement 2026-11-01). Archiving is per student and explicit
     (decided 2026-11-01): only a student in no class can be archived. Archiving a class (later) never
     archives its students; it could offer "also archive students left in no class" as a shortcut.
   - **Deleting for good** moves to the student's row (with a confirm), not a tick-box column.
   - The same idea applies to the gradebook: save each cell on its own (HTMX), never the whole grid at once.
