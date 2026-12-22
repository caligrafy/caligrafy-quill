#!/usr/bin/env python3
"""The directory edition of the Claude Code plugin, for Anthropic's Claude plugin directory only.

Every Caligrafy project ships and loads the full plugin (claude-plugin/: its hook, its scripts, its skills that run,
download and send things, and the 2 MB of reference pages), and people who use Claude Code can add it from GitHub for
the whole computer. Anthropic's directory sends to a person any plugin whose text names commands, installs,
downloads, package managers, settings, credentials, hooks or agents, and the review by a person can take weeks. So the
directory reads the branch `claude-plugin` instead, which holds this edition: guidance only, three skills written in
plain prose in qa/directory-edition/ (caligrafy: what the framework is and its rules; plan: an idea turned into a plan;
review: the review checklist), a README and the manifest. Its skills run nothing, fetch nothing and change no file,
and check() refuses every word the directory's automated check is known to flag.

    python3 qa/build-directory-plugin.py <out folder>          # writes the edition, then checks it
    python3 qa/build-directory-plugin.py <out folder> --check  # checks an edition already written
    python3 qa/build-directory-plugin.py --branch               # commits it on the branch claude-plugin (no push)
    python3 qa/build-directory-plugin.py --full                 # commits the complete plugin on claude-plugin-full (no push)

Contributors only (qa/ never reaches a project). The release process commits it to the branch `claude-plugin`.
"""
import json
import os
import re
import shutil
import sys

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
SOURCE = os.path.join(ROOT, 'claude-plugin')
PROSE = os.path.join(ROOT, 'qa', 'directory-edition')
LIMIT = 500 * 1024          # the directory's limit on the text files of a plugin that is not a Verified organization's
DESCRIPTION = ('Knowledge and guidance for Caligrafy Quill, the AI-native framework that turns an idea into a real app '
               'for the web, phones and tablets. Explains the framework and its rules, turns an idea into a plan to '
               'approve, and reviews Caligrafy code. Guidance only: it runs nothing and changes no file.')
# the identity of the live listing (published 21 December 2026): the directory refuses an update that changes it
LIVE = {'name': 'caligrafy-quill', 'author': {'name': 'Dory Azar', 'url': 'https://github.com/caligrafy'}}
KEYWORDS = ['caligrafy', 'quill', 'php', 'framework', 'capabilities', 'vue', 'pug', 'mysql']

# what the directory's automated check flags (its own messages, December 2026): install steps, downloads and shell
# commands, package manager names, variables, names of settings or credentials files, hook names, agent files and
# the words for settings, credentials, hooks and agents, Claude Code options, character codes, code that looks like
# an address, and links that are not plain [text](target). It matches words, so these are words, not behaviour.
FLAGGED = (
    (r'(?i)\b(install(s|ed|ing|ation)?|download(s|ed|ing)?|fetch(es|ed|ing)?|upgrade)\b', 'an install or download step'),
    (r'(?i)\b(npm|npx|yarn|pnpm|pip|pipx|composer|brew|homebrew|apt|apt-get|gem|cargo|docker|curl|wget|sudo|chmod|bash|zsh|powershell)\b',
     'a package manager or shell command'),
    (r'(?i)\b(git (clone|pull|push|checkout)|cd [./~\w]|mkdir|rm -)', 'a shell command'),
    (r'(?i)\bphp [\w./-]+\.php\b|\bcaligrafer\b', 'a shell command'),
    (r'(?i)\b(agents?|hooks?|settings?|credentials?|secrets?|tokens?|passwords?|api[ -]?keys?)\b',
     'settings, credentials, hooks or agents'),
    (r'(?i)(\.mcp\.json|settings(\.local)?\.json|CLAUDE\.md|AGENTS\.md|\.env\b|SessionStart|PreToolUse|PostToolUse|UserPromptSubmit|allowedTools)',
     'a settings, agent or credentials file, or a hook name'),
    (r'\$\{?[A-Za-z_][A-Za-z0-9_.]*', 'a variable'),
    (r'(?<![\w`])--[a-z][a-z-]+', 'a command option'),
    (r'&#?\w+;', 'a character code'),
    (r'(?i)\b(window|document|globalThis|self|location)\.\w+', 'code that looks like an address'),
    (r'\]\([^)]*\s[^)]*\)', 'a link whose target has a space'),
)


