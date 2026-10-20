# Format Specification — Corrugated Mailers

**Dependency:** U2 · **Format slug:** `corrugated-mailers` · **Shop path:** `/packaging/corrugated-mailers/`
**Recommended tier:** **A / B** — confirm or change in [`08-tier-assignment-worksheet.md`](08-tier-assignment-worksheet.md)
**Read first:** [`README.md`](README.md) §4 for units and the five filling rules. Millimetres and GBP excluding VAT throughout.

| | |
|---|---|
| Completed by (text) | |
| Role (text) | |
| Date completed (date) | |
| Source of the data (text) — press specs, supplier data sheets, estimator, experience | |
| Reviewed and approved by (text) | |

---

## 1. Products within this format

`02-information-architecture.md` §3 recommends two products here: a **standard mailer** on stock sizes (tier A) and a **custom-size mailer** (tier B). Confirm, change or extend.

| Product name (text) | Slug (ref) | Stock sizes or custom (text) | Recommended tier (A/B/C) | Sell online or quote only (text) | Notes (text) |
|---|---|---|---|---|---|
| | | | | | |
| | | | | | |
| | | | | | |
| | | | | | |

**Is this format sold at all, or quote-only?** (Y/N) ☐ Sold online ☐ Quote only — if quote only, §§9 and 14 can be skipped and sheet 07 is not needed for this format.

## 2. Dimension ranges and stock sizes

### 2.1 Overall range per axis

**Internal** dimensions, since a mailer is specified by what fits inside it. State in the last column if you work to external instead.

| Axis | Minimum (mm) | Maximum (mm) | Step / increment (mm) | Internal or external (text) |
|---|---|---|---|---|
| Length (L) | | | | |
| Width (W) | | | | |
| Depth / height (D) | | | | |

| Additional bound | Value | Unit | Notes (text) |
|---|---|---|---|
| Maximum flat blank width | | mm | The corrugator, die or table limit, if that is the real cap |
| Maximum flat blank length | | mm | |
| Minimum depth that still folds and locks | | mm | |
| Maximum depth relative to length (text) | | — | If a mailer stops working past a certain proportion |
| Does the maximum vary by flute (Y/N) | | — | If `Y`, record per flute in §3 and the rule in §11 |

### 2.2 Stock sizes

Tier A depends on a finite list with established prices. If there are no stock sizes, write "none" in the first row.

| Size code (ref) | L (mm) | W (mm) | D (mm) | Flute (text) | Die exists already (Y/N) | Notes (text) |
|---|---|---|---|---|---|---|
| | | | | | | |
| | | | | | | |
| | | | | | | |
| | | | | | | |
| | | | | | | |
| | | | | | | |

## 3. Materials — board and flute

The existing content asserts "E-flute, B-flute & double-wall" (`industries.ts:191`). Confirm what you actually run, and add anything missing.

| Material code (ref) | Flute profile (text) | Wall (text) — single, double, triple | Liner outside (text) — kraft, white top, mottled | Liner inside (text) | Board weight (gsm) | Total caliper (µm) | Offered on this format (Y/N) | Max dimension override (mm) | Notes (text) |
|---|---|---|---|---|---|---|---|---|---|
| *(format)* | *e.g. the flute letter you buy it as* | *single / double* | | | *number only* | *number only* | *Y or N* | *blank unless different from §2.1* | |
| | | | | | | | | | |
| | | | | | | | | | |
| | | | | | | | | | |
| | | | | | | | | | |
| | | | | | | | | | |
| | | | | | | | | | |

### 3.1 Board performance

Needed because the site currently claims drop-test engineering, and because freight and stacking depend on it.

| Material code (ref) | ECT (kN/m) | Burst / Mullen (kPa) | Max recommended contents weight (kg) | Stacking strength (kg) | Basis (text) — supplier data sheet, our own test, estimate |
|---|---|---|---|---|---|
| | | | | | |
| | | | | | |
| | | | | | |
| | | | | | |

