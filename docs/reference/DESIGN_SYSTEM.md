# Design system

Tokens are in `resources/css/app.css`.

| Token | Value | Use |
|---|---|---|
| `navy` | #051E34 | Dark sections, headings, header |
| `navy-soft` | #03396A | Feature icons, offer banner |
| `orange` | #FF8921 | Buttons, accents |
| `blue` | #0C589D | Carousel arrows, secondary buttons |
| `amber` | #FF9E0D | Review badge, pins |
| `muted` | #5A6F89 | Secondary text |
| Radius | 3px buttons, 8px cards | |

**Fonts:** the previous site uses URW DIN (commercial). The owner has no licence for it, so Barlow and Barlow Condensed (SIL Open Font License) are used. Inter and JetBrains Mono match the original. All are self-hosted.

**Shared pieces:** `layouts/app`, `partials/` (header, menus, footer, bottom bar, quote popup), `components/` (`img`, `icon`, `package-card`), CSS classes `btn-primary`, `btn-outline`, `section-title`, `track`/`slide`/`arrow` (carousels).

## Known differences from the previous homepage

- Substitute heading font, and icons redrawn (not copied)
- Hidden until verified: see `CONTENT_TO_CONFIRM.md`
- Carousels move by arrows or swipe; they do not auto-advance
- Footer adds a Privacy Policy link
- Mega menu side panels are simpler (no per-item icons in Travel Style; About Us and Coach Tour panels share one layout)
- On phones, "Why Choose" and the tour cards stack instead of sliding
- The quote popup and season buttons show phone and email; the forms are not built yet
