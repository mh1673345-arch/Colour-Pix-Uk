# D1 — Brand Direction

**Status:** Proposed for approval (Phase 2 acceptance criterion 1)
**Supersedes:** the cyan/blue/purple accent system in `src/index.css` (audit finding F1)

---

## 1. Positioning

Colourpix sells printed packaging to businesses that are putting their own brand into a customer's hands. The buyer is rarely a packaging specialist — they are a founder, brand manager or operations lead who needs to be confident about three things before they will spend: **will it look right, will it arrive when promised, and what exactly am I paying for.**

The design system exists to answer those three questions faster than a competitor's does.

**Brand character:** a specialist manufacturer, not a marketplace. Precise, materially honest, unhurried. Confidence comes from showing specifications and real work, never from superlatives.

**What this rules out:** gradient tech aesthetics, countdown urgency, "trusted by thousands" bars without named permission, stock photography of other companies' packaging, and any claim about speed, origin or recyclability that is not verified.

## 2. Colour

Phase 1 §7 specifies warm paper backgrounds, ink-charcoal type, restrained muted-green accents, and stone material tones. The palette below implements exactly that. The existing paper and ink values are retained for continuity; only the accent system changes.

### Light (primary)

| Token | Value | Role |
|---|---|---|
| `--paper` | `#FAF8F3` | Page background. Warm ivory, near-identical to the existing `#faf9f6`. |
| `--paper-dim` | `#F2EEE5` | Recessed sections, table headers, inactive tabs. |
| `--card` | `#FFFFFF` | Product cards, panels, inputs. |
| `--line` | `#E4DFD4` | Hairlines, dividers, input borders. |
| `--ink` | `#1A1917` | Primary text, headings. Slightly warm charcoal. |
| `--ink-soft` | `#46443F` | Body text in dense blocks, secondary headings. |
| `--muted` | `#6E6B63` | Captions, helper text, metadata. |
| `--accent` | `#3F6B52` | Muted green. Primary buttons, links, active states, focus rings. |
| `--accent-deep` | `#2E5240` | Hover and pressed states. |
| `--accent-wash` | `#EAF0EB` | Selected option fills, quiet informational panels. |
| `--stone` | `#8A8578` | Material tone. Specification labels, die-line illustration strokes. |
| `--stone-wash` | `#EDEAE2` | Material swatch backgrounds, image placeholder fills. |

### Status colours

Kept deliberately narrow and warm so they read as part of the palette rather than as system chrome.

| Token | Value | Role |
|---|---|---|
| `--ok` | `#3F6B52` | Approved, received, complete. Same green as the accent — success is the brand's resting state. |
| `--attention` | `#8A5A1E` | Awaiting customer action, changes requested. Warm amber-brown. |
| `--problem` | `#9B3A2B` | Validation failure, preflight rejection, expired quote. |
| `--info` | `#3A5A6B` | Neutral process information: under review, in production. |

### Dark

Published pages and the prototype render in the viewer's theme, so the system defines a full dark set. Roles are preserved; the green lightens to hold contrast on dark ground.

| Token | Value |
|---|---|
| `--paper` | `#171613` |
| `--paper-dim` | `#1F1E1A` |
| `--card` | `#201F1B` |
| `--line` | `#332F28` |
| `--ink` | `#F2EFE8` |
| `--ink-soft` | `#C9C4B8` |
| `--muted` | `#938E82` |
| `--accent` | `#7FAE8E` |
| `--accent-deep` | `#9CC4A8` |
| `--accent-wash` | `#23302A` |
| `--stone` | `#9A9486` |

### Measured contrast

Computed with the WCAG 2.x relative-luminance formula against the token each pair actually renders on, 17 October 2026. Every pair in use is listed, including the status chips, which an earlier draft of this table omitted.

**Light**

