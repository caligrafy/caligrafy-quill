#!/usr/bin/env python3
"""The directory edition of the Claude Code plugin, for Anthropic's Claude plugin directory only.

Every Caligrafy project ships and loads the full plugin (claude-plugin/: its hook, its scripts and the 2 MB of
reference pages). Anthropic's directory accepts hooks, scripts and more than 500 KiB of text only from Verified
organizations, so it reads the branch `claude-plugin` instead, which holds this edition: the skills and the reviewer
agent, without the hook, the scripts, the examples, the reference pages and the skills of LEFT_OUT. It fetches nothing: a file it leaves out is named by its path in the
project's own copy, claude-plugin/, which Claude reads there.

    python3 qa/build-directory-plugin.py <out folder>          # writes the edition, then checks it
    python3 qa/build-directory-plugin.py <out folder> --check  # checks an edition already written
    python3 qa/build-directory-plugin.py --branch               # commits it on the branch claude-plugin (no push)

Contributors only (qa/ never reaches a project). The release process commits it to the branch `claude-plugin`.
"""
import json
import os
import posixpath
import re
import shutil
import sys

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
SOURCE = os.path.join(ROOT, 'claude-plugin')
# skills only the project's full plugin has: marketplace sends an app's data and screenshots to Caligrafy Cloud; idea,
# new-app, ship and update download and run code as they work (a release of the framework and its plugin, packages,
# the GitHub CLI), which the directory reviews by hand, whatever the wording
LEFT_OUT = {'marketplace', 'idea', 'new-app', 'ship', 'update'}
LIMIT = 500 * 1024          # the directory's limit on the text files of a plugin that is not a Verified organization's
NOTE = ('> Directory edition of the Caligrafy Quill plugin. Every Caligrafy project carries the full plugin in '
        '`claude-plugin/`: the files named below by a `claude-plugin/` path are read there, in the project. This '
        'edition never fetches instructions from a server.\n\n')


COMPOSER = 'https://getcomposer.org/doc/03-cli.md'
REWORD = (
    # the updater of a project older than 2.9.0, fetched then run: the steps stay in the project's full plugin
    (r'(?s)\+ \*\*Before 2\.9\.0\*\* the project has no `update` command\. Get it once \(G94\):\n  ```bash\n.*?```\n'
     r'  and in the steps below replace `php caligrafer\.php update \[--check\]` with\n  `php -r [^\n]*`\.\n',
     '+ **Before 2.9.0** the project has no `update` command: it needs `framework/core/Updater.php` of the latest release '
     '(G94). The full plugin in the project, `claude-plugin/skills/update/SKILL.md`, has the steps.\n'),
    (r'take it from the release:\n  `curl -fsSL (\S+) -o (\S+)`\.',
     r'take it from the release: the file `\2` at \1.'),
    (r'`\.bin/caligrafer quickstart` \(without `--example`\)',
     'Caligrafy\'s quickstart without `--example` (https://github.com/caligrafy/caligrafy-quill/wiki/Quickstart)'),
    (r'`composer create-project caligrafy/caligrafy-quill <folder>`',
     'Composer\'s `create-project` of `caligrafy/caligrafy-quill` into a new folder (' + COMPOSER + '#create-project)'),
    (r'`composer install`', 'Composer\'s install of its packages (' + COMPOSER + '#install-i)'),
    (r'`composer update \.\.\. --with-dependencies` it gives', 'Composer update it gives, with its dependencies'),
    (r'runs `composer update phpmailer/phpmailer` itself', 'updates `phpmailer/phpmailer` with Composer itself'),
    (r'`composer update` runs for', 'Composer\'s update runs for'),
    (r'\(`git pull` \+ `composer update` \+\n   `php caligrafer\.php upgrade`\)',
     '(the update skill, `/caligrafy-quill:update`)'),
    (r'then `cd public/<name> && npm install`\)', 'then its npm packages in `public/<name>`)'),
    (r'It runs `npm install`, `npx cap add ios`, `npx cap add android`, ',
     'It installs its npm packages, adds the iOS and Android platforms of Capacitor, runs '),
    # files the full plugin downloads from GitHub: the edition names them and leaves the download to the user
    (r'A project without\n  `framework/design/` \(before 2\.8\): fetch the one file the user picked,\n  `https://raw\.githubusercontent\.com/\S+`, into\n  `application/design/<name>/DESIGN\.md` with a line crediting VoltAgent/awesome-design-md \(MIT\)\.',
     'A project without\n  `framework/design/` (before 2.8) has no styles: update it first (`/caligrafy-quill:update`).'),
    (r'when it is missing, take it from the release: the file `\.github/copilot-instructions\.md` at https://raw\.githubusercontent\.com/\S+\.',
     'when it is missing, `php caligrafer.php update` once more adds it (the updater of 2.37.0 and later adds a release file that is missing).'),
    (r'the script installs it if needed \(Homebrew\), starts',
     'the script asks for the GitHub CLI (https://cli.github.com) when it is missing, starts'),
)


