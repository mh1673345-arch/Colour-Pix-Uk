# Claims Verification Checklist

**Dependency:** U2 / U10 · **Holder:** whoever can produce certificates, supplier documentation and trading records — not production
**Read first:** [`README.md`](README.md) §4. This sheet is independent of the rest of the pack and **can be started on day one, in parallel with everything else.**

---

## 1. The rule

Three documents in this project already forbid what the site currently does.

- Phase 1 §5 and §7.6 forbid publishing unverified claims.
- `01-brand-direction.md` §6.5: *"No claim without a source. Lead times, recyclability, food-contact certification, years trading, customers served, origin. All are placeholders until verified."*
- `00-repo-audit-findings.md` F8 records the specific claims embedded in the content, and `05-handoff-spec.md` §8 gates them on U2 and U10.

Every claim below is live on the site today with nothing behind it. Several are not marketing copy at all — food-contact certification, compostability, recyclability and child-resistance are regulated claims, and a wrong one is a liability rather than an overstatement.

**This sheet is the only one in the pack where "drop it" is a complete and perfectly good answer.** A page that says less and is true is worth more than a page that says more and is not.

## 2. How to answer

Each claim gets exactly one of three decisions.

| Decision | When | What you must supply |
|---|---|---|
| **Confirm** | Evidence exists and you can point to it | The document, where it is held, who checked it, and when |
| **Correct** | Something true is nearby but the current wording overstates it | The replacement wording, plus evidence for the replacement |
| **Drop** | No evidence, or not worth the cost of obtaining it | Nothing. The claim is removed from the content. |

**A fourth option that is not available: leave it as it is.** An unanswered row blocks the page it appears on, because the build cannot publish it either way.

Where a claim is **conditional** — true of one material but not all, or true in the UK but not the US — that is a **Correct**, not a **Confirm**. The replacement wording has to carry the condition.

## 3. The claim register

The eight claims named in the audit and the readiness report, plus everything else the same sweep of `src/` turned up. Fill the **Decision** column for every row.

### 3.1 The eight named claims

| # | Claim as published | Where | What it actually asserts | Decision (Confirm / Correct / Drop) |
|---|---|---|---|---|
| C1 | "Digital proofs within 24 hours" | `src/data/industries.ts:29` | A service-level commitment on proof turnaround | |
| C2 | "production in as little as 7 business days" | `src/data/industries.ts:29` | A minimum achievable production lead time | |
| C3 | "certified for direct food contact" | `src/data/industries.ts:59` | A regulatory certification exists for a named board | |
| C4 | "Kerbside recyclable stock" | `src/data/products.ts:32` | An environmental claim about UK kerbside collection | |
| C5 | "Compostable window film options" | `src/data/industries.ts:63` | A compostability claim, which has a standard behind it or does not | |
| C6 | "14+" / "Years in packaging" | `src/pages/Home.tsx:11` | Years trading | |
| C7 | "6,000+" / "Brands served" | `src/pages/Home.tsx:12` | A customer count | |
| C8 | "48hr" / "Design proof turnaround" | `src/pages/Home.tsx:13` | A second, different proof-turnaround commitment — see §5 | |

### 3.2 Evidence record for the eight

| # | Evidence document (text) | Where it is held (text) | Verified by (text) | Date verified (date) | Replacement wording if corrected (text) |
|---|---|---|---|---|---|
| C1 | | | | | |
| C2 | | | | | |
| C3 | | | | | |
| C4 | | | | | |
| C5 | | | | | |
| C6 | | | | | |
| C7 | | | | | |
| C8 | | | | | |

### 3.3 Restatements of the same claims elsewhere

The same assertions appear in more than one place. A decision above applies to every row here too — these are listed so none is missed when the content is corrected.

| # | Claim as published | Where | Same as |
|---|---|---|---|
| C3b | "Certified coatings and board grades suitable for direct food contact." | `src/data/industries.ts:139` | **C3 — a second instance.** "Direct food contact" is claimed twice in `industries.ts`, not once. Both need the same certification evidence, and this one additionally asserts the *coatings* are certified, not only the board. |
| C4a | "Curbside recyclable stock" | `src/data/industries.ts:191` | C4, US spelling |
| C4b | "designed for … kerbside recyclability" | `src/data/industries.ts:183` | C4 |
| C5a | "Compostable liner available" | `src/data/industries.ts:143` | C5, a liner rather than a window |
| C5b | "PET or PLA display windows show off your bakes without extra plastic waste" | `src/data/industries.ts:60` | C5, and an implied waste claim of its own |
| C6a | "For over 14 years, Colourpix has partnered with thousands of brands" | `src/pages/About.tsx:28` | C6 and C7 together |
| C8a | "Our design team turns your brief into a print-ready digital mockup within 48 hours" | `src/pages/Home.tsx:19` | C8 for the turnaround — but the same sentence is also headed **"Free design proof"**, which is a separate commercial promise. See **C43**. |

