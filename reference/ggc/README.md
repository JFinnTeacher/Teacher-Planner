# GGC reference material

- `export/`: put the GGC JSON export here. It's committed, so it syncs to every device. It holds planning data only: student names were replaced with made-up ones on 2026-10-20 and the originals removed from git history. **Scrub any new export before committing it** (replace student names; see claude-memory/decisions.md).
- If the repo is ever made public, move the export out first (or add `reference/*/export/` to `.gitignore`) and commit a scrubbed `sample.json` in its place.

To analyse it, ask Claude: *"Analyse reference/ggc/export/ and fill in the data structure section of claude-memory/features-ggc.md"*
