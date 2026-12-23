# Contributing to Caligrafy
Caligrafy Quill is an open-source PHP framework that bridges the server and the client, and we love your input. We want
contributing to it to be as easy and transparent as possible, whether you are:

- Reporting a bug
- Discussing the current state of the code
- Submitting a fix
- Proposing new features
- Becoming a maintainer

## How the framework is built
Read [ARCHITECTURE.md](ARCHITECTURE.md) first. It explains how a request runs, how a capability is called from every
experience, who is acting (the `Context`), the rule that only capabilities touch models, and the design decisions a
change must keep.

## Writing the documentation

The README, the wiki, the plugin's mirrored pages, caligrafy.com and Caligrafy Cloud follow one voice. The opening of
the [README](README.md) is the model to follow.

+ **Teach.** Say what a thing is and why it exists before you say how to use it. Write whole sentences that a newcomer
  can follow, and give one idea per sentence.
+ **Say that Caligrafy is a framework.** Where a reader first meets Caligrafy on a page, it is the open-source
  framework that bridges the server and the client. You write PHP on the server (the tables, the models and the
  capabilities), and Caligrafy carries each capability to Pug pages, JavaScript and Vue code, phone apps, a REST API
  and AI agents. Claude Code and Caligrafy Cloud are ways to build with the framework and to host what you build. They
  are not the framework itself.
+ **Use few colons.** A colon introduces a list, a table or a block of code. It does not join two sentences, so write
  two sentences instead of "Sign-in: one route".
+ **Never join clauses with a dash.** Do not write " - ", "–" or "—" between two ideas. Use a full stop, a comma or
  "and", "so", "because" or "which" instead.
+ **Keep every fact.** A rewrite changes the wording only. Code, commands, links, anchors, numbers, versions and
  measurements stay exactly as they are. A table or list stays when it is the clearest form, and its cells may stay
  short.
+ **Leave history alone.** Release notes of past versions and the generated `API-*` pages (written from the doc
  comments by `qa/build-api-reference.php`) are not rewritten by hand.

## We Develop with Github
We use github to host code, to track issues and feature requests, as well as accept pull requests.