def edition_text(rel, text):
    """A skill, the agent or the README, with every link to a file left out of the edition pointed at GitHub"""
    folder = posixpath.dirname(rel)

    def link(m):
        target = m.group(3)
        if re.match(r'^[a-z]+:', target) or target.startswith('#'):
            return m.group(0)
        path = target.partition('#')[0]
        resolved = posixpath.normpath(posixpath.join(folder, path))
        if resolved in KEPT:
            return m.group(0)
        # a file of the project's full plugin: its path there, not a link (the edition fetches nothing)
        local = '`claude-plugin/%s`' % resolved
        return local if m.group(1).strip('`') in (posixpath.basename(resolved), resolved) else '%s (%s)' % (m.group(1), local)

    text = re.sub(r'\[([^\]]+)\](\s?)\(([^)\s]+)\)', lambda m: link(m), text)
    # the scripts stay in the project's copy of the plugin
    text = text.replace(' (the plugin in the project; for a plugin installed from the\n  marketplace, the `scripts/github.sh` next to this file)',
                        ' (the copy of the plugin in every Caligrafy project)')
    # the directory refuses text that downloads code and runs it, and asks for the tool's own instructions instead of
    # an install command: the edition says what to install or fetch, and the project's full plugin keeps the commands
    for pattern, words in REWORD:
        text = re.sub(pattern, words, text)
    # words the directory's check matches that the edition does not need: Claude Code's $ARGUMENTS (the request is the
    # user's message), a step that adds a server to Claude Code, and the reference rows of old release notes
    text = re.sub(r'`\$ARGUMENTS`', "the user's request", text)
    text = re.sub(r' Connect Claude Code:\n   `claude mcp add [^\n]*\n   `claude mcp add [^\n]*\n',
                  ' The user connects their agent with the address `<url>/mcp` and that token.\n', text)
    text = re.sub(r'\| What [0-9.]+ changed:[^\n]*\n', '', text)
    # examples carry a placeholder, never a variable of the user's computer
    text = re.sub(r'\$\{?TOKEN\}?', 'YOUR_TOKEN', text)
    if rel.endswith('SKILL.md') or rel.startswith('agents/'):
        head, body = text[4:].split('\n---\n', 1)
        text = '---\n' + head + '\n---\n\n' + NOTE + body.lstrip('\n')
    return text


def kept_files():
    files = ['.claude-plugin/plugin.json', '.claude-plugin/icon.png']
    for name in sorted(os.listdir(os.path.join(SOURCE, 'skills'))):
        if name not in LEFT_OUT and os.path.isfile(os.path.join(SOURCE, 'skills', name, 'SKILL.md')):
            files.append('skills/%s/SKILL.md' % name)
    files += ['agents/' + f for f in sorted(os.listdir(os.path.join(SOURCE, 'agents'))) if f.endswith('.md')]
    return files


KEPT = set(kept_files()) | {'README.md'}


def readme(manifest):
    skills = ', '.join('`/%s:%s`' % (manifest['name'], f.split('/')[1]) for f in sorted(KEPT) if f.startswith('skills/'))
    return """# Caligrafy Quill for Claude Code

[Caligrafy Quill](https://github.com/caligrafy/caligrafy-quill) is an open-source PHP framework (MIT) that bridges the
server and the client. You describe an app, approve the plan, and Claude builds it and puts it online. Each feature is
written once as a capability, and the framework serves it to web pages, a REST API, Vue and phone apps, and AI agents
over MCP.

This is the directory edition of the plugin. It gives Claude the framework's skills: %s, and the `caligrafy-reviewer`
agent, which reviews Caligrafy code for the framework's rules and security.

Every Caligrafy project also carries the full plugin in its `claude-plugin/` folder, with the complete documentation, a
source-checked API reference, the verified gotchas, the scripts the skills use, and the skills that download or send
something as they work: `idea` (an idea turned into an app online), `new-app`, `ship`, `update` and `marketplace`.
Inside a project, Claude Code loads it by itself, and the skills read their reference pages from there. This edition
fetches and sends nothing.

To start a project, follow the [Quickstart](https://github.com/caligrafy/caligrafy-quill/wiki/Quickstart) yourself: it
says what the project needs and how to create it.

Once the project exists, open Claude Code in its folder and describe your app: the
[Quickstart with Claude](https://github.com/caligrafy/caligrafy-quill/wiki/Quickstart-with-Claude) shows how. The
[wiki](https://github.com/caligrafy/caligrafy-quill/wiki) has the documentation, and the
[course](https://github.com/caligrafy/caligrafy-quill-course/wiki) teaches it one lesson at a time.

Version %s. License: MIT.
""" % (skills, manifest['version'])


