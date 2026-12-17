---
name: caligrafy-wiki
description: "Where the authoritative Caligrafy (Quill) docs live, how to read them, and the user's local install"
metadata:
  node_type: memory
  type: reference
  originSessionId: 336a1375-9e83-4c52-a8b6-7045c64049c7
  modified: 2026-10-25T20:43:23.791Z
---

Authoritative docs: Caligrafy Quill wiki https://github.com/caligrafy/caligrafy-quill/wiki (33 pages; read all via `git clone https://github.com/caligrafy/caligrafy-quill.wiki.git`). The older DoryAzar/caligrafy (formerly "mvc") wiki is outdated — user confirmed Quill is the latest (2026-10-25).

Quill-specific facts worth remembering: Docker install via `.bin/caligrafer server start` (dev-box on 8080, phpmyadmin 8077, mysql 3306; APP_ROOT blank; DB_HOST=mysql inside Docker since .env overrides compose env); Caligrafer scaffolds `create` (Vue SFC/Vite), `app` (Vue as library), `bot`, `facedetect`, `ml`; client apps routed via `ClientController` with paths ending in `{appName}` (`/apps/{appName}`, `/bot/{appName}`, `/ml/{appName}`); AI classes `OpenAI` (delegate + commands), `Assistant` (OpenAI assistants, chainable), `Agent` (groq open-source models: delegate/visualize/transcribe/translate).

User's test install: ~/www/myTest (Quill, Docker, ports remapped to 8081/8078/3307 because ~/www/myquill uses 8077/3306). See [[user-works-in-www]].
