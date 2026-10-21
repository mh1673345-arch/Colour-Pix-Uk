# U2 / U3 Business Intake Pack

**Created:** 17 October 2026
**Purpose:** convert the two dependencies that block Phase 4 — **U2** (product specifications) and **U3** (pricing and cost inputs) — from open questions into documents the Colourpix team and Hassan can fill in.
**Holders:** Colourpix production / operations (U2), Colourpix commercial (U3), Hassan (approval authority and tier decisions).

Nothing in this pack is a specification, a cost or a tolerance. **Every cell that the business must supply is empty.** Where Phase 2 already recommends something — the A/B/C tier mapping — it is presented as a recommendation to confirm or overturn, with a column for the reason.

---

## 1. Why Phase 4 is blocked until this is done

`05-handoff-spec.md` §8 gates Phase 4 on U2 and U3. That is not a formality, and it is not something design can route around. Concretely:

| Phase 4 work item | What it needs from this pack | Why it cannot start without it |
|---|---|---|
| Product catalogue (`colourpix-core/includes/products/`) | Sheets 01–06, fields 5–13 | The repo supplies 4 of the 14 required product fields and **none** of the commercial ones (`00-repo-audit-findings.md` §A). There is nothing to import. |
| Configurator option groups | §§3–6 of each format sheet | An option group renders the options that exist. An unknown option set means an unknown interface, not a flexible one. |
| Server-side combination validation | §11 of each format sheet | Handoff §5.3 forbids clamping a value or guessing a price for an unsupported combination — it must return a **named** constraint. A named constraint requires a written rule. |
| Dimension inputs and unit conversion | §2 of each format sheet | The input needs a real min/max per axis to validate against. Handoff §5.4 stores mm canonically; without ranges there is nothing to bound. |
| Quantity tier selector | §9 of each format sheet | Phase 2 replaced free-text quantity (audit F3) with a **discrete** tier selector. Discrete tiers have to be enumerated. |
| Tier A price tables | Sheet 07 + sheet 08 | A tier table is a grid of real prices. There is no design substitute for one. |
| Tier B calculation rules | Sheet 07 | The prototype's tier B price is simulated behind an artificial delay (handoff §7.3). It demonstrates the interaction contract, not an approved calculation. |
| Tier A/B/C assignment per product | Sheet 08 | The designs render all three tiers so products can be reassigned without new design work — but something has to do the assigning. |
| Shipping, cart weight, freight | §10 of each format sheet | Unit weight and carton/pallet data are inputs to every shipping calculation, whichever carrier U4 settles on. |
| Filter facets on category pages | §§3–6 of each format sheet | Facets are generated from attribute values. No attributes, no facets. |
| Product pages going live | Sheet 09 + §12 of each format sheet | Brand direction §6.5 and Phase 1 §5 forbid publishing an unverified claim. Every claim currently in the content is unverified. |

## 2. What is in the pack

| # | File | Dependency | Holder | Done? |
|---|---|---|---|---|
| 01 | [`01-format-spec-folding-cartons.md`](01-format-spec-folding-cartons.md) | U2 | | ☐ |
| 02 | [`02-format-spec-corrugated-mailers.md`](02-format-spec-corrugated-mailers.md) | U2 | | ☐ |
| 03 | [`03-format-spec-bags-and-pouches.md`](03-format-spec-bags-and-pouches.md) | U2 | | ☐ |
| 04 | [`04-format-spec-rigid-boxes.md`](04-format-spec-rigid-boxes.md) | U2 | | ☐ |
| 05 | [`05-format-spec-retail-displays.md`](05-format-spec-retail-displays.md) | U2 | | ☐ |
| 06 | [`06-format-spec-inserts-and-trays.md`](06-format-spec-inserts-and-trays.md) | U2 | | ☐ |
| 07 | [`07-cost-input-sheet.md`](07-cost-input-sheet.md) — also as [`colourpix-cost-inputs.xlsx`](colourpix-cost-inputs.xlsx) | U3 | | ☐ |
| 08 | [`08-tier-assignment-worksheet.md`](08-tier-assignment-worksheet.md) | U2 + U3 | | ☐ |
| 09 | [`09-claims-verification-checklist.md`](09-claims-verification-checklist.md) | U2 / U10 | | ☐ |

