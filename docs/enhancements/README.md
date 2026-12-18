# Enhancements

One file per improvement to something that already exists: what was asked, before → after,
the files touched and what to watch out for.
Written with the `neekah-change-docs` skill (`.claude/skills/neekah-change-docs/SKILL.md`).
Newest first.

| Date | Doc | Summary | Branch |
| --- | --- | --- | --- |
| 2026-12-18 | [Neekah Lindung strip and card on the vendor listing](2026-12-18-lindung-banner-on-marketplace.md) | Neekah × Putera Empire strip above the hero and card before the page links on `/`, linking to `/lindung` with UTM tags, while Lindung is open | `feature/lindung-marketplace-banner` |
| 2026-12-18 | [Neekah Lindung in the Tentang menu](2026-12-18-lindung-in-about-menu.md) | "Untuk keluarga" group with Neekah Lindung in the header dropdown and phone sheet, while Lindung is open | `feature/about-lindung-page` |
| 2026-12-18 | [Every push to main deploys neekah.my automatically](2026-12-18-auto-deploy-on-push-to-main.md) | GitHub Actions runs `~/bin/deploy-neekah` over a forced-command SSH key on every push to `main` | `ci/auto-deploy` |
| 2026-12-18 | [#OpenPR syncs main and builds; #MergePROD merges into main](2026-12-18-openpr-mergeprod-skill.md) | New `neekah-pr` skill: pull latest main, settle conflicts, always build, open or merge the PR | `enhancement/openpr-mergeprod-skill` |
| 2026-11-24 | [Admin Telegram chat hears about every payment](2026-11-24-telegram-payment-alerts.md) | Paid Kenangan, Pro, boost and booking payments post to the admin Telegram chat | `feature/telegram-payment-alerts` |
