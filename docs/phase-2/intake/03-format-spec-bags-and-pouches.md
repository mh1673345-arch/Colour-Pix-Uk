# Format Specification — Bags & Pouches

**Dependency:** U2 · **Format slug:** `bags-pouches` · **Shop path:** `/packaging/bags-pouches/`
**Recommended tier:** **B** — confirm or change in [`08-tier-assignment-worksheet.md`](08-tier-assignment-worksheet.md)
**Read first:** [`README.md`](README.md) §4 for units and the five filling rules. Millimetres and GBP excluding VAT throughout.

This is the one format built from **film rather than board**, so the material section asks for film structure, thickness in microns and barrier performance instead of gsm and grade. Where a column does not apply to a flexible product, write `n/a` rather than leaving it blank — a blank reads as "not yet answered".

| | |
|---|---|
| Completed by (text) | |
| Role (text) | |
| Date completed (date) | |
| Source of the data (text) — supplier data sheets, converter specs, estimator, experience | |
| Reviewed and approved by (text) | |

---

## 1. Products within this format

`02-information-architecture.md` §3 recommends two products: a **stand-up pouch** and a **flat pouch**, both tier B, on the basis that film structure and barrier choices drive cost. The existing content also claims a 3-side-seal style (`industries.ts:207`). Confirm, change or extend.

| Product name (text) | Slug (ref) | Style (text) | Recommended tier (A/B/C) | Sell online or quote only (text) | Notes (text) |
|---|---|---|---|---|---|
| | | | | | |
| | | | | | |
| | | | | | |
| | | | | | |

**Is this format sold at all, or quote-only?** (Y/N) ☐ Sold online ☐ Quote only — if quote only, §§9 and 14 can be skipped and sheet 07 is not needed for this format.

## 2. Dimension ranges and stock sizes

### 2.1 Overall range per axis

Pouches are specified differently from boxes. Give the ranges for the axes that apply to the styles you offer, and write `n/a` where one does not.

| Axis | Minimum (mm) | Maximum (mm) | Step / increment (mm) | Notes (text) |
|---|---|---|---|---|
| Width (W) — flat, sealed edge to sealed edge | | | | |
| Height (H) — including any seal and header | | | | |
| Bottom gusset depth — stand-up styles | | | | |
| Side gusset depth — if offered | | | | |
| Seal width | | | | |
| Header / hang-hole zone height | | | | |

| Additional bound | Value | Unit | Notes (text) |
|---|---|---|---|
| Minimum film roll width we can run | | mm | |
| Maximum film roll width we can run | | mm | |
| Does the maximum vary by film structure (Y/N) | | — | If `Y`, record per structure in §3 and the rule in §11 |
| Maximum fill volume | | ml | The practical limit, not the theoretical one |
| Maximum fill weight | | g | |

### 2.2 Stock sizes

If any pouch size is held as a standard, list it — that is what would make a tier A pouch possible. If there are none, write "none" in the first row.

| Size code (ref) | Style (text) | W (mm) | H (mm) | Gusset (mm) | Nominal fill volume (ml) | Nominal fill weight (g) | Notes (text) |
|---|---|---|---|---|---|---|---|
| | | | | | | | |
| | | | | | | | |
| | | | | | | | |
| | | | | | | | |
| | | | | | | | |
| | | | | | | | |

**Is the fill volume or weight a published figure, or indicative?** (text) ______ — it has to be one or the other before it goes on a product page.

## 3. Materials — film structures

One row per film structure you will actually offer. The site currently claims "High-barrier, resealable film" (`products.ts:39`) and "mylar" (`products.ts:37`); name the real laminate.

| Material code (ref) | Description (text) | Layer structure (text) — outer / middle / inner, e.g. as the converter writes it | Total thickness (µm) | Metallised (Y/N) | Clear or opaque (text) | Offered on this format (Y/N) | Max dimension override (mm) | Notes and constraints (text) |
|---|---|---|---|---|---|---|---|---|
| *(format)* | *one short phrase* | *as the supplier spec writes it* | *number only* | *Y or N* | | *Y or N* | *blank unless different from §2.1* | *what it cannot do* |
| | | | | | | | | |
| | | | | | | | | |
| | | | | | | | | |
| | | | | | | | | |
| | | | | | | | | |
| | | | | | | | | |
| | | | | | | | | |
| | | | | | | | | |

### 3.1 Barrier and performance

The commercial reason a buyer chooses one structure over another, and the reason "high-barrier" is a claim rather than a description until these cells are filled.

| Material code (ref) | OTR — oxygen transmission (cc/m²/day) | WVTR — moisture transmission (g/m²/day) | Test conditions (text) | Light barrier (text) | Seal strength (N/15mm) | Stated shelf life support (text) | Basis (text) — supplier data sheet, our test, estimate |
|---|---|---|---|---|---|---|---|
| | | | | | | | |
| | | | | | | | |
| | | | | | | | |
| | | | | | | | |