The cost sheet exists in both markdown and spreadsheet form. **Fill in whichever one suits you and ignore the other** — they ask for exactly the same things. The spreadsheet is likely easier, because the cost grids repeat per format and per quantity break, and the margin figures invite arithmetic.

## 3. What to complete first, and why

**Step 1 — Sheet 08, the tier assignment worksheet.** Half an hour, and it changes how much of the rest is needed. A format confirmed as **tier C (quote only)** does not need quantity tiers or a price table at all — only specifications, MOQ and constraints. A format moved **up** into tier A needs a full price grid that the current recommendation does not ask for. Doing this first can remove work from steps 2 and 3; doing it last means redoing them.

Sheet 08 also carries the **Labels & Stickers** question (audit F7). Answer it in step 1: if it is a seventh format, it needs a seventh specification sheet, and that is better known now than in Phase 4.

**Step 2 — Sheets 01–06, in tier order.** Do the tier A and B formats first (under the current recommendation: folding cartons, corrugated mailers, bags and pouches). They are what the configurator and the price engine are built against, so they sit on the critical path. Tier C formats still need their sheets — a tier C product page is a real product page with real specifications (`03-ux-flows.md` §2) — but they block less.

**Step 3 — Sheet 07, the cost input sheet.** Costs attach to *named* materials, print methods and finishes, so the format sheets have to name them first. Filling 07 before 01–06 means inventing labels that then have to be reconciled.

**Step 4 — Sheet 09, the claims checklist.** Independent of everything above and can run in parallel from day one, because it is held by whoever can produce certificates, supplier documentation and trading records rather than by production. It is the only sheet where "drop the claim" is a complete and acceptable answer.

## 4. How to fill these in

**Units are in the column headers.** Write the number only — no unit suffix, no symbol.

| Header notation | Means | Write it as |
|---|---|---|
| `(mm)` | millimetres — the canonical stored unit (handoff §5.4) | whole number, or 1 decimal place |
| `(µm)` | microns | whole number |
| `(gsm)` | grams per square metre | whole number |
| `(g)` / `(kg)` | grams / kilograms | `(g)` whole number; `(kg)` 2 dp |
| `(units)` | finished sellable pieces | whole number |
| `(£)` | pounds sterling, **excluding VAT** | up to 4 dp, e.g. `0.0375` |
| `(%)` | percentage | number only, 1 dp, no `%` sign |
| `(days)` | **working** days | whole number |
| `(Y/N)` | yes or no | `Y` or `N` — never leave blank |
| `(Y/N/?)` | yes, no, or not yet known | `?` is a real answer and tells us to come back to it |
| `(date)` | ISO date | `YYYY-MM-DD` |
| `(ref)` | a short internal code you choose | free text, unique within the sheet, e.g. a stock code |
| `(text)` | prose | one sentence |

**Five rules.**

1. **Millimetres, always.** Do not fill a dimension in inches. The build stores one canonical unit and converts for display; a value that round-trips through imperial drifts (handoff §5.4 — `90mm → 3.5in → 89mm` is the exact bug being avoided).
2. **Pounds sterling, excluding VAT.** US pricing is derived, not entered here, and depends on U1 and U5. If a cost is genuinely held in another currency, write it in the Notes column with its currency and the date it was quoted.
3. **Leave it blank rather than guess.** A blank cell is a known gap that the build will design around. A guessed cell becomes a production price, a validation bound, or a public claim. Add anything you had to leave blank to the Open questions section at the foot of the sheet.
4. **`?` where you are unsure but someone else knows.** It routes the question rather than closing it.
5. **Add rows freely.** Every table has blank rows for convenience, not as a limit. If you run a material that is not listed, add it. If an option exists that no column anticipates, put it in Open questions.

