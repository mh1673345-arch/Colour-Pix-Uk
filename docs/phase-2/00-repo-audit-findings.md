# Phase 2 — Repository Audit Findings

**Audited:** 17 October 2026
**Source project:** `premium-theme-and-industry-updates` (React 19, Vite 7, Tailwind 4, React Router 7, Framer Motion 14)
**Purpose:** establish what the existing Colourpix project actually contains. Phase 1 §8 requires this inspection before migration, and several Phase 1 statements did not survive it.

---

## A. Corrections to Phase 1 assumptions

| Phase 1 statement | What the repository actually contains | Impact |
|---|---|---|
| "prior development included routes for products, industries, quotations, about and contact pages" | Correct, with one gap: **there is no product detail route**. `src/App.tsx` defines `/products` (listing) but no `/products/:slug`. Industries have detail pages; products do not. | The product detail page — the most important commerce template — is **greenfield**. No existing layout, copy or spec structure to preserve. |
| "Existing URL structure and SEO metadata" is a preservation priority | The app uses **`HashRouter`**. Every route is a fragment: `/#/products`, `/#/industries/cosmetic-boxes`. Combined with `vite-plugin-singlefile`, the entire site is one HTML document. | There is **almost no indexable URL structure to preserve**. Fragment URLs are not indexed as distinct pages. SEO migration is therefore a *new build*, not a redirect-mapping exercise. This shrinks the `seo-migration.md` task and removes the main migration risk. |
| "six existing packaging formats" | Confirmed — 6 formats in `src/data/products.ts`. | Correct. |
| "22 industry pages" | Confirmed — 22 entries in `src/data/industries.ts`, across 4 groups. | Correct, and these are the real content asset. |
| Catalogue can be preserved and extended | Product records contain **only** `slug`, `name`, `blurb`, `image`, `points[]` (3 marketing bullets). | There is **no commerce data at all**: no dimensions, materials, print methods, finishes, MOQ, quantity tiers, weights, carton data or prices. Phase 1 §4.1 lists 14 required product fields; the repo supplies 4, none commercial. |

## B. What is genuinely worth preserving

1. **22 industry content records** (`src/data/industries.ts`, 21 KB) — `slug`, `name`, `group`, `tagline`, `description`, `heroImage`, `galleryImages[]`, `features[]`, `specs[]`. Well-structured, maps cleanly to a WordPress custom post type or product category template. **This is the SEO and discovery asset.**
2. **Industry grouping taxonomy** — Food & Beverage (5), Lifestyle & Retail (6), Retail & Beauty (5), Specialty & Industrial (6). Reusable as the shop's secondary navigation axis.
3. **Enquiry validation contract** (`src/server/enquiryValidation.ts`) — server-side sanitisation, length bounds, email regex, **slug allowlist validation** against the real product and industry datasets, honeypot spam detection, HTML escaping for notification emails. Sound work; the allowlist pattern should carry directly into the WooCommerce quote handler.
4. **Truthful business configuration** (`src/config/business.ts`) — phone, registered address, company number and VAT number are all explicitly `null`, with comments requiring owner verification, rather than fabricated. This discipline must be preserved in Phase 2 designs and carried into the WordPress build.
5. **Accessibility hardening already done** — skip-to-content, route-reactive document titles, `Escape` dismissal, `aria-expanded` / `aria-controls`, visible focus rings, `role="status"` live regions, 44×44px touch targets, global `prefers-reduced-motion` handling. Phase 2 specifies these as the baseline rather than rediscovering them.
6. **Base palette and typography direction** — `--color-paper: #faf9f6`, `--color-ink: #121212`, Manrope (sans) and Fraunces (display serif). Consistent with Phase 1 §7 and retained.

## C. Problems Phase 2 design must resolve

