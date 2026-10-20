# Cost Input Sheet

**Dependency:** U3 · **Holder:** Colourpix commercial, with Hassan on margin and approval authority
**Read first:** [`README.md`](README.md) §4 for units and the five filling rules. **All figures in GBP excluding VAT.** Millimetres for any dimension.
**Also available as a spreadsheet:** [`colourpix-cost-inputs.xlsx`](colourpix-cost-inputs.xlsx) — the same questions, likely easier to fill. **Do one or the other, not both.**

| | |
|---|---|
| Completed by (text) | |
| Role (text) | |
| Date completed (date) | |
| Costs valid as at (date) | |
| Reviewed and approved by (text) | |

---

## 0. What this sheet is for, and what it is not

U3 blocks **every** price in the build: tier A price tables, tier B calculation rules, setup charges, quantity breaks, and the tier A/B/C assignment itself. The prototype's tier B price is simulated behind an artificial delay (`05-handoff-spec.md` §7.3) — it demonstrates the interaction contract, not an approved calculation.

**This sheet asks for cost inputs, not selling prices.** The build calculates a price from cost inputs plus a margin, server-side, because handoff §5.1 requires price to be a server response and never a browser computation. If you would rather supply finished selling prices for some formats instead of the cost components, that is a legitimate answer — say so in §11 and give the price grid there. It is less flexible, because a material price change then means re-pricing by hand rather than changing one input, but it is workable and it is faster to start with.

**Fill it per format.** Every section repeats across the six — or seven — formats. If a section does not apply to a format, write `n/a` across that format's row rather than leaving it blank.

**Material, print, finish and option labels come from the format sheets.** Use the same `(ref)` codes you entered there, so costs attach to named things. If you have not filled the format sheets yet, do those first — see [`README.md`](README.md) §3.

Formats, for reference:

| Code | Format | Sheet |
|---|---|---|
| FC | Folding Cartons | [01](01-format-spec-folding-cartons.md) |
| CM | Corrugated Mailers | [02](02-format-spec-corrugated-mailers.md) |
| BP | Bags & Pouches | [03](03-format-spec-bags-and-pouches.md) |
| RB | Rigid Boxes | [04](04-format-spec-rigid-boxes.md) |
| RD | Retail Displays | [05](05-format-spec-retail-displays.md) |
| IT | Inserts & Trays | [06](06-format-spec-inserts-and-trays.md) |
| LS | Labels & Stickers — **only if** confirmed as a seventh format in [08](08-tier-assignment-worksheet.md) | — |

---

## 1. Setup and tooling charges

One-off charges that do not scale with quantity. These are what make a small order expensive per unit, and they are the main reason a MOQ exists.

| Format | Charge type (text) | Amount (£) | Charged once or per run (text) | Recoverable on repeat orders (Y/N) | How long is tooling retained (days) | Who owns the tooling (text) | Notes (text) |
|---|---|---|---|---|---|---|---|
| *(format)* | *name the charge* | *up to 2 dp* | *once / per run* | *Y or N* | *number only* | *us / customer* | |
| FC | Cutting die | | | | | | |
| FC | Job setup / make-ready | | | | | | |
| FC | Artwork origination | | | | | | |
| CM | Cutting die | | | | | | |
| CM | Job setup / make-ready | | | | | | |
| BP | Pouch die / seal tooling | | | | | | |
| BP | Job setup / make-ready | | | | | | |
| RB | Box tooling | | | | | | |
| RB | Wrap die | | | | | | |
| RB | Job setup / make-ready | | | | | | |
| RD | Structural design fee | | | | | | |
| RD | Cutting die | | | | | | |
| RD | Job setup / make-ready | | | | | | |
| IT | Cutting die, card | | | | | | |
| IT | Foam cutting setup | | | | | | |
| IT | Moulded pulp tool | | | | | | |
| | | | | | | | |
| | | | | | | | |
| | | | | | | | |

### 1.1 Prototypes and samples

| Item | Format | Cost to us (£) | Charged to customer (£) | Lead time (days) | Credited against an order (Y/N) | Notes (text) |
|---|---|---|---|---|---|---|
| Plain / white dummy | | | | | | |
| Printed one-off prototype | | | | | | |
| Sample pack of existing work | | | | | | |
| Material swatch set | | | | | | |
| | | | | | | |

`02-information-architecture.md` §5 routes quote confirmations to `/samples/`, so whether samples are free, charged, or credited is a live question for the build, not just for sales.