| Question | Answer |
|---|---|
| Which material is the default shown when a product page loads (ref) | |
| Recycled content stated by the supplier (%) — per material, note in §3 Notes | |
| Is any board FSC or equivalent certified (Y/N) | |
| If Y, which codes and which scheme (text) — sheet 09 needs the certificate | |
| Do we hold drop-test results for any configuration (Y/N) | |
| If Y, what was tested and to what standard (text) | |

## 4. Print methods and colour limits

| Method (text) | Offered on this format (Y/N) | Max process colours (units) | Max spot colours (units) | White ink available (Y/N) | Min blank size (mm) | Max blank size (mm) | Registration tolerance (mm) | Notes (text) |
|---|---|---|---|---|---|---|---|---|
| *(format)* | *Y or N* | *e.g. 4* | *e.g. 2* | *Y or N* | *number only* | *number only* | *± number* | |
| Flexo, direct to board | | | | | | | | |
| Litho-laminated | | | | | | | | |
| Digital, direct to board | | | | | | | | |
| Screen | | | | | | | | |
| *(add any other)* | | | | | | | | |

| Question | Answer |
|---|---|
| Is interior printing available (Y/N) — the site claims "Interior + exterior printing" (`industries.ts:191`) | |
| If Y, does it change the price basis (Y/N) | |
| Does interior printing restrict any material or flute (Y/N) — if Y, add a rule in §11 | |
| Minimum quantity for litho-lamination, if higher than §8 (units) | |
| Maximum quantity for digital, if there is a crossover point (units) | |
| Is unprinted / plain stock an option (Y/N) | |

**Coverage bands.** The tier B configurator needs discrete coverage bands, not a slider.

| Band label (text) | Definition (text) | Coverage from (%) | Coverage to (%) |
|---|---|---|---|
| | | | |
| | | | |
| | | | |

## 5. Finishes and their constraints

| Finish (text) | Offered (Y/N) | Applies to material codes (ref) | Incompatible with (text) | Min order for this finish (units) | Lead-time impact (days) | Coverage limits (text) | Notes (text) |
|---|---|---|---|---|---|---|---|
| *(format)* | *Y or N* | *list codes, or "all"* | | *number only* | *additional working days* | | |
| Matte lamination | | | | | | | |
| Gloss lamination | | | | | | | |
| Soft-touch lamination | | | | | | | |
| Varnish | | | | | | | |
| Aqueous coating | | | | | | | |
| Spot UV | | | | | | | |
| Foil stamping | | | | | | | |
| Water-resistant coating | | | | | | | |
| *(add any other)* | | | | | | | |

**Recyclability.** The site currently claims kerbside and curbside recyclability on this format (`products.ts:32`, `industries.ts:183`, `industries.ts:191`). Any coating or lamination can invalidate that, and this is the table that establishes whether the claim survives.

| Question | Answer |
|---|---|
| Which finishes keep the board kerbside recyclable (text) | |
| Which finishes prevent it (text) | |
| Is the uncoated board itself kerbside recyclable in the UK (Y/N) | |
| Evidence for that (text) — supplier statement, OPRL guidance, test report | |
| Is the same true in the US (Y/N/?) — "curbside" appears in the content too | |
| Who confirmed this and when (text + date) | |

## 6. Structural options

The site claims "Self-locking, tape-free assembly" and "Drop-test engineered flutes" (`products.ts:32`).

| Option (text) | Offered (Y/N) | Materials it requires (ref) | Dimension constraint (text) | Adds to lead time (days) | Notes (text) |
|---|---|---|---|---|---|
| Self-locking / roll-end tuck-top | | | | | |
| Crash-lock base | | | | | |
| Regular slotted carton (RSC) | | | | | |
| Double-wall front panel | | | | | |
| Tear strip | | | | | |
| Peel-and-seal adhesive strip | | | | | |
| Return / resealable closure | | | | | |
| Handle cut-out | | | | | |
| Fitted insert or divider | | | | | |
| Hanging tab | | | | | |
| *(add any other)* | | | | | |

