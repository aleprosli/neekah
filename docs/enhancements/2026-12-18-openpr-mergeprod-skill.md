# #OpenPR syncs main and builds; #MergePROD merges into main

| | |
| --- | --- |
| Type | Enhancement |
| Area | Infrastructure |
| Roles | Developers (agents working in this repo) |
| Branch | `enhancement/openpr-mergeprod-skill` |
| Requested by | Owner |
| Date | 2026-12-18 |

## Request
"Bila ada openPR, mergePROD, dia akan bantu tarik latest master dan settlekan conflict. Kalau
openPR dia akan openPR, tapi kalau mergePROD dia akan bantu merge." Plus: always run the build,
modelled on how HereSell and Herepay run `#OpenPR`.

## Before → After
| | Before | After |
| --- | --- | --- |
| `#OpenPR` | Opened a PR from the branch as it was; `npm run build` only when Blade/Vue/CSS changed | Merges the latest `origin/main` in first, settles conflicts, always builds and commits `public/build`, then opens the PR |
| Merging | No token; a separate request every time | `#MergePROD` does everything `#OpenPR` does, then merges the PR into `main` with a merge commit |
| Deploying | Separate request | Still a separate request (unless auto-deploy from PR #23 is merged, in which case the skill watches the run) |

## Changes
| File | Change |
| --- | --- |
| `.claude/skills/neekah-pr/SKILL.md` | New skill: preconditions, merge `origin/main` + conflict table per path, production build with manifest check, push, PR creation, pre-merge checks and `gh pr merge --merge` |
| `.gitignore` | Ignores `/.claude/worktrees/`: Tailwind v4 was scanning the agent worktrees (other branches' views) and shipping their classes in the production CSS |
| `public/build` | Rebuilt without the worktree classes |
| `CLAUDE.md`, `AGENTS.md` | `#OpenPR` section now covers `#MergePROD` and points at the skill; build is always run |

## Rules
- Sync with `git merge origin/main`, never rebase or force-push.
- `public/build` conflicts are never hand-merged: take main's, rebuild, stage with `git add -A`.
- A conflict where both sides changed the same business rule stops and asks the owner.
- `#MergePROD` merges only when the PR is open, not a draft, `MERGEABLE`, checks pass, and its
  head equals the commit that was built and tested. Branch is kept, no `--admin`.
- No AI attribution in commits, merge commits or PRs.

## Deploy notes
None. Tooling only.

## Verification
Shipped through the skill's own `#MergePROD` flow. `npm run build` passed and printed `manifest OK`.
Before the `.gitignore` fix the build added worktree-only classes such as `-skew-x-12`
(found only in `.claude/worktrees/*/resources/views/customer/dashboard.blade.php`). After the fix the
CSS differs from main's only by a few classes from compiled views in `storage/framework/views`,
which `resources/css/app.css` sources on purpose.

## Watch out
Once PR #23 (auto-deploy on push to `main`) merges, `#MergePROD` deploys to production by
itself. The skill already checks `.github/workflows/` on `origin/main` for that.
