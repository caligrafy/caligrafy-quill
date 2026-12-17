---
name: backup-conversations
description: "After every change to Caligrafy or the plugin, back up the conversations and sessions to the private repo DoryAzar/caligrafer-claude"
metadata:
  node_type: memory
  type: feedback
  originSessionId: dacc4ac6-000a-4ac5-a0f0-98dc210776bd
  modified: 2026-12-17T20:55:03.419Z
---

The user (2026-12-17) cares most about keeping the conversations: after every change to Caligrafy (framework) or to its
Claude Code plugin, the Claude Code conversations (`~/.claude/projects`) and the desktop app's sessions
(`~/Library/Application Support/Claude/claude-code-sessions`) must be backed up to the private GitHub repo
https://github.com/DoryAzar/caligrafer-claude (local clone `~/www/caligrafer-claude`).

**Why:** local Code sessions live only on this Mac; the user wants to keep them if they change computers.

**How to apply:**
- A `post-commit` hook in `~/www/caligrafy-quill/.git/hooks` runs `python3 ~/www/caligrafer-claude/backup.py` in the
  background after each commit (log: `~/www/caligrafer-claude/backup.log`). Hooks are not versioned: if the framework
  is cloned again, reinstall it.
- At the end of every framework or plugin release (the report of [[framework-update-report]]), run
  `python3 ~/www/caligrafer-claude/backup.py` once more so the conversation up to the report is saved, check it says
  `pushed` or `nothing new`, and add a line "Conversation backed up" with the repo link to the report.
- backup.py redacts secrets ([REDACTED]) and cuts conversations into 40 MB pieces; restore.py rebuilds them. Never
  disable the redaction; never make the repo public. Keep the private repo's name out of public framework files.
