#!/usr/bin/env python3
"""Back up the Claude Code conversations and the desktop app's sessions of this Mac into this repository.

  python3 backup.py            copy what changed, redact secrets, commit and push
  python3 backup.py --no-push  copy and commit only

Sources:
  ~/.claude/projects                                       every conversation (one .jsonl per session) and memory
  ~/Library/Application Support/Claude/claude-code-sessions  the desktop app's list of Code sessions

A conversation is cut into pieces under 40 MB (GitHub refuses files over 100 MB), always at the same lines: a
conversation only grows at its end, so a new backup changes its last piece only. Secrets (API keys, tokens, passwords
of .env files) are replaced with [REDACTED] in the copies; the files on this Mac are never changed.
restore.py puts everything back in place on a new Mac.
"""
import json, os, re, subprocess, sys, time

HOME = os.path.expanduser('~')
REPO = os.path.dirname(os.path.abspath(__file__))
SOURCES = {
    'projects': os.path.join(HOME, '.claude', 'projects'),
    'sessions': os.path.join(HOME, 'Library', 'Application Support', 'Claude', 'claude-code-sessions'),
}
PIECE = 40 * 1024 * 1024
STATE = os.path.join(REPO, '.backup-state.json')
LOCK = os.path.join(REPO, '.backup.lock')

SECRETS = [
    r'\b(?:sk|rk|pk)_(?:live|test)_[A-Za-z0-9]{16,}', r'\bwhsec_[A-Za-z0-9]{20,}',
    r'\b(?:ghp|gho|ghu|ghs|ghr)_[A-Za-z0-9]{30,}', r'\bgithub_pat_[A-Za-z0-9_]{40,}',
    r'\bsk-ant-[A-Za-z0-9_-]{20,}', r'\bsk-(?:proj-|or-v1-)?[A-Za-z0-9_-]{30,}', r'\bgsk_[A-Za-z0-9]{30,}',
    r'\bre_[A-Za-z0-9]{8,}_[A-Za-z0-9]{16,}', r'\bAKIA[0-9A-Z]{16}', r'\bxox[abpr]-[A-Za-z0-9-]{10,}',
    r'\bcq_[0-9a-f]{40}\b', r'\b\d{1,4}\|[A-Za-z0-9]{40,}',
    r'-----BEGIN [A-Z ]*PRIVATE KEY-----(?:\\n|\n|[A-Za-z0-9+/=\s])+?-----END [A-Z ]*PRIVATE KEY-----',
]
SECRET = re.compile('|'.join('(?:%s)' % p for p in SECRETS))
ASSIGN = re.compile(r'\b([A-Z][A-Z0-9_]*(?:PASSWORD|PASS|SECRET|_KEY|TOKEN|_KEYS|_P8|ACCOUNT))(=|: ?|\\?":\\? ?\\?")(?!\$|<|\*|\[REDACTED)([^\s"\\,;]{8,})')
BEARER = re.compile(r'(Bearer )[A-Za-z0-9._~+/-]{30,}')


def redact(text):
    text = SECRET.sub('[REDACTED]', text)
    text = ASSIGN.sub(lambda m: m.group(1) + m.group(2) + '[REDACTED]', text)
    return BEARER.sub(r'\1[REDACTED]', text)


def write(path, data):
    os.makedirs(os.path.dirname(path), exist_ok=True)
    if os.path.exists(path):
        with open(path, 'rb') as f:
            if f.read() == data:
                return False
    with open(path, 'wb') as f:
        f.write(data)
    return True


def copy_jsonl(src, dest_dir):
    """Pieces 00001.jsonl, 00002.jsonl... cut at line ends once a piece reaches 40 MB."""
    pieces, buf, n = [], [], 0
    with open(src, 'rb') as f:
        for line in f:
            if buf and n + len(line) > PIECE:
                pieces.append(b''.join(buf)); buf, n = [], 0
            buf.append(line); n += len(line)
    if buf:
        pieces.append(b''.join(buf))
    names = set()
    for i, raw in enumerate(pieces, 1):
        name = '%05d.jsonl' % i; names.add(name)
        write(os.path.join(dest_dir, name), redact(raw.decode('utf-8', 'surrogateescape')).encode('utf-8', 'surrogateescape'))
    for old in os.listdir(dest_dir) if os.path.isdir(dest_dir) else []:
        if old not in names:
            os.remove(os.path.join(dest_dir, old))


def copy_file(src, dest):
    with open(src, 'rb') as f:
        raw = f.read()
    try:
        raw = redact(raw.decode('utf-8')).encode('utf-8')
    except UnicodeDecodeError:
        pass  # a binary file is kept as it is
    if len(raw) > PIECE * 2:
        print('skipped (over 80 MB, not a conversation):', src); return
    write(dest, raw)


def main():
    if os.path.exists(LOCK) and time.time() - os.path.getmtime(LOCK) < 3600:
        print('another backup is running'); return 0
    open(LOCK, 'w').close()
    try:
        state = json.load(open(STATE)) if os.path.exists(STATE) else {}
        seen = set()
        for label, root in SOURCES.items():
            if not os.path.isdir(root):
                continue
            for d, dirs, files in os.walk(root):
                dirs[:] = [x for x in dirs if x not in ('.git',)]
                for name in files:
                    src = os.path.join(d, name)
                    rel = os.path.join(label, os.path.relpath(src, root))
                    dest = os.path.join(REPO, rel + '.parts' if name.endswith('.jsonl') else rel)
                    seen.add(rel)
                    st = os.stat(src); key = '%d:%d' % (st.st_size, int(st.st_mtime))
                    if state.get(rel) == key and os.path.exists(dest):
                        continue
                    copy_jsonl(src, dest) if name.endswith('.jsonl') else copy_file(src, dest)
                    state[rel] = key
        for rel in [r for r in state if r not in seen]:  # deleted on this Mac: deleted here too
            dest = os.path.join(REPO, rel + '.parts' if rel.endswith('.jsonl') else rel)
            subprocess.run(['rm', '-rf', dest]); del state[rel]
        json.dump(state, open(STATE, 'w'), indent=0, sort_keys=True)
        git = lambda *a: subprocess.run(['git', '-C', REPO] + list(a), capture_output=True, text=True)
        git('add', '-A')
        if git('diff', '--cached', '--quiet').returncode == 0:
            print('nothing new'); return 0
        r = git('commit', '-q', '-m', 'Backup ' + time.strftime('%Y-%m-%d %H:%M'))
        if r.returncode:
            print(r.stderr); return 1
        if '--no-push' in sys.argv:
            print('committed'); return 0
        r = git('push', '-q', 'origin', 'HEAD')
        print('pushed' if r.returncode == 0 else r.stderr)
        return r.returncode
    finally:
        os.remove(LOCK)


if __name__ == '__main__':
    sys.exit(main())