| Pair | Ratio | Standard |
|---|---|---|
| `--ink` on `--paper` | 16.55:1 | AAA |
| `--ink-soft` on `--paper` | 9.16:1 | AAA |
| `--accent` on `--card` | 6.11:1 | AA |
| `--accent` on `--paper` | 5.76:1 | AA — links, labels, focus rings |
| `--paper` on `--accent` | 5.76:1 | AA — primary button text |
| `--muted` on `--paper` | 5.01:1 | AA — captions and metadata only |
| `--muted` on `--paper-dim` | 4.60:1 | AA — captions and metadata only |
| `--ok` on `--ok-wash` | 5.29:1 | AA — chip text |
| `--attention` on `--attention-wash` | 5.17:1 | AA — chip text |
| `--problem` on `--problem-wash` | 5.95:1 | AA — chip text |
| `--info` on `--info-wash` | 6.34:1 | AA — chip text |
| `--accent` on `--accent-wash` | 5.29:1 | AA — selected option text |
| `--ink-soft` on `--stone-wash` | 8.09:1 | AAA — image-placeholder text |

**Dark**

| Pair | Ratio | Standard |
|---|---|---|
| `--ink` on `--paper` | 15.76:1 | AAA |
| `--ink-soft` on `--paper` | 10.40:1 | AAA |
| `--accent` on `--paper` | 7.19:1 | AAA |
| `--accent` on `--card` | 6.56:1 | AA |
| `--paper` on `--accent` | 7.19:1 | AAA — primary button text |
| `--muted` on `--paper` | 5.54:1 | AA — captions and metadata only |
| `--ok` on `--ok-wash` | 5.46:1 | AA |
| `--attention` on `--attention-wash` | 6.58:1 | AA |
| `--problem` on `--problem-wash` | 5.96:1 | AA |
| `--info` on `--info-wash` | 6.67:1 | AA |

### Two rules this measurement produced

1. **`--muted` is for captions and metadata only.** At 5.01:1 on `--paper` and 4.60:1 on `--paper-dim` it clears AA, but with little margin. It is never used for body copy, form labels, or anything a buyer needs in order to complete a purchase.
2. **`--muted` is not permitted on `--stone-wash`.** The pair measures **4.43:1** and fails AA. Material-toned surfaces take `--ink-soft` (8.09:1) instead. This caught a real failure in the image-placeholder component, where caption text sat on a stone-wash fill; hierarchy there is now carried by weight and letter-case rather than by lightening the colour.

### Rules

1. Green is a **signal**, not a surface. It appears on primary actions, links, focus rings and selected states. It is never a hero background or a section fill.
2. No gradients anywhere in the system. The `.text-gradient`, `.bg-accent-gradient` and `.border-gradient` utilities are removed.
3. Material tones (`--stone`, `--stone-wash`) carry packaging texture — swatches, die-line drawings, specification panels. They never carry interactive meaning.
4. Status colour is always paired with text and, where it conveys state, an icon. Colour alone never carries meaning (WCAG 1.4.1).

## 3. Typography

Retained from the existing project, since it already matches the Phase 1 direction.

| Role | Family | Usage |
|---|---|---|
| Display | **Fraunces** | `h1`, `h2`, selected `h3`, pull quotes. Optical sizing, weight 500–600. Used sparingly — editorial headings, not UI. |
| Interface | **Manrope** | Navigation, body copy, product specifications, forms, tables, buttons, all data. Weights 400/500/600/700. |
| Numeric | **Manrope**, tabular figures (`font-variant-numeric: tabular-nums`) | Prices, quantities, dimensions, order totals, any column of aligned numbers. |

**Hosting:** both families must be **self-hosted** as WOFF2 with `font-display: swap`, not loaded from Google Fonts. The existing project imports from `fonts.googleapis.com`, which adds a third-party dependency and a GDPR consideration (the request discloses visitor IPs to Google). This matches readiness report REC-P1-03, which already requires removing the external image CDN.

**In the prototype:** fonts render as system fallbacks (Georgia for display, system sans for interface) because the published page cannot load external fonts. Weight, scale and rhythm are accurate; letterforms are not. Judge the hierarchy, not the typeface.

### Scale

A 1.25 ratio, rounded to whole pixels, capped at ten steps.

