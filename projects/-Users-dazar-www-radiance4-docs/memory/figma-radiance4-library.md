---
name: figma-radiance4-library
description: "Radiance 4 Figma library URL, Design Tokens page node, and how it is accessed (Figma MCP connector, read-only)"
metadata:
  node_type: memory
  type: reference
  originSessionId: 86466a9d-8621-4f75-b7e8-bc4d35ecc36b
  modified: 2026-11-04T14:34:55.000Z
---

The Radiance 4 Figma library is https://www.figma.com/design/F8V34zAn43POpRutyAKJ6K/-WORKING--Radiance-4-Software (fileKey `F8V34zAn43POpRutyAKJ6K`). The user confirmed it on 2026-11-04 as the library to work from.

- The Design Tokens page is node `18684:3474`. It holds these frames: Radii, Border Widths, Media Queries, Colors, Font Sizes, Line Heights, Letter Spacings, Font Weights, Font Families, Shadows, Spacing.
- It's reached through the claude.ai Figma connector (mcp.figma.com), connected 2026-11-04.
- Use only the read tools: get_metadata, get_design_context, get_screenshot, get_variable_defs, search_design_system. The connector also has write tools (use_figma, create_new_file, html_to_figma, send_code_to_figma, upload_assets), and those must never be used.
- get_metadata on a whole page goes over the output limit (about 80k characters), so query individual frames or nodes instead.
- Don't start Figma checks or audits unless the user asks. On 2026-11-04 they said to keep the file in context and not run comparisons unprompted.
