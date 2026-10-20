# Format Specification — Inserts & Trays

**Dependency:** U2 · **Format slug:** `inserts-trays` · **Shop path:** `/packaging/inserts-trays/`
**Recommended tier:** **C — quote only** — confirm or change in [`08-tier-assignment-worksheet.md`](08-tier-assignment-worksheet.md)
**Read first:** [`README.md`](README.md) §4 for units and the five filling rules. Millimetres and GBP excluding VAT throughout.

`02-information-architecture.md` §3 recommends tier C on the basis that inserts are "usually priced as part of a parent box project". That is the distinctive question about this format and §1 asks it first, because the answer decides whether this is a product at all or an option on other products.

**If inserts are only ever sold alongside a box,** this format may be better modelled as an option inside the folding carton, rigid box and mailer configurators than as its own category — and that is a real decision with design consequences, so record it in §1 and in [`08-tier-assignment-worksheet.md`](08-tier-assignment-worksheet.md).

Tier C still needs §§2–7 and §§10–13. A tier C page is a real product page (`03-ux-flows.md` §2.3).

| | |
|---|---|
| Completed by (text) | |
| Role (text) | |
| Date completed (date) | |
| Source of the data (text) — tooling specs, supplier data sheets, estimator, experience | |
| Reviewed and approved by (text) | |

---

## 1. How this format is sold

Answer this before anything else in the sheet.

| Question | Answer |
|---|---|
| Are inserts ever sold on their own, without a box (Y/N) | |
| If Y, roughly what share of insert work is standalone (%) | |
| Should inserts be a category in their own right, or an option inside the box configurators (text) | |
| If an option, which formats should offer it (text) — folding cartons, mailers, rigid boxes | |
| Are inserts quoted as a line within a box quote, or quoted separately (text) | |
| Does an insert ever carry its own MOQ independent of the box (Y/N) | |

### Products within this format

| Product name (text) | Slug (ref) | Insert type covered (text) | Recommended tier (A/B/C) | Own page or one combined page (text) | Notes (text) |
|---|---|---|---|---|---|
| | | | | | |
| | | | | | |
| | | | | | |
| | | | | | |

**Confirm tier:** ☐ C, quote only ☐ Some configurations can be priced ☐ Not a standalone format at all — an option on other formats

## 2. Dimension ranges

An insert is dimensioned by the cavity it has to hold **and** by the box it has to sit inside, so both matter.

### 2.1 Overall insert range

| Axis | Minimum (mm) | Maximum (mm) | Step / increment (mm) | Notes (text) |
|---|---|---|---|---|
| Length (L) | | | | |
| Width (W) | | | | |
| Height / depth (H) | | | | |

| Additional bound | Value | Unit | Notes (text) |
|---|---|---|---|
| Minimum cavity dimension in any axis | | mm | The smallest pocket that can be cut or moulded reliably |
| Maximum cavity depth | | mm | |
| Minimum wall between two cavities | | mm | |
| Minimum wall between a cavity and the outer edge | | mm | |
| Maximum number of cavities per insert | | units | |
| Minimum corner radius of a cavity | | mm | |
| Does the maximum vary by material (Y/N) | | — | If `Y`, record per material in §3 and the rule in §11 |
| Clearance required between insert and box interior | | mm | |

### 2.2 Fit to the product

The single commercial promise of this format is "Precision-fit" (`products.ts:51`), so the fit figures are the specification.

| Attribute | Value | Unit | Notes (text) |
|---|---|---|---|
| Nominal clearance around the held product | | mm | |
| Tightest fit achievable | | mm | |
| Loosest fit still considered acceptable | | mm | |
| Does the customer supply the product for fit testing (Y/N) | | — | |
| Do we need a CAD model, a physical sample, or dimensions only (text) | | — | This belongs on the quote form |
| Do we fit-test before the full run (Y/N) | | — | |

## 3. Materials

Three materially different technologies sit in this format and they have almost nothing in common commercially. Fill the sub-table for each one you offer, and write "not offered" across any you do not.

### 3.1 Die-cut card and board

| Material code (ref) | Description (text) | Board type (text) | Weight (gsm) | Caliper (µm) | Flute, if corrugated (text) | Offered (Y/N) | Notes (text) |
|---|---|---|---|---|---|---|---|
| *(format)* | *one short phrase* | | *number only* | *number only* | | *Y or N* | |
| | | | | | | | |
| | | | | | | | |
| | | | | | | | |

### 3.2 Foam

