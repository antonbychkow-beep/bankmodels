# Prime Encounters

Live site: https://primeencounters.com/ (WordPress, custom theme in `wp-theme/prime-encounters/`).
**Start with [`docs/HANDOVER.md`](docs/HANDOVER.md)**: current state, deployment, access, open tasks. History: [`docs/PROJECT_HISTORY.md`](docs/PROJECT_HISTORY.md).

Below: the original static markup the theme is built from.

## Static markup

Static HTML/CSS/JS for **bankmodels.com**: mobile first (390 px design) with a desktop version.

## Pages
| File | Page |
|---|---|
| `index.html` | Home (mobile design "Variant A · 390", animated) |
| `articles.html` | Articles list (category tabs, "Load more") |
| `luxury-without-ownership.html` | Single article (table of contents, reading progress, related) |

## Structure
```
src/partials/   header, footer, modal, ornament, cards …  → future WP template parts
src/pages/      page sources                               → front-page.php, home.php, single.php
css/style.css   all styles (tokens at the top)
js/main.js      all motion & interactions, vanilla JS, no dependencies
assets/img      photos (optimized JPEG)
assets/svg      logo (used as CSS mask, recolourable), press logos
build.py        assembles src → *.html in the root
```
Edit `src/`, then run `python3 build.py`. Do not edit the root `*.html` by hand.
The build also inserts non-breaking spaces after short words and before dashes, so no short word hangs at the end of a line.

## Motion
- Scroll reveal (`data-reveal`), hero Ken Burns and staggered intro, header that hides on scroll down.
- Ornament line draw and diamond spin; arrow nudge; periodic shine on gold buttons; tap ripple.
- Carousels: swipe and drag with a "peek" hint, counter and progress.
- Accordions with gold line and pulsing dot.
- Stacked "Elite Travel" slider with autoplay segments.
- Testimonials slider; press marquee; pulsing locks on private portfolios.
- Floating-label form with a "Thank you" modal (drawn check and sparkles).
- Skyline shimmer and twinkles in the footer; reading progress bar and TOC on the article page.
- `prefers-reduced-motion` is respected.

## Local preview
```
python3 -m http.server 8000
```