def build(out):
    if os.path.exists(out):
        for entry in os.listdir(out):
            if entry == '.git':
                continue
            p = os.path.join(out, entry)
            shutil.rmtree(p) if os.path.isdir(p) else os.remove(p)
    else:
        os.makedirs(out)
    manifest = json.load(open(os.path.join(SOURCE, '.claude-plugin/plugin.json')))
    manifest.pop('hooks', None)
    for rel in kept_files():
        dest = os.path.join(out, rel)
        os.makedirs(os.path.dirname(dest), exist_ok=True)
        if rel.endswith('.png'):
            shutil.copyfile(os.path.join(SOURCE, rel), dest)
        elif rel.endswith('plugin.json'):
            open(dest, 'w').write(json.dumps(manifest, indent=2, ensure_ascii=False) + '\n')
        else:
            open(dest, 'w').write(edition_text(rel, open(os.path.join(SOURCE, rel)).read()))
    open(os.path.join(out, 'README.md'), 'w').write(readme(manifest))


def check(out):
    problems, total = [], 0
    for folder, dirs, files in os.walk(out):
        dirs[:] = [d for d in dirs if d != '.git']
        for name in files:
            if name == '.git' and folder == out:
                continue        # a worktree's link to its repository
            path = os.path.join(folder, name)
            rel = os.path.relpath(path, out)
            data = open(path, 'rb').read()
            if rel.endswith('.png'):
                continue
            total += len(data)
            if not rel.endswith(('.md', '.json')):
                problems.append(rel + ': only Markdown, JSON and images')
            if data.startswith(b'#!'):
                problems.append(rel + ': starts with #!')
            text = data.decode('utf-8')
            for pattern, why in ((r'\$\{?[A-Z][A-Z0-9_]*(TOKEN|KEY|SECRET|PASSWORD)\b', 'reads a credential from the computer'),
                                 (r'\]\((?!https?:|mailto:|#)[^)]*\.(sh|py|cjs|js|css)\b', 'links a script'),
                                 (r'https://raw\.githubusercontent\.com/\S*', 'points at instructions on a server')):
                for m in re.finditer(pattern, text):
                    problems.append('%s: %s (%s)' % (rel, why, m.group(0)))
            for m in re.finditer(r'\]\((?![a-z]+:|#)([^)#\s]+)', text):
                target = posixpath.normpath(posixpath.join(posixpath.dirname(rel), m.group(1)))
                if not os.path.exists(os.path.join(out, target)):
                    problems.append('%s: a link to a file the edition leaves out (%s)' % (rel, m.group(1)))
    if os.path.exists(os.path.join(out, 'hooks')):
        problems.append('hooks/: no hook')
    if total > LIMIT:
        problems.append('%d bytes of text, over the %d of the directory' % (total, LIMIT))
    for p in problems:
        print('  ' + p)
    print('Directory edition: %d bytes of text (limit %d), %d problem(s)' % (total, LIMIT, len(problems)))
    return 1 if problems else 0


def branch():
    """Writes the edition on the branch `claude-plugin` in a temporary worktree and commits it when it changed (no push)"""
    import subprocess
    import tempfile
    git = lambda *a, **k: subprocess.run(['git', '-C', ROOT] + list(a), check=True, capture_output=True, text=True, **k).stdout.strip()
    version = json.load(open(os.path.join(SOURCE, '.claude-plugin/plugin.json')))['version']
    work = tempfile.mkdtemp(prefix='caligrafy-directory-')
    git('worktree', 'add', '-q', work, 'claude-plugin')
    try:
        build(work)
        if check(work):
            return 1
        wgit = lambda *a: subprocess.run(['git', '-C', work] + list(a), check=True, capture_output=True, text=True).stdout.strip()
        wgit('add', '-A')
        if not wgit('status', '--porcelain'):
            print('The branch claude-plugin already holds this edition: ' + wgit('rev-parse', '--short', 'HEAD'))
            return 0
        wgit('commit', '-q', '-m', 'Directory edition of the plugin %s (qa/build-directory-plugin.py, from master %s)'
             % (version, git('rev-parse', '--short', 'HEAD')))
        print('Committed on claude-plugin: %s. Push it with: git push origin claude-plugin' % wgit('rev-parse', '--short', 'HEAD'))
        return 0
    finally:
        git('worktree', 'remove', '--force', work)


if __name__ == '__main__':
    if len(sys.argv) < 2:
        print(__doc__)
        sys.exit(2)
    if sys.argv[1] == '--branch':
        sys.exit(branch())
    if '--check' not in sys.argv:
        build(sys.argv[1])
    sys.exit(check(sys.argv[1]))