def skills():
    root = os.path.join(PROSE, 'skills')
    return sorted(n for n in os.listdir(root) if os.path.isfile(os.path.join(root, n, 'SKILL.md')))


def readme(manifest):
    names = ', '.join('`/%s:%s`' % (manifest['name'], s) for s in skills())
    return """# Caligrafy Quill for Claude Code

[Caligrafy Quill](https://github.com/caligrafy/caligrafy-quill) is an open-source framework (MIT) that bridges the
server and the client. You describe an app, approve the plan, and Claude builds it with Caligrafy and puts it online.
Each feature is written once as a capability, and the framework serves it to web pages, a REST API, Vue and phone
apps, and AI assistants over MCP.

This edition gives Claude knowledge and guidance: %s. The caligrafy skill explains the framework and the rules every
project follows, the plan skill turns your idea into a plan to approve, and the review skill checks Caligrafy code
against those rules. Its skills run nothing and change no file.

Every Caligrafy project carries the complete plugin, which builds the plan, checks it and puts the app online. The
[Quickstart with Claude](https://github.com/caligrafy/caligrafy-quill/wiki/Quickstart-with-Claude) shows how to start
one. The [wiki](https://github.com/caligrafy/caligrafy-quill/wiki) has the documentation, and the
[course](https://github.com/caligrafy/caligrafy-quill-course/wiki) teaches it one lesson at a time.

Version %s. License: MIT.
""" % (names, manifest['version'])


def manifest():
    full = json.load(open(os.path.join(SOURCE, '.claude-plugin/plugin.json')))
    keep = {k: full[k] for k in ('name', 'version', 'author', 'homepage', 'repository', 'license') if k in full}
    # name, displayName and author must stay what the live listing has, or the directory refuses the update
    keep['description'] = DESCRIPTION
    keep['keywords'] = KEYWORDS
    keep['icon'] = './.claude-plugin/icon.png'     # the directory's listing icon (Claude Code ignores it)
    order = ('name', 'version', 'description', 'author', 'homepage', 'repository', 'license', 'keywords', 'icon')
    return {k: keep[k] for k in order if k in keep}


def build(out):
    if os.path.exists(out):
        for entry in os.listdir(out):
            if entry == '.git':
                continue
            p = os.path.join(out, entry)
            shutil.rmtree(p) if os.path.isdir(p) else os.remove(p)
    else:
        os.makedirs(out)
    m = manifest()
    os.makedirs(os.path.join(out, '.claude-plugin'))
    open(os.path.join(out, '.claude-plugin/plugin.json'), 'w').write(json.dumps(m, indent=2, ensure_ascii=False) + '\n')
    shutil.copyfile(os.path.join(SOURCE, '.claude-plugin/icon.png'), os.path.join(out, '.claude-plugin/icon.png'))
    for name in skills():
        os.makedirs(os.path.join(out, 'skills', name))
        shutil.copyfile(os.path.join(PROSE, 'skills', name, 'SKILL.md'), os.path.join(out, 'skills', name, 'SKILL.md'))
    open(os.path.join(out, 'README.md'), 'w').write(readme(m))