| Step | Size / line-height | Use |
|---|---|---|
| `display-xl` | 60 / 64 | Homepage hero only |
| `display-l` | 48 / 54 | Page `h1` |
| `display-m` | 38 / 44 | Section `h2` |
| `title-l` | 30 / 38 | Card group headings, PDP product name |
| `title-m` | 24 / 32 | Panel headings, `h3` |
| `title-s` | 20 / 28 | Sub-panel, configurator step labels |
| `body-l` | 18 / 30 | Lead paragraphs, industry page body |
| `body` | 16 / 26 | Default body, form inputs |
| `body-s` | 14 / 22 | Specification tables, helper text, captions |
| `label` | 12 / 16, 600 weight, 0.08em tracking, uppercase | Eyebrow labels, specification keys, status chips |

Mobile reduces `display-xl` to 38, `display-l` to 32 and `display-m` to 26. Body sizes do not change.

## 4. Spacing, radius, elevation

- **Spacing:** 4px base — 4, 8, 12, 16, 24, 32, 48, 64, 96. No arbitrary values.
- **Radius:** `4px` inputs and chips, `8px` cards and buttons, `16px` large media panels, `999px` pills only. Nothing fully rounded except pills and avatars.
- **Elevation:** one shadow, used rarely — `0 1px 2px rgba(26,25,23,.04), 0 8px 24px -12px rgba(26,25,23,.10)`. Structure comes from hairlines and background steps, not stacked shadows. Dropdowns and modals may use it; cards at rest may not.
- **Borders:** `1px solid var(--line)` is the default separator. Focus rings are `2px solid var(--accent)` with a `2px` offset.

## 5. Photography and mockup art direction

Every image slot in the designs is one of three kinds, and each is labelled in the handoff.

1. **Material close-up** — board edge, fold, foil, emboss, soft-touch texture. Raking light, shallow depth of field. Proves finish quality. 1600×1200, 4:3.
2. **Product in context** — a finished box with real printed artwork, photographed on a neutral stone or paper surface. No lifestyle models, no desk props. 1600×1200, 4:3.
3. **Structural diagram** — flat die-line drawing, `--stone` strokes on `--paper`, dimension callouts. Vector, not photography. Carries the specification content that photography cannot.

**Constraints:**

- Real Colourpix production only. The current Pexels stock imagery (F2) cannot ship: it shows other companies' packaging and cannot evidence Colourpix capability.
- Where real photography does not yet exist, the slot renders as a **labelled placeholder** — `--stone-wash` fill, centred `label`-style caption naming what belongs there and its dimensions. This is a deliberate design state, specified in D5, not a missing asset.
- Artwork shown on mockups must be either Colourpix's own work or work the customer has given written permission to display (U10).

## 6. Content principles

1. **Specifications before adjectives.** "350gsm SBS board, soft-touch laminate, 1,000 minimum" earns more trust than "premium quality packaging".
2. **Name the unit.** Every quantity, dimension and price states its unit and currency. Dimensions always carry both mm and inches where the US market is served.
3. **Never imply an unsupported combination is orderable.** Phase 1 §4.4. If a configuration cannot be priced, the interface says so and routes to a quote — it does not show an invented number.
4. **Distinguish received from approved.** Artwork language must never let a customer believe a file has been checked when it has only been received. Phase 1 §4.5.
5. **No claim without a source.** Lead times, recyclability, food-contact certification, years trading, customers served, origin. All are placeholders until verified (F8, F10, U2, U10).
6. **British English for the UK market, American English for the US.** Copy differences are content, not code: both variants are authored, not machine-switched.

## 7. Open dependencies affecting D1

| Ref | Blocks |
|---|---|
| U10 | Logo master files, real photography, permission to name customers, company registration details for the footer |
| U2 | Product photography of the six formats; which finishes can honestly be shown |
| U1, U5 | Any country-of-origin statement or "made in" mark in the brand system |
| F10 | Whether the brand presents as UK-manufacturing or UK-fulfilling — this changes About page copy, not just a label |
