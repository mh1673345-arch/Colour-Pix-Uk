# D3 — UX Flows

**Status:** Proposed for approval (Phase 2 acceptance criteria 3, 5)

Every flow below states its states, its validation points and its failure paths. Phase 1 §7.7 requires loading, empty, error, success and validation states to be designed alongside the ideal path, so each flow ends with what goes wrong.

---

## 1. Browse to product

```
Entry ─┬─ Home ─────────────── format tile ──┐
       ├─ Search ───────────── result ────────┤
       ├─ Industry page ────── primary CTA ───┼──→ Format category ──→ PDP
       └─ Guide page ───────── applies-to ────┘         │
                                                        └──→ (tier C) Quote
```

**Industry → PDP is the highest-value path** and carries context: `?industry=<slug>` pre-selects the industry in the configurator and in any quote form. The existing project already validates these parameters against the real industry and product slug allowlists (`enquiryValidation.ts`, FIX-08) — that server-side allowlist must be preserved, because an unvalidated parameter is reflected into a form and an email.

**Format category page** lists its products with tier visible on each card: a "from" price for tier A/B, a "Quote only" chip for tier C. A buyer must never discover that a product cannot be bought only after configuring it.

## 2. Pricing tier journeys

The three tiers from Phase 1 §4.3 are three different interfaces, not one interface with different numbers.

### Tier A — fixed, quantity-tiered

For predefined specifications with established quantity breaks.

```
PDP → choose stock size → choose finish (from a fixed set) → choose quantity tier
    → price and unit price shown, both verified server-side
    → artwork: upload now, or after ordering
    → Add to cart
```

- Quantity is a **discrete tier selector**, not a free number field. Each tier shows total, unit price and the saving against the tier below. This replaces the free-text `quantity?: string` in the current schema (audit F3).
- The price displayed is read from the server's tier table. Nothing about price is computed in the browser (Phase 1 §3.2.3).
- Lead time is shown as a labelled placeholder until U4 is resolved.

### Tier B — calculated

For a supported option set where a reliable price can be derived from approved production rules.

```
PDP → dimensions (W × D × H, numeric, unit toggle mm/in)
    → material → print coverage → finish → quantity
    → [server validates the combination]
         ├─ supported     → price appears, with its cost basis itemised
         └─ unsupported   → "This combination needs a production review" → Quote, carrying the configuration
    → artwork → Add to cart
```

- **Every change re-validates server-side.** The price is a response, never a client calculation. The configurator holds a `pending` state while the request is in flight, and the Add to cart button is disabled — not merely greyed — until a validated price is held.
- **The unsupported path is the important one.** Phase 1 §4.4 forbids implying an unsupported combination is orderable. The configurator does not silently clamp a value or invent a number: it names the constraint that failed ("Maximum width for this material is 400mm") and offers the quote route with the work already entered preserved.
- **Price basis is itemised** — setup, materials, printing, finishing, quantity break. A B2B buyer comparing suppliers needs to see what moved.
- **Stale price protection:** a validated price carries a server-issued token with an expiry. If the configuration is edited, the token is void and the price returns to `pending`. A cart line whose token has expired re-validates at the cart, and any change is surfaced before checkout — never after payment.

### Tier C — quote required

```
PDP (specification and capability content, no price, no cart)
    → "Request a quote" → Quote form, format pre-filled
    → optional artwork or reference files
    → Submit → reference issued, confirmation email
```

The tier C PDP is a **real product page**, not a redirect: specifications, structural options, material choices, gallery, guide links. It earns the enquiry. It simply has a quote panel where a price panel would be.

## 3. Artwork workflows

Entirely new work — the existing project has no file handling of any kind (audit F4).

### Status model

One vocabulary used in the account, in emails and in internal tooling. The key requirement from Phase 1 §4.5 is that a customer can never mistake *received* for *approved*.

| State | Customer sees | Means | Who acts |
|---|---|---|---|
| `not-required` | — | Product needs no artwork | — |
| `awaiting-upload` | **Artwork needed** | Order placed, no file yet | Customer |
| `received` | **Received, not yet checked** | File stored, no human or automated check passed | Colourpix |
| `in-preflight` | **Being checked** | Technical review in progress | Colourpix |
| `changes-requested` | **Changes needed** | Specific faults listed, file rejected | Customer |
| `approved` | **Approved for production** | Checked and signed off | — |

`received` is worded to foreclose the dangerous misreading. "Received, not yet checked" is the label; "Thanks, we have your artwork" is not.

The Next.js project's `proof_sent` lead state (audit F6) belongs here, between `in-preflight` and `approved`, as an optional `proof-sent / awaiting-customer-approval` step if the business requires customer sign-off on a proof. That is a U7 decision: it changes who holds responsibility for a print error.

### Workflow A — pre-order upload

```
Configure → [Artwork step]
    → drag/drop or browse → client checks extension and size (fast rejection only)
    → upload with visible progress and a cancel control
    → server: type sniffing, size limit, malware scan           ← U7
    → stored in protected storage, never a public URL           ← Phase 1 §3.2.5
    → state: received
    → Add to cart → Checkout
```

Checkout proceeds only if the product's artwork requirement is satisfied. "Satisfied" means a file is `received` — **not** `approved`. Holding checkout until preflight passes would block the order on Colourpix's own queue. The order confirmation therefore states plainly that production begins after artwork approval, and that the lead time starts then.

### Workflow B — post-order upload

