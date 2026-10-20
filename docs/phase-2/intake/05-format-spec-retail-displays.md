# Format Specification — Retail Displays

**Dependency:** U2 · **Format slug:** `retail-displays` · **Shop path:** `/packaging/retail-displays/`
**Recommended tier:** **C — quote only** — confirm or change in [`08-tier-assignment-worksheet.md`](08-tier-assignment-worksheet.md)
**Read first:** [`README.md`](README.md) §4 for units and the five filling rules. Millimetres and GBP excluding VAT throughout.

`02-information-architecture.md` §3 recommends tier C because each display is structurally engineered for a specific product. **That does not make this sheet optional.** A tier C product page is a real product page with real specifications (`03-ux-flows.md` §2.3) — it has a quote panel where a price panel would be. Everything in §§2–7 and §§10–13 is needed either way.

What tier C changes: §9 (published quantity tiers) can be marked `n/a`, and in sheet 07 only the tier price grid drops away. Setup, tooling, material, finishing and margin inputs are still needed — that is what a quote is built from.

This format has one requirement no other format has: **a display has to hold weight and stay upright.** §3.1 and §6.1 exist for that, and they are what turns "engineered to convert shoppers" into something a buyer can rely on.

| | |
|---|---|
| Completed by (text) | |
| Role (text) | |
| Date completed (date) | |
| Source of the data (text) — structural design, supplier data sheets, estimator, experience | |
| Reviewed and approved by (text) | |

---

## 1. Products within this format

`02-information-architecture.md` §3 recommends a single "display enquiry" product. The site claims three distinct formats — counter, floor and pallet (`products.ts:46`) — which sell to different briefs and different budgets, so each may deserve its own page.

| Product name (text) | Slug (ref) | Display type covered (text) | Recommended tier (A/B/C) | Own page or one combined page (text) | Notes (text) |
|---|---|---|---|---|---|
| | | | | | |
| | | | | | |
| | | | | | |
| | | | | | |

**Confirm tier:** ☐ C, quote only ☐ Some configurations can be priced — if the second, say which in §9 and fill the tier grid in sheet 07.

**Do we design the structure, or work to a customer's drawing?** (text) ______________ — this decides whether the quote form has to capture a brief or a specification, and whether a design fee belongs in sheet 07.

## 2. Dimension ranges

Displays are specified by type, so give the range **per display type** rather than one range for the format.

### 2.1 Range per display type

| Display type (text) | Min W (mm) | Max W (mm) | Min D (mm) | Max D (mm) | Min H (mm) | Max H (mm) | Notes (text) |
|---|---|---|---|---|---|---|---|
| Counter / countertop | | | | | | | |
| Floor-standing | | | | | | | |
| Pallet display | | | | | | | |
| Shelf-ready / shelf tray | | | | | | | |
| Dump bin | | | | | | | |
| Clip strip | | | | | | | |
| *(add any other)* | | | | | | | |

| Additional bound | Value | Unit | Notes (text) |
|---|---|---|---|
| Maximum flat blank width | | mm | The die, table or corrugator limit |
| Maximum flat blank length | | mm | |
| Maximum assembled height before stability fails | | mm | |
| Minimum footprint for a floor unit to stand safely | | mm | Write as `W x D` |
| Pallet footprint a pallet display must fit (text) | | — | |
| Maximum overhang beyond the pallet | | mm | |
| Does the maximum vary by board grade (Y/N) | | — | If `Y`, record per material in §3 and the rule in §11 |

### 2.2 Shelves and tiers

| Attribute | Value | Unit | Notes (text) |
|---|---|---|---|
| Minimum shelves per unit | | units | |
| Maximum shelves per unit | | units | |
| Minimum shelf pitch / vertical gap | | mm | |
| Shelf depth range | | mm | Write as `min-max` |
| Is shelf angle / rake available (Y/N) | | — | |
| Maximum header card size | | mm | Write as `W x H` |
| Is a header card separate or integral (text) | | — | |

## 3. Materials