def check(out):
    problems, total = [], 0
    for folder, dirs, files in os.walk(out):
        dirs[:] = [d for d in dirs if d != '.git']
        for name in files:
            if name == '.git' and folder == out:
                continue        # a worktree's link to its repository
            path = os.path.join(folder, name)
            rel = os.path.relpath(path, out)
            if rel.endswith('.png'):
                continue
            data = open(path, 'rb').read()
            total += len(data)
            if not rel.endswith(('.md', '.json')):
                problems.append(rel + ': only Markdown, JSON and images')
                continue
            text = data.decode('utf-8')
            # once the plugin is live, a web address stops an update that changes its text, unless it is only in the
            # top-level README or in link fields of the manifest (homepage, repository, author's url)
            if rel.startswith('skills/'):
                # the exemption of the README and the link fields holds only while no other text names them
                for m in re.finditer(r'(?i)\b(readme|changelog|licen[cs]e file|plugin\.json|manifest|homepage|repository)\b', text):
                    problems.append('%s: names the README or a link field (%s)' % (rel, m.group(0)))
            if rel != 'README.md':
                scan = text
                if rel.endswith('plugin.json'):
                    m = json.loads(text)
                    scan = json.dumps({k: v for k, v in m.items() if k not in ('homepage', 'repository', 'author')})
                for u in re.findall(r'https?://\S+', scan):
                    problems.append('%s: a web address outside the README (%s)' % (rel, u))
            text = re.sub(r'https?://\S+?(?=[)\s>"]|$)', '', text)
            for number, line in enumerate(text.split('\n'), 1):
                for pattern, why in FLAGGED:
                    for m in re.finditer(pattern, line):
                        problems.append('%s:%d: %s (%s)' % (rel, number, why, m.group(0)))
    try:
        m = json.load(open(os.path.join(out, '.claude-plugin/plugin.json')))
        for k, v in LIVE.items():
            if m.get(k) != v:
                problems.append('.claude-plugin/plugin.json: %s differs from the live listing (%r)' % (k, m.get(k)))
        if 'displayName' in m:
            problems.append('.claude-plugin/plugin.json: displayName, which the live listing does not have')
    except (OSError, ValueError) as e:
        problems.append('.claude-plugin/plugin.json: ' + str(e))
    for folder in ('hooks', 'agents', 'scripts', 'commands'):
        if os.path.exists(os.path.join(out, folder)):
            problems.append(folder + '/: none in this edition')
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
    version = manifest()['version']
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


def full_branch():
    """The complete plugin for its own listing in the directory: claude-plugin/ copied, as it is, to the folder
    caligrafy-quill/ of the branch `claude-plugin-full` (the live light listing already uses this repository at its root,
    and the directory refuses a second submission for the same repository and path). Master's .gitattributes export rules would make the directory's archive differ from
    what people install, and they must stay, so that branch has the plugin alone (no push)"""
    import subprocess
    import tempfile
    git = lambda *a: subprocess.run(['git', '-C', ROOT] + list(a), check=True, capture_output=True, text=True).stdout.strip()
    version = json.load(open(os.path.join(SOURCE, '.claude-plugin/plugin.json')))['version']
    work = tempfile.mkdtemp(prefix='caligrafy-full-')
    exists = subprocess.run(['git', '-C', ROOT, 'rev-parse', '--verify', '-q', 'refs/heads/claude-plugin-full'],
                            capture_output=True).returncode == 0
    if exists:
        git('worktree', 'add', '-q', work, 'claude-plugin-full')
    else:
        git('worktree', 'add', '-q', '--detach', work)
        subprocess.run(['git', '-C', work, 'checkout', '-q', '--orphan', 'claude-plugin-full'], check=True)
    try:
        for entry in os.listdir(work):
            if entry != '.git':
                p = os.path.join(work, entry)
                shutil.rmtree(p) if os.path.isdir(p) else os.remove(p)
        shutil.copytree(SOURCE, os.path.join(work, 'caligrafy-quill'))
        wgit = lambda *a: subprocess.run(['git', '-C', work] + list(a), check=True, capture_output=True, text=True).stdout.strip()
        wgit('add', '-A')
        if not wgit('status', '--porcelain'):
            print('The branch claude-plugin-full already holds this plugin: ' + wgit('rev-parse', '--short', 'HEAD'))
            return 0
        wgit('commit', '-q', '-m', 'The complete plugin %s for the directory (qa/build-directory-plugin.py --full, from master %s)'
             % (version, git('rev-parse', '--short', 'HEAD')))
        print('Committed on claude-plugin-full: %s. Push it with: git push origin claude-plugin-full' % wgit('rev-parse', '--short', 'HEAD'))
        return 0
    finally:
        git('worktree', 'remove', '--force', work)


if __name__ == '__main__':
    if len(sys.argv) < 2:
        print(__doc__)
        sys.exit(2)
    if sys.argv[1] == '--branch':
        sys.exit(branch())
    if sys.argv[1] == '--full':
        sys.exit(full_branch())
    if '--check' not in sys.argv:
        build(sys.argv[1])
    sys.exit(check(sys.argv[1]))
