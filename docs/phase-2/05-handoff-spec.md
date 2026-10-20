# D6 — Developer Handoff Specification

**Status:** Proposed for approval (Phase 2 acceptance criteria 6, 9, 10)
**Target:** Phase 3 — WordPress foundation, custom theme and `colourpix-core` plugin

---

## 1. Design tokens

Implement as CSS custom properties in `theme.json` and the theme stylesheet. Values are in `01-brand-direction.md` §2 and implemented in `prototype.html`.

```
Surfaces   --paper --paper-dim --card --line --line-strong
Ink        --ink --ink-soft --muted
Accent     --accent --accent-deep --accent-wash
Material   --stone --stone-wash
Status     --ok --attention --problem --info  (+ -wash variants)
Shadow     --shadow   (one value, used rarely)
```

**Retire from the existing codebase:** `--color-accent-cyan`, `--color-accent-blue`, `--color-accent-purple`, and the `.text-gradient`, `.bg-accent-gradient`, `.border-gradient` utilities (audit F1). The gradient wordmark goes with them.

**Keep:** `--color-paper` and `--color-ink` values, which already match the approved direction.

## 2. Type

| | |
|---|---|
| Display | Fraunces — `h1`, `h2`, selected `h3`, pull quotes. Weights 500–600. |
| Interface | Manrope — everything else. Weights 400/500/600/700. |
| Numerals | `font-variant-numeric: tabular-nums` on every price, quantity, dimension and total |

**Self-host as WOFF2** with `font-display: swap`. Remove the `fonts.googleapis.com` `@import` from `index.css` — it is a third-party dependency and discloses visitor IPs to Google, which bears on U11.

Scale and responsive steps: `01-brand-direction.md` §3.

## 3. Layout

| | Width | Gutter | Columns |
|---|---|---|---|
| Mobile | 360–767 | 16px | 1 |
| Tablet | 768–1023 | 24px | 2 |
| Desktop | 1024–1439 | 32px | 3 |
| Wide | 1440+ | 32px, capped 1180px | 3 |

- Spacing scale 4/8/12/16/24/32/48/64/96. No arbitrary values.
- Lay out sibling groups with flex or grid `gap`, not per-element margins.
- Wide content — specification tables, price bases, die-line diagrams — scrolls inside its own `overflow-x: auto` container. The page body never scrolls sideways.
- Radius: 4px inputs/chips, 8px cards/buttons, 16px large media, 999px pills only.

The prototype uses **container queries** (`container-type: inline-size`) rather than viewport media queries, so components respond to their own column width. This is what lets the same markup serve the desktop and mobile views. Carry this into the theme — a product card in a 3-up grid and the same card in a sidebar should not need different classes.

## 4. WordPress and WooCommerce mapping

| Design concept | Implementation |
|---|---|
| 6 format categories | WooCommerce product categories under the `/packaging/` shop base |
| Products | WooCommerce products: variable (tier A), simple + configurator (tier B), catalogue-visible but not purchasable (tier C) |
| 22 industries | Custom post type `cpx_industry` with its own template — **not** a product category. They are editorial pages with galleries and feature blocks; forcing WooCommerce archive behaviour onto them is the wrong model. |
| Industry groups | Taxonomy on `cpx_industry`, 4 terms, seeded from the existing `group` field |
| Guides | Custom post type or pages under `/guides/` |
| Configuration | `colourpix-core/includes/products/` — schema, validation, option availability |
| Pricing | `colourpix-core/includes/pricing/` — tier tables, calculation rules, price tokens |
| Artwork | `colourpix-core/includes/artwork/` — upload, preflight, status, protected storage |
| Quotes | `colourpix-core/includes/quotes/` — entity, statuses, tokenised views |
| Market | `colourpix-core/includes/orders/` — market captured on the order, never re-derived |

**Theme holds presentation only.** No pricing, validation or availability logic in templates (Phase 1 §3.1).

## 5. Non-negotiable server rules

These are the rules the designs assume. If any is not implemented, the corresponding interface is unsafe.

1. **Price is a server response.** Never computed in the browser, never read from a form field. The prototype simulates this with a deliberate `pending` state so the pattern is visible.
2. **Validated prices carry a signed token with an expiry.** Editing the configuration voids it. The cart re-validates on load; checkout re-validates again.
3. **Unsupported combinations return a named constraint**, never a clamped value and never a guessed price.
4. **Dimensions are stored in one canonical unit (mm)** and converted for display only. Never round-trip a stored value through imperial — the prototype drifts 90mm → 3.5in → 89mm, which is exactly the bug to avoid.
5. **Slug allowlist validation is preserved** from `enquiryValidation.ts`: industry and product parameters are validated against the real datasets before being used or reflected into an email.
6. **Artwork is never served from a public URL.** Protected storage, access-controlled delivery (Phase 1 §3.2.5).
7. **Upload tokens are single-order scoped, expiring and upload-only.** They never grant read access to other files.
8. **Quote acceptance re-checks validity and approval server-side** before creating an order (Phase 1 §4.6).
9. **Order configuration and accepted price are snapshotted onto the order.** Later catalogue edits must not alter historical orders (Phase 1 §3.2.4).
10. **Honeypot, rate limiting and HTML escaping are preserved** from the existing enquiry pipeline.

