# Neekah Lindung strip and card on the vendor listing, with a Neekah × Putera Empire logo

| | |
| --- | --- |
| Type | Enhancement |
| Area | Marketplace (`/`), Neekah Lindung |
| Roles | Guest, Couple, Vendor |
| Branch | `feature/lindung-marketplace-banner` |
| Requested by | Owner |
| Date | 2026-12-18 |

## Request
"Di listing dalam / tu, saya nak letak banner Neekah Lindung, letak logo Neekah X Putera Empire,
boleh buat logo Neekah X Putera Empire juga, dan bila tekan banner tu, redirect ke Neekah Lindung."

## Before → After
| | Before | After |
| --- | --- | --- |
| Vendor listing `/` (and `/en`) | Header, hero ("Cari vendor majlis anda"), categories, filters, grid | Same, plus a thin Lindung pill-shaped strip right under the header, above the hero heading (first page only), and a full Lindung card under the vendor grid, before the page links (every page) |
| Click on the banner | n/a | Opens `/lindung` with `utm_source=neekah`, `utm_medium=banner`, `utm_campaign=putera-empire`, `utm_content=marketplace` |
| Lindung switched off | n/a | No banner, like the menu and footer links |
| Logo | Neekah logos only | `public/img/logo/neekah-x-putera-empire.svg` (for light backgrounds) and `-on-dark.svg` (for dark) |

## Changes
| File | Change |
| --- | --- |
| `resources/views/components/lindung/promo-strip.blade.php` | New `x-lindung.promo-strip`: a deep maroon pill (Putera Empire's gold reads on it) with the logo, the headline (beside the logo from `lg` up, centred under it below that) and a gold "Ketahui lebih lanjut" button (an arrow alone on a phone). The whole pill is the link. Renders nothing while `LindungSettings::isEnabled()` is false. `placement` prop becomes `utm_content`, so the same banner can go elsewhere |
| `resources/views/components/lindung/promo-card.blade.php` | New `x-lindung.promo-card`: the full deep maroon card with the logo, eyebrow, headline, one line and the gold button. On a phone the pieces stack |
| `resources/views/vendors/index.blade.php` | Strip passed into the hero's `top` slot when `$vendors->onFirstPage()`; card after the vendor grid, before `links()` |
| `resources/views/components/vendor-search.blade.php` | Optional `top` slot above the hero heading |
| `public/img/logo/neekah-x-putera-empire.svg`, `neekah-x-putera-empire-on-dark.svg` | The lockup: Neekah mark and wordmark (outlined from Instrument Sans, so it needs no font), a gold ×, then Putera Empire's own logo from puteraempire.com (`images/brand/pe-logo.png`): its crowned PE shield and its PUTERA EMPIRE lettering side by side. Their PNG is embedded once and shown through two windows, nothing of theirs is redrawn. The banner uses the on-dark version |
| `lang/{ms,en}/lindung.php` | `lindung.promo.eyebrow`, `.cta`, `.logo_alt` |
| `tests/Feature/VendorMarketplaceTest.php` | Nothing while Lindung is closed; once open the strip sits above the heading and the card after the vendors, before the page links; page 2 keeps the card but not the strip |

## Rules
- The headlines reuse approved wording (`lindung.hero.title`, `pages.features.menu.lindung_body`).
  The only new copy is the eyebrow and the button, which make no takaful claim.
- Shown only while Lindung's public pages are open (Lindung panel → Tetapan), the same switch as
  the Tentang menu and the footer.
- Above the hero, never between results: a first version sat between the filters and the grid
  and the owner found it got in the way of scrolling through vendors. The strip shows on the
  first page only; the card, at the end of the list, on every page.
- `utm_content` tells them apart: `marketplace` for the strip, `marketplace-bottom` for the card.
- The footer keeps its plain "Neekah Lindung" text link (owner: text, not a banner, in the footer).
- The UTM tags are picked up by `LeadAttribution` on the first Lindung page, so a lead that came
  from the banner shows its source in the Lindung panel.

## Deploy notes
`npm run build` (committed `public/build`, new Tailwind classes). No migrations, routes or config.
Nothing shows in production until Lindung is switched on there.

## Verification
- `VendorMarketplaceTest`, `FeaturePagesTest`, `LindungPublicPagesTest`: 49 passed.
- Local MySQL: ran the 17 pending Lindung migrations, seeded the Lindung categories, switched
  Lindung on, served with `php artisan serve` and screenshotted `/` in headless Chrome at 1440px,
  900px and 500px wide: the strip sits under the header above the heading; the headline runs
  beside the logo at 1440px and under it at 900px and 500px, with an arrow-only button on a phone.
  The card sits between the last vendors and the page links at 1440px and 500px. The link answers
  200 on `/lindung`.

## Watch out
- The Putera Empire half is their raster logo. If they send a vector (SVG/AI) or a horizontal
  version, swap it in for a sharper result, and confirm with them that this use of their logo is fine.
- The agency name on the Lindung pages comes from Lindung panel → Tetapan (`agency_name`), not
  from this logo. Keep the two in step.
