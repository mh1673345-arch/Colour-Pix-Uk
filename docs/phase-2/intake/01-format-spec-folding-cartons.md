# Format Specification — Folding Cartons

**Dependency:** U2 · **Format slug:** `folding-cartons` · **Shop path:** `/packaging/folding-cartons/`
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

`02-information-architecture.md` §3 recommends two products here: a **standard tuck-end carton** on stock sizes (tier A) and a **custom-size folding carton** (tier B). Confirm, change or extend. One row per product that will appear on the site.

| Product name (text) | Slug (ref) | Stock sizes or custom (text) | Recommended tier (A/B/C) | Sell online or quote only (text) | Notes (text) |
|---|---|---|---|---|---|
| | | | | | |
| | | | | | |
| | | | | | |
| | | | | | |

**Is this format sold at all, or quote-only?** (Y/N) ☐ Sold online ☐ Quote only — if quote only, §§9 and 14 can be skipped and sheet 07 is not needed for this format.

## 2. Dimension ranges and stock sizes

### 2.1 Overall range per axis

The configurator validates every entered dimension against these bounds and names the one that fails. Internal (product) dimensions unless you state otherwise in the last column.

| Axis | Minimum (mm) | Maximum (mm) | Step / increment (mm) | Internal or external (text) |
|---|---|---|---|---|
| Width (W) | | | | |
| Depth (D) | | | | |
| Height (H) | | | | |

**Does the maximum vary by material?** (Y/N) — if `Y`, record the per-material maximum in §3 and the rule in §11.

| Additional bound | Value | Unit | Notes (text) |
|---|---|---|---|
| Maximum flat blank width | | mm | The press or die limit, if that is what actually caps size |
| Maximum flat blank length | | mm | |
| Minimum any single panel | | mm | Below which creasing or gluing fails |
| Maximum ratio limit, if any (text) | | — | e.g. a depth that cannot exceed some proportion of width |

### 2.2 Stock sizes

Tier A depends on a finite list of sizes with established prices. If there are no stock sizes, write "none" in the first row and the format is tier B or C only.

| Size code (ref) | W (mm) | D (mm) | H (mm) | Style (text) | Die exists already (Y/N) | Notes (text) |
|---|---|---|---|---|---|---|
| | | | | | | |
| | | | | | | |
| | | | | | | |
| | | | | | | |
| | | | | | | |
| | | | | | | |

## 3. Materials

One row per board you will actually offer on this format. `(format)` row shows the expected shape of each entry.

| Material code (ref) | Description (text) | Board type (text) | Weight (gsm) | Caliper (µm) | Grade or trade name (text) | Offered on this format (Y/N) | Max dimension override (mm) | Notes and constraints (text) |
|---|---|---|---|---|---|---|---|---|
| *(format)* | *one short phrase* | *e.g. folding boxboard / kraft / recycled* | *number only* | *number only* | *as the mill names it* | *Y or N* | *blank unless different from §2.1* | *what it cannot do* |
| | | | | | | | | |
| | | | | | | | | |
| | | | | | | | | |
| | | | | | | | | |
| | | | | | | | | |
| | | | | | | | | |
| | | | | | | | | |
| | | | | | | | | |

**Which material is the default** shown when a product page first loads? (ref) ______

**Food contact.** If any board here is offered for direct food contact, sheet 09 needs the certificate reference. Do not mark it here as a capability without one.

The existing content claims direct food contact **twice**, and the two claims are not the same: `industries.ts:59` says the *board* is certified, while `industries.ts:139` says the *coatings* are. A mill certificate for incoming board does not cover a coating we apply, so both are asked for separately below. See [sheet 09](09-claims-verification-checklist.md) §4, C3 and C3b.