## We Use [Github Flow](https://guides.github.com/introduction/flow/index.html), So All Code Changes Happen Through Pull Requests
Pull requests are the best way to propose changes to the codebase (we use [Github Flow](https://guides.github.com/introduction/flow/index.html)). We actively welcome your pull requests:

1. Fork the repo and create your branch from `master`.
2. If you've added code that should be tested, add tests.
3. If you've changed APIs, update the documentation.
4. Ensure the test suite passes (see [Testing your changes](#testing-your-changes)).
5. Make sure your code lints.
6. Issue that pull request!

## Testing your changes
The framework has PHPUnit unit tests in `qa/unit` and a QA suite that runs the whole framework in an isolated Docker stack. From a clean checkout of the framework (no `application` folder, no `.env`):

```bash
composer install
vendor/bin/phpunit     # unit tests: no web server, database or .env needed
./qa/run.sh            # the whole suite: Docker, PHP with curl and Node.js
```

In your checkout of the framework, run `php caligrafer.php plugin --framework` once: it keeps the Claude Code plugin source named `caligrafy` there, while every other clone gets its own name (G202). Never commit a renamed `.claude-plugin/marketplace.json`.

Run the QA suite before opening a pull request that touches `framework/`, `caligrafer.php`, `.htaccess` or the client scaffolds, and add a test for your change. A core class gets a PHPUnit test in `qa/unit`, and behavior that needs the database, HTTP or the tooling gets a check in `qa/tests`. Run one QA stack at a time (`docker ps --filter name=quillqa` must be empty). `QA_NO_BUILD=1` reuses an existing image when the Docker image cannot be built on your network, and `QA_WIKI=<wiki clone>` also checks the wiki mirrors of the Claude plugin.

[Testing Caligrafy](https://github.com/caligrafy/caligrafy-quill/wiki/Testing-Caligrafy) explains every phase, the mocks of `qa/fixtures`, how to add a test and why the framework's unit tests are not in `tests/` (since 2.18.0 `tests/` holds an application's own tests, `php caligrafer.php test`).

To measure how well coding agents build with the framework, `qa/agent-eval` gives an agent a spec in a fresh project and tests what it built. Its README explains the cells, the costs and the rules that keep the numbers honest.

## Release process
1. After changing a template of `framework/settings/application`, run `php qa/build-template-history.php` and commit `framework/settings/template-history.json` (`php caligrafer.php upgrade` uses it to recognize untouched files).
2. Update the [wiki](https://github.com/caligrafy/caligrafy-quill/wiki) pages that the change affects, and add a `Release-notes:-<version>` page for the release (a minor release also gets a link in `_Sidebar.md`).
3. Refresh the wiki mirrors of the Claude plugin with `python3 claude-plugin/scripts/sync-wiki.py <wiki clone>` (a new wiki page also needs a line in its `PAGES` table). Update `claude-plugin/skills/caligrafy/reference/api-reference.md` and `gotchas.md` when `framework/` changes.
4. For a framework release, set `Caligrafy\Framework::VERSION` (`framework/core/Framework.php`, [semantic versioning](https://semver.org)) and add its section at the top of `CHANGELOG.md`. The QA suite checks that they agree. Bump `version` in `claude-plugin/.claude-plugin/plugin.json`, add a line to the changelog of `claude-plugin/README.md` and run `claude plugin validate ./claude-plugin --strict`. After a change to `AGENTS.md` or the plugin's skills, run `php qa/build-agent-files.php` so that the files of the other coding agents (`.agents/skills`, `.cursor/rules`, `.github/copilot-instructions.md`, `GEMINI.md`) say the same. A new rule that a program can see in a project's code belongs in `framework/core/Checker.php`, which `php caligrafer.php check` runs.
5. Run `QA_WIKI=<wiki clone> ./qa/run.sh` and open the pull request.
6. After the merge, tag the release on `master` with `git tag -a v<version> -m "Caligrafy Quill <version>"`, then push the tag with `git push origin v<version>`. Packagist picks up the tag. Create the GitHub Release from it, with the changelog section as its notes.

The details are in the [release process](https://github.com/caligrafy/caligrafy-quill/wiki/Testing-Caligrafy#release).

With [Claude Code](https://claude.com/claude-code) in this repository, the `caligrafy-contributor` skill
(`.claude/skills/caligrafy-contributor/SKILL.md`) does these steps after every framework change, without being asked.
It carries the change to the plugin, the README, the wiki, the version, the changelog, QA and the release. Then it asks whether to
review the [course](https://github.com/caligrafy/caligrafy-quill-course) and whether to update and deploy caligrafy.com
and Caligrafy Cloud. It is for contributors only, so releases leave it out, `php caligrafer.php update` never adds it to
a project, and `php caligrafer.php initialize` deletes it from a clone.

## Any contributions you make will be under the MIT Software License
In short, when you submit code changes, your submissions are understood to be under the same [MIT License](https://github.com/caligrafy/caligrafy-quill/blob/master/LICENSE) that covers the project. Feel free to contact the maintainers if that's a concern.

## Report bugs using Github's [issues](https://github.com/caligrafy/caligrafy-quill/issues)
We use GitHub issues to track public bugs. Report a bug by [opening a new issue](https://github.com/caligrafy/caligrafy-quill/issues/new); it's that easy!

## Write bug reports with detail, background, and sample code

**Great Bug Reports** tend to have:

- A quick summary and/or background
- Steps to reproduce
  - Be specific!
  - Give sample code if you can
- What you expected would happen
- What actually happens
- Notes (possibly including why you think this might be happening, or stuff you tried that didn't work)

People *love* thorough bug reports. I'm not even kidding.

## Use a Consistent Coding Style
I'm again borrowing these from [Facebook's Guidelines](https://github.com/facebook/draft-js/blob/a9316a723f9e918afde44dea68b5f9f39b7d9b00/CONTRIBUTING.md)

* 4-space tab indentations
* Follow the Caligrafy naming conventions

## License
By contributing, you agree that your contributions will be licensed under its MIT License.

## References
This document was inspired by the open-source contribution guidelines for [Facebook's Draft](https://github.com/facebook/draft-js/blob/a9316a723f9e918afde44dea68b5f9f39b7d9b00/CONTRIBUTING.md)
