# Tier Assignment Worksheet

**Dependency:** U2 + U3 · **Holder:** Hassan, with Colourpix commercial and production
**Read first:** [`README.md`](README.md) §4. **Do this sheet first** — it changes how much of the rest of the pack needs filling in.

**This is the one sheet in the pack that contains a recommendation rather than only blanks.** `02-information-architecture.md` §3 proposes an A/B/C mapping and says in terms: *"This mapping is a recommendation, not a decision."* Your job here is to confirm it or overturn it, and to say why either way.

| | |
|---|---|
| Completed by (text) | |
| Role (text) | |
| Date completed (date) | |
| Reviewed and approved by (text) | |

---

## 1. What the three tiers mean

From `03-ux-flows.md` §2. These are **three different interfaces**, not one interface showing different numbers — which is why the assignment is a design-affecting decision and not just a pricing one.

| Tier | What the customer sees | What it requires from the business |
|---|---|---|
| **A — fixed, quantity-tiered** | Choose a stock size, a finish from a fixed set, and a quantity tier. A real price appears immediately, read from a server-side table. Add to cart. | A finite list of stock sizes, a finite set of finishes, discrete quantity tiers, and a **real price for every combination of those three**. |
| **B — calculated** | Enter dimensions, choose material, print coverage, finish and quantity. The server validates the combination and returns either a price with its basis itemised, or a **named constraint** and a route to a quote. | Approved calculation rules, cost inputs, and a written list of combinations that cannot be produced (§11 of each format sheet). |
| **C — quote only** | A real product page with specifications, materials, structural options and a gallery — but a quote panel where a price panel would be. | Specifications and MOQ. **No price model at all.** |

**All three are already designed and built in the prototype.** Moving a product between tiers costs no design work. What it changes is how much data the business has to supply, and how much commercial risk sits in an automatic price.

### What each choice costs you

| If you assign a product to | You must supply | You accept |
|---|---|---|
| **A** | A complete price grid: every size × finish × quantity combination | The price is published and binding. A grid that is wrong is wrong in public. Maintained by hand when costs move. |
| **B** | Cost inputs (sheet 07 §§1–8) and every non-producible combination (§11) | The server prices without a human. A missing constraint means quoting something unprofitable, or unproducible. |
| **C** | Specifications and MOQ only | Every enquiry needs a person. No cart conversion, slower for the customer, and more sales time per order. |

There is no free option. Tier A is the best customer experience and the highest exposure; tier C is the safest and the slowest. **Tier B is where most of this catalogue probably belongs** — but only once §11 of each format sheet is genuinely complete, because tier B without constraints is tier A with the risk hidden.

## 2. Confirm or change the format-level recommendation

The recommendation as it stands in `02-information-architecture.md` §3, with its stated basis. Fill the last three columns.

| Format | Recommended tier | Basis given in §3 | Confirm or change to (A/B/C) | Why (text) | Who decided (text) |
|---|---|---|---|---|---|
| **Folding Cartons** | **A / B** | "Highest-volume, most standardisable format. Stock sizes can be tier-priced; custom dimensions need calculation." | | | |
| **Corrugated Mailers** | **A / B** | "Same logic. Self-locking construction is well-bounded." | | | |
| **Bags & Pouches** | **B** | "Film structure and barrier choices drive cost; needs calculation, not a fixed table." | | | |
| **Rigid Boxes** | **C** | "Wraps, magnets, inserts and hand-assembly make reliable automatic pricing unrealistic." | | | |
| **Retail Displays** | **C** | "Structural engineering per product. Quote only." | | | |
| **Inserts & Trays** | **C** | "Usually priced as part of a parent box project. Quote only." | | | |

**The "Why" column is not a formality.** It is the record of a commercial decision that the build will enforce for years, and the thing a future reader needs when a price looks wrong. One sentence is enough; "we are not confident pricing this without seeing the job" is a complete and useful answer.

## 3. Confirm or change the product-level assignment

Tier is a property of a **product**, not of a format — which is why folding cartons and mailers are recommended as "A / B": a stock-size product in tier A, a custom-size product in tier B, within the same category.

Fill one row per product you intend to sell. The product names should match §1 of the relevant format sheet.

| Format | Product name (text) | Slug (ref) | Recommended tier | Confirmed tier (A/B/C) | Why (text) | Price grid or calculation rules exist (Y/N) |
|---|---|---|---|---|---|---|
| Folding Cartons | Standard tuck-end carton, stock sizes | | A | | | |
| Folding Cartons | Custom-size folding carton | | B | | | |
| Folding Cartons | *(add any other)* | | | | | |
| Corrugated Mailers | Standard mailer, stock sizes | | A | | | |
| Corrugated Mailers | Custom-size mailer | | B | | | |
| Corrugated Mailers | *(add any other)* | | | | | |
| Bags & Pouches | Stand-up pouch | | B | | | |
| Bags & Pouches | Flat pouch | | B | | | |
| Bags & Pouches | *(add any other)* | | | | | |
| Rigid Boxes | Rigid box enquiry | | C | | | |
| Rigid Boxes | *(add any other)* | | | | | |
| Retail Displays | Display enquiry | | C | | | |
| Retail Displays | *(add any other)* | | | | | |
| Inserts & Trays | Insert / tray enquiry | | C | | | |
| Inserts & Trays | *(add any other)* | | | | | |

**If the last column is `N` for a product you have assigned to tier A or B,** that product cannot go live in that tier whatever this worksheet says. It will launch as tier C and move up when the data lands. That is a normal sequence and the designs support it — but it should be a deliberate plan with a date, not a surprise in Phase 4.

