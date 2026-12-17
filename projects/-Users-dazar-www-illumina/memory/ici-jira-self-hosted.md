---
name: ici-jira-self-hosted
description: "Illumina's Jira and Confluence are self-hosted, so Spark's Atlassian Cloud MCP can't reach them"
metadata:
  node_type: memory
  type: reference
  originSessionId: da96703a-1d57-44db-81ed-5e0ca003a91e
  modified: 2026-11-04T18:40:37.386Z
---

Illumina runs Jira and Confluence as local, self-hosted instances (for example confluence.illumina.com). Spark's `plugin:spark:atlassian` server only supports Atlassian Cloud, so signing in through /mcp doesn't help.

To get a ticket or page, ask the user to paste it or export it. Another option is a personal access token stored locally by the user; never paste one into chat.

The unread "ICI User Needs by Tier" Confluence page is linked from the VOC deck. See [[ici-redesign-project]].