| Question | Answer |
|---|---|
| Any board certified for direct food contact (Y/N) | |
| If Y, which material codes (ref) | |
| Certification scheme and reference, board (text) | |
| Any **coating or varnish** certified for direct food contact (Y/N) | |
| If Y, which finishes from §5 (text) | |
| Certification scheme and reference, coatings (text) | |
| Does any ink, coating or lamination we apply void the board's certification (Y/N) | |
| If Y, which combinations — these also belong in §11 (text) | |
| Recycled content stated by the mill (%) — per material, list in Notes above | |

## 4. Print methods and colour limits

| Method (text) | Offered on this format (Y/N) | Max process colours (units) | Max spot colours (units) | White ink available (Y/N) | Min sheet / blank size (mm) | Max sheet / blank size (mm) | Registration tolerance (mm) | Notes (text) |
|---|---|---|---|---|---|---|---|---|
| *(format)* | *Y or N* | *e.g. 4* | *e.g. 2* | *Y or N* | *number only* | *number only* | *± number* | |
| Offset litho | | | | | | | | |
| Digital | | | | | | | | |
| Flexo | | | | | | | | |
| Screen | | | | | | | | |
| *(add any other)* | | | | | | | | |

| Question | Answer |
|---|---|
| Is interior (reverse side) printing available (Y/N) | |
| If Y, does it change the price basis (Y/N) | |
| Minimum quantity for offset, if different from §8 (units) | |
| Maximum quantity for digital, if there is a crossover point (units) | |
| Below what quantity does digital become the only option (units) | |
| Is there a colour-coverage threshold that changes cost (Y/N) | |
| If Y, how is coverage measured and what are the bands (text) | |

**Coverage bands.** The tier B configurator has a "print coverage" control (`03-ux-flows.md` §2). It needs discrete bands, not a percentage slider, unless you price on a true percentage.

| Band label (text) | Definition (text) | Coverage from (%) | Coverage to (%) |
|---|---|---|---|
| | | | |
| | | | |
| | | | |

## 5. Finishes and their constraints

| Finish (text) | Offered (Y/N) | Applies to material codes (ref) | Incompatible with (text) | Min order for this finish (units) | Lead-time impact (days) | Coverage limits (text) | Notes (text) |
|---|---|---|---|---|---|---|---|
| *(format)* | *Y or N* | *list codes, or "all"* | *finishes or materials it cannot combine with* | *number only* | *additional working days* | *e.g. a maximum area, or full-panel only* | |
| Matte lamination | | | | | | | |
| Gloss lamination | | | | | | | |
| Soft-touch lamination | | | | | | | |
| Spot UV | | | | | | | |
| Foil stamping | | | | | | | |
| Embossing | | | | | | | |
| Debossing | | | | | | | |
| Varnish (gloss / matte) | | | | | | | |
| Aqueous coating | | | | | | | |
| Window patching | | | | | | | |
| *(add any other)* | | | | | | | |

**Windows.** Only fill this if window cut-outs are offered on this format.

| Question | Answer |
|---|---|
| Window cut-outs available (Y/N) | |
| Film materials offered (text) | |
| Film thickness (µm) | |
| Maximum window area (mm²) | |
| Minimum margin from a crease or edge (mm) | |
| Is any window film compostable or home-compostable (Y/N) | |
| If Y, which, and under what standard (text) — sheet 09 needs the evidence | |

## 6. Structural options

| Option (text) | Offered (Y/N) | Materials it requires (ref) | Dimension constraint (text) | Adds to lead time (days) | Notes (text) |
|---|---|---|---|---|---|
| Reverse tuck end | | | | | |
| Straight tuck end | | | | | |
| Auto-lock / crash-lock bottom | | | | | |
| Seal-end | | | | | |
| Sleeve | | | | | |
| Gable top | | | | | |
| Hanging tab / euro slot | | | | | |
| Tear strip | | | | | |
| Dividers or inserts fitted | | | | | |
| Tamper-evident feature | | | | | |
| Child-resistant closure | | | | | |
| Braille / tactile marking | | | | | |
| *(add any other)* | | | | | |