| # | Finding | Evidence | Phase 2 response |
|---|---|---|---|
| F1 | **Accent system contradicts the approved brand direction.** Phase 1 §7 specifies "restrained muted-green accents" and "stone and neutral material tones". The code implements a cyan-to-blue-to-purple tech gradient, applied to the wordmark. | `src/index.css`: `--color-accent-cyan: #22d3ee`, `--color-accent-blue: #3b82f6`, `--color-accent-purple: #a855f7`, plus `.text-gradient` and `.bg-accent-gradient` | Replaced, not re-tinted. The gradient utilities are retired. See `01-brand-direction.md`. |
| F2 | **All imagery is third-party stock.** Every product and industry image is a Pexels CDN URL built by a helper function. | `products.ts` and `industries.ts`: `img(id)` → `images.pexels.com/photos/...` | Designs specify real-photography slots with explicit dimensions and a labelled placeholder treatment. Stock photography of other companies' packaging cannot evidence Colourpix capability (U2, U10). |
| F3 | **Quantity and dimensions are free text.** `quantity?: string` (≤50 chars) and `dimensions?: string` (≤80 chars). | `src/types/enquiry.ts` | Incompatible with quantity tiers (Phase 1 §4.3) and server-side price validation (§3.2.3). Phase 2 specifies structured controls: a discrete tier selector, and three numeric dimension inputs with a unit toggle. |
| F4 | **No artwork capability whatsoever.** No upload field, no file handling, no storage, no status model. | Enquiry schema has 9 fields, none for files | Artwork Workflows A and B (§4.5) are entirely new design work. Specified in `03-ux-flows.md` with a six-state status model. |
| F5 | **No quote records.** Enquiries are emailed via Resend and then discarded; nothing is persisted. | `src/server/enquiryDelivery.ts` — provider dispatch and an in-memory rate limiter only | Phase 1 §4.6 requires enquiry IDs, status, timestamps and internal notes. No existing store to migrate; design assumes a new quote entity. |
| F6 | **Two conflicting quote status vocabularies exist.** A second project (`colourpix-custom-packaging-website.zip`, Next.js 16 + Drizzle + Postgres) persists leads with `new → contacted → quoted → proof_sent → won → lost`. Phase 1 §4.6 recommends `New → Under Review → Awaiting Information → Quoted → Accepted / Declined / Expired`. | zip `src/lib/constants.ts` vs Phase 1 §4.6 | Reconciled in `03-ux-flows.md`: the Phase 1 vocabulary is customer-facing, and the sales-pipeline states map to it internally. Note that `proof_sent` is an **artwork** state, not a quote state — it belongs to the artwork model. |
| F7 | **Two divergent product taxonomies exist.** The React project defines 6 formats. The Next.js project's navigation defines 4 different ones: Mailer Boxes, Rigid Boxes, Product Packaging, Labels & Stickers. Labels & Stickers exists in one and not the other. | `src/data/products.ts` vs zip `src/lib/constants.ts` | Requires a business decision. Designs use the 6-format React taxonomy and flag Labels & Stickers as an unconfirmed addition (U2). |
| F8 | **Unverifiable commercial claims are embedded in content.** | Industry records assert "Digital proofs within 24 hours, production in as little as 7 business days", "certified for direct food contact", "Kerbside recyclable stock", "compostable window film". The readiness report additionally flags homepage claims of "14+ years in packaging", "6,000+ brands served" and "48hr design proof turnaround". | Every such claim is treated as a labelled placeholder in Phase 2 and must not ship unverified (U2, U10). Phase 1 §5 and §7.6 forbid them. |
| F9 | **No version control.** No `.git` directory. | `PRODUCTION_READINESS_REPORT.md` §3 confirms an "uninitialized Git repository" | Phase 1 §3.2.6 requires version control. Initialise before Phase 3. |
| F10 | **The codebase is hardcoded to a single market.** Every route title in `Layout.tsx` asserts UK — "Colourpix \| Premium Custom Packaging & Printed Boxes (UK)", "About Colourpix \| UK Custom Packaging Specialists", "Contact Colourpix \| UK Packaging Enquiries", "`${industry.name}` Packaging \| Colourpix UK". `business.ts` likewise declares UK coverage and GMT hours. | `src/components/Layout.tsx`, `src/config/business.ts` | Phase 1 §5 requires one store serving UK **and** US. Titles, meta descriptions and `lang` are market-dependent content, not constants. Phase 2 specifies per-market copy variants; the theme must not bake a market into a template. |