| Question | Answer |
|---|---|
| Is tape genuinely not required on the self-locking styles (Y/N) | |
| Are mailers shipped flat for customer assembly (Y/N) | |
| Is any style supplied pre-glued (Y/N) | |

## 7. Tolerances

| Attribute | Tolerance (± value) | Unit | Basis (text) |
|---|---|---|---|
| Cut dimension | | mm | |
| Crease / score position | | mm | |
| Print-to-cut registration | | mm | |
| Board weight variance | | % | |
| Total caliper variance | | % | |
| Colour match to approved proof (text) — how expressed | | — | |
| Delivered quantity over/under run | | % | |
| Squareness / diagonal | | mm | |

| Question | Answer |
|---|---|
| Is an over/under run billed, credited, or absorbed (text) | |
| Does the customer receive the over-run (Y/N) | |

## 8. Minimum order quantity

| Product or variant (ref) | MOQ (units) | What sets the MOQ (text) — plate, die, press minimum, corrugated sheet count | Is it negotiable (Y/N) | Below-MOQ handling (text) |
|---|---|---|---|---|
| | | | | |
| | | | | |
| | | | | |
| | | | | |

| Question | Answer |
|---|---|
| Absolute floor for this format, whatever the configuration (units) | |
| Does MOQ change by flute or wall (Y/N) | |
| Does MOQ change by print method (Y/N) | |
| Is a sample or one-off prototype available outside MOQ (Y/N) | |
| If Y, at what quantity and is it priced separately (text) | |

## 9. Valid quantity tiers

Discrete tiers only (`04-component-library.md` §4). Prices go in sheet 07.

| Tier | Quantity (units) | Offer on the site (Y/N) | Default selection (Y/N) | Notes (text) |
|---|---|---|---|---|
| 1 | | | | |
| 2 | | | | |
| 3 | | | | |
| 4 | | | | |
| 5 | | | | |
| 6 | | | | |
| 7 | | | | |
| 8 | | | | |

| Question | Answer |
|---|---|
| Above the highest tier, what happens (text) | |
| Are intermediate quantities allowed, or tiers only (text) | |
| Do tiers differ by product within this format (Y/N) | |

## 10. Unit weight, carton and pallet data

Mailers are usually the heaviest and bulkiest format, so this is the one most likely to drive a freight rather than a parcel rate.

| Attribute | Value | Unit | Notes (text) |
|---|---|---|---|
| Weight per unit, flat | | g | State the size it refers to, or give the formula |
| Does unit weight scale with dimensions (Y/N) | | — | If Y, give the rule |
| Units per bundle or shipping pack | | units | |
| Bundle dimensions W × D × H | | mm | Write as `W x D x H` |
| Bundle gross weight | | kg | |
| Bundles per pallet layer | | units | |
| Layers per pallet | | units | |
| Pallet footprint (text) | | — | |
| Maximum pallet height including pallet | | mm | |
| Pallet gross weight | | kg | |
| Are mailers shipped flat or assembled (text) | | — | |

| Question | Answer |
|---|---|
| Above what order quantity does this ship as a pallet rather than parcels (units) | |
| Does bundle count vary by size (Y/N) | |
| Is there a different export pack specification (Y/N) | |

## 11. Combinations that cannot be produced

**The most important section in this sheet.** Handoff §5.3: an unsupported combination returns a **named** constraint — never a clamped value, never a guessed price.

| ID | Rule in plain English (text) | Attribute A (text) | Attribute B (text) | Message to show the customer (text) | Block or route to quote (text) |
|---|---|---|---|---|---|
| *(format)* | *"X cannot be done when Y"* | | | *one sentence, stating the limit* | *block / quote* |
| CM-01 | | | | | |
| CM-02 | | | | | |
| CM-03 | | | | | |
| CM-04 | | | | | |
| CM-05 | | | | | |
| CM-06 | | | | | |
| CM-07 | | | | | |
| CM-08 | | | | | |

Prompts:

