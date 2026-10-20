# Format Specification — Rigid Boxes

**Dependency:** U2 · **Format slug:** `rigid-boxes` · **Shop path:** `/packaging/rigid-boxes/`
**Recommended tier:** **C — quote only** — confirm or change in [`08-tier-assignment-worksheet.md`](08-tier-assignment-worksheet.md)
**Read first:** [`README.md`](README.md) §4 for units and the five filling rules. Millimetres and GBP excluding VAT throughout.

`02-information-architecture.md` §3 recommends tier C here because wraps, magnets, inserts and hand assembly make reliable automatic pricing unrealistic. **Tier C does not mean this sheet matters less.** A tier C product page is a real product page — specifications, structural options, material choices, gallery (`03-ux-flows.md` §2.3) — it simply has a quote panel where a price panel would be. Everything in §§2–7 and §§10–13 is needed either way.

What tier C *does* change: §9 (published quantity tiers) can be marked `n/a`, and in sheet 07 only the tier price grid drops away. The setup, tooling, material, finishing and margin inputs are still needed, because that is what an estimator builds a quote from.

| | |
|---|---|
| Completed by (text) | |
| Role (text) | |
| Date completed (date) | |
| Source of the data (text) — supplier data sheets, estimator, experience |  |
| Reviewed and approved by (text) | |

---

## 1. Products within this format

`02-information-architecture.md` §3 recommends a single "rigid box enquiry" product. If the styles are different enough to deserve separate pages — a magnetic closure box and a drawer box sell to different briefs — say so here, because each page is its own search surface.

| Product name (text) | Slug (ref) | Style covered (text) | Recommended tier (A/B/C) | Own page or one combined page (text) | Notes (text) |
|---|---|---|---|---|---|
| | | | | | |
| | | | | | |
| | | | | | |
| | | | | | |

**Confirm tier:** ☐ C, quote only ☐ Some configurations can be priced — if the second, say which in §9 and fill the tier grid in sheet 07.

## 2. Dimension ranges and stock sizes

### 2.1 Overall range per axis

**Internal** dimensions. Rigid boxes have a meaningful wall thickness, so the internal/external distinction is not cosmetic here.

| Axis | Minimum (mm) | Maximum (mm) | Step / increment (mm) | Internal or external (text) |
|---|---|---|---|---|
| Length (L) | | | | |
| Width (W) | | | | |
| Height (H) | | | | |

| Additional bound | Value | Unit | Notes (text) |
|---|---|---|---|
| Wall thickness, finished | | mm | Board plus wrap |
| Minimum height that can be wrapped cleanly | | mm | |
| Maximum height before the wrap or corner fails | | mm | |
| Maximum sheet size for the wrap | | mm | Often the real cap on box size |
| Does the maximum vary by board thickness (Y/N) | | — | If `Y`, record per material in §3 and the rule in §11 |
| Lid clearance / tolerance between base and lid | | mm | |

### 2.2 Stock sizes

If any size is held as a standard — which is what a tier B or A rigid box would need — list it. Otherwise write "none".

| Size code (ref) | Style (text) | L (mm) | W (mm) | H (mm) | Board thickness (mm) | Die exists already (Y/N) | Notes (text) |
|---|---|---|---|---|---|---|---|
| | | | | | | | |
| | | | | | | | |
| | | | | | | | |
| | | | | | | | |
| | | | | | | | |

## 3. Materials

A rigid box has two material decisions — the **structural board** and the **wrap** — and they are priced and constrained separately.

### 3.1 Structural board

The site claims "1.5-3mm rigid greyboard" (`industries.ts:255`). Confirm the real range.

| Material code (ref) | Description (text) | Board type (text) | Thickness (mm) | Weight (gsm) | Grade or trade name (text) | Offered on this format (Y/N) | Max dimension override (mm) | Notes (text) |
|---|---|---|---|---|---|---|---|---|
| *(format)* | *one short phrase* | *e.g. greyboard / chipboard* | *1 dp* | *number only* | *as the mill names it* | *Y or N* | *blank unless different from §2.1* | |
| | | | | | | | | |
| | | | | | | | | |
| | | | | | | | | |
| | | | | | | | | |
| | | | | | | | | |

### 3.2 Wraps and coverings

The site claims "Fabric & leatherette wraps" (`products.ts:25`) and "Paper, fabric & leatherette wraps" (`industries.ts:255`).