### 3.4 Further unverified claims found in the same sweep

Not named in the audit's list, but identical in kind: each asserts something measurable, certified or countable with nothing behind it. The regulated and safety claims in this group carry **more** exposure than some of the eight above, not less.

Several are also asked for in the format sheets, where the technical answer belongs; the cross-reference says where. Answer it there and record the decision here.

| # | Claim as published | Where | Kind | Technical detail asked in | Decision |
|---|---|---|---|---|---|
| C9 | "Child-resistant closure options" | `industries.ts:95` | Safety / regulatory | [01](01-format-spec-folding-cartons.md) §6 | |
| C10 | "Resealable / child-resistant zips" | `industries.ts:207` | Safety / regulatory | [03](03-format-spec-bags-and-pouches.md) §6 | |
| C11 | "Food & CR-compliant options" | `industries.ts:207` | Safety / regulatory | [03](03-format-spec-bags-and-pouches.md) §3.1, §6 | |
| C12 | "Child-safety compliant finishing" | `industries.ts:351` | Safety / regulatory | [01](01-format-spec-folding-cartons.md) §6 | |
| C13 | "Child-resistant / tamper-evident" | `industries.ts:367` | Safety / regulatory | [01](01-format-spec-folding-cartons.md) §6 | |
| C14 | "Tamper-evident seal add-ons" | `industries.ts:95` | Safety / regulatory | [01](01-format-spec-folding-cartons.md) §6 | |
| C15 | "Pharma-grade SBS board" | `industries.ts:223` | Regulatory / grade | [01](01-format-spec-folding-cartons.md) §3 | |
| C16 | "Braille/tactile printing available" | `industries.ts:223` | Regulatory / capability | [01](01-format-spec-folding-cartons.md) §6 | |
| C17 | "Serialisation-ready layouts" | `industries.ts:223` | Capability | [01](01-format-spec-folding-cartons.md) §4 | |
| C18 | "Anti-static & ESD-safe liners" | `products.ts:53` | Measurable technical | [06](06-format-spec-inserts-and-trays.md) §3.5 | |
| C19 | "ESD-safe liner options" | `industries.ts:303` | Measurable technical | [06](06-format-spec-inserts-and-trays.md) §3.5 | |
| C20 | "Engineered for drop protection" | `products.ts:53` | Performance / test | [06](06-format-spec-inserts-and-trays.md) §6.1 | |
| C21 | "Drop-test engineered flutes" | `products.ts:32` | Performance / test | [02](02-format-spec-corrugated-mailers.md) §3.1 | |
| C22 | "designed for drop-test durability" | `industries.ts:183` | Performance / test | [02](02-format-spec-corrugated-mailers.md) §3.1 | |
| C23 | "Flute profiles chosen for your product weight and shipping distance" | `industries.ts:188` | Process / performance | [02](02-format-spec-corrugated-mailers.md) §3.1 | |
| C24 | "engineered to convert shoppers" | `products.ts:44` | Outcome | [05](05-format-spec-retail-displays.md) §13 | |
| C25 | "Recyclable paperboard & rigid stock" | `industries.ts:31` | Environmental | [01](01-format-spec-folding-cartons.md) §3 | |
| C26 | "Grease-resistant kraft or SBS board" | `industries.ts:63` | Technical / food | [01](01-format-spec-folding-cartons.md) §3 | |
| C27 | "Grease/moisture-resistant coatings" | `industries.ts:143` | Technical / food | [01](01-format-spec-folding-cartons.md) §5 | |
| C28 | "Leak-resistant locking bases" | `industries.ts:143` | Performance | [01](01-format-spec-folding-cartons.md) §6 | |
| C29 | "Soy or water-based inks" | `industries.ts:271` | Environmental / material | [01](01-format-spec-folding-cartons.md) §4 | |
| C30 | "1.5-3mm rigid greyboard" | `industries.ts:255` | Specification | [04](04-format-spec-rigid-boxes.md) §3.1 | |
| C31 | "Collapsible rigid options" | `industries.ts:47` | Capability | [04](04-format-spec-rigid-boxes.md) §6 | |
| C32 | "Low minimums, fast turnaround" | `products.ts:18` | Commercial — two claims in four words | [01](01-format-spec-folding-cartons.md) §8 + U4 | |
| C33 | "Low minimums for seasonal runs" | `industries.ts:175` | Commercial | [04](04-format-spec-rigid-boxes.md) §8 | |
| C34 | "Low minimum order quantities" | `industries.ts:271` | Commercial | [01](01-format-spec-folding-cartons.md) §8 | |
| C35 | "Low minimum quantities" | `industries.ts:335` | Commercial | [01](01-format-spec-folding-cartons.md) §8 | |
| C36 | "No" / "Minimum order headaches" | `src/pages/Home.tsx:14` | Commercial — see §5 | [01](01-format-spec-folding-cartons.md) §8 | |
| C37 | "Any size, full customisation" | `industries.ts:287` | Capability | [01](01-format-spec-folding-cartons.md) §2.1 | |
| C38 | "Rapid proofing & turnaround" | `industries.ts:335` | Lead time | U4 | |
| C39 | "Packaging arrives on time, every time, with real-time shipment tracking" | `src/pages/Home.tsx:21` | Delivery / absolute | U4, U12 | |
| C40 | "quality checks at every stage" | `src/pages/Home.tsx:20` | Process | — | |
| C41 | "Collector-grade print quality" | `industries.ts:351` | Quality | [01](01-format-spec-folding-cartons.md) §7 | |
| C42 | "Compliance-ready layouts" | `industries.ts:367` | Regulatory | [01](01-format-spec-folding-cartons.md) §4 | |
| C43 | "Free design proof" — heading the 48-hour mockup promise | `src/pages/Home.tsx:19` | **Commercial — a free service**, not only a turnaround | §4 below | |
| C44 | "22+ industries" | `src/pages/Home.tsx:41` | Countable — overstates by implication | §4 below | |

