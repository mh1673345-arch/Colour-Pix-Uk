# Colourpix International — Phase 2: Design System & UX

Produced 17 October 2026, against the approved Phase 1 business and technical decision record, and audited against the existing React codebase in this repository.

## Contents

| File | Phase 1 deliverable | What it is |
|---|---|---|
| [`00-repo-audit-findings.md`](00-repo-audit-findings.md) | — | What the existing project actually contains, and the five Phase 1 assumptions that did not survive inspection. **Read this first.** |
| [`01-brand-direction.md`](01-brand-direction.md) | D1 | Palette, type, spacing, photography direction, content principles. Replaces the cyan/blue/purple gradient system. |
| [`02-information-architecture.md`](02-information-architecture.md) | D2 | URL structure, format/industry hierarchy, navigation, internal linking, page inventory. |
| [`03-ux-flows.md`](03-ux-flows.md) | D3 | The three pricing-tier journeys, both artwork workflows, quote lifecycle, market selection, failure states. |
| [`prototype.html`](prototype.html) | **D4** | Eleven clickable screens. This *is* the high-fidelity design deliverable. |
| [`04-component-library.md`](04-component-library.md) | D5 | Every component with its full state list. |
| [`05-handoff-spec.md`](05-handoff-spec.md) | D6 | Tokens, layout rules, WordPress mapping, server rules, image specs, dependency gate, acceptance self-assessment. |
| [`intake/`](intake/README.md) | — | **U2 / U3 business intake pack.** Blank per-format specification sheets, a cost input sheet, the tier assignment worksheet and the claims verification checklist, for the business to fill in. This is what unblocks Phase 4 — see [`intake/README.md`](intake/README.md) for what to complete first. |

## The prototype

Open `prototype.html` in any browser. Three controls in the header:

- **Market** — UK/USD switch. Converts currency and measurement units across every screen.
- **Desktop / Mobile** — the same markup reflowing through container queries, not a separate mock.
- **Screen tabs** — eleven screens.

Worth clicking specifically:

1. **PDP · Tier B** — switch material to 400gsm kraft and set width above 400mm, or choose 250 units. This is the single most important interaction in Phase 2: the configurator refuses to guess a price, names the constraint that failed, and routes to a quote with the work preserved.
2. **Artwork** — step through the six states. Note that "Received, not yet checked" is worded to stop a customer believing a file has been approved when it has only arrived.
3. **Cart** — the second line shows a price re-validated *before* checkout, with the old and new figures both visible.

## What is deliberately missing

Every figure is a labelled placeholder with a dotted underline naming its dependency. Delivery, tax and duty components render **empty**, and the footer trust block renders **empty**, because Phase 1 §5 forbids publishing unverified claims and §9 gates live functionality on resolved dependencies.

This is the design working as intended, not an incomplete draft.

## What this unblocks, and what it does not

**Can start now:** Phase 3 — WordPress foundation, custom theme, `colourpix-core` plugin scaffolding.

**Cannot start:** Phase 4 — catalogue, configuration, pricing and quote workflows need U2 (real specifications) and U3 (real cost inputs) first. The designs render all three pricing tiers so products can be reassigned between them without new design work, but no amount of design substitutes for knowing what a carton costs to make.

**Independent launch blocker**, carried from `../../PRODUCTION_READINESS_REPORT.md`: there are no verified UK trading details — address, phone, Companies House number, VAT number.

That report also lists enquiry delivery as a blocker. **It is not one any more.** Work landed after the report was written; the forms now post to a real endpoint and are covered by 16 passing contract tests (verified 17 October 2026). What is still missing is *persistence* — enquiries are emailed and then discarded, so the quote record in Phase 1 §4.6 remains new work.