## 2. Plate, cylinder and screen costs

Separated from §1 because they are per-colour and per-print-method, which is what makes a 6-colour job jump in price against a 4-colour one.

| Format | Print method (text) | Cost per plate / cylinder / screen (£) | Plates required per colour (units) | Minimum plates per job (units) | Charged once or per run (text) | Retention period (days) | Reorder cost if reused (£) | Notes (text) |
|---|---|---|---|---|---|---|---|---|
| *(format)* | *match the method named in the format sheet* | *up to 2 dp* | *usually 1* | | *once / per run* | | *0 if free* | |
| FC | Offset litho | | | | | | | |
| FC | Digital | | | | | | | |
| CM | Flexo | | | | | | | |
| CM | Litho-laminated | | | | | | | |
| CM | Digital | | | | | | | |
| BP | Rotogravure | | | | | | | |
| BP | Flexo | | | | | | | |
| BP | Digital | | | | | | | |
| RB | Offset on wrap | | | | | | | |
| RB | Foil block / die | | | | | | | |
| RD | Flexo | | | | | | | |
| RD | Litho-laminated | | | | | | | |
| IT | Offset / digital | | | | | | | |
| | | | | | | | | |
| | | | | | | | | |

| Question | Answer |
|---|---|
| Is there a separate charge per spot colour beyond process colours (Y/N) | |
| If Y, how much (£) | |
| Is white ink charged as an additional colour (Y/N) | |
| Does digital printing carry any plate-equivalent charge (Y/N) | |
| Are foil blocks and emboss dies charged here or in §1 (text) | |

## 3. Material costs

Use the **material codes you entered in the format sheets**, so each cost attaches to a named material. Give the cost in whichever unit you actually buy in, and fill only that column.

| Format | Material code (ref) | Cost per sheet (£) | Sheet size (mm) | Cost per m² (£) | Cost per linear metre (£) | Roll or sheet width (mm) | Cost per tonne (£) | Minimum purchase quantity (text) | Price valid until (date) | Notes (text) |
|---|---|---|---|---|---|---|---|---|---|---|
| *(format)* | *same code as the format sheet* | *up to 4 dp* | *write as `W x L`* | *up to 4 dp* | *up to 4 dp* | *number only* | *up to 2 dp* | *e.g. a pallet, a reel* | *YYYY-MM-DD* | |
| FC | | | | | | | | | | |
| FC | | | | | | | | | | |
| FC | | | | | | | | | | |
| CM | | | | | | | | | | |
| CM | | | | | | | | | | |
| CM | | | | | | | | | | |
| BP | | | | | | | | | | |
| BP | | | | | | | | | | |
| BP | | | | | | | | | | |
| RB | | | | | | | | | | |
| RB | | | | | | | | | | |
| RB | | | | | | | | | | |
| RD | | | | | | | | | | |
| RD | | | | | | | | | | |
| IT | | | | | | | | | | |
| IT | | | | | | | | | | |
| IT | | | | | | | | | | |
| | | | | | | | | | | |
| | | | | | | | | | | |

### 3.1 Material purchasing

| Question | Answer |
|---|---|
| Are materials bought per job or held in stock (text) | |
| If held, is there a stockholding cost to recover (Y/N) | |
| How often do material prices change (text) | |
| Is there a surcharge mechanism when they do (Y/N) | |
| Is inbound freight on materials included in the costs above (Y/N) | |
| If not, how is it recovered (text) | |
| Is there a minimum order charge from suppliers that falls on small jobs (Y/N) | |
| Lead time to obtain a non-stock material (days) | |

### 3.2 Bought-in components

Anything that is not board, film or foam: magnets, zips, valves, ribbon, foil, window film, spouts, fixings.

| Component (text) | Used on format | Cost per unit (£) | Minimum purchase quantity (units) | Lead time (days) | Notes (text) |
|---|---|---|---|---|---|
| | | | | | |
| | | | | | |
| | | | | | |
| | | | | | |
| | | | | | |
| | | | | | |
| | | | | | |
| | | | | | |

## 4. Run rates and machine costs

How long a job occupies a machine, and what that machine costs per hour. This is what turns a quantity into a cost.