**Where a sheet quotes existing website content back at you** (§13 of each format sheet), that content is live today and unverified. Confirm it, correct it, or mark it to be removed. Phase 2 already treats every one of those statements as a labelled placeholder, so nothing is lost by correcting it now.

### 4.1 Handling rule for the cost workbook

`colourpix-cost-inputs.xlsx` is the only file in this pack with a handling rule, because it is the only one that becomes commercially confidential the moment it is filled in. Real run rates, material costs and margins are the kind of thing a competitor would like to read and a customer should never see.

**The rule, in two parts.**

1. **The tracked template stays blank.** The copy at `docs/phase-2/intake/colourpix-cost-inputs.xlsx` is version-controlled on purpose — it is the instrument that unblocks Phase 4, and it contains no figures (verified: zero formulas, zero numeric values). **Never type costs into it.** Open it, save a copy, and fill the copy.
2. **The completed copy is saved outside this repository**, in a location with appropriate access restriction — wherever the business already keeps commercial information that not everyone should read. Not in this folder, not anywhere under the repository, and not in a shared drive that the whole company can browse.

**Why "outside the repository" rather than a `.gitignore` rule.** Being ignored by git is not the same as being protected:

- `.gitignore` has **no effect on a file that is already tracked.** If costs are typed into the template above and committed, git records them, and they stay in the history after the figures are deleted again. Removing them afterwards means rewriting history.
- Filename-pattern rules only catch the names someone thought to list. A workbook returned as `cost-inputs FINAL.xlsx`, `cost-inputs v2 (Hassan).xlsx` or `Colourpix costs Oct.xlsx` is **not** matched by any pattern, and those are exactly the names real people use.
- An ignored folder inside the checkout is still an unprotected file on a developer's laptop, one `git add -f` away from the history and fully readable by anyone with the repository.

So the protection is **where the file lives**, not what it is called. A git rule is a reminder; the location is the control.

**If figures do get committed by accident, report it immediately** — to whoever owns the repository, before any further work is pushed or shared.

**Do not simply delete them in a later commit.** A deletion commit removes the figures from the current files and leaves them intact in the history, where anyone with the repository can still read them. It looks like a fix and is not one. Worse, it buries the evidence: the next person sees a clean working tree and no reason to look further.

The actual remedies — rewriting history, or treating the figures as disclosed and reissuing them — are decisions for the repository owner, and both get harder once the commit has been pushed or cloned. Reporting it the same day is the difference between a local fix and a disclosure.

## 5. The 14 product fields

Phase 1 §4.1 defines the product data model. `00-repo-audit-findings.md` §A records that it lists **14 required fields**, that the existing repository supplies **4**, and that none of the four is commercial.

> **Caveat — read this before sign-off.** The Phase 1 decision record is not held in this repository; only Phase 2 is, under `docs/phase-2/`. The list below is **reconstructed** from the audit's own enumeration ("no dimensions, materials, print methods, finishes, MOQ, quantity tiers, weights, carton data or prices") set against the four fields `src/data/products.ts` does supply, and from what the Phase 2 designs actually consume. It reaches 14 and it is internally consistent, but it has **not** been checked line-by-line against Phase 1 §4.1. Whoever holds the Phase 1 document should check it. If §4.1 names a field that is not in this table, it is missing from this pack and a column or table must be added for it.