| Material code (ref) | Foam type (text) | Density (kg/m³) | Thickness range (mm) | Colours available (text) | Anti-static / ESD (Y/N) | Offered (Y/N) | Notes (text) |
|---|---|---|---|---|---|---|---|
| *(format)* | *as the supplier names it* | *number only* | *write as `min-max`* | | *Y or N* | *Y or N* | |
| | | | | | | | |
| | | | | | | | |
| | | | | | | | |
| | | | | | | | |

| Question | Answer |
|---|---|
| Is foam cut, routed, or moulded (text) | |
| Maximum foam block or sheet size we can process (mm) | |
| Is foam laminated to board for a finished look (Y/N) | |
| Is any foam recyclable or recycled-content (Y/N/?) | |

### 3.3 Moulded pulp and fibre

| Material code (ref) | Description (text) | Pulp type (text) | Wall thickness (mm) | Surface finish (text) | Recycled content (%) | Offered (Y/N) | Notes (text) |
|---|---|---|---|---|---|---|---|
| | | | | | | | |
| | | | | | | | |
| | | | | | | | |

| Question | Answer |
|---|---|
| Does moulded pulp require a dedicated tool per design (Y/N) | |
| If Y, tool lead time (days) and tool life in units (text) — tool cost goes in sheet 07 | |
| Minimum quantity that makes a pulp tool viable (units) | |
| Is pulp tooling owned by us or by the customer (text) | |
| Can pulp be printed on (Y/N) | |
| Is pulp home-compostable or kerbside recyclable (Y/N/?) — evidence needed for either claim | |

### 3.4 Other materials

| Material code (ref) | Description (text) | Offered (Y/N) | Notes (text) |
|---|---|---|---|
| Moulded plastic / vacuum-formed | | | |
| Blister / clamshell | | | |
| Fabric-covered platform | | | |
| Corrugated honeycomb | | | |
| *(add any other)* | | | |

| Question | Answer |
|---|---|
| Which material is the default shown when a product page loads (ref) | |
| Which material is most commonly supplied (ref) | |

### 3.5 ESD and anti-static

The site claims "Anti-static & ESD-safe liners" (`products.ts:53`) and "ESD-safe liner options" (`industries.ts:303`). This is a technical claim with a measurable value, and electronics buyers will ask for it.

| Question | Answer |
|---|---|
| Are ESD-safe materials offered (Y/N) | |
| Which material codes (ref) | |
| Surface resistivity (Ω/sq) | |
| Is it anti-static, dissipative, or conductive (text) — these are different things | |
| To what standard is it specified (text) | |
| Is the figure from a supplier data sheet or our own test (text) | |
| Who holds the documentation (text) | |
| Does the ESD property degrade over time or with humidity (Y/N/?) | |

## 4. Print and marking

Most inserts are unprinted, so this section may be short. The exception is printed card inserts and printed pulp.

| Method (text) | Offered on this format (Y/N) | Applies to material codes (ref) | Max process colours (units) | Max spot colours (units) | Registration tolerance (mm) | Notes (text) |
|---|---|---|---|---|---|---|
| Offset litho | | | | | | |
| Digital | | | | | | |
| Flexo | | | | | | |
| Screen | | | | | | |
| Pad printing | | | | | | |
| Not printed — material colour only | | | | | | |
| *(add any other)* | | | | | | |

| Question | Answer |
|---|---|
| Can foam be printed or marked at all (Y/N) | |
| Can moulded pulp be printed (Y/N) | |
| Are stock material colours available instead of printing (Y/N) | |
| If Y, which colours, per material in §3 (text) | |
| Is a brand colour match possible on card inserts (Y/N), and how expressed (text) | |

## 5. Finishes and their constraints

| Finish (text) | Offered (Y/N) | Applies to material codes (ref) | Incompatible with (text) | Min order for this finish (units) | Lead-time impact (days) | Notes (text) |
|---|---|---|---|---|---|---|
| *(format)* | *Y or N* | *list codes, or "all"* | | *number only* | *additional working days* | |
| Matte lamination | | | | | | |
| Gloss lamination | | | | | | |
| Soft-touch lamination | | | | | | |
| Flocking / velvet | | | | | | |
| Fabric covering | | | | | | |
| Varnish | | | | | | |
| Foil stamping | | | | | | |
| Embossing | | | | | | |
| *(add any other)* | | | | | | |

## 6. Structural options

| Option (text) | Offered (Y/N) | Materials it requires (ref) | Dimension constraint (text) | Adds to lead time (days) | Notes (text) |
|---|---|---|---|---|---|
| Single-cavity platform | | | | | |
| Multi-cavity tray | | | | | |
| Die-cut card divider / egg-crate | | | | | |
| Fitted foam insert | | | | | |
| Two-layer foam, cut to depth | | | | | |
| Moulded pulp tray | | | | | |
| Pull-tab or finger notch | | | | | |
| Cable or accessory channel | | | | | |
| Document or leaflet pocket | | | | | |
| Lift-out tray | | | | | |
| Stacked / tiered trays | | | | | |
| Glued-in versus loose-fit (text) | | | | | |
| *(add any other)* | | | | | |

