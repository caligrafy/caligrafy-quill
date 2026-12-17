#!/usr/bin/env python3
"""Put the conversations and sessions of this backup back on a Mac (run it on the new Mac after cloning).

  python3 restore.py           restores what is missing, never overwrites a file that exists
  python3 restore.py --force   overwrites too

The conversations land in ~/.claude/projects and the sessions in ~/Library/Application Support/Claude/claude-code-sessions.
They are filed by folder (-Users-dazar-www-caligrafy-quill is /Users/dazar/www/caligrafy-quill): keep the same user
name and put the projects back in ~/www. Quit the Claude app first. Secrets were replaced with [REDACTED] in the backup.
"""
import os, sys
HOME = os.path.expanduser('~')
REPO = os.path.dirname(os.path.abspath(__file__))
TARGETS = {'projects': os.path.join(HOME, '.claude', 'projects'),
           'sessions': os.path.join(HOME, 'Library', 'Application Support', 'Claude', 'claude-code-sessions')}
force, done = '--force' in sys.argv, 0
for label, target in TARGETS.items():
    base = os.path.join(REPO, label)
    for d, dirs, files in os.walk(base):
        rel = os.path.relpath(d, base)
        if d.endswith('.jsonl.parts'):
            dest = os.path.join(target, rel[:-len('.parts')]); dirs[:] = []
            if os.path.exists(dest) and not force: continue
            os.makedirs(os.path.dirname(dest), exist_ok=True)
            with open(dest, 'wb') as out:
                for name in sorted(files): out.write(open(os.path.join(d, name), 'rb').read())
            done += 1; continue
        for name in files:
            dest = os.path.join(target, rel, name)
            if os.path.exists(dest) and not force: continue
            os.makedirs(os.path.dirname(dest), exist_ok=True)
            open(dest, 'wb').write(open(os.path.join(d, name), 'rb').read()); done += 1
print(done, 'files restored')