**If child-resistant or tamper-evident closures are marked `Y`,** state the standard they are tested to and who holds the test report — the existing site asserts both for pharma and vape applications and sheet 09 carries those rows.

| Question | Answer (text) |
|---|---|
| Child-resistant standard and test report holder | |
| Tamper-evident standard, if any | |
| Braille standard (e.g. pharmaceutical labelling requirement) | |

## 7. Tolerances

These become the published specification table and the basis of any reprint dispute, so they matter commercially as well as technically.

| Attribute | Tolerance (± value) | Unit | Basis (text) — press spec, industry norm, our own measurement |
|---|---|---|---|
| Cut dimension | | mm | |
| Crease position | | mm | |
| Print-to-cut registration | | mm | |
| Board weight variance | | % | |
| Colour match to approved proof (text) — how is it expressed, e.g. a ΔE figure or a visual standard | | — | |
| Delivered quantity over/under run | | % | |
| Glue line position | | mm | |
| Window film position | | mm | |

| Question | Answer |
|---|---|
| Is an over/under run billed, credited, or absorbed (text) | |
| Does the customer receive the over-run (Y/N) | |

## 8. Minimum order quantity

| Product or variant (ref) | MOQ (units) | What sets the MOQ (text) — plate cost, die, press minimum, material sheet count | Is it negotiable (Y/N) | Below-MOQ handling (text) — refuse, surcharge, or route to quote |
|---|---|---|---|---|
| | | | | |
| | | | | |
| | | | | |
| | | | | |

| Question | Answer |
|---|---|
| Absolute floor for this format, whatever the configuration (units) | |
| Does MOQ change by material (Y/N) — if Y, note it per material in §3 | |
| Does MOQ change by print method (Y/N) — if Y, note it in §4 | |
| Is a sample or one-off prototype available outside MOQ (Y/N) | |
| If Y, at what quantity and is it priced separately (text) | |

## 9. Valid quantity tiers

The quantity control is a **discrete tier selector**, not a free number field (`04-component-library.md` §4). Each tier shows its total, its unit price and the saving against the tier below, so the list has to be finite and ordered. Prices themselves go in sheet 07 — here, just the tiers.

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
| Above the highest tier, what happens (text) — route to quote, or extend by calculation | |
| Are intermediate quantities allowed, or tiers only (text) | |
| Do tiers differ by product within this format (Y/N) — if Y, copy this table per product | |

## 10. Unit weight, carton and pallet data

Needed for cart weight, shipping calculation and freight quoting, whatever U4 settles on for carriers.

| Attribute | Value | Unit | Notes (text) |
|---|---|---|---|
| Weight per unit, flat | | g | State the size it refers to, or give the formula in Notes |
| Weight per unit, assembled | | g | |
| Does unit weight scale with dimensions (Y/N) | | — | If Y, give the rule: gsm × blank area is usually enough |
| Units per shipping carton | | units | |
| Shipping carton dimensions W × D × H | | mm | Write as `W x D x H` |
| Carton gross weight when full | | kg | |
| Cartons per pallet layer | | units | |
| Layers per pallet | | units | |
| Pallet footprint (text) | | — | e.g. the standard pallet you ship on |
| Maximum pallet height including pallet | | mm | |
| Pallet gross weight | | kg | |
| Are cartons shipped flat or assembled (text) | | — | |

| Question | Answer |
|---|---|
| Does carton count vary by size (Y/N) — if Y, give it per stock size in §2.2 Notes | |
| Is there a different export pack specification (Y/N) | |

## 11. Combinations that cannot be produced

**The most important section in this sheet, and the one most often left blank.** Handoff §5.3: an unsupported combination must return a **named** constraint — never a clamped value, never a guessed price. The tier B configurator then shows that constraint and routes to a quote with the configuration preserved (`03-ux-flows.md` §2). Each rule below becomes one of those messages.

