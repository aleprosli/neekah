---
paths:
  - resources/views/components/site/about-menu.blade.php
---

# Site

## Neekah Lindung sits in the Tentang menu outside FeaturePages
Owner, 18 Dec 2026: the Tentang menu (header dropdown and phone sheet, both x-site.about-menu) lists Neekah Lindung in its own "Untuk keluarga" group, linking to route('lindung.index'). Lindung is a separate module with its own landing page, not a /ciri feature page, so it is NOT in App\Support\FeaturePages and has no x-site.feature-page. It shows only while LindungSettings::isEnabled(), the same check as the footer link; public takaful copy must not appear before the agency arrangement and legal review allow it. Menu copy reuses the approved lindung.seo wording. Covered by FeaturePagesTest.