| Question | Answer |
|---|---|
| Which single product should be built first, end to end (text) | |
| Why that one (text) | |
| Which products can launch as tier C and move up later (text) | |
| Target date for the first tier A or B product to carry a real price (date) | |

## 4. Questions that decide the tier

If a tier assignment is not obvious, these are the questions that settle it. Answer per format — they are also the questions Phase 4 will ask if this sheet does not.

| Question | FC | CM | BP | RB | RD | IT |
|---|---|---|---|---|---|---|
| Are there stock sizes with known prices (Y/N) | | | | | | |
| Can every price in a grid be stated today (Y/N) | | | | | | |
| Can a price be derived from a rule without judgement (Y/N) | | | | | | |
| Is every non-producible combination written down (Y/N) | | | | | | |
| Is there hand work whose time varies per job (Y/N) | | | | | | |
| Does a customer usually need a conversation first (Y/N) | | | | | | |
| Would you honour an automatic price without reviewing it (Y/N) | | | | | | |
| Does the job need a structural design before it can be priced (Y/N) | | | | | | |

**How to read your own answers.** Mostly `Y` in the first four rows points to A or B. Any `Y` in the last four points to C — most firmly the seventh: if you would not honour an automatic price without looking at it, the product is tier C, and publishing a price for it is a commitment you have already said you would not keep.

## 5. The seventh format — Labels & Stickers

**Audit finding F7.** Two divergent product taxonomies exist in the project. The React catalogue defines six formats. A second project (`colourpix-custom-packaging-website.zip`, Next.js) defines four in its navigation: Mailer Boxes, Rigid Boxes, Product Packaging, **Labels & Stickers**. Labels & Stickers exists in one and not the other.

Phase 2 proceeded on the six-format React taxonomy and flagged this as unconfirmed (`02-information-architecture.md` §3, `05-handoff-spec.md` §8 under U2). `02-information-architecture.md` §3 notes that if confirmed it "becomes a seventh format with its own tier A/B split — roll-label pricing is highly standardisable."

### The decision

| Question | Answer |
|---|---|
| Do we produce labels and stickers (Y/N) | |
| If Y, in-house or subcontracted (text) | |
| Should it be a seventh format on the site (Y/N) | |
| If Y, recommended tier (A/B/C) | |
| Why (text) | |
| If N, should the capability be mentioned anywhere on the site (text) — a guide, the quote form, nowhere | |
| Who decided (text) | |
| Date (date) | |

### If it is a seventh format

It needs its own specification sheet in the same shape as 01–06. Labels differ enough from boxes that these are the fields that would change — recorded here so the sheet can be written quickly rather than from scratch:

| Field | What a label sheet would need instead |
|---|---|
| Dimensions | Label width and height, or diameter; roll width; core diameter; wind direction; labels across the web |
| Materials | Face stock (paper, film, foil), adhesive type (permanent, removable, freezer, wash-off), liner |
| Print | Digital, flexo; colour limits; variable data and sequential numbering |
| Finishes | Laminate, varnish, foil, spot UV, tactile |
| Structural | Roll versus sheet versus single-cut; perforation; die shape; fan-fold |
| Tolerances | Die-cut registration, roll tension, gap between labels |
| MOQ | Usually far lower than for boxes — the reason §3 called roll-label pricing standardisable |
| Quantity tiers | By label count, which makes a true tier A grid realistic |
| Logistics | Labels per roll, rolls per carton |
| Non-producible | Adhesive and face-stock combinations, application-temperature limits |

| Question | Answer |
|---|---|
| Who would fill a labels specification sheet (text) | |
| By when (date) | |
| Does this delay the other six formats (Y/N) — it should not; it is additive | |

### Also from F7, and worth settling in the same sitting

The Next.js taxonomy also names **"Product Packaging"**, which has no equivalent in the six-format list and reads as a catch-all rather than a format.

| Question | Answer |
|---|---|
| Does "Product Packaging" describe anything we sell that the six formats do not cover (Y/N) | |
| If Y, what (text) | |
| Should the Next.js taxonomy be retired entirely (Y/N) | |
| Is anything in that project still live or indexed (Y/N/?) | |

## 6. Consequences to record

What your answers above change elsewhere in the pack. Fill this in once §§2–5 are done, so the next person knows what is affected.

| Decision made above | What it changes | Action (text) | Owner (text) |
|---|---|---|---|
| Any format confirmed as tier C | §9 of that format sheet becomes `n/a`; sheet 07 drops only the tier price grid for it | | |
| Any format moved up to tier A | That format needs a complete price grid in sheet 07 §11, or full cost inputs in §§1–8 | | |
| Any format moved down to tier C | Its cost inputs become quoting inputs rather than published prices — still needed | | |
| Labels & Stickers confirmed | A seventh format sheet, a seventh row in every sheet 07 table, a seventh item in the Packaging navigation panel and the footer | | |
| Inserts & Trays confirmed as an option rather than a format | `02-information-architecture.md` §§3–4 change: six categories become five, and the insert option appears inside three configurators. See §1 of [sheet 06](06-format-spec-inserts-and-trays.md) | | |
| Any product launching as tier C before moving up | A date, and a note on the product so nobody mistakes it for a permanent decision | | |

## 7. Sign-off

| Question | Answer |
|---|---|
| Is the format-level mapping in §2 now final (Y/N) | |
| Is the product-level assignment in §3 now final (Y/N) | |
| Is the Labels & Stickers decision in §5 now final (Y/N) | |
| Anything deferred, and until when (text) | |

**Signed off by** (text) ______________________ **Date** (date) ____________

Once this is signed off, [`02-information-architecture.md`](../02-information-architecture.md) §3 should be updated so the recommendation is replaced by the decision, with a note of who made it and when. Leaving a superseded recommendation in place is how a recommendation gets mistaken for a fact six months later.