```
Order placed → state: awaiting-upload
    → confirmation email + account task + tokenised link /artwork/upload/<token>
    → customer uploads (no login required via token; expiring, single-order scope)
    → state: received → in-preflight → approved | changes-requested
```

Tokenised upload exists because the person with the print-ready file is often a designer who is not the account holder. Requiring an account login would stall orders. The token is scoped to one order, expires, and grants upload only — never read access to other files.

### Failure paths

| Failure | Response |
|---|---|
| Wrong file type | Rejected before upload starts, listing accepted formats and linking to the artwork guide |
| Over size limit | Rejected with the actual limit stated and a transfer alternative offered |
| Upload interrupted | Progress retained, retry offered, partial file discarded |
| Malware detected | File quarantined and destroyed, neutral message, internal flag. The scan result is never described in detail to the uploader. |
| Preflight fails | `changes-requested` with itemised faults (resolution, bleed, colour mode, font embedding) and a re-upload control in place |
| Customer never uploads | Reminder schedule, then the order holds in `awaiting-upload`. Production never starts on a missing file, and the order is not silently cancelled. |

## 4. Quote workflow

### Customer-facing statuses

Phase 1 §4.6, retained verbatim: `New → Under Review → Awaiting Information → Quoted → Accepted / Declined / Expired`.

### Internal mapping

The Next.js project's pipeline (audit F6) maps onto it rather than competing with it:

| Internal | Customer-facing |
|---|---|
| `new` | New |
| `contacted` | Under Review |
| *(awaiting reply)* | Awaiting Information |
| `quoted` | Quoted |
| `won` | Accepted |
| `lost` | Declined |
| *(lapsed)* | Expired |
| `proof_sent` | — moves to the artwork model, §3 |

### Flow

```
Quote form (format, industry, structured quantity, structured dimensions,
            material/finish notes, optional files, contact details)
    → honeypot + rate limit + server validation + slug allowlist    ← preserved from enquiryValidation.ts
    → persist with a reference (CPX-Q-#####), issue confirmation
    → internal review → Quoted: priced lines, validity expiry, specification summary
    → customer views at /quote/<reference> (tokenised, no account needed)
         ├─ Accept  → converts to an order at the quoted price, if the quote is still valid
         ├─ Decline → closed, reason captured
         └─ Expire  → acceptance disabled; "Request an updated price" offered
```

**Acceptance guard (Phase 1 §4.6):** a quote cannot convert to an order at a stale or unapproved price. Every quote carries an explicit validity date, shown to the customer. On acceptance the server re-checks validity and approval status before creating the order; an expired or unapproved quote cannot be converted by any client action.

**The current implementation delivers nothing** — both forms simulate success with `setTimeout` (audit P0-01). The confirmation screen in these designs is therefore specified as the *real* one: it displays a server-issued reference. A confirmation with no reference number is the tell-tale of a form that did not persist.

## 5. UK / US market selection

```
First visit → infer a default from locale, show it, do not lock it
    → market control in the header: UK (GBP, mm) | US (USD, in)
    → stored in a functional cookie, persisted to the account on login
    → re-rendered: currency, units, copy variant, delivery messaging, tax display
```

- Currency presentation must be consistent across product pages, cart, checkout, emails and refunds (Phase 1 §5). One source of truth per order: market is captured on the order and never re-derived afterwards.
- Changing market with items in the cart requires **confirmation**, because prices restate: "Switching to US will reprice your basket in USD."
- Dimensions show the selected unit first with the other in parentheses: `200 × 150 × 75mm (7.9 × 5.9 × 3.0in)`.
- **Tax, duties and shipping are labelled placeholders** in every market-aware component until U4, U5 and U6 are resolved. Phase 1 §5 forbids publishing unverified claims about free shipping, delivery speed, customs charges or tax inclusion — so the designs contain a specified component for that messaging and no actual claim inside it.

## 6. Cart, checkout, account

**Cart** — each line shows the full configuration (dimensions, material, finish, quantity tier), its artwork state, and its price basis. Lines whose price token has expired re-validate on load and surface any change before checkout, not after. Mixed tier A/B lines are fine; tier C never reaches the cart.

**Checkout** — standard WooCommerce flow with market-aware address and payment. Two Colourpix-specific gates: artwork requirements must be satisfied per line, and the artwork approval policy must be explicitly accepted, because production proceeds on approved artwork and that governs reprint liability (U8).

**Order confirmation** — states what happens next in order: artwork check, approval, production start, dispatch. Lead time is expressed relative to artwork approval, never to the order date, and remains a labelled placeholder until U4.

**Account** — Orders, each with artwork status per line; Artwork, a single queue of everything needing customer action; Quotes, with their statuses; Addresses; Market preference.

## 7. Flow-level failure states

| State | Where | Treatment |
|---|---|---|
| Loading | Price validation, upload, quote submit | Inline `pending` with the action disabled. Never a full-page spinner, never an optimistic price. |
| Empty | Cart, orders, quotes, artwork queue, search | Explains the state and offers the next action |
| Validation error | All forms, configurator | Inline, beside the field, named constraint, `aria-describedby`, focus moved to the first error |
| Server error | Any submit | Preserves entered data, offers retry, gives a reference for support. Never discards a completed form. |
| Expired | Price token, quote, artwork link | Explains expiry and offers renewal rather than failing silently |
| Unsupported | Tier B configurator | Names the constraint, routes to quote with the configuration preserved |