| Question | Answer |
|---|---|
| Which material is the default shown when a product page loads (ref) | |
| Any structure certified for direct food contact (Y/N) | |
| If Y, which codes, which scheme, and who holds the certificate (text) | |
| Any structure that is recyclable, mono-material or store-drop-off (Y/N) | |
| If Y, which, and under what scheme (text) — sheet 09 needs the evidence | |
| Any structure that is compostable or home-compostable (Y/N) | |
| If Y, which, and to what standard (text) | |
| Recycled content stated by the supplier (%) — note per material in §3 | |

## 4. Print methods and colour limits

| Method (text) | Offered on this format (Y/N) | Max process colours (units) | Max spot colours (units) | White ink available (Y/N) | Min repeat / image length (mm) | Max repeat / image length (mm) | Registration tolerance (mm) | Notes (text) |
|---|---|---|---|---|---|---|---|---|
| *(format)* | *Y or N* | *e.g. 4* | *e.g. 2* | *Y or N* | *number only* | *number only* | *± number* | |
| Rotogravure | | | | | | | | |
| Flexo | | | | | | | | |
| Digital, roll-fed | | | | | | | | |
| Surface print | | | | | | | | |
| Reverse print | | | | | | | | |
| *(add any other)* | | | | | | | | |

Cylinders and plates are the usual reason a pouch has a high minimum. This is where that gets established.

| Question | Answer |
|---|---|
| Does rotogravure require customer-specific cylinders (Y/N) | |
| If Y, are cylinders charged once or per run (text) — cost goes in sheet 07 | |
| How long are cylinders retained for a repeat order (text) | |
| Minimum quantity for rotogravure (units) | |
| Minimum quantity for flexo (units) | |
| Maximum quantity where digital is still economic (units) | |
| Below what quantity is digital the only option (units) | |
| Is unprinted / plain stock an option (Y/N) | |
| Is a spot-colour match to a brand reference possible (Y/N), and how is it expressed (text) | |

**Coverage bands.** The tier B configurator needs discrete bands.

| Band label (text) | Definition (text) | Coverage from (%) | Coverage to (%) |
|---|---|---|---|
| | | | |
| | | | |
| | | | |

## 5. Finishes and their constraints

The site claims "Matte, gloss & holographic finish" (`products.ts:39`, `industries.ts:207`).

| Finish (text) | Offered (Y/N) | Applies to material codes (ref) | Incompatible with (text) | Min order for this finish (units) | Lead-time impact (days) | Coverage limits (text) | Notes (text) |
|---|---|---|---|---|---|---|---|
| *(format)* | *Y or N* | *list codes, or "all"* | | *number only* | *additional working days* | | |
| Matte lacquer / finish | | | | | | | |
| Gloss finish | | | | | | | |
| Soft-touch finish | | | | | | | |
| Holographic | | | | | | | |
| Spot matte or spot gloss | | | | | | | |
| Metallic ink | | | | | | | |
| Clear window panel | | | | | | | |
| *(add any other)* | | | | | | | |

**Windows.** Only fill if a clear window or panel is offered.

| Question | Answer |
|---|---|
| Clear windows available (Y/N) | |
| Shapes available (text) — or is it any die-cut shape | |
| Maximum window area (mm²) | |
| Minimum margin from a seal (mm) | |
| Does a window change the barrier figures in §3.1 (Y/N) | |
| If Y, how (text) — this matters if shelf life is being claimed | |

## 6. Structural options

| Option (text) | Offered (Y/N) | Materials it requires (ref) | Dimension constraint (text) | Adds to lead time (days) | Notes (text) |
|---|---|---|---|---|---|
| Stand-up / doypack base | | | | | |
| Flat / pillow pouch | | | | | |
| 3-side-seal | | | | | |
| Side gusset | | | | | |
| Flat bottom / box pouch | | | | | |
| Resealable zip | | | | | |
| Child-resistant zip | | | | | |
| Tear notch | | | | | |
| Laser score / easy-open | | | | | |
| Hang hole / euro slot | | | | | |
| Degassing valve | | | | | |
| Spout and cap | | | | | |
| Tin tie | | | | | |
| Supplied as a roll for automated filling (Y/N) | | | | | |
| *(add any other)* | | | | | |

| Question | Answer |
|---|---|
| If child-resistant zips are offered, to what standard and who holds the test report (text) | |
| Are pouches supplied pre-made or as film on a roll (text) | |
| If pre-made, are they supplied flat-packed or boxed (text) | |

## 7. Tolerances

| Attribute | Tolerance (± value) | Unit | Basis (text) |
|---|---|---|---|
| Pouch width | | mm | |
| Pouch height | | mm | |
| Gusset depth | | mm | |
| Film thickness variance | | % | |
| Print-to-cut / seal registration | | mm | |
| Seal width | | mm | |
| Colour match to approved proof (text) — how expressed | | — | |
| Delivered quantity over/under run | | % | |
| Zip position | | mm | |

| Question | Answer |
|---|---|
| Is an over/under run billed, credited, or absorbed (text) | |
| Does the customer receive the over-run (Y/N) | |
| Is a leak or seal-integrity check performed, and on what sample size (text) | |

