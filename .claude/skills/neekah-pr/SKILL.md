---
name: neekah-pr
description: 'Ship a Neekah branch when the user invokes #OpenPR or #MergePROD (also typed as "openPR" / "mergePROD"). Both first pull the latest origin/main into the branch, settle any merge conflicts, run the production build (npm run build, public/build is committed) and push. #OpenPR then opens the pull request into main; #MergePROD also merges it into main, which is what production runs. Requests to copy, explain or edit this workflow do not trigger it.'
---

# Neekah #OpenPR / #MergePROD

Adapted from HereSell's `open-pr` skill and Herepay's `#OpenPR` workflow, for
`aleprosli/neekah`, whose base branch is `main`.

| Token | Authorizes | Never authorizes |
| --- | --- | --- |
| `#OpenPR` | Commit the branch's own work, merge `origin/main` into it, resolve conflicts, build, push the branch, open the PR | Merging, deploying |
| `#MergePROD` | Everything `#OpenPR` does, then merge the PR into `main`, which GitHub Actions deploys to production on its own | A manual `ssh ubuntu@43.159.61.13 '~/bin/deploy-neekah'` (only if the Actions run fails and the user asks) |

A quoted example, or a request to copy, install, explain or update this workflow, is not an
invocation. `#MergePROD 27` (a PR number) or `#MergePROD feature/x` (a branch) targets that PR
instead of the current branch.

Run the steps in order. If one fails, stop and report the exact blocker: never force-push,
never `--admin` past a protection, never switch GitHub identity, never discard work.

## 1. Preconditions

1. `git remote get-url origin` must point to `aleprosli/neekah`. `git fetch origin --prune`.
2. Resolve the branch. With an explicit PR number, `gh pr view <n> --json headRefName,state,baseRefName`
   and switch to that branch (`git switch <head>`; it must be clean to switch). Stop if the
   branch is `main` or HEAD is detached; on `main` with `#MergePROD` and no target, list
   `gh pr list --state open` and ask which one.
3. `git status --porcelain`. Split what you see into:
   - **this branch's own work** (files from this task / this feature): commit it now with a
     plain outcome-focused message;
   - **unrelated local edits** (for example `.claude/worktrees/`): leave them uncommitted,
     unstaged and untouched, and name them in the final report. If a tracked unrelated edit
     would block the merge, stop and ask; do not stash it silently.
4. `vendor/bin/pint --dirty --format agent` if PHP changed, and commit the result.
5. Confirm a change doc is in `git diff origin/main...HEAD --stat` under `docs/bugs/`,
   `docs/features/` or `docs/enhancements/` (skill `neekah-change-docs`). If code changed and
   there is none, write it first, add its README row and commit it.

## 2. Pull the latest main and settle conflicts

Merge, do not rebase: the branch may already be pushed and history uses merge commits.

```bash
git fetch origin
git merge --no-ff --no-edit origin/main
```

Already up to date → go to step 3. Conflicts → list them with
`git diff --name-only --diff-filter=U` and resolve file by file. Before editing a file, read
both sides and why they changed:
`git log --oneline $(git merge-base HEAD origin/main)..origin/main -- <file>` and the same
for `HEAD`. The goal is a result that keeps **both** intents, never "ours wins".

| Path | How to resolve |
| --- | --- |
| `public/build/**` | Never hand-merge hashed assets or `manifest.json`. `git checkout --theirs -- public/build`, then step 3 rebuilds from the merged sources and stages the result. |
| `docs/*/README.md` | Keep every row from both sides, newest first. |
| `docs/features/<slug>.md` | Keep both sides' content and both History entries, in date order. |
| `lang/ms/*`, `lang/en/*` | Keep both sides' keys; a key both sides changed: keep main's unless the branch's change is the point of the branch. Check no key is now duplicated. |
| `routes/*.php` | Keep both route sets; afterwards `php artisan route:list --except-vendor` must load and show no duplicate names. |
| `.ai/rules/*.md` | Keep both sections. |
| `composer.lock`, `package-lock.json` | Take `origin/main`'s lock (`git checkout --theirs`), then if the branch changed `composer.json` / `package.json` run `composer update --lock` / `npm install` so the branch's own packages are re-resolved. Never add or upgrade a package beyond what the branch already had. |
| `database/migrations/**` | Rarely textual. Check both sides don't create or alter the same table/column, and that long index names stay short (`.ai/rules/migrations.md`). |
| App code (PHP, Blade, Vue, JS, CSS) | Combine both changes by hand. If both sides changed the same behaviour in ways that cannot both hold (a business rule, a price, a copy decision), stop and ask the user, showing both versions in a few lines each. |

After the last file:

```bash
git diff --name-only --diff-filter=U        # must be empty
git grep -nE '^(<<<<<<<|=======|>>>>>>>)( |$)' -- . ':!public/build' # must be empty
```

`php -l` every resolved PHP file, `vendor/bin/pint --dirty --format agent`, then run the
tests that cover the conflicted files (`php artisan test --compact <files>` or `--filter`).
Do the build (step 3) before concluding the merge, then `git add` the resolved files and
`git commit --no-edit`.

## 3. Production build (always)

`public/build` is committed and is exactly what production serves; the server does not build.
Tailwind v4 scans Blade, PHP and Vue, so a class change anywhere can change the CSS. Build on
every `#OpenPR` and `#MergePROD`, after the merge from main, even when no frontend file seems
to have changed:

```bash
rm -f public/hot   # a stale dev-server marker makes Laravel load assets from Vite instead
npm run build
node -e 'const m=require("./public/build/manifest.json"),fs=require("fs");const miss=Object.values(m).flatMap(e=>[e.file,...(e.css||[])]).filter(f=>!fs.existsSync("public/build/"+f));if(miss.length){console.error("MISSING",miss);process.exit(1)}console.log("manifest OK")'
git add -A public/build
git status --porcelain public/build
```

- The build must exit 0 and the manifest check must print `manifest OK`. A build failure is a
  blocker: fix it if it comes from this branch or the merge, otherwise stop and report.
- `git add -A` also stages the deleted old hashed files; that is intended.
- Tailwind v4 scans every file git does not ignore. `/.claude/worktrees/` (agent worktrees, other
  branches' copies of the views) must stay in `.gitignore`, or their classes leak into the
  production CSS. `resources/css/app.css` also excludes `docs/`, `.ai/`, `.claude/` and root `*.md`
  with `@source not`, for the same reason. If the CSS changes on a branch that touched no view,
  find out why before committing.
- If `public/build` changed, commit it (`Rebuild assets`) or fold it into the merge commit.
  The tree must end with no uncommitted change under `public/build`.

## 4. Push

```bash
git push -u origin HEAD
```

Never force-push. If the push is rejected because the remote branch moved, `git fetch`,
merge `origin/<branch>` the same way as step 2, rebuild, and push again; if it still diverges,
stop and report.

## 5. Open the pull request (both tokens)

1. `gh pr list --head <branch> --base main --state open --json number,url`: if one exists, use
   it (update its description if the branch changed a lot) instead of creating a duplicate.
2. `gh auth status` and `gh api user --jq '.login + " " + .type'` must show `aleprosli User`.
   Anything else (bot, app, another account): stop before pushing or creating, and ask the
   user to run `! gh auth login` with their own account.
3. Title: concise and outcome-focused (no prefix). Body, supported strictly by
   `git log origin/main..HEAD` and `git diff origin/main...HEAD`, written to a temp file in the
   scratchpad and passed with `--body-file`:
   - a short plain paragraph: the problem, why it mattered, the overall result;
   - a compact bullet summary of the outcomes;
   - root causes / previous behaviour as a numbered list when several contributed;
   - a component-by-component breakdown of the meaningful behaviour changes;
   - verification actually observed (test runs, the build, screenshots). Never claim a check
     that was not run; if nothing was, say so;
   - a short manual-check list and the deploy notes that genuinely apply: migrations,
     `route:cache` / `config:cache` (production caches both, `.ai/rules/routes.md`),
     `neekah:robots`, settings to switch on, queues or schedules;
   - a link to the change doc by repo path;
   - when step 2 resolved conflicts, one line naming the files and how they were settled.
4. `gh pr create --base main --head <branch> --assignee aleprosli --title ... --body-file ...`,
   then `gh pr view --json url,author,baseRefName,headRefName` to confirm.

No AI attribution anywhere: no `Co-Authored-By` trailer, no "Generated with" line, in the
title, body, commits, merge commits or metadata.

`#OpenPR` ends here: report the PR link, what was merged in from main and how conflicts were
settled, the build result, the tests run, and the local edits left out.

## 6. Merge into main (`#MergePROD` only)

Merging `main` is merging production code. Check before merging:

1. `gh pr view <n> --json state,isDraft,mergeable,mergeStateStatus,baseRefName,headRefOid`:
   state `OPEN`, not a draft, base `main`, `mergeable` = `MERGEABLE`, and `headRefOid` equal to
   local `git rev-parse HEAD` (what you built and tested is what merges). `UNKNOWN` mergeable:
   wait a few seconds and ask again. `CONFLICTING` or `BEHIND`: back to step 2.
2. `gh pr checks <n>`: every check passed. "no checks reported" is fine (the repo has no CI
   yet). A failing or pending check is a blocker: report it, do not merge.
3. The tests covering the change were run in this task and pass (run them now if not). If a
   migration is in the diff, also run `tests/Feature/MigrationIdentifierLengthTest.php`.
4. The build from step 3 is committed (`git status --porcelain public/build` empty).

Then merge with a merge commit, as every earlier PR was, and keep the branch:

```bash
gh pr merge <n> --merge
```

No `--admin`, no `--squash`/`--rebase`, no `--delete-branch`, no custom subject or body with
attribution. Afterwards:

1. `gh pr view <n> --json state,mergeCommit` must show `MERGED`; note the merge commit.
2. `git fetch origin`; `git switch main && git pull --ff-only` when the working tree allows it
   (unrelated untracked files are fine); otherwise stay on the branch and say so.
3. Deploy:
   - If `origin/main` has a deploy workflow in `.github/workflows/` (`deploy.yml`, live since 18 Dec 2026), the
     merge already started a deploy: `gh run list --branch main --limit 3`, watch it with
     `gh run watch <id>` and report the outcome.
   - Otherwise the merge did **not** reach production. Do not deploy unless the user asked
     for it in the same message. Give the deploy command
     (`ssh ubuntu@43.159.61.13 '~/bin/deploy-neekah'`) with the deploy notes from the change
     doc and the PR (migrations, `route:cache`, `config:cache`, anything to switch on), and ask.
   - After any deploy, check a NEW route or page from this change, not just the home page.

Report: PR link and merge commit, what came in from main and how conflicts were settled, build
and test results, the deploy status, and the local edits left out.
