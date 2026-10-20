# D5 — Component Library

**Status:** Proposed for approval (Phase 2 acceptance criterion 7)
**Live reference:** `prototype.html` → *Components & states* and *Design system* screens

Every component below lists its states. Phase 1 §7.7 requires loading, empty, error, success and validation states designed alongside the ideal path, so a component with no state list is not finished.

---

## 1. Navigation

| Component | States | Notes |
|---|---|---|
| **Header** | default, scrolled (hairline), mobile | Sticky. Market selector is a first-class control, not a footer afterthought. |
| **Packaging menu** | closed, open, item hover/focus | 6 rows, each with name, structural one-liner and a tier indicator. Tier is visible *before* the click. |
| **Industries menu** | closed, open | 22 items in the 4 existing groups as columns. Reuses the `industryGroups` taxonomy already in `Header.tsx`. |
| **Mobile drawer** | closed, open, section expanded | Accordion. 22 industries must not dump into a flat scroll. `Escape` closes; focus returns to the trigger. |
| **Breadcrumb** | — | `aria-current="page"` on the leaf. Wraps rather than truncating. |
| **Footer** | — | Trust block renders **empty** until company details are verified (U10). An empty block ships; a plausible placeholder does not. |

## 2. Actions

**Button** — `primary` (filled green), `secondary` (outlined), `quiet` (text).
States: default, hover, active, focus-visible, disabled, loading.

- Minimum target 44×44px.
- A disabled button always says **why** in adjacent text — "Add to cart" disabled reads "Select a quantity to see a price", never a silent grey.
- Loading replaces the label with its progressive form ("Sending…") and keeps the width stable.
- `primary` appears once per view. Two filled greens in one panel means the hierarchy is wrong.

## 3. Product discovery

| Component | States |
|---|---|
| **Product card** | default, hover, focus-within, quote-only, unavailable |
| **Format tile** (home) | default, hover |
| **Filter group** | unchecked, checked, disabled (zero results), with count |
| **Sort select** | default, focus, open |
| **Pagination** | first, middle, last, single page (hidden) |
| **Search** | empty, typing, results, no results, error |

The product card's footer is the load-bearing part: it carries either a "from" price or a `Quote required` chip, plus the tier. A buyer must never configure a product and only then discover it cannot be bought.

## 4. Configuration

### Option group
Segmented buttons, `aria-pressed`, keyboard-navigable.
States: unselected, selected, disabled-with-reason, unavailable-for-this-combination.

A disabled option states its reason inline ("Foil stamp — quote only"), because a greyed control with no explanation reads as a bug.

### Quantity tier selector
Replaces the free-text `quantity: string` in the current schema (audit F3).
Each row: quantity, unit price, line total, and the saving against the tier below.
States: unselected, selected, below-minimum, unavailable at this configuration.

### Dimension input
Three numeric fields plus a unit toggle. Replaces the free-text `dimensions: string` (audit F3).
States: default, focused, valid, out-of-range, below-minimum, non-numeric.

**Unit changes convert the value; they never reinterpret it.** 90mm becomes 3.5in, not 90in. This is implemented in the prototype and is a correctness requirement, not a nicety — reinterpretation silently produces a 2,286mm box.

**Canonical storage:** the server stores one canonical unit (mm) and converts for display. Round-tripping a displayed value through imperial and back loses precision — the prototype demonstrates this, drifting 90mm → 3.5in → 89mm. Production must never round-trip the stored value.

### Price panel
The most state-heavy component in the system.

| State | Shows |
|---|---|
| `pending` | Spinner, "Validating this configuration…", Add to cart **disabled** |
| `valid` | Total, unit price, itemised basis, validation timestamp |
| `unsupported` | Named constraint, no price, route to quote carrying the configuration |
| `below-minimum` | The minimum, why it exists, and the cheaper alternative |
| `expired` | Price voided, re-validation triggered |
| `error` | Validation unreachable; retry offered; no cached price shown |

Three rules: the price is a server response and never a client computation; a price is never shown optimistically while `pending`; and an unsupported combination never produces a guessed number or a silently clamped dimension.