The site claims "Cable & accessory compartments" (`industries.ts:303`) and "Cupcake inserts & dividers" (`industries.ts:63`).

| Question | Answer |
|---|---|
| Is the insert supplied loose or fitted into the box by us (text) | |
| If fitted, is there an assembly charge (Y/N) — cost goes in sheet 07 | |
| Is any insert supplied flat for the customer to fold (Y/N) | |
| Are food-contact inserts offered (Y/N) — the bakery content implies they are | |
| If Y, which materials are certified and who holds the certificate (text) | |

### 6.1 Protection performance

The site claims inserts are "Engineered for drop protection" (`products.ts:53`).

| Question | Answer |
|---|---|
| Is drop protection tested, calculated, or estimated (text) | |
| If tested, to what standard and at what drop height (text) | |
| Maximum product weight an insert will reliably retain (kg) | |
| Is there a cushioning curve or G-force figure available (Y/N) | |
| Who holds the test documentation (text) | |
| Do we state a protection figure to customers today (Y/N) | |

## 7. Tolerances

Fit tolerance is the whole product here, so this section carries more commercial weight on this format than on any other.

| Attribute | Tolerance (± value) | Unit | Basis (text) |
|---|---|---|---|
| Cut dimension, card | | mm | |
| Cut dimension, foam | | mm | |
| Moulded dimension, pulp | | mm | |
| Cavity dimension | | mm | |
| Cavity depth | | mm | |
| Material thickness variance | | % | |
| Fit to the held product | | mm | |
| Crease / score position | | mm | |
| Print-to-cut registration, where printed | | mm | |
| Colour consistency, material colour (text) — how expressed | | — | |
| Delivered quantity over/under run | | % | |

| Question | Answer |
|---|---|
| Is foam tolerance looser than card tolerance (Y/N) — if Y, the product page should say so | |
| Is an over/under run billed, credited, or absorbed (text) | |
| Is a first-article fit approval required before the full run (Y/N) | |

## 8. Minimum order quantity

| Insert type or variant (ref) | MOQ (units) | What sets the MOQ (text) — die, pulp tool, foam block, setup | Is it negotiable (Y/N) | Below-MOQ handling (text) |
|---|---|---|---|---|
| | | | | |
| | | | | |
| | | | | |
| | | | | |

| Question | Answer |
|---|---|
| Absolute floor for this format, whatever the configuration (units) | |
| Does MOQ differ between card, foam and pulp (Y/N) — if Y, give each above | |
| If sold with a box, does the insert MOQ follow the box MOQ (Y/N) | |
| Is a one-off prototype insert available (Y/N) | |
| If Y, at what cost and lead time (text) | |
| Is a prototype charge credited against a subsequent order (Y/N) | |

## 9. Valid quantity tiers

**If this format is confirmed as tier C, write `n/a` here and move on.** Die-cut card dividers are the one insert type that might be standardisable enough to price, so if any configuration can carry a published price, it is probably that one.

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

| Attribute | Value | Unit | Notes (text) |
|---|---|---|---|
| Weight per unit, card | | g | State the size it refers to, or give the formula |
| Weight per unit, foam | | g | |
| Weight per unit, pulp | | g | |
| Does unit weight scale with dimensions (Y/N) | | — | If Y, give the rule |
| Shipped flat or formed (text) | | — | Foam and pulp cannot be flat-packed; card usually can |
| Units per shipping carton | | units | |
| Shipping carton dimensions W × D × H | | mm | Write as `W x D x H` |
| Carton gross weight when full | | kg | |
| Cartons per pallet layer | | units | |
| Layers per pallet | | units | |
| Pallet footprint (text) | | — | |
| Maximum pallet height including pallet | | mm | |
| Pallet gross weight | | kg | |

| Question | Answer |
|---|---|
| Are foam and pulp inserts nested or stacked for shipping (text) | |
| Does the low density of foam make this a volumetric rather than weight-based freight item (Y/N) | |
| If supplied fitted inside a box, are the weights already counted on the box sheet (Y/N) — avoids double counting in the cart | |
| Is there a different export pack specification (Y/N) | |

## 11. Combinations that cannot be produced

**The most important section in this sheet.** Handoff §5.3: an unsupported combination returns a **named** constraint, never a clamped value or a guessed price.