## 8. Minimum order quantity

Pouch minimums are usually set by cylinder or plate cost and by film run length, which is why this format is recommended as tier B rather than A.

| Product or variant (ref) | MOQ (units) | What sets the MOQ (text) — cylinders, plates, minimum film run, converter minimum | Is it negotiable (Y/N) | Below-MOQ handling (text) |
|---|---|---|---|---|
| | | | | |
| | | | | |
| | | | | |
| | | | | |

| Question | Answer |
|---|---|
| Absolute floor for this format, whatever the configuration (units) | |
| Minimum film run length, if that is the real constraint (m) | |
| Does MOQ change by film structure (Y/N) | |
| Does MOQ change by print method (Y/N) | |
| Is a sample or one-off prototype available outside MOQ (Y/N) | |
| If Y, at what quantity and is it priced separately (text) | |
| Is a digital or unprinted sample pouch available (Y/N) | |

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

| Attribute | Value | Unit | Notes (text) |
|---|---|---|---|
| Weight per unit, empty | | g | State the size it refers to, or give the formula |
| Does unit weight scale with dimensions (Y/N) | | — | If Y, give the rule: µm × area is usually enough |
| Units per inner bag or bundle | | units | |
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
| Does carton count vary by size (Y/N) | |
| Is there a different export pack specification (Y/N) | |
| Any storage condition or shelf-life limit on the empty pouches themselves (text) | |

## 11. Combinations that cannot be produced

**The most important section in this sheet.** Handoff §5.3: an unsupported combination returns a **named** constraint — never a clamped value, never a guessed price.

| ID | Rule in plain English (text) | Attribute A (text) | Attribute B (text) | Message to show the customer (text) | Block or route to quote (text) |
|---|---|---|---|---|---|
| *(format)* | *"X cannot be done when Y"* | | | *one sentence, stating the limit* | *block / quote* |
| BP-01 | | | | | |
| BP-02 | | | | | |
| BP-03 | | | | | |
| BP-04 | | | | | |
| BP-05 | | | | | |
| BP-06 | | | | | |
| BP-07 | | | | | |
| BP-08 | | | | | |

Prompts:

- A film structure that cannot take a zip, a valve or a spout
- A zip that cannot fit below a minimum pouch width
- A holographic or metallised film that cannot carry a clear window
- A compostable structure that cannot take a particular zip or lacquer
- A child-resistant zip unavailable below a certain size, or on a certain structure
- Rotogravure unavailable below a minimum quantity, because of cylinder cost
- A barrier claim that a window or a surface print invalidates
- A fill weight that a given structure or seal will not reliably carry
- Anything technically possible that you will not sell because the seal integrity is not dependable

## 12. Imagery available

All current imagery is third-party Pexels stock (audit F2) and cannot ship. Specifications in handoff §6.

| Shot | Required size | Exists today (Y/N) | Who holds it (text) | Can be shot by (date) | Notes (text) |
|---|---|---|---|---|---|
| Format category hero | 2000 × 1500 | | | | |
| Product primary, per style | 1600 × 1200 | | | | |
| Product thumbnail | 400 × 400 | | | | |
| Film finish close-up, per finish in §5 | 1600 × 1200 | | | | |
| Zip / valve / spout detail | 1600 × 1200 | | | | |
| Filled pouch standing, per style | 1600 × 1200 | | | | |
| Die-line / layout diagram, per style | vector SVG | | | | |

| Question | Answer |
|---|---|
| Is there existing photography of our own work we can use (Y/N) | |
| Do we hold permission to show customer-branded packaging (Y/N) | |
| Are pouch layouts available as vector files (Y/N) | |

## 13. Claims already published about this format

Live on the site today and unverified. Confirm, correct, or mark for removal.

| Source | Claim as published | Confirm / Correct / Remove | Corrected wording (text) | Evidence reference (text) |
|---|---|---|---|---|
| `src/data/products.ts:37` | "Flexible mylar and kraft pouches for food, CBD and retail." | | | |
| `src/data/products.ts:39` | "Stand-up & flat pouch styles" | | | |
| `src/data/products.ts:39` | "High-barrier, resealable film" | | | |
| `src/data/products.ts:39` | "Matte, gloss & holographic finish" | | | |
| `src/data/industries.ts:207` | "Stand-up, flat & 3-side-seal styles" | | | |
| `src/data/industries.ts:207` | "Resealable / child-resistant zips" | | | |
| `src/data/industries.ts:207` | "Food & CR-compliant options" | | | |
| `src/data/industries.ts:111` | "Inner poly liner compatible" | | | |
| `src/data/industries.ts:95` | "Child-resistant closure options" | | | |

Three carry real exposure. **"High-barrier"** means nothing without §3.1. **"Food-compliant"** needs a certificate, not an opinion. **"CR-compliant"** is a safety claim about a child-resistant closure, and §6 asks which standard and who holds the test report — if nobody does, the claim comes off the site rather than being softened.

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
| 6 | Materials — film structure, thickness, barrier | §3 | ☐ |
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
