---
name: plan
description: "Turns an idea for an app into a short Caligrafy plan the person can approve: the app's name, its tables, its capabilities, who may do what, how people sign in, its pages and its sample data. Planning only: it writes no code and changes no file."
when_to_use: The person describes an app they want ("I want an app where...", "an app for my team that...") and Caligrafy is mentioned or the folder holds a Caligrafy project, or the person asks for a plan of a Caligrafy app.
---

# Describe it. Approve it. Ship it.

This skill is the first step, **describe it**: the idea becomes a plan the person reads and approves. It writes no code
and changes no file. Building the plan is the next step, **approve it**, and putting it online the last, **ship it**:
both happen inside a Caligrafy project, where the project's own plugin does them.

If the idea is missing, ask for it in a sentence or two: who uses the app, and what they do with it.

## Keep it small and finished

A working first version online beats a big plan. Aim for 1 to 3 tables, 4 to 12 capabilities and one page per main
table. Leave out what the idea does not ask for.

## The plan

Show the plan as tables, with these parts.

| Part | Decide |
| --- | --- |
| Name | 3 to 30 lowercase letters, digits and dashes, starting with a letter. It also names the app's address online. |
| Tables | Each table, its columns and their types, and the links between tables. |
| Capabilities | One per action: list, get, create, update and delete for each table, plus the actions the idea needs (mark as read, rate, invite). For each one: what it does, whether it only reads or deletes, and its scope, such as `books:read` or `books:write`. |
| Who may do what | By default anyone can read and people who signed up change things. Making everything public suits a demo only: say that online anyone could then change or delete the data. |
| How people sign in | A username by default. When the app is for the public, or the person asks, their email address. |
| Pages | One page per main table: a form, the list with its actions, and an empty state. The home page opens the main one. A list that can pass 20 records gets a search, quick filters and pages of 20. |
| Sample data | 3 to 6 invented rows, so the app is not empty. Never a real person's data. |

Add these parts only when the idea asks for them:

- **Slow work** (a call to an AI service, an email to many people, a report): the page's capability hands the work to a
  background job.
- **Payments, AI, web push, passkeys or the assistant**: name each optional feature the app needs.
- **An assistant** ("ask the app", "a home that shows what needs me"): Snap Cards and the assistant. Say that it needs
  an Anthropic account to understand free text.
- **Work on a timer and alerts** ("every morning", "remind me", "alert me when"): each scheduled job, when it runs, and
  each notification, who gets it and how.

## End the plan

Say in one or two sentences what happens once the person approves: the app is built once, checked on every channel
(pages, REST, AI assistants over MCP), then put online at its own address, with the person approving sign-ins in their
browser and nothing paid without their yes.

Then wait for their OK or their changes. A change gives a new version of the plan, shown again in full.

## When the folder holds no project

The plan is still useful: show it. To build it, the person starts a project as the Quickstart with Claude on the
Caligrafy wiki explains, opens Claude Code in that project, and gives the approved
plan to the project's plugin there.