| Wrap code (ref) | Description (text) | Type (text) — paper, fabric, leatherette, specialty | Weight (gsm) | Printable (Y/N) | Foilable (Y/N) | Embossable (Y/N) | Offered (Y/N) | Colour range (text) | Notes (text) |
|---|---|---|---|---|---|---|---|---|---|
| *(format)* | | | *number only* | *Y or N* | *Y or N* | *Y or N* | *Y or N* | *stock colours, or printed only* | |
| | | | | | | | | | |
| | | | | | | | | | |
| | | | | | | | | | |
| | | | | | | | | | |
| | | | | | | | | | |
| | | | | | | | | | |

### 3.3 Interior linings

| Lining code (ref) | Description (text) | Material (text) | Offered (Y/N) | Applies to which styles (text) | Notes (text) |
|---|---|---|---|---|---|
| | | | | | |
| | | | | | |
| | | | | | |

| Question | Answer |
|---|---|
| Which board is the default shown when a product page loads (ref) | |
| Which wrap is the default (ref) | |
| Are any wraps held in stock, or all bought per job (text) | |
| Recycled content stated by the supplier (%) — note per material above | |
| Is the finished box recyclable (Y/N/?) — a wrapped, magnet-fitted box often is not | |
| If there is a recyclability position, what is the evidence (text) | |

## 4. Print methods and colour limits

Printing on a rigid box happens on the **wrap**, before wrapping, which changes what is possible.

| Method (text) | Offered on this format (Y/N) | Max process colours (units) | Max spot colours (units) | White ink available (Y/N) | Min wrap sheet size (mm) | Max wrap sheet size (mm) | Registration tolerance (mm) | Notes (text) |
|---|---|---|---|---|---|---|---|---|
| *(format)* | *Y or N* | *e.g. 4* | *e.g. 2* | *Y or N* | *number only* | *number only* | *± number* | |
| Offset litho on wrap | | | | | | | | |
| Digital on wrap | | | | | | | | |
| Screen on wrap | | | | | | | | |
| Direct to assembled box | | | | | | | | |
| Foil only, no ink | | | | | | | | |
| *(add any other)* | | | | | | | | |

| Question | Answer |
|---|---|
| Can the interior be printed (Y/N) | |
| Can a fabric or leatherette wrap be printed at all (Y/N) — if not, add a rule in §11 | |
| Is unprinted stock-colour wrap an option (Y/N) | |
| Minimum quantity for offset on wrap, if higher than §8 (units) | |
| Is a brand spot-colour match possible (Y/N), and how is it expressed (text) | |
| Is print-to-wrap alignment guaranteed across a crease or corner (Y/N) | |

## 5. Finishes and their constraints

| Finish (text) | Offered (Y/N) | Applies to wrap codes (ref) | Incompatible with (text) | Min order for this finish (units) | Lead-time impact (days) | Coverage limits (text) | Notes (text) |
|---|---|---|---|---|---|---|---|
| *(format)* | *Y or N* | *list codes, or "all"* | | *number only* | *additional working days* | | |
| Matte lamination | | | | | | | |
| Gloss lamination | | | | | | | |
| Soft-touch lamination | | | | | | | |
| Spot UV | | | | | | | |
| Foil stamping | | | | | | | |
| Embossing | | | | | | | |
| Debossing | | | | | | | |
| Letterpress | | | | | | | |
| Edge painting / edge foiling | | | | | | | |
| Screen printing on finished box | | | | | | | |
| Ribbon detailing | | | | | | | |
| *(add any other)* | | | | | | | |

The existing content claims "Foil, deboss & letterpress" and "Hand-finishing & ribbon detailing" on luxury packaging (`industries.ts:319`). Those are the rows to be certain about.

## 6. Structural options

Hand assembly is what makes this format tier C, so the hand-work columns matter as much as the availability column.

| Option (text) | Offered (Y/N) | Board or wrap it requires (ref) | Dimension constraint (text) | Hand assembly time (min) | Adds to lead time (days) | Notes (text) |
|---|---|---|---|---|---|---|
| Magnetic closure | | | | | | |
| Drawer / slide-out | | | | | | |
| Flip-top / book-style | | | | | | |
| Two-piece lid and base | | | | | | |
| Telescoping lid | | | | | | |
| Collapsible / foldable rigid | | | | | | |
| Shoulder / neck box | | | | | | |
| Window cut-out | | | | | | |
| Ribbon pull | | | | | | |
| Fitted foam insert | | | | | | |
| Fitted card insert | | | | | | |
| Moulded pulp insert | | | | | | |
| Hinged with fabric spine | | | | | | |
| Magnetic flap with closure tab | | | | | | |
| *(add any other)* | | | | | | |