| Material code (ref) | Flute profile (text) | Wall (text) — single, double, triple | Liner outside (text) | Liner inside (text) | Board weight (gsm) | Offered on this format (Y/N) | Max dimension override (mm) | Notes (text) |
|---|---|---|---|---|---|---|---|---|
| *(format)* | *the flute letter you buy it as* | *single / double* | | | *number only* | *Y or N* | *blank unless different from §2.1* | |
| | | | | | | | | |
| | | | | | | | | |
| | | | | | | | | |
| | | | | | | | | |
| | | | | | | | | |

**Non-corrugated components.** If displays are built with anything other than corrugated board, list it — it changes cost, tooling and recyclability.

| Component (text) | Material (text) | Offered (Y/N) | Notes (text) |
|---|---|---|---|
| Base reinforcement | | | |
| Shelf reinforcement | | | |
| Foamboard / rigid panel | | | |
| Plastic or acrylic element | | | |
| Metal fixing or hook | | | |
| *(add any other)* | | | |

### 3.1 Load bearing and stability

**The section that matters most on this format.** A display that collapses in a store is a commercial failure, and these are the figures a retail buyer will ask for.

| Material code (ref) | Max load per shelf (kg) | Max total load per unit (kg) | Load distribution assumed (text) | Stacking strength when packed (kg) | ECT (kN/m) | Tested or estimated (text) | Basis (text) |
|---|---|---|---|---|---|---|---|
| | | | | | | | |
| | | | | | | | |
| | | | | | | | |
| | | | | | | | |

| Question | Answer |
|---|---|
| Is load capacity tested, calculated, or estimated from experience (text) | |
| Is there a stability or tip test (Y/N) | |
| If Y, to what standard and who holds the report (text) | |
| Is there a humidity or storage caveat on load capacity (Y/N) | |
| If Y, what is it (text) — it belongs on the product page, not in a footnote | |
| Do we state a load figure to customers today (Y/N) | |

## 4. Print methods and colour limits

| Method (text) | Offered on this format (Y/N) | Max process colours (units) | Max spot colours (units) | White ink available (Y/N) | Min blank size (mm) | Max blank size (mm) | Registration tolerance (mm) | Notes (text) |
|---|---|---|---|---|---|---|---|---|
| *(format)* | *Y or N* | *e.g. 4* | *e.g. 2* | *Y or N* | *number only* | *number only* | *± number* | |
| Flexo, direct to board | | | | | | | | |
| Litho-laminated | | | | | | | | |
| Digital, direct to board | | | | | | | | |
| Digital wide-format on a mounted sheet | | | | | | | | |
| Screen | | | | | | | | |
| *(add any other)* | | | | | | | | |

The site claims "Full-colour brand wraps" (`products.ts:46`).

| Question | Answer |
|---|---|
| Is a full wrap genuinely available on every display type (Y/N) | |
| Can shelves and interior panels be printed (Y/N) | |
| Is unprinted / plain board an option (Y/N) | |
| Minimum quantity for litho-lamination, if higher than §8 (units) | |
| Is a brand spot-colour match possible (Y/N), and how is it expressed (text) | |
| Does the print have to align across separate components (Y/N) — if so, what tolerance (§7) | |

## 5. Finishes and their constraints

| Finish (text) | Offered (Y/N) | Applies to material codes (ref) | Incompatible with (text) | Min order for this finish (units) | Lead-time impact (days) | Coverage limits (text) | Notes (text) |
|---|---|---|---|---|---|---|---|
| *(format)* | *Y or N* | *list codes, or "all"* | | *number only* | *additional working days* | | |
| Matte lamination | | | | | | | |
| Gloss lamination | | | | | | | |
| Varnish | | | | | | | |
| Aqueous coating | | | | | | | |
| Spot UV | | | | | | | |
| Scuff-resistant coating | | | | | | | |
| Water-resistant coating | | | | | | | |
| *(add any other)* | | | | | | | |

Scuff resistance deserves a decision rather than a tick. A display is handled repeatedly in a store, which is a harsher life than a carton has.

| Question | Answer |
|---|---|
| Is a scuff or abrasion standard applied (Y/N) | |
| Does any finish reduce load capacity (Y/N) — if Y, note it in §3.1 | |
| Does any finish prevent recycling (Y/N) | |

## 6. Structural options