### Note on U1 — inference, not a repository finding

An earlier draft of this document asserted a conflict between the stated UK operating model and Pakistan-based production, citing `www.colourpix.pk`, a Lahore facility and press photographs. **That is not supported by the repository.** A search of `src/`, `api/` and `index.html` returns **zero** references to Pakistan, `.pk`, Lahore or Karachi. The evidence was filenames in unrelated directories on the developer's machine, outside this project — an inference about the business, not a fact about the code, and it was wrong to present it as the latter.

What the repository *does* establish is narrower and already recorded above: `business.ts` holds `null` for registered address, company number and VAT number (B4), and the market is hardcoded to UK (F10).

U1 therefore remains open on its own merits — the production location, legal selling entity and fulfilment route are simply unstated. Whatever the answer, it governs customs, duties, lead times, country-of-origin claims and US tax treatment, so Phase 2 designs carry no origin or lead-time claim until U1 and U5 resolve. But the question is open, not contradicted.

## D. Carried-forward launch blockers

`PRODUCTION_READINESS_REPORT.md` is dated 12 October 2026 at 17:59 and reached a verdict of **CONDITIONALLY READY**. Work committed to the repository *after* that timestamp (files dated 18:20–18:29) has since resolved its principal blocker. Verified against the code on 17 October 2026:

### Resolved since the report — do not treat these as blockers

- **P0-01 — enquiry delivery is built and tested.** `QuoteForm.tsx` and `Contact.tsx` call `submitQuoteEnquiry` / `submitContactEnquiry` in `src/services/enquiryClient.ts`, which `POST`s to `/api/enquiries` with a 10-second abort timeout, in-flight duplicate suppression and structured `fieldErrors` handling. `api/enquiries.ts` exposes both a `Request`/`Response` handler (Vercel, Netlify, Cloudflare Pages) and a Node/Express default export, delegating to `handleEnquirySubmission`. The `setTimeout` simulation the report describes is gone.
- **Automated tests now exist and pass.** `test/enquiry-contract.test.mjs` — **16 tests, 16 passing** (`npm test`, verified 17 October 2026). Coverage includes server-side validation, slug allowlist rejection, honeypot detection, rate limiting, HTML escaping in notification templates, provider success and failure paths, truthful `503 PROVIDER_NOT_CONFIGURED` when unconfigured, and an assertion that `dist/index.html` contains no backend secrets.

### Still open

- **P0-02** — No verified UK trading details: address, phone, Companies House number, VAT number.
- **P1-01** — No confirmed production domain; currency presentation, canonical URLs and the sitemap all depend on it.
- **P1-03** — External Pexels CDN dependency for all imagery.
- **P2-02** — No UK GDPR / PECR privacy notice or cookie banner (U11).
- **No lint script.** `package.json` defines `dev`, `build`, `preview` and `test` only. The report's observation holds for linting, but no longer for testing.
- **Enquiries are delivered but not persisted** — see F5. Delivery is solved; a durable quote record is not.

## E. Net effect on Phase 2 scope

- **Smaller than Phase 1 assumed:** SEO migration. There is no meaningful legacy URL surface to preserve or redirect.
- **Larger than Phase 1 assumed:** the product catalogue and the product detail page. Every commercial attribute in §4.1 must be originated rather than migrated, and the PDP has no precedent in the codebase.
- **Unchanged:** industry content, which transfers largely as-is.
- **Blocked on business input, designed as labelled placeholders:** pricing, lead times, shipping, tax, origin claims, trading identity.