### Price basis
Itemised rows — setup, materials, printing, finishing, tooling — then total. B2B buyers comparing suppliers need to see what moved. Collapsible on mobile, expanded on desktop.

## 5. Artwork

| Component | States |
|---|---|
| **Dropzone** | idle, drag-over, rejected-type, rejected-size, uploading, complete |
| **File row** | uploading (progress, cancel), received, checking, changes-requested, approved, failed |
| **Status chip** | the six states in §6 below |
| **Status chain** | per-step: pending, done, current, blocked-on-customer |
| **Preflight report** | itemised faults with the measured value against the required value |

The preflight report never says "artwork rejected". It says which check failed and by how much: "Bleed is 1mm; we need 3mm on all four edges."

## 6. Status vocabulary

One set of words, used in the account, in emails and in internal tooling.

| State | Label | Colour token |
|---|---|---|
| `not-required` | Not required | neutral |
| `awaiting-upload` | Artwork needed | attention |
| `received` | **Received, not yet checked** | info |
| `in-preflight` | Being checked | info |
| `changes-requested` | Changes needed | attention |
| `approved` | Approved for production | ok |

`received` is worded to foreclose the dangerous misreading (Phase 1 §4.5). "Thanks, we have your artwork" is not an acceptable substitute — it lets a customer believe the file has been checked.

Status is **never** carried by colour alone (WCAG 1.4.1): every chip pairs colour with text and a shape.

## 7. Commerce

| Component | States |
|---|---|
| **Cart line** | default, artwork-required, price-revalidated, unavailable, removing |
| **Order summary** | default, pending-shipping, pending-tax, complete |
| **Checkout step** | upcoming, current, complete, blocked |
| **Order confirmation** | default, artwork-outstanding |
| **Quote status chain** | the six Phase 1 §4.6 states |
| **Market selector** | UK, US, confirm-switch-with-items |

The re-validated cart line is the one that protects trust: a price change is surfaced **at the cart, before checkout**, with the old and new figures both visible. Never after payment.

## 8. Feedback

| Component | Variants |
|---|---|
| **Notice** | neutral, info, ok, attention, problem |
| **Field error** | inline, beside the field, `aria-describedby`, focus moves to the first error on submit |
| **Empty state** | explains the state, offers the next action — never a bare "No results" |
| **Toast / status** | `role="status"`, `aria-live="polite"` |
| **Error** | `role="alert"`, preserves entered data, offers retry, gives a support reference |

Error copy follows one pattern: what happened, what it means for you, what to do next. "We could not save your request. Nothing you typed has been lost. Try again, or email us quoting ERR-5521."

## 9. Content and specification

| Component | Notes |
|---|---|
| **Specification table** | Two columns, tabular figures, horizontally scrollable in its own container |
| **Configuration summary** | Inline chips — the compact form used in cart lines and quote confirmations |
| **Image slot** | A designed placeholder state naming the required shot and its dimensions (D1 §5) |
| **Guide callout** | Contextual link from a control to the guide that explains it |
| **Claim block** | Wraps any statement requiring verification; renders as `Claim withheld` until its dependency clears |

The **claim block** is a deliberate component. Rather than deleting unverified claims and losing the layout, the design keeps the slot and marks it. It is how Phase 1 §5's prohibition on unverified claims is enforced structurally instead of by editorial discipline alone.

## 10. Accessibility baseline

Inherited from the hardening already done in the React project. These are requirements for the WordPress theme, not aspirations.

- Skip-to-content as the first focusable element, targeting `#main-content` with `tabindex="-1"`
- Unique page title per route (WCAG 2.4.2)
- `Escape` closes menus and dialogs; focus returns to the trigger
- Visible focus ring on every interactive element: `2px solid var(--accent)`, `2px` offset
- `aria-expanded`, `aria-controls`, `aria-haspopup` on menus; `aria-pressed` on option and filter toggles
- `role="status"` / `aria-live="polite"` on price updates, upload progress and submission results
- `autocomplete` on name, email, tel and organization
- 44×44px minimum targets
- No skipped heading levels; `sr-only` headings where the visual design has none
- `prefers-reduced-motion` honoured globally
- Colour never the sole carrier of meaning