| ID | Rule in plain English (text) | Attribute A (text) | Attribute B (text) | Message to show the customer (text) | Block or route to quote (text) |
|---|---|---|---|---|---|
| *(format)* | *"X cannot be done when Y"* | *the first thing involved* | *the second* | *one sentence, no jargon, stating the limit* | *block / quote* |
| FC-01 | | | | | |
| FC-02 | | | | | |
| FC-03 | | | | | |
| FC-04 | | | | | |
| FC-05 | | | | | |
| FC-06 | | | | | |
| FC-07 | | | | | |
| FC-08 | | | | | |

Prompts, in case they help surface rules you take for granted:

- A material that cannot take a particular finish, or cannot be foiled
- A finish that cannot be combined with another finish on the same panel
- A dimension that exceeds the press or die limit on a heavier board only
- A structural style unavailable above or below a certain size
- A print method unavailable below a certain quantity, or above it
- A window that cannot sit on a particular panel or too close to a crease
- A food-contact board that cannot carry a particular ink, coating or lamination
- Anything that is technically possible but that you will not sell because the yield is unacceptable

The last one matters as much as the rest. A rule you enforce by judgement today has to be written down to be enforced by a server.

## 12. Imagery available

All current product imagery is third-party Pexels stock (audit F2) and cannot ship. Specifications in handoff §6.

| Shot | Required size | Exists today (Y/N) | Who holds it (text) | Can be shot by (date) | Notes (text) |
|---|---|---|---|---|---|
| Format category hero | 2000 × 1500 | | | | |
| Product primary | 1600 × 1200 | | | | |
| Product thumbnail | 400 × 400 | | | | |
| Material close-up, per material in §3 | 1600 × 1200 | | | | |
| Finish close-up, per finish in §5 | 1600 × 1200 | | | | |
| Die-line diagram, per structural style in §6 | vector SVG | | | | |

| Question | Answer |
|---|---|
| Is there existing photography of our own work we can use (Y/N) | |
| Do we hold permission to show customer-branded packaging (Y/N) — brand direction §6 requires named permission | |
| Are die-lines available as vector files (Y/N) | |

## 13. Claims already published about this format

These statements are live on the site today and unverified. Confirm, correct, or mark for removal. Sheet 09 holds the site-wide claims; these are the format-specific ones.

| Source | Claim as published | Confirm / Correct / Remove | Corrected wording (text) | Evidence reference (text) |
|---|---|---|---|---|
| `src/data/products.ts:16` | "Lightweight, fully-printed retail cartons for everyday products." | | | |
| `src/data/products.ts:18` | "Full-colour offset & digital print" | | | |
| `src/data/products.ts:18` | "Matte, gloss & soft-touch finish" | | | |
| `src/data/products.ts:18` | "Low minimums, fast turnaround" | | | |
| `src/data/industries.ts:31` | "Recyclable paperboard & rigid stock" | | | |
| `src/data/industries.ts:63` | "Grease-resistant kraft or SBS board" | | | |
| `src/data/industries.ts:223` | "Pharma-grade SBS board" | | | |
| `src/data/industries.ts:271` | "Soy or water-based inks" | | | |
| `src/data/industries.ts:287` | "Any size, full customisation" | | | |
| `src/data/industries.ts:335` | "Digital variable-data printing" | | | |

"Low minimums", "fast turnaround" and "any size" are the three to look at hardest: §8 replaces the first with a number, U4 replaces the second with a lead time, and §2.1 contradicts the third unless the range really is unbounded.

## 14. Open questions and sign-off

Anything you could not answer, and who can.

| # | Question (text) | Who can answer (text) | Needed by (date) |
|---|---|---|---|
| 1 | | | |
| 2 | | | |
| 3 | | | |
| 4 | | | |
| 5 | | | |

### Field coverage check

Tick each one before sign-off. Numbering matches [`README.md`](README.md) §5.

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
