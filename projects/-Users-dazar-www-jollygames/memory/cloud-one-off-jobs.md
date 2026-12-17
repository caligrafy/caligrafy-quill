---
name: cloud-one-off-jobs
description: "Running a one-time capability on Caligrafy Cloud (no SQL access): a schedule.php job with a cron minutes ahead, not a never-due date"
metadata:
  node_type: memory
  type: reference
  originSessionId: b46a829d-efbc-46dd-9b08-d950674272c2
  modified: 2026-12-04T23:54:01.759Z
---

Caligrafy Cloud has no SQL or shell access; a one-off task (like purge_game_days on 2026-12-04) runs as a schedule.php job.
Cloud drops a job whose cron has no next run within its window (Feb 31, Feb 29 both showed `next -`), and
`cloud jobs <app> run <job>` then silently does nothing. What worked: a cron a few minutes ahead (`50 23 4 12 *`),
deploy, wait for it (history `ok`), then remove the job and deploy again. A queue `error` with exit 143 right after a
deploy is just the restart.
