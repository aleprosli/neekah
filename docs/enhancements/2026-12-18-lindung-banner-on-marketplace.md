# Neekah Lindung banner on the vendor listing, with a Neekah × Putera Empire logo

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
| Vendor listing `/` (and `/en`) | Category tiles, filters, Pilihan Elite, vendor grid | Same, plus a full-width Lindung banner between Pilihan Elite and the grid, first page only |
| Click on the banner | n/a | Opens `/lindung` with `utm_source=neekah`, `utm_medium=banner`, `utm_campaign=putera-empire`, `utm_content=marketplace` |
| Lindung switched off | n/a | No banner, like the menu and footer links |
| Logo | Neekah logos only | `public/img/logo/neekah-x-putera-empire.svg` (for light backgrounds) and `-on-dark.svg` (for dark) |

## Changes
| File | Change |
| --- | --- |
| `resources/views/components/lindung/marketplace-banner.blade.php` | New `x-lindung.marketplace-banner`: a deep maroon card (Putera Empire's gold reads on it) with the logo, eyebrow, headline, one line, "Ketahui lebih lanjut" button. The whole card is the link. Renders nothing while `LindungSettings::isEnabled()` is false. `placement` prop becomes `utm_content`, so the same banner can go elsewhere |
| `resources/views/vendors/index.blade.php` | Banner above the vendor grid when `$vendors->onFirstPage()` |
| `public/img/logo/neekah-x-putera-empire.svg`, `neekah-x-putera-empire-on-dark.svg` | The lockup: Neekah mark and wordmark (outlined from Instrument Sans, so it needs no font), a gold ×, then Putera Empire's own logo from puteraempire.com (`images/brand/pe-logo.png`): its crowned PE shield and its PUTERA EMPIRE lettering side by side. Their PNG is embedded once and shown through two windows, nothing of theirs is redrawn. The banner uses the on-dark version |
| `lang/{ms,en}/lindung.php` | `lindung.promo.eyebrow`, `.cta`, `.logo_alt` |
| `tests/Feature/VendorMarketplaceTest.php` | Banner hidden while Lindung is closed, shown with the logo and the tagged link once open, absent on page 2 |

## Rules
- The headline and the line under it reuse approved wording (`lindung.hero.title`,
  `pages.features.menu.lindung_body`). The new copy (eyebrow, button) makes no takaful claim.
- Shown only while Lindung's public pages are open (Lindung panel → Tetapan), the same switch as
  the Tentang menu and the footer.
- First page of the listing only, so paging through vendors does not show it again and again.
- The UTM tags are picked up by `LeadAttribution` on the first Lindung page, so a lead that came
  from the banner shows its source in the Lindung panel.

## Deploy notes
`npm run build` (committed `public/build`, new Tailwind classes). No migrations, routes or config.
Nothing shows in production until Lindung is switched on there.

## Verification
- `VendorMarketplaceTest`, `FeaturePagesTest`, `LindungPublicPagesTest`: 49 passed.
- Local MySQL: ran the 17 pending Lindung migrations, seeded the Lindung categories, switched
  Lindung on, served with `php artisan serve` and screenshotted `/` in headless Chrome at 1440px
  and 500px wide: the banner sits between the filters and the grid, and its link
  answers 200 on `/lindung`.

## Watch out
- The Putera Empire half is their raster logo. If they send a vector (SVG/AI) or a horizontal
  version, swap it in for a sharper result, and confirm with them that this use of their logo is fine.
- The agency name on the Lindung pages comes from Lindung panel → Tetapan (`agency_name`), not
  from this logo. Keep the two in step.