Evidence record for these, for every row not marked **Drop**:

| # | Evidence document (text) | Where it is held (text) | Verified by (text) | Date (date) | Replacement wording (text) |
|---|---|---|---|---|---|
| | | | | | |
| | | | | | |
| | | | | | |
| | | | | | |
| | | | | | |
| | | | | | |
| | | | | | |
| | | | | | |
| | | | | | |
| | | | | | |
| | | | | | |

## 4. The four that need more than a tick

Regulated claims need a scheme, a standard and a document reference — not a yes.

### C3 and C3b — direct food contact

**This is claimed twice, in two different forms.** One answer has to satisfy both, or they diverge.

| Where | Claim | Asserts |
|---|---|---|
| `industries.ts:59` (C3) | "Grease and moisture-resistant stock **certified for direct food contact**" | The **board** is certified |
| `industries.ts:139` (C3b) | "**Certified coatings** and board grades suitable for direct food contact" | The **coatings** are certified too |

| Question | Answer |
|---|---|
| Which material codes is this claimed for (ref) | |
| Which coating codes is this claimed for (ref) — C3b asserts the coatings, not just the board | |
| Certification scheme or regulation (text) | |
| Certificate or declaration number, board (text) | |
| Certificate or declaration number, coatings (text) | |
| Issued by (text) | |
| Issue date / expiry (date) | |
| Does it cover the board only, or the printed and finished item (text) | |
| Does any ink, coating or lamination we apply affect it (Y/N) | |
| Does it cover direct contact, or only indirect with a barrier (text) | |
| Is it valid for both UK and US sale (Y/N/?) | |
| Who holds the document (text) | |

**Note on scope.** This is the claim most likely to be *conditional* rather than true or false. A mill certificate for the base board does not necessarily survive printing and lamination, and a claim of "certified for direct food contact" on a finished printed carton is a different assertion from one about the stock. If that is the position, the decision is **Correct**, and the replacement has to say which.

C3b is the harder of the two, because "certified coatings" is a claim about something we apply rather than something we buy certified. If the certificate covers only the incoming board, C3b overstates it even where C3 holds — and the two then need different replacement wording, not one shared phrase.

