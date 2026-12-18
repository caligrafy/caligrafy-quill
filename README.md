# Caligrafy Quill for Claude Code

[Caligrafy Quill](https://github.com/caligrafy/caligrafy-quill) is an open-source PHP framework (MIT) that bridges the
server and the client. You describe an app, approve the plan, and Claude builds it and puts it online. Each feature is
written once as a capability, and the framework serves it to web pages, a REST API, Vue and phone apps, and AI agents
over MCP.

This is the directory edition of the plugin. It gives Claude the framework's skills: `/caligrafy-quill:assistant`, `/caligrafy-quill:caligrafy`, `/caligrafy-quill:db`, `/caligrafy-quill:deploy`, `/caligrafy-quill:design`, `/caligrafy-quill:idea`, `/caligrafy-quill:marketplace`, `/caligrafy-quill:mobile`, `/caligrafy-quill:new-app`, `/caligrafy-quill:new-capability`, `/caligrafy-quill:new-resource`, `/caligrafy-quill:server`, `/caligrafy-quill:ship`, `/caligrafy-quill:update`, and the `caligrafy-reviewer`
agent, which reviews Caligrafy code for the framework's rules and security.

Every Caligrafy project also carries the full plugin in its `claude-plugin/` folder, with the complete documentation, a
source-checked API reference, the verified gotchas and the scripts the skills use. Inside a project, Claude Code loads
it by itself, and the skills read their reference pages from there. Outside a project, the skills link to the same
pages on GitHub.

To start, ask Claude to build an app with Caligrafy (`/caligrafy-quill:idea`), or follow the
[Quickstart with Claude](https://github.com/caligrafy/caligrafy-quill/wiki/Quickstart-with-Claude). The
[wiki](https://github.com/caligrafy/caligrafy-quill/wiki) has the documentation, and the
[course](https://github.com/caligrafy/caligrafy-quill-course/wiki) teaches it one lesson at a time.

Version 1.49.2. License: MIT.
