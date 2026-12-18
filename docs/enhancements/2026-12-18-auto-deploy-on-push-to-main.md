# Every push to main deploys neekah.my automatically

| | |
| --- | --- |
| Type | Enhancement |
| Area | Infrastructure |
| Roles | Developers |
| Branch | `ci/auto-deploy` |
| Requested by | Owner |
| Date | 2026-12-18 |

## Request
"Bila diorang push masuk master, pipeline action tu terus jalan dan tarik dalam server": the team
should not have to SSH in to deploy after a merge.

## Before → After
| | Before | After |
| --- | --- | --- |
| Deploy | Someone ran `ssh ubuntu@43.159.61.13 '~/bin/deploy-neekah'` by hand after merging | GitHub Actions runs the same script on every push to `main`, or by hand from *Actions → Deploy → Run workflow* |
| `#MergePROD` | Merged, then asked whether to deploy | Merging is the deploy; the skill watches the Actions run |

## Changes
| File | Change |
| --- | --- |
| `.github/workflows/deploy.yml` | On push to `main` (and `workflow_dispatch`), SSHes to the server with a deploy key and a pinned host key. One deploy at a time (`concurrency: deploy-production`, no cancelling) |
| `resources/css/app.css` | `@source not` for `docs/`, `.ai/`, `.claude/` and root `*.md`: Tailwind was shipping classes that only appear in notes (`-skew-x-12` from a change doc, `text-gray-900` and others from the Tailwind skill). Checked that none of the six dropped classes is used in `resources/`, `app/`, `lang/`, `config/`, `routes/` or compiled views |
| `public/build` | Rebuilt |
| `CLAUDE.md`, `AGENTS.md`, `.claude/skills/neekah-pr/SKILL.md` | Say that a push to `main` goes live, and that the manual SSH deploy is only the fallback |

## Server and GitHub setup (done 18 Dec 2026, outside the repo)
- `/home/ubuntu/.ssh/authorized_keys` on the server has a dedicated ed25519 key
  (`github-actions-deploy@neekah`) prefixed with `restrict,command="/home/ubuntu/bin/deploy-neekah"`:
  whatever the client asks for, it can only run the deploy script, with no shell, PTY or forwarding.
  A backup of the previous file sits next to it (`authorized_keys.bak-*`).
- GitHub environment `production` holds the secrets `DEPLOY_HOST`, `DEPLOY_SSH_KEY` and
  `DEPLOY_KNOWN_HOSTS` (the server's host keys, so the runner never trusts an unknown host).
  The private key exists only in that secret.
- `~/bin/deploy-neekah` (server, not in the repo): flock so deploys never overlap, refuses a dirty
  tree, `git merge --ff-only origin/main`, `composer install --no-dev`, DB backup to `~/backups`
  only when migrations are pending, `migrate --force`, `neekah:robots`, `optimize` (config, routes,
  views, events), restarts `neekah-worker:*`, and fails the job when `/up` is not 200.

## Rules
- Anything merged or pushed to `main` goes live within a minute or two. Work on a branch and go
  through a PR (`#OpenPR`, `#MergePROD`).
- `public/build` is not built on the server or in Actions: it must be built and committed on the
  branch (the `neekah-pr` skill does it).
- To rotate the key: generate a new one, replace the line in `authorized_keys`, update
  `DEPLOY_SSH_KEY`. To pause auto-deploy: disable the Deploy workflow under Actions.

## Deploy notes
Merging this branch is the first automatic deploy.

## Verification
The secrets are listed in the `production` environment (`gh secret list --env production`), and
the owner's own SSH access still works after the key was added. The first Actions run is the
end-to-end check.

## Watch out
- The workflow does not run tests before deploying. The branch's tests are run locally before merge.
- SSH on the server is open to any IP (ufw `OpenSSH ALLOW Anywhere`), which GitHub's runners need
  since their IPs change.