### C4 — kerbside / curbside recyclable

| Question | Answer |
|---|---|
| Which material codes is this claimed for (ref) | |
| Basis (text) — supplier statement, OPRL or equivalent guidance, test report | |
| Does it hold with our laminations and coatings (Y/N) | |
| Which finishes invalidate it (text) — from [02](02-format-spec-corrugated-mailers.md) §5 | |
| Is the claim true across the UK, or does collection vary by authority (text) | |
| Is the equivalent US "curbside" claim supported (Y/N/?) | |
| Should an on-pack recycling label be used instead of a prose claim (Y/N) | |
| Who holds the evidence (text) | |

### C5 — compostable window film and liner

| Question | Answer |
|---|---|
| Which film or liner, by material code (ref) | |
| Standard claimed (text) — industrial or home compostability, and under which standard | |
| Certification body and certificate number (text) | |
| Is it industrially compostable, home compostable, or both (text) | |
| Is UK industrial composting actually available for this material (Y/N/?) | |
| Does the finished item compost, or only the film (text) | |
| Supplier declaration held (Y/N) | |
| Who holds the document (text) | |

**Note.** `industries.ts:60` separately claims PET or PLA windows avoid "extra plastic waste" (C5b). PET and PLA are different materials with different end-of-life routes, and the two claims need to be consistent with each other and with whatever §3 of [sheet 03](03-format-spec-bags-and-pouches.md) and [sheet 01](01-format-spec-folding-cartons.md) record.

### C9–C14 — child-resistance and tamper evidence

Grouped because they share one question: does a test report exist, and who holds it.

| Question | Answer |
|---|---|
| Which closures are claimed as child-resistant (text) | |
| Standard tested to (text) | |
| Test report number and date (text) | |
| Testing laboratory (text) | |
| Does the report cover our construction, or the component supplier's (text) | |
| Which closures are claimed as tamper-evident (text) | |
| Standard, if any (text) | |
| Is any of this required by a regulator for the applications we sell into (Y/N) — CBD, vape, pharma | |
| Who holds the documentation (text) | |

**If no test report exists, the decision is Drop, not Correct.** A softened child-resistance claim is still a child-resistance claim, and `01-brand-direction.md` §6.5 does not allow a vaguer version of an unevidenced one.

### C43 — "Free design proof"

The only claim in the register that is **not** a question of evidence. Nothing needs verifying: the sentence at `Home.tsx:19` promises a free service, and the business either offers it or does not. That makes it a commercial decision, and it has to be made before the page can go live — a free-proof promise shapes what a buyer expects before they have paid anything, and it interacts with the prototype charges in sheet 07 §1.1.

| Question | Answer |
|---|---|
| Is a design proof genuinely free (Y/N) | |
| If Y, free for every enquiry, or only after an order (text) | |
| Is it free regardless of quantity or format (Y/N) | |
| If not, where is the line (text) | |
| How many revisions are included (units) | |
| Is a chargeable prototype a different thing from a free proof (Y/N) — see sheet 07 §1.1 | |
| If Y, how is the difference explained to a customer (text) | |
| Is there a limit on free proofs per customer (text) | |
| Does "free" survive a cancelled enquiry (Y/N) — i.e. do we absorb the design time | |
| Who approves an exception (text) | |

**Note.** This sentence carries two claims in one: *free* (C43) and *within 48 hours* (C8a, which is also the §5 contradiction). Answering one does not answer the other, and the replacement wording has to resolve both.

### C44 — "22+ industries"

`Home.tsx:41`: *"…for 22+ industries"*. `src/data/industries.ts` contains **exactly 22** industry records. The `+` therefore claims coverage beyond what the site actually shows, so as written it overstates by implication.

| Question | Answer |
|---|---|
| Do we serve more than the 22 industries the site lists (Y/N) | |
| If Y, roughly how many in total (units) | |
| If Y, can that be substantiated (text) — order records, customer list | |
| If N, change "22+" to "22" (Y/N) | |
| Should the number be hardcoded in copy at all (Y/N) | |
| Who owns this figure when industry pages are added or removed (text) | |

**A build note that outlasts this decision.** Whatever the answer, a hand-written count in body copy goes stale the moment an industry page is added or removed. Phase 4 should derive it from the number of published industry records rather than carry it as a string — then the figure is correct by construction and this row never comes back. If the business does serve more industries than it publishes, that is a content gap worth knowing about separately: the 22 industry pages are the project's main SEO asset (`00-repo-audit-findings.md` §B1), so an unpublished industry is unrealised demand rather than just an undercount.