| Option (text) | Offered (Y/N) | Materials it requires (ref) | Dimension constraint (text) | Assembly time (min) | Adds to lead time (days) | Notes (text) |
|---|---|---|---|---|---|---|
| Pop-up / one-motion assembly | | | | | | |
| Flat-pack, assembled in store | | | | | | |
| Pre-assembled, shipped built | | | | | | |
| Pre-packed with product (shelf-ready) | | | | | | |
| Header card | | | | | | |
| Adjustable shelves | | | | | | |
| Fixed shelves | | | | | | |
| Shelf dividers | | | | | | |
| Product pushers or gravity feed | | | | | | |
| Base weight / ballast pocket | | | | | | |
| Interlocking side wings | | | | | | |
| Die-cut product apertures | | | | | | |
| Wheels or castors | | | | | | |
| *(add any other)* | | | | | | |

### 6.1 Assembly

The site claims "Easy pop-up assembly" and "Flat-pack shipping" (`products.ts:46`, `industries.ts:127`). Store staff assemble these, usually in a hurry.

| Question | Answer |
|---|---|
| Typical in-store assembly time (min) | |
| Does assembly need tools (Y/N) | |
| Does assembly need tape or glue (Y/N) | |
| Are assembly instructions supplied (Y/N) | |
| If Y, printed on the unit, on a sheet, or online (text) | |
| Can a single person assemble a floor unit alone (Y/N) | |
| Is a pre-assembled option offered, and does it change the freight class (text) | |

## 7. Tolerances

| Attribute | Tolerance (± value) | Unit | Basis (text) |
|---|---|---|---|
| Cut dimension | | mm | |
| Crease / score position | | mm | |
| Assembled overall height | | mm | |
| Shelf pitch | | mm | |
| Print-to-cut registration | | mm | |
| Print alignment between separate components | | mm | |
| Board weight variance | | % | |
| Colour match to approved proof (text) — how expressed | | — | |
| Squareness of the assembled unit | | mm | |
| Delivered quantity over/under run | | % | |

| Question | Answer |
|---|---|
| Is an over/under run billed, credited, or absorbed (text) | |
| Does the customer receive the over-run (Y/N) | |
| Is a first-article or sample unit approved before the full run (Y/N) | |

## 8. Minimum order quantity

| Display type or variant (ref) | MOQ (units) | What sets the MOQ (text) — tooling, die, structural design time, board sheet count | Is it negotiable (Y/N) | Below-MOQ handling (text) |
|---|---|---|---|---|
| | | | | |
| | | | | |
| | | | | |
| | | | | |

| Question | Answer |
|---|---|
| Absolute floor for this format, whatever the configuration (units) | |
| Does MOQ change by display type (Y/N) | |
| Is a structural design or engineering fee charged separately (Y/N) | |
| If Y, how much and is it credited against an order (text) — cost goes in sheet 07 | |
| Is a prototype or white sample available (Y/N) | |
| If Y, at what cost and lead time (text) | |
| How long does structural design typically take (days) | |

## 9. Valid quantity tiers

**If this format is confirmed as tier C, write `n/a` here and move on.**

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
| If quote only, should the page show indicative quantity bands (Y/N) | |
| If Y, what bands (text) | |

## 10. Unit weight, carton and pallet data

Displays ship flat but bulky, and a floor unit is often a pallet item on its own. These figures feed the shipping calculation and the freight class.

| Attribute | Value | Unit | Notes (text) |
|---|---|---|---|
| Weight per unit, flat | | g | State the display type it refers to |
| Weight per unit, assembled | | g | |
| Does unit weight scale with dimensions (Y/N) | | — | If Y, give the rule |
| Flat pack dimensions W × D × H | | mm | Write as `W x D x H` |
| Units per bundle or shipping pack | | units | |
| Bundle gross weight | | kg | |
| Bundles per pallet layer | | units | |
| Layers per pallet | | units | |
| Pallet footprint (text) | | — | |
| Maximum pallet height including pallet | | mm | |
| Pallet gross weight | | kg | |
| Units per pallet, flat | | units | |

| Question | Answer |
|---|---|
| Above what quantity does this always ship as freight rather than parcel (units) | |
| Does any display type exceed a standard parcel size limit even as a single unit (Y/N) | |
| If pre-packed with product, who fills it and where (text) | |
| Is there a different export pack specification (Y/N) | |

## 11. Combinations that cannot be produced

