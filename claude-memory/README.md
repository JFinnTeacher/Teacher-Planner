# claude-memory/

This is project memory for Claude Code that lives **in the repo**, so it follows you to any device.

## Why not the built-in memory?
Claude Code's automatic memory is stored per machine under `~/.claude/projects/...` and doesn't sync. This folder is committed to git, and `CLAUDE.md` imports `MEMORY.md` with `@claude-memory/MEMORY.md`, so every session on every device starts with the same context.

## Working across devices
1. **Start of session:** `git pull`
2. Work as normal. Ask Claude to "save that to claude-memory" for anything worth remembering.
3. **End of session:** ask Claude to update `session-log.md`, then commit and push:
   ```
   git add claude-memory CLAUDE.md
   git commit -m "Update Claude memory"
   git push
   ```

## Rules
- One topic per file; add a pointer line to `MEMORY.md` for each new file.
- Update existing files instead of creating duplicates.
- Delete or correct anything that turns out to be wrong.
- **No real student names or data**: this folder is committed (and public if the repo is public).