| Question | Answer |
|---|---|
| Magnet type and size offered (text) | |
| Magnet pull strength, if specified (text) | |
| Are magnets fully enclosed within the wrap (Y/N) | |
| Are collapsible rigid boxes genuinely offered (Y/N) — claimed at `industries.ts:47` and `:175` | |
| Are inserts quoted as part of the box, or separately against the Inserts & Trays format (text) | |
| Is any part of assembly automated (Y/N) | |
| Typical hand-assembly labour per box, all options combined (min) | |

## 7. Tolerances

Rigid box tolerances are usually looser than carton tolerances, and saying so plainly up front prevents a dispute later.

| Attribute | Tolerance (± value) | Unit | Basis (text) |
|---|---|---|---|
| External dimension | | mm | |
| Internal dimension | | mm | |
| Board thickness variance | | mm | |
| Wrap print-to-edge registration | | mm | |
| Lid-to-base fit / clearance | | mm | |
| Squareness | | mm | |
| Foil or emboss position | | mm | |
| Colour match to approved proof (text) — how expressed | | — | |
| Wrap colour consistency batch to batch (text) | | — | Fabric and leatherette are the risk here |
| Delivered quantity over/under run | | % | |

| Question | Answer |
|---|---|
| Is an over/under run billed, credited, or absorbed (text) | |
| Does the customer receive the over-run (Y/N) | |
| Is a cosmetic acceptance standard defined for hand-finished work (text) | |

## 8. Minimum order quantity

| Product or variant (ref) | MOQ (units) | What sets the MOQ (text) — tooling, wrap sheet count, hand-assembly setup, magnet order | Is it negotiable (Y/N) | Below-MOQ handling (text) |
|---|---|---|---|---|
| | | | | |
| | | | | |
| | | | | |
| | | | | |

| Question | Answer |
|---|---|
| Absolute floor for this format, whatever the configuration (units) | |
| Does MOQ change by wrap material (Y/N) | |
| Does MOQ change by structural style (Y/N) | |
| Is a one-off prototype or dummy available (Y/N) | |
| If Y, at what cost and lead time (text) — cost goes in sheet 07 | |
| Is a prototype charge credited against a subsequent order (Y/N) | |

## 9. Valid quantity tiers

**If this format is confirmed as tier C, write `n/a` here and move on.** Fill it only if some configuration will carry a published price.

| Tier | Quantity (units) | Offer on the site (Y/N) | Default selection (Y/N) | Notes (text) |
|---|---|---|---|---|
| 1 | | | | |
| 2 | | | | |
| 3 | | | | |
| 4 | | | | |
| 5 | | | | |
| 6 | | | | |

| Question | Answer |
|---|---|
| If quote only, should the page still show indicative quantity bands (Y/N) — bands without prices are allowed and help a buyer self-qualify | |
| If Y, what bands (text) | |

## 10. Unit weight, carton and pallet data

Rigid boxes are heavy and they ship assembled, which makes them the most expensive format to freight. These figures feed every shipping calculation.

| Attribute | Value | Unit | Notes (text) |
|---|---|---|---|
| Weight per unit, assembled | | g | State the size it refers to, or give the formula |
| Does unit weight scale with dimensions (Y/N) | | — | If Y, give the rule |
| Shipped assembled or flat (text) | | — | |
| Units per shipping carton | | units | |
| Shipping carton dimensions W × D × H | | mm | Write as `W x D x H` |
| Carton gross weight when full | | kg | |
| Cartons per pallet layer | | units | |
| Layers per pallet | | units | |
| Pallet footprint (text) | | — | |
| Maximum pallet height including pallet | | mm | |
| Pallet gross weight | | kg | |
| Individual protective packing used (text) | | — | Tissue, bag, sleeve |

| Question | Answer |
|---|---|
| Does carton count vary by size (Y/N) | |
| Is there a different export pack specification (Y/N) | |
| Are magnets a restriction for air freight (Y/N/?) | |

## 11. Combinations that cannot be produced

**The most important section in this sheet, and a long list for this format** — a rigid box has more interacting options than any other format here. Handoff §5.3: an unsupported combination returns a **named** constraint, never a clamped value or a guessed price. Even on a quote-only format, these rules drive what the quote form will and will not accept.

