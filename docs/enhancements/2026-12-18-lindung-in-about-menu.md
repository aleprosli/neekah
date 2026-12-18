# Neekah Lindung in the Tentang menu

| | |
| --- | --- |
| Type | Enhancement |
| Area | Public site |
| Roles | Guest, Couple, Vendor |
| Branch | `feature/about-lindung-page` |
| Requested by | Owner |
| Date | 2026-12-18 |

## Request
"Dekat tab Tentang, nak tambah section Neekah Lindung juga."

## Before → After
| | Before | After |
| --- | --- | --- |
| Tentang dropdown (header) | Tentang Neekah, Cara Ia Berfungsi, "Untuk pengantin", "Untuk vendor" | Same, plus an "Untuk keluarga" group with Neekah Lindung |
| Tentang sheet (phone bottom bar) | Same lists as the dropdown | Same, plus Neekah Lindung |
| Lindung switched off | Footer hides its link | Menu hides it too |

## Changes
| File | Change |
| --- | --- |
| `resources/views/components/site/about-menu.blade.php` | New `data-about-lindung` block: "Untuk keluarga" heading and one item (shield icon, `lindung.name`, tagline) linking to `route('lindung.index')`. Shown only while `LindungSettings::isEnabled()` |
| `lang/{ms,en}/pages.php` | `pages.features.menu.families` ("Untuk keluarga" / "For families") and `pages.features.menu.lindung_body` ("Fahami takaful, bincang dengan perunding" / "Understand takaful, talk to a consultant") |
| `tests/Feature/FeaturePagesTest.php` | Lindung is missing from the menu while closed, and in both the dropdown and the phone sheet once open |
| `.ai/rules/site.md` | Rule: Lindung sits in the menu outside `FeaturePages` |

## Rules
- Lindung is a module of its own with its own landing page (`/lindung`), not a `/ciri` feature page, so it is not in `App\Support\FeaturePages`. It does not appear in the About "Terokai Neekah" grid or the explore rows.
- It follows the same switch as the footer link: Lindung panel → Tetapan → enabled. Takaful copy must not be public before the agency arrangement and legal review allow it.
- The tagline reuses the approved wording of the Lindung SEO title. No new takaful claim.

## Deploy notes
`npm run build` (committed `public/build`). No migrations, routes or config. Auto-deploys on merge to `main`.

## Verification
- `FeaturePagesTest`, `LandingPageTest`, `LindungPublicPagesTest`: 31 passed.
- Rendered `/ciri/marketplace` and `/en/ciri/marketplace` locally on a throwaway SQLite database with Lindung on: the block appears twice (dropdown and phone sheet), the English menu says "For families", and the link goes to `/en/lindung`.
- Not checked visually in a browser (the browser extension was not connected).

## Watch out
If Lindung ever gets a `/ciri/lindung` page, move it into `FeaturePages` and drop this block, so it is listed once.
