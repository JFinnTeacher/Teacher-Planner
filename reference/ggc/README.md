# GGC reference material

- `export/`: put the GGC JSON export here. It's committed, so it syncs to every device. It holds only student first names and planning data, and the repo is private.
- If the repo is ever made public, move the export out first (or add `reference/*/export/` to `.gitignore`) and commit a scrubbed `sample.json` in its place.

To analyse it, ask Claude: *"Analyse reference/ggc/export/ and fill in the data structure section of claude-memory/features-ggc.md"*