| ID | Rule in plain English (text) | Attribute A (text) | Attribute B (text) | Message to show the customer (text) | Block or route to quote (text) |
|---|---|---|---|---|---|
| *(format)* | *"X cannot be done when Y"* | | | *one sentence, stating the limit* | *block / quote* |
| RB-01 | | | | | |
| RB-02 | | | | | |
| RB-03 | | | | | |
| RB-04 | | | | | |
| RB-05 | | | | | |
| RB-06 | | | | | |
| RB-07 | | | | | |
| RB-08 | | | | | |
| RB-09 | | | | | |
| RB-10 | | | | | |

Prompts:

- A wrap that cannot be printed, only foiled or blocked
- A fabric that cannot be laminated, or cannot take spot UV
- A magnetic closure unavailable below a minimum size or board thickness
- A drawer style that cannot take a window
- A collapsible construction that cannot carry a magnet
- An emboss that cannot sit near a corner, a crease or an edge
- A board thickness that cannot be wrapped at a small box size
- An edge-painted finish that cannot combine with a particular wrap
- A size that exceeds the maximum wrap sheet, even though the board allows it
- Anything technically possible that you will not sell because the hand-finish quality is not dependable

## 12. Imagery available

All current imagery is third-party Pexels stock (audit F2) and cannot ship. Specifications in handoff §6. This format sells on tactility, so material close-ups matter more here than anywhere else — brand direction §5 specifies raking light and shallow depth of field for exactly this.

| Shot | Required size | Exists today (Y/N) | Who holds it (text) | Can be shot by (date) | Notes (text) |
|---|---|---|---|---|---|
| Format category hero | 2000 × 1500 | | | | |
| Product primary, per style in §6 | 1600 × 1200 | | | | |
| Product thumbnail | 400 × 400 | | | | |
| Wrap material close-up, per wrap in §3.2 | 1600 × 1200 | | | | |
| Finish close-up, per finish in §5 | 1600 × 1200 | | | | |
| Open box showing lining and insert | 1600 × 1200 | | | | |
| Magnet closure in action | 1600 × 1200 | | | | |
| Die-line diagram, per style | vector SVG | | | | |

| Question | Answer |
|---|---|
| Do we hold physical samples that can be photographed (Y/N) | |
| Is there a wrap swatch set that could be shot as a material library (Y/N) | |
| Do we hold permission to show customer-branded packaging (Y/N) | |

## 13. Claims already published about this format

Live on the site today and unverified. Confirm, correct, or mark for removal.

| Source | Claim as published | Confirm / Correct / Remove | Corrected wording (text) | Evidence reference (text) |
|---|---|---|---|---|
| `src/data/products.ts:23` | "Heavyweight, premium-feel boxes for luxury and gifting lines." | | | |
| `src/data/products.ts:25` | "Magnetic, drawer & flip-top styles" | | | |
| `src/data/products.ts:25` | "Fabric & leatherette wraps" | | | |
| `src/data/products.ts:25` | "Custom foam & pulp inserts" | | | |
| `src/data/industries.ts:255` | "1.5-3mm rigid greyboard" | | | |
| `src/data/industries.ts:255` | "Paper, fabric & leatherette wraps" | | | |
| `src/data/industries.ts:47` | "Collapsible rigid options" | | | |
| `src/data/industries.ts:175` | "Rigid, folding & collapsible formats" | | | |
| `src/data/industries.ts:175` | "Low minimums for seasonal runs" | | | |
| `src/data/industries.ts:319` | "Foil, deboss & letterpress" | | | |
| `src/data/industries.ts:319` | "Hand-finishing & ribbon detailing" | | | |
| `src/data/industries.ts:319` | "Bespoke structural engineering" | | | |

"1.5-3mm rigid greyboard" is the only published figure anywhere in the catalogue that looks like a real specification — §3.1 either confirms it or replaces it. "Low minimums" needs the number from §8.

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
| 6 | Materials — board, wrap, lining | §3 | ☐ |
| 7 | Print methods and colour limits | §4 | ☐ |
| 8 | Finishes and constraints | §5 | ☐ |
| 9 | Structural options | §6 | ☐ |
| 10 | Tolerances | §7 | ☐ |
| 11 | Minimum order quantity | §8 | ☐ |
| 12 | Valid quantity tiers | §9 — `n/a` if confirmed tier C | ☐ |
| 13 | Unit weight, carton and pallet data | §10 | ☐ |
| 14 | Price tier and price basis | sheets 07 and 08 | ☐ |
| — | Non-producible combinations | §11 | ☐ |

**Signed off by** (text) ______________________ **Date** (date) ____________