**The most important section in this sheet.** Handoff §5.3: an unsupported combination returns a **named** constraint, never a clamped value or a guessed price. On a quote-only format these rules govern what the quote form accepts and what it refuses outright.

| ID | Rule in plain English (text) | Attribute A (text) | Attribute B (text) | Message to show the customer (text) | Block or route to quote (text) |
|---|---|---|---|---|---|
| *(format)* | *"X cannot be done when Y"* | | | *one sentence, stating the limit* | *block / quote* |
| RD-01 | | | | | |
| RD-02 | | | | | |
| RD-03 | | | | | |
| RD-04 | | | | | |
| RD-05 | | | | | |
| RD-06 | | | | | |
| RD-07 | | | | | |
| RD-08 | | | | | |

Prompts:

- A single-wall board that will not carry a stated shelf load
- A height that cannot stand safely on a given footprint
- A shelf count that will not fit the stated height at the minimum pitch
- A pop-up construction unavailable above a certain size
- A pallet display that cannot exceed the pallet footprint
- A gravity feed or pusher that needs a minimum shelf depth
- A load figure that a particular finish or humidity condition invalidates
- Anything technically possible that you will not sell because it will not survive a store

## 12. Imagery available

All current imagery is third-party Pexels stock (audit F2) and cannot ship. Specifications in handoff §6. This format is the hardest to photograph convincingly, because an empty display does not sell — it needs to be shown in use.

| Shot | Required size | Exists today (Y/N) | Who holds it (text) | Can be shot by (date) | Notes (text) |
|---|---|---|---|---|---|
| Format category hero | 2000 × 1500 | | | | |
| Product primary, per display type | 1600 × 1200 | | | | |
| Product thumbnail | 400 × 400 | | | | |
| In-store or in-situ, stocked with product | 1600 × 1200 | | | | |
| Flat-pack state, showing how it ships | 1600 × 1200 | | | | |
| Assembly sequence | 1600 × 1200 | | | | |
| Header card detail | 1600 × 1200 | | | | |
| Die-line diagram, per display type | vector SVG | | | | |

| Question | Answer |
|---|---|
| Do we have photography of our displays in a real retail environment (Y/N) | |
| Do we hold permission to show that retailer and that brand (Y/N) — brand direction §6 requires named permission | |
| Are structural drawings available as vector files (Y/N) | |

## 13. Claims already published about this format

Live on the site today and unverified. Confirm, correct, or mark for removal.

| Source | Claim as published | Confirm / Correct / Remove | Corrected wording (text) | Evidence reference (text) |
|---|---|---|---|---|
| `src/data/products.ts:44` | "Counter and floor displays engineered to convert shoppers." | | | |
| `src/data/products.ts:46` | "Counter, floor & pallet formats" | | | |
| `src/data/products.ts:46` | "Easy pop-up assembly" | | | |
| `src/data/products.ts:46` | "Full-colour brand wraps" | | | |
| `src/data/industries.ts:127` | "Counter, floor & pallet formats" | | | |
| `src/data/industries.ts:127` | "Single/double-wall corrugated" | | | |
| `src/data/industries.ts:127` | "Custom shelf & divider layouts" | | | |
| `src/data/industries.ts:127` | "Flat-pack shipping" | | | |

"Engineered to convert shoppers" is a marketing claim about an outcome we do not measure. Either it is supported by something — a retailer result we have permission to cite — or it should be replaced with what the displays actually do, which §§3.1 and 6.1 describe far better than the current wording.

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
| 6 | Materials — board, components, load bearing | §3 | ☐ |
| 7 | Print methods and colour limits | §4 | ☐ |
| 8 | Finishes and constraints | §5 | ☐ |
| 9 | Structural options and assembly | §6 | ☐ |
| 10 | Tolerances | §7 | ☐ |
| 11 | Minimum order quantity | §8 | ☐ |
| 12 | Valid quantity tiers | §9 — `n/a` if confirmed tier C | ☐ |
| 13 | Unit weight, carton and pallet data | §10 | ☐ |
| 14 | Price tier and price basis | sheets 07 and 08 | ☐ |
| — | Non-producible combinations | §11 | ☐ |

**Signed off by** (text) ______________________ **Date** (date) ____________