## 6. Image specifications

| Slot | Dimensions | Ratio | Notes |
|---|---|---|---|
| Hero | 2000 × 1500 | 4:3 | `loading="eager"`, `fetchpriority="high"` |
| Product primary | 1600 × 1200 | 4:3 | |
| Product thumbnail | 400 × 400 | 1:1 | |
| Material close-up | 1600 × 1200 | 4:3 | Raking light, shallow depth of field |
| Industry hero | 1600 × 1200 | 4:3 | |
| Die-line diagram | vector | — | SVG, `--stone` strokes on `--paper` |

- AVIF with WebP fallback, `srcset` at 1×/2×, explicit `width`/`height` to reserve space and prevent layout shift.
- **Self-hosted.** All current imagery is Pexels CDN (audit F2, readiness REC-P1-03) and cannot ship.
- Until real photography exists, render the **labelled placeholder** component. It is a designed state, not a missing asset.

## 7. Known simplifications in the prototype

Stated so they are not mistaken for design decisions.

1. **Fonts render as system fallbacks.** The published page cannot load font CDNs. Hierarchy, scale and rhythm are accurate; letterforms are not.
2. **Market and measurement unit are coupled.** Switching UK/US changes both currency and units together. In production they are separable: a UK customer may legitimately want inches. The coupling kept the prototype's state model small.
3. **Tier B pricing is simulated client-side** behind an artificial `pending` delay. This demonstrates the *interaction contract*, not an approved calculation. The real rules come from U3.
4. **Placeholder figures are invented for layout.** Every one is marked with a dotted underline and a tooltip naming its dependency. None is a quotation.
5. **Preflight faults are illustrative.** Real checks depend on U7.

## 8. Dependency gate

Phase 1 §9 states that a technical placeholder may be designed, but live functionality or a public claim cannot be approved until its dependency resolves. What each dependency blocks:

| Ref | Blocks going live |
|---|---|
| U1 | Any origin, "made in" or production-location statement. The production location, legal selling entity and fulfilment route are simply unstated in the repository — open, not contradicted (see the U1 note in `00-repo-audit-findings.md` §C). Whatever the answer, it governs customs, duties, lead times and US tax treatment, so it is not a copy decision. |
| U2 | Product specifications, materials, finishes, MOQs, filter facets, all product photography, and whether Labels & Stickers is a seventh format (audit F7) |
| U3 | Every price, tier table, setup charge and calculation rule; the tier A/B/C assignment per product |
| U4 | Delivery estimates, shipping charges, carrier and tracking messaging |
| U5 | VAT display, US sales tax, duties, customs wording at checkout |
| U6 | Payment methods, GBP/USD settlement, refund handling |
| U7 | Accepted file formats, size limits, malware scanning, retention, preflight criteria |
| U8 | Returns, reprints and cancellations copy; artwork approval liability wording |
| U9 | Hosting, staging, backups, email delivery |
| U10 | Logo masters, photography, company registration details, any customer name or testimonial |
| U11 | Cookie banner, privacy notice, analytics |
| U12 | Order-to-production handoff, status updates, tracking |

Also carried from the readiness report: **P0-02** (no verified UK trading details) remains a launch blocker independent of Phase 2.

**P0-01 is resolved** and must not be carried forward. Enquiry delivery is built (`enquiryClient.ts` → `POST /api/enquiries` → `enquiryDelivery.ts`) and covered by 16 passing contract tests, verified 17 October 2026. What remains is **persistence**, not delivery: enquiries are emailed and discarded, so the quote entity in §4 is still new work (audit F5).

## 9. Phase 2 acceptance self-assessment

| # | Criterion | Status |
|---|---|---|
| 1 | Brand direction approved | **Ready for sign-off** — `01-brand-direction.md`, replaces the gradient system |
| 2 | Sitemap and navigation approved | **Ready for sign-off** — `02-information-architecture.md` |
| 3 | Core purchase and quote journeys documented | **Done** — `03-ux-flows.md` §§1–2, 4 |
| 4 | Product detail covers simple and complex configuration | **Done** — three PDP templates in the prototype |
| 5 | Artwork submission and approval states defined | **Done** — six-state model, both workflows, failure paths |
| 6 | Mobile and desktop layouts specified | **Done** — container queries; toggle the prototype to Mobile |
| 7 | Component behaviour, validation and error states documented | **Done** — `04-component-library.md` + Components screen |
| 8 | Verified information or explicitly labelled placeholders | **Done** — every unverified figure is marked and attributed to a dependency |
| 9 | Designs require no unsupported capability | **Done** — tier C and the unsupported path exist precisely so the UI never promises what production cannot price |
| 10 | Sufficient for implementation without inventing UX | **Done for design.** Not sufficient for *content*: the real catalogue (U2) and pricing (U3) must land before Phase 4 can build against it. |

**The gate on Phase 3 is commercial, not design.** Theme and plugin scaffolding can begin against this handoff. Phase 4 — catalogue, configuration, pricing, quotes — cannot start until U2 and U3 produce real specifications and cost inputs.
