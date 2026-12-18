# Bug fixes

One file per fix: what broke, why, how it was fixed, and any production data repair.
Written with the `neekah-change-docs` skill (`.claude/skills/neekah-change-docs/SKILL.md`).
Newest first.

| Date | Doc | Summary | Branch |
| --- | --- | --- | --- |
| 2026-12-18 | [Lindung migrations stopped the production deploy: index name too long for MySQL](2026-12-18-lindung-migration-index-name-too-long.md) | Generated composite index name was 67 chars, MySQL allows 64; SQLite tests never caught it | `fix/lindung-migration-index-name` |
| 2026-11-24 | [Recording a manual Kenangan purchase no longer ends in a 500](2026-11-24-kenangan-manual-purchase-500.md) | Flash message read a `tier` the Payment does not have; purchase was saved before the crash | `fix/kenangan-manual-purchase-500` |