| Format | Process (text) | Machine or workstation (text) | Make-ready time (min) | Run speed (units/hr) | Run speed unit (text) | Machine cost rate (£/hr) | Labour cost rate (£/hr) | Operators required (units) | Notes (text) |
|---|---|---|---|---|---|---|---|---|---|
| *(format)* | | | *number only* | *number only* | *sheets, impressions, pouches, boxes* | *up to 2 dp* | *up to 2 dp* | *number only* | |
| FC | Printing | | | | | | | | |
| FC | Die-cutting | | | | | | | | |
| FC | Gluing | | | | | | | | |
| FC | Packing | | | | | | | | |
| CM | Printing | | | | | | | | |
| CM | Die-cutting | | | | | | | | |
| CM | Gluing / taping | | | | | | | | |
| CM | Packing | | | | | | | | |
| BP | Printing | | | | | | | | |
| BP | Lamination | | | | | | | | |
| BP | Pouch making | | | | | | | | |
| BP | Packing | | | | | | | | |
| RB | Printing wrap | | | | | | | | |
| RB | Board cutting | | | | | | | | |
| RB | Box forming | | | | | | | | |
| RB | Wrapping | | | | | | | | |
| RB | Hand assembly and finishing | | | | | | | | |
| RD | Printing | | | | | | | | |
| RD | Die-cutting | | | | | | | | |
| RD | Assembly | | | | | | | | |
| IT | Cutting, card | | | | | | | | |
| IT | Cutting or routing, foam | | | | | | | | |
| IT | Pulp moulding | | | | | | | | |
| | | | | | | | | | |
| | | | | | | | | | |

### 4.1 Labour and overhead

| Question | Answer | Unit |
|---|---|---|
| Standard direct labour rate | | £/hr |
| Hand-assembly / finishing labour rate, if different | | £/hr |
| Overtime or weekend uplift | | % |
| Is factory overhead already in the machine rates in §4 (Y/N) | | — |
| If not, how is it applied (text) | | — |
| Overhead recovery rate, if applied as a percentage | | % |
| Is there a minimum job value regardless of size | | £ |
| Is there a rush or expedite charge (Y/N) | | — |
| If Y, how is it calculated (text) | | — |

### 4.2 Subcontract and outwork

| Process (text) | Format | Subcontracted (Y/N) | Cost basis (text) | Cost (£) | Added lead time (days) | Notes (text) |
|---|---|---|---|---|---|---|
| | | | | | | |
| | | | | | | |
| | | | | | | |
| | | | | | | |

## 5. Finishing costs

Use the **finish names from §5 of each format sheet**. Most finishes have both a setup cost and a per-unit or per-sheet cost, and the configurator needs both to price a small run correctly.

| Format | Finish (text) | Setup cost (£) | Cost per unit (£) | Cost per sheet (£) | Cost per m² (£) | Minimum charge (£) | Added lead time (days) | Done in-house (Y/N) | Notes (text) |
|---|---|---|---|---|---|---|---|---|---|
| *(format)* | *same name as the format sheet* | *up to 2 dp* | *up to 4 dp* | *up to 4 dp* | *up to 4 dp* | *up to 2 dp* | *number only* | *Y or N* | |
| FC | Matte lamination | | | | | | | | |
| FC | Gloss lamination | | | | | | | | |
| FC | Soft-touch lamination | | | | | | | | |
| FC | Spot UV | | | | | | | | |
| FC | Foil stamping | | | | | | | | |
| FC | Embossing | | | | | | | | |
| FC | Window patching | | | | | | | | |
| CM | Lamination | | | | | | | | |
| CM | Varnish / coating | | | | | | | | |
| BP | Matte / gloss finish | | | | | | | | |
| BP | Holographic | | | | | | | | |
| BP | Zip application | | | | | | | | |
| BP | Valve application | | | | | | | | |
| RB | Lamination | | | | | | | | |
| RB | Foil stamping | | | | | | | | |
| RB | Embossing / debossing | | | | | | | | |
| RB | Edge painting | | | | | | | | |
| RB | Magnet fitting | | | | | | | | |
| RB | Ribbon fitting | | | | | | | | |
| RD | Lamination | | | | | | | | |
| RD | Varnish / coating | | | | | | | | |
| IT | Lamination | | | | | | | | |
| IT | Flocking / fabric covering | | | | | | | | |
| | | | | | | | | | |
| | | | | | | | | | |

## 6. Waste and spoilage allowance

Waste is why a 500-unit order consumes more than 500 units of material, and it is the input most often left out of a price model.