| ID | Rule in plain English (text) | Attribute A (text) | Attribute B (text) | Message to show the customer (text) | Block or route to quote (text) |
|---|---|---|---|---|---|
| *(format)* | *"X cannot be done when Y"* | | | *one sentence, stating the limit* | *block / quote* |
| IT-01 | | | | | |
| IT-02 | | | | | |
| IT-03 | | | | | |
| IT-04 | | | | | |
| IT-05 | | | | | |
| IT-06 | | | | | |
| IT-07 | | | | | |
| IT-08 | | | | | |

Prompts:

- A cavity too small or too deep to cut reliably in a given material
- A wall between cavities below the minimum for a given material
- Foam that cannot be printed, so a branded insert must be card
- Moulded pulp below the quantity that justifies a tool
- An ESD requirement that only one material can satisfy
- A food-contact requirement that excludes foam entirely
- A fit tolerance that card can hold but foam cannot
- A flocked or fabric finish unavailable on pulp
- An insert dimension that cannot fit inside the parent box with the required clearance
- Anything technically possible that you will not sell because the fit cannot be held consistently

## 12. Imagery available

All current imagery is third-party Pexels stock (audit F2) and cannot ship. Specifications in handoff §6. An insert photographed alone is hard to read — these need to be shown holding something.

| Shot | Required size | Exists today (Y/N) | Who holds it (text) | Can be shot by (date) | Notes (text) |
|---|---|---|---|---|---|
| Format category hero | 2000 × 1500 | | | | |
| Product primary, per insert type | 1600 × 1200 | | | | |
| Product thumbnail | 400 × 400 | | | | |
| Insert in the box, holding a product | 1600 × 1200 | | | | |
| Material close-up, per material in §3 | 1600 × 1200 | | | | |
| Multi-cavity tray from above | 1600 × 1200 | | | | |
| Foam cut detail showing cavity edge | 1600 × 1200 | | | | |
| Die-line / cavity layout diagram | vector SVG | | | | |

| Question | Answer |
|---|---|
| Do we hold physical samples that can be photographed (Y/N) | |
| Do we hold permission to show the customer product an insert was made for (Y/N) | |
| Are cavity layouts available as vector files (Y/N) | |

## 13. Claims already published about this format

Live on the site today and unverified. Confirm, correct, or mark for removal.

| Source | Claim as published | Confirm / Correct / Remove | Corrected wording (text) | Evidence reference (text) |
|---|---|---|---|---|
| `src/data/products.ts:51` | "Precision-fit foam, card and pulp trays that protect product." | | | |
| `src/data/products.ts:53` | "Die-cut & foam-moulded options" | | | |
| `src/data/products.ts:53` | "Anti-static & ESD-safe liners" | | | |
| `src/data/products.ts:53` | "Engineered for drop protection" | | | |
| `src/data/industries.ts:79` | "Foam, card or kraft inserts" | | | |
| `src/data/industries.ts:63` | "Cupcake inserts & dividers" | | | |
| `src/data/industries.ts:175` | "Custom insert engineering" | | | |
| `src/data/industries.ts:303` | "Moulded fibre or foam inserts" | | | |
| `src/data/industries.ts:303` | "ESD-safe liner options" | | | |
| `src/data/industries.ts:303` | "Cable & accessory compartments" | | | |
| `src/data/products.ts:25` | "Custom foam & pulp inserts" — published on the Rigid Boxes record | | | |

Two of these are measurable claims rather than descriptions. **"ESD-safe"** has a resistivity figure and a standard behind it or it does not — §3.5. **"Engineered for drop protection"** implies a test — §6.1. If neither has documentation, both come off the site rather than being reworded into something vaguer; brand direction §6.5 does not allow a softened version of an unevidenced claim.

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
| 5 | Dimension ranges, including cavity and fit | §2 | ☐ |
| 6 | Materials — card, foam, pulp, ESD | §3 | ☐ |
| 7 | Print methods and colour limits | §4 | ☐ |
| 8 | Finishes and constraints | §5 | ☐ |
| 9 | Structural options and protection performance | §6 | ☐ |
| 10 | Tolerances | §7 | ☐ |
| 11 | Minimum order quantity | §8 | ☐ |
| 12 | Valid quantity tiers | §9 — `n/a` if confirmed tier C | ☐ |
| 13 | Unit weight, carton and pallet data | §10 | ☐ |
| 14 | Price tier and price basis | sheets 07 and 08 | ☐ |
| — | Non-producible combinations | §11 | ☐ |
| — | **Whether this is a format or an option** | §1 | ☐ |

**Signed off by** (text) ______________________ **Date** (date) ____________