## 5. Two contradictions already in the content

Both are internal inconsistencies, not just unverified figures, so they need resolving regardless of what the evidence says.

### Proof turnaround is claimed at two different speeds

| Claim | Where | Says |
|---|---|---|
| C1 | `industries.ts:29` | Digital proofs within **24 hours** |
| C8 | `Home.tsx:13` | **48hr** design proof turnaround |
| C8a | `Home.tsx:19` | Print-ready digital mockup within **48 hours** |

A buyer reading the homepage and then a product page gets two different commitments. Note that C8a's sentence also promises the proof is **free** (C43, §4) — resolving the turnaround does not resolve that.

| Question | Answer |
|---|---|
| What is the real proof turnaround (hours) | |
| Is it the same for every format (Y/N) | |
| Is it working hours or calendar hours (text) | |
| Does the clock start at order, at artwork receipt, or at brief (text) | |
| Is it a commitment or a typical figure (text) | |
| Single agreed wording, to be used everywhere (text) | |

### "No minimum order headaches" versus every MOQ in the pack

`Home.tsx:14` presents "No" against the label "Minimum order headaches". Every format sheet asks for a real MOQ in §8, and every format is expected to have one.

| Question | Answer |
|---|---|
| Is the lowest MOQ across all formats low enough to justify any version of this claim (Y/N) | |
| If Y, what is the honest wording (text) | |
| If N, Drop (Y/N) | |

The homepage statistics block as a whole — C6, C7, C8, C36 — is four claims in one component. If two survive and two do not, the component needs a design note, because a stat row with two cells reads as unfinished rather than restrained.

| Question | Answer |
|---|---|
| How many of the four homepage stats survive verification (units) | |
| If fewer than four, what replaces the component (text) — fewer stats, different stats, or remove the block | |
| Are there verifiable figures we could use instead (text) — e.g. something countable from production records | |

## 6. What happens to a dropped claim

So that "Drop" is a complete instruction to whoever edits the content.

| Question | Answer |
|---|---|
| Who removes dropped claims from `src/data/` and `src/pages/` (text) | |
| Does the surrounding copy need rewriting, or does the claim lift out cleanly (text) | |
| Who approves replacement wording (text) | |
| Is there a sign-off step before new content goes live (Y/N) | |
| Where is the record of what was dropped and why kept (text) — it should survive this sheet |  |

`01-brand-direction.md` §5 and `04-component-library.md` §9 already specify a **labelled placeholder** component for exactly this situation: a designed empty state naming what belongs there. A dropped claim leaves no visible hole and needs no invented replacement — the designs assume some of these rows will come back as **Drop**.

## 7. Sign-off

| Question | Answer |
|---|---|
| Every row in §3 has a decision (Y/N) | |
| Every **Confirm** has an evidence document named (Y/N) | |
| Every **Correct** has replacement wording (Y/N) | |
| Both contradictions in §5 are resolved (Y/N) | |
| Anything deferred, and until when (text) | |

### Completeness check

| Group | Rows | Complete |
|---|---|---|
| §3.1 The eight named claims | C1–C8 | ☐ |
| §3.3 Restatements | C3b, C4a–C8a — 7 rows | ☐ |
| §3.4 Further claims found | C9–C44 — 36 rows | ☐ |
| §4 Claims needing more than a tick | C3 + C3b, C4, C5, C9–C14, C43, C44 | ☐ |
| §5 Contradictions | proof turnaround, MOQ | ☐ |
| §6 Removal process | — | ☐ |

**Signed off by** (text) ______________________ **Date** (date) ____________

---

**One thing to note before starting.** Of the 51 rows above, the eight originally named are not the eight most exposed. C3 and C3b, C5 and C9–C14 are regulated claims; C18–C22 are measurable technical ones. "14+ years" being wrong is an embarrassment. "Certified for direct food contact" or "child-resistant" being wrong is a different category of problem. Work down §4 first.

Two rows in §4 are not evidence questions at all and can be settled in the same sitting without waiting for a certificate: **C43** (is the design proof free) is a commercial decision, and **C44** ("22+ industries" against exactly 22 records) is a one-word correction plus a build note.