| Format | Process (text) | Make-ready waste (units or sheets) | Running waste (%) | Minimum waste allowance (units) | Basis (text) — measured, standard, estimate |
|---|---|---|---|---|---|
| *(format)* | | *number only* | *1 dp* | *number only* | |
| FC | Printing | | | | |
| FC | Die-cutting | | | | |
| FC | Gluing | | | | |
| CM | Printing | | | | |
| CM | Die-cutting | | | | |
| BP | Printing | | | | |
| BP | Lamination | | | | |
| BP | Pouch making | | | | |
| RB | Printing wrap | | | | |
| RB | Wrapping and assembly | | | | |
| RD | Printing | | | | |
| RD | Die-cutting | | | | |
| IT | Cutting | | | | |
| IT | Pulp moulding | | | | |
| | | | | | |

| Question | Answer |
|---|---|
| Is waste higher on a first run than a repeat (Y/N) | |
| If Y, by how much (%) | |
| Is quality-reject waste counted separately from setup waste (Y/N) | |
| Typical reject rate (%) | |
| Does waste drive the over/under run tolerance in §7 of the format sheets (Y/N) | |
| Is an over-run sold, scrapped, or shipped free (text) | |

## 7. Quantity break points

Where the unit cost steps down, and why. These become the **discrete quantity tiers** the configurator offers (`04-component-library.md` §4). They must match §9 of each format sheet — if they do not, say which is right.

| Format | Break point (units) | What changes at this point (text) | Print method changes to (text) | Unit cost at this break (£) | Match to the tier in the format sheet (Y/N) | Notes (text) |
|---|---|---|---|---|---|---|
| *(format)* | *number only* | *e.g. a different press, a sheet layout change* | *or blank if unchanged* | *up to 4 dp* | *Y or N* | |
| FC | | | | | | |
| FC | | | | | | |
| FC | | | | | | |
| FC | | | | | | |
| FC | | | | | | |
| CM | | | | | | |
| CM | | | | | | |
| CM | | | | | | |
| CM | | | | | | |
| BP | | | | | | |
| BP | | | | | | |
| BP | | | | | | |
| RB | | | | | | |
| RB | | | | | | |
| RD | | | | | | |
| IT | | | | | | |
| | | | | | | |
| | | | | | | |

| Question | Answer |
|---|---|
| Is the break driven by cost, by machine choice, or by a sales decision (text) | |
| Above the highest break, is price extrapolated or quoted (text) | |
| Below the lowest break, is the order refused or surcharged (text) | |
| Do breaks differ by material or print method (Y/N) — if Y, note which in the table above | |

## 8. Target margin

The commercial decision the price engine applies on top of cost. Margin is also the reason a tier can be published at all: if the margin on a configuration is too thin to be safe without a human look, that configuration belongs in tier C.

| Format | Target gross margin (%) | Minimum acceptable margin (%) | Margin applied on (text) — cost, or selling price | Different margin for repeat orders (%) | Different margin for US market (%) | Notes (text) |
|---|---|---|---|---|---|---|
| *(format)* | *1 dp* | *1 dp* | *cost / selling price* | *blank if the same* | *blank if the same* | |
| FC | | | | | | |
| CM | | | | | | |
| BP | | | | | | |
| RB | | | | | | |
| RD | | | | | | |
| IT | | | | | | |
| LS — if confirmed | | | | | | |

| Question | Answer |
|---|---|
| Does margin vary by order value (Y/N) | |
| If Y, give the bands (text) | |
| Does margin vary by customer type (Y/N) — trade, reseller, direct | |
| If Y, is that a published price or a negotiated one (text) | |
| Is there a discount structure the site should reflect (Y/N) | |
| If Y, describe it (text) — it becomes a build requirement, so it needs stating now |  |
| Below what margin must a quote be approved by a person (%) | |
| Is margin calculated before or after carriage (text) | |
| Is carriage charged at cost, marked up, or free above a threshold (text) — the threshold itself is U4 | |

## 9. Price presentation and validity

Commercial rules the designs already assume. Handoff §5.2 requires a validated price to carry a signed token with an expiry; `03-ux-flows.md` §4 requires every quote to carry a visible validity date. The build needs the numbers.

