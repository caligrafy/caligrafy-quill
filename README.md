# caligrafer-claude

Private backup of the Claude Code conversations (Caligrafer) of this Mac and of the Claude desktop app's sessions.

+ `projects/`: `~/.claude/projects`, every conversation and Claude's memory, filed by project folder. A conversation is
  a folder `<session id>.jsonl.parts` of pieces under 40 MB.
+ `sessions/`: `~/Library/Application Support/Claude/claude-code-sessions`, the list of Code sessions the app shows.

Secrets (API keys, tokens, passwords) are replaced with `[REDACTED]` in these copies.

## Back up

    python3 backup.py

It runs by itself after every commit of the Caligrafy framework repository (its `post-commit` hook), so every change to
Caligrafy or to its Claude Code plugin is followed by a backup.

## Restore on a new Mac

Use the same user name and put the projects back in `~/www`. Quit the Claude app, then:

    git clone git@github.com:DoryAzar/caligrafer-claude.git ~/www/caligrafer-claude
    python3 ~/www/caligrafer-claude/restore.py

Open the Claude app, or run `claude --resume` in a project folder to pick a conversation.
