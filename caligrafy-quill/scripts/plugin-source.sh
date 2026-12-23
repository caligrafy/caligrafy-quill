#!/bin/sh
# Caligrafy Quill plugin - SessionStart hook
# Keeps the project's Claude Code plugin source its own: a plain clone of the framework opened in Claude Code takes the
# name "caligrafy" (the framework's own source) for its folder, and every other project's caligrafy-quill@caligrafy
# would then be read from it. `php caligrafer.php plugin --if-needed` gives the clone its own name, gives "caligrafy"
# back, and refreshes an older copy of the plugin; it prints nothing when all is right.
# Silent outside a Caligrafy project and when PHP is not installed here (Docker-only setups: quickstart does it).

command -v php >/dev/null 2>&1 || exit 0
DIR=${CLAUDE_PROJECT_DIR:-$PWD}
[ -f "$DIR/caligrafer.php" ] && [ -f "$DIR/.claude-plugin/marketplace.json" ] && [ -f "$DIR/framework/core/PluginSource.php" ] || exit 0
grep -q "'--if-needed'" "$DIR/caligrafer.php" 2>/dev/null || exit 0   # a project on a release before this hook

OUTPUT=$(cd "$DIR" && php caligrafer.php plugin --if-needed 2>&1)
[ -n "$OUTPUT" ] && printf 'Caligrafy, the Claude Code plugin of this folder:%s\n' "$(printf '%s' "$OUTPUT" | tr -s '\n' ' ')"
exit 0