| # | Field | In the repo today | Asked for in |
|---|---|---|---|
| 1 | Slug | ✅ `products.ts` | already set; §1 of each sheet confirms it |
| 2 | Name | ✅ `products.ts` | §1 of each sheet |
| 3 | Description | ✅ `blurb` + 3 marketing bullets | §13 of each sheet (rewritten once claims are verified) |
| 4 | Imagery | ❌ all Pexels CDN, cannot ship (audit F2) | §12 of each sheet |
| 5 | Dimension ranges — min/max per axis | ❌ | §2 of each sheet |
| 6 | Materials — weight and grade | ❌ | §3 of each sheet |
| 7 | Print methods and colour limits | ❌ | §4 of each sheet |
| 8 | Finishes and their constraints | ❌ | §5 of each sheet |
| 9 | Structural options | ❌ | §6 of each sheet |
| 10 | Tolerances | ❌ | §7 of each sheet |
| 11 | Minimum order quantity | ❌ | §8 of each sheet |
| 12 | Valid quantity tiers | ❌ | §9 of each sheet |
| 13 | Unit weight, carton and pallet data | ❌ | §10 of each sheet |
| 14 | Price tier and price basis | ❌ | sheet 07 (costs) + sheet 08 (tier) |

**Cross-cutting, and not one of the 14:** the set of combinations that **cannot** be produced (§11 of each sheet). It is derived from fields 5–9 but has to be stated explicitly, because handoff §5.3 requires the server to return a named constraint rather than a clamped value or a guessed price. It is the most commonly missed input in a pack like this, and it is the difference between a configurator that refuses honestly and one that quietly lies.

## 6. What this pack does not cover

These dependencies also gate launch, but they do not gate the Phase 4 catalogue build, and they belong to different holders. They need their own intake and are **out of scope here**:

| Ref | Subject | Why it is not in this pack |
|---|---|---|
| U1 | Production location and origin | Production location, legal selling entity and fulfilment route are simply **unstated** in the repository — open, not contradicted (see the U1 note in `00-repo-audit-findings.md` §C). Whatever the answer, it governs customs, duties, lead times and US tax treatment, so it is a decision rather than a data-entry exercise. |
| U4 | Delivery and lead times | Needed for every lead-time statement, but the catalogue can be built with lead time rendering as a labelled placeholder. One exception: the *finishing* lead-time impact column in §5 of each format sheet is a production fact and **is** asked here. |
| U5 | VAT, US sales tax, duties | Applies at display and checkout, downstream of the catalogue. |
| U6 | Payment methods and settlement | Checkout, not catalogue. |
| U7 | Artwork handling — formats, limits, preflight, proof sign-off | Its own specification. Note that sheet 09 touches the proof-turnaround *claim*, not the preflight criteria. |
| U8 | Returns, reprints, approval liability | Policy copy. |
| U9–U12 | Hosting, brand assets, privacy, production handoff | Unrelated to product data. |

Also still open independently of all of the above, carried from `../../PRODUCTION_READINESS_REPORT.md`: **P0-02**, no verified UK trading details.

**P0-01 is resolved** and is not a blocker on this pack or anything else. Enquiry delivery is built and covered by 16 passing contract tests (`00-repo-audit-findings.md` §D, verified 17 October 2026). What remains is **persistence** rather than delivery — enquiries are emailed and then discarded, so the durable quote record is still new work (audit F5). That matters here only in one respect: a quote built from the cost inputs in sheet 07 has nowhere to live yet, so sheet 07 §9 (price and quote validity) and §10 (approval authority) are specifying behaviour for a record that Phase 4 still has to create.

## 7. When this pack is complete

Phase 4 can begin when:

- [ ] Sheet 08 is signed off, including the Labels & Stickers decision
- [ ] All six — or seven — format sheets have fields 5–13 filled for every product that will be sold, with §11 constraints written out
- [ ] Sheet 07 is filled for every format in tier A or B, and quote approval authority is named
- [ ] Sheet 09 has an evidence reference or a drop decision against every claim, with no row left open
- [ ] The 14-field list in §5 above has been checked against the actual Phase 1 §4.1

Partial completion still unblocks partial work: one fully specified format is enough to build and prove the configurator, the price engine and the PDP end to end. **A format sheet filled in completely is worth more than six filled in halfway.**