| Question | Answer | Unit |
|---|---|---|
| How long does a configured tier B price stay valid before re-validation | | min |
| How long is a formal quote valid | | days |
| Is the validity period the same for every format (Y/N) | | — |
| If not, give it per format (text) | | — |
| Are prices shown per unit, per total, or both | | text |
| Round to how many decimal places for display | | units |
| Rounding rule (text) — up, down, or nearest | | — |
| Is there a price-change notice period for existing customers | | days |
| Is a price held for a repeat order within a period (Y/N) | | — |
| If Y, how long | | days |

**US pricing is out of scope for this sheet.** Currency conversion, settlement and tax depend on U1, U5 and U6. What is needed here is only whether the margin differs (§8) — the conversion mechanism is a separate decision.

## 10. Quote approval authority

`03-ux-flows.md` §4 requires that a quote cannot convert to an order at an unapproved price, and that the server re-checks approval status on acceptance. That check needs a named authority model behind it.

| Scenario | Who approves (text) | Deputy if unavailable (text) | Approval needed before the customer sees the price (Y/N) | Target turnaround (days) |
|---|---|---|---|---|
| Standard quote within target margin | | | | |
| Quote below minimum margin (§8) | | | | |
| Quote above a value threshold | | | | |
| Non-standard specification or a §11 constraint override | | | | |
| New customer, no trading history | | | | |
| Repeat of a previously quoted job | | | | |
| Requote after a material price change | | | | |
| Discount or price match request | | | | |

| Question | Answer |
|---|---|
| Value threshold above which approval is always required (£) | |
| Can anyone approve their own quote (Y/N) | |
| Is approval recorded against the quote (Y/N) — the build should record it either way | |
| Who can publish or change a tier A price table (text) | |
| Who can change a tier B calculation rule (text) | |
| Who signs off moving a product between tiers A, B and C (text) | |
| How quickly should a customer expect a quote (days) — this becomes a published figure, so it is a commitment | |
| Is there an out-of-hours or holiday arrangement (text) | |

## 11. If you would rather give selling prices directly

A legitimate alternative to §§1–8 for any format where the cost build-up is more trouble than it is worth. Give the finished selling price per quantity tier and the build will use it as a tier A table.

**The trade-off, stated plainly:** a published price grid has to be maintained by hand. When a material price moves, every affected cell changes. A cost model updates from one input. For a format with a handful of stock sizes, the grid is usually the faster route; for a format with many variables, it is not.

| Format | Product (ref) | Size or variant (ref) | Material (ref) | Finish (text) | Quantity (units) | Selling price total (£) | Selling price per unit (£) | Valid until (date) |
|---|---|---|---|---|---|---|---|---|
| *(format)* | | | | | *number only* | *2 dp* | *up to 4 dp* | *YYYY-MM-DD* |
| | | | | | | | | |
| | | | | | | | | |
| | | | | | | | | |
| | | | | | | | | |
| | | | | | | | | |
| | | | | | | | | |
| | | | | | | | | |
| | | | | | | | | |
| | | | | | | | | |
| | | | | | | | | |
| | | | | | | | | |
| | | | | | | | | |

Copy the block for as many rows as you need. The spreadsheet version has a sheet for this with room to expand.

## 12. Open questions and sign-off

| # | Question (text) | Who can answer (text) | Needed by (date) |
|---|---|---|---|
| 1 | | | |
| 2 | | | |
| 3 | | | |
| 4 | | | |
| 5 | | | |
| 6 | | | |

### Completeness check

| Section | Subject | Complete |
|---|---|---|
| §1 | Setup and tooling charges | ☐ |
| §1.1 | Prototypes and samples | ☐ |
| §2 | Plate, cylinder and screen costs | ☐ |
| §3 | Material costs | ☐ |
| §3.2 | Bought-in components | ☐ |
| §4 | Run rates and machine costs | ☐ |
| §4.1 | Labour and overhead | ☐ |
| §5 | Finishing costs | ☐ |
| §6 | Waste and spoilage allowance | ☐ |
| §7 | Quantity break points | ☐ |
| §8 | Target margin by format | ☐ |
| §9 | Price presentation and validity | ☐ |
| §10 | Quote approval authority | ☐ |
| §11 | Direct selling prices — only if used instead of §§1–8 | ☐ |

**Minimum to unblock Phase 4 pricing work:** §§1, 2, 3, 5, 7 and 8 for **one** format, plus §10. That is enough to build and prove the price engine end to end against real numbers. The remaining formats can follow.

**Signed off by** (text) ______________________ **Date** (date) ____________