- A flute that cannot go above or below a certain size
- A single-wall board that cannot carry the contents weight a customer has entered, if weight is captured at all
- Interior printing unavailable on a particular liner
- A finish that voids recyclability, if you will not sell that combination
- Litho-lamination below a minimum quantity
- A self-locking style unavailable above a certain depth
- A handle or window cut-out that weakens the panel beyond what you will ship
- Anything technically possible that you will not sell because the yield or the drop performance is unacceptable

## 12. Imagery available

All current imagery is third-party Pexels stock (audit F2) and cannot ship. Specifications in handoff §6.

| Shot | Required size | Exists today (Y/N) | Who holds it (text) | Can be shot by (date) | Notes (text) |
|---|---|---|---|---|---|
| Format category hero | 2000 × 1500 | | | | |
| Product primary | 1600 × 1200 | | | | |
| Product thumbnail | 400 × 400 | | | | |
| Board edge / flute close-up, per material | 1600 × 1200 | | | | |
| Finish close-up, per finish | 1600 × 1200 | | | | |
| Die-line diagram, per structural style | vector SVG | | | | |
| Assembly sequence, if self-locking is a selling point | 1600 × 1200 | | | | |

| Question | Answer |
|---|---|
| Is there existing photography of our own work we can use (Y/N) | |
| Do we hold permission to show customer-branded packaging (Y/N) | |
| Are die-lines available as vector files (Y/N) | |

## 13. Claims already published about this format

Live on the site today and unverified. Confirm, correct, or mark for removal.

| Source | Claim as published | Confirm / Correct / Remove | Corrected wording (text) | Evidence reference (text) |
|---|---|---|---|---|
| `src/data/products.ts:30` | "Durable, brand-forward e-commerce shipping boxes." | | | |
| `src/data/products.ts:32` | "Self-locking, tape-free assembly" | | | |
| `src/data/products.ts:32` | "Drop-test engineered flutes" | | | |
| `src/data/products.ts:32` | "Kerbside recyclable stock" | | | |
| `src/data/industries.ts:183` | "designed for drop-test durability … and kerbside recyclability" | | | |
| `src/data/industries.ts:188` | "Flute profiles chosen for your product weight and shipping distance." | | | |
| `src/data/industries.ts:191` | "E-flute, B-flute & double-wall" | | | |
| `src/data/industries.ts:191` | "Self-locking, tape-free design" | | | |
| `src/data/industries.ts:191` | "Interior + exterior printing" | | | |
| `src/data/industries.ts:191` | "Curbside recyclable stock" | | | |

Two of these need more than a tick. **"Drop-test engineered"** implies a test exists — §3.1 is where it either does or does not. **"Kerbside / curbside recyclable"** is an environmental claim in two jurisdictions, and §5 establishes whether it survives the finishes you offer. Both are repeated in sheet 09.

## 14. Open questions and sign-off

| # | Question (text) | Who can answer (text) | Needed by (date) |
|---|---|---|---|
| 1 | | | |
| 2 | | | |
| 3 | | | |
| 4 | | | |
| 5 | | | |

### Field coverage check

Numbering matches [`README.md`](README.md) §5.

| # | Field | Section | Complete |
|---|---|---|---|
| 1 | Slug | §1 | ☐ |
| 2 | Name | §1 | ☐ |
| 3 | Description | §13 | ☐ |
| 4 | Imagery | §12 | ☐ |
| 5 | Dimension ranges | §2 | ☐ |
| 6 | Materials | §3 | ☐ |
| 7 | Print methods and colour limits | §4 | ☐ |
| 8 | Finishes and constraints | §5 | ☐ |
| 9 | Structural options | §6 | ☐ |
| 10 | Tolerances | §7 | ☐ |
| 11 | Minimum order quantity | §8 | ☐ |
| 12 | Valid quantity tiers | §9 | ☐ |
| 13 | Unit weight, carton and pallet data | §10 | ☐ |
| 14 | Price tier and price basis | sheets 07 and 08 | ☐ |
| — | Non-producible combinations | §11 | ☐ |

**Signed off by** (text) ______________________ **Date** (date) ____________
