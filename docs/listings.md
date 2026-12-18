# Directory listings

Every listing below is public and tied to an account, so the maintainer signs in and submits it. Check each form before using it, because these directories change how they take submissions.

## 1. Claude's plugin directory (Anthropic)

State: submitted 2026-12-17 from the branch `claude-plugin`. The first review asked for a person's review of behavior that sends data elsewhere or fetches instructions; the edition now leaves out the marketplace skill and links no file on a server, and the ship skill's uploads are explained in an appeal. The second review refused the idea, new-app, ship and update skills, which download and run code (RUNTIME_FETCH_EXEC); the edition now leaves them out (9 skills and the reviewer agent), and its README sends people to the Quickstart to start a project themselves.

Where: the developer portal at claude.ai/directory/manage (paid plans), or the form linked from the README of github.com/anthropics/claude-plugins-official. The Claude Code docs (code.claude.com/docs/en/discover-plugins) say which form leads to the official marketplace and which to the community one. Inclusion in the official marketplace is at Anthropic's discretion.

What it asks for: the GitHub repository, the plugin's folder and a description.

- Repository: github.com/caligrafy/caligrafy-quill, folder `claude-plugin` (`claude plugin validate ./claude-plugin --strict` passes).
- Name: caligrafy-quill
- Short description: Describe it, approve it, ship it. Build a complete PHP web app with Caligrafy Quill: each feature is written once as a capability and served to web pages, a REST API, Vue apps and AI agents over MCP, then put online.
- What it gives: a skill with the whole framework documentation, a source-checked API reference and 197 verified gotchas; skills for an idea turned into an app, new capabilities and resources, phone apps, the assistant, design, the database, shipping and updates; a reviewer agent that starts from `php caligrafer.php check`.
- Evidence: the agent eval in `qa/agent-eval`, three rounds of an agent building an app alone from a spec. On Sonnet 5.5, every run with and without the plugin passed every acceptance check (the Bookshelf, 21 of 21, and the harder lending library, 36 of 36), and with the plugin the runs cost 15 to 18% less and took 14 to 17% less time. On the smaller Haiku 5.5, all 5 runs with the plugin passed 36 of 36 against 4 of 5 without, and cost 14% less.

## 2. Context7

Done 2026-12-17: claimed by the maintainer. `context7.json` indexes only the framework's reference (about 0.84 million tokens, under Context7's 1 million limit for refreshes), and a manual refresh was requested.

The repository's `context7.json` already holds the URL and the public key. The maintainer signs in at context7.com, opens caligrafy/caligrafy-quill, claims it and starts a refresh after the next push. The button names are from memory.

## 3. skills.sh

Done 2026-12-17: `npx skills add caligrafy/caligrafy-quill` offers the 14 skills of `.agents/skills` (the plugin's copies and the contributor skill carry `metadata.internal`), and the README names the command.

It lists skills that people install with `npx skills add <owner>/<repo>`, so there is no form. The repository already has `.agents/skills/caligrafy-quill*/SKILL.md`. A line in the README, `npx skills add caligrafy/caligrafy-quill`, would make the first installs. Check that the command finds the skills before adding the line.

## 4. llms.txt directories

caligrafy.com serves its own https://caligrafy.com/llms.txt, which links the framework's index and the one-file docs; the sitemap names it.

`llms.txt`, `llms-medium.txt` and `llms-full.txt` are at the root of the repository, but directories list a site's own `/llms.txt`. Serving them from caligrafy.com (the sitemap branch `claude/sitemap` of the site is ready) comes first; a directory such as llmstxt.site can then be given https://caligrafy.com/llms.txt.

## Not listed

MCP registries (Smithery, the official MCP registry) list servers that people connect to. Each Caligrafy app serves its own `/mcp`, so the framework has no server to list. An app online, such as a demo, could be listed on its own.
