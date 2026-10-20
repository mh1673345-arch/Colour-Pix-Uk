# Phase 3 — WordPress Foundation, Theme and Core Plugin

**Status:** Scaffolding complete, nothing runtime-tested
**Built:** 17 October 2026, against the approved Phase 2 design system

---

## What exists

```
wp-content/
├── themes/colourpix/
│   ├── style.css                   theme header, reset, skip link
│   ├── theme.json                  17 colours, 10 sizes, 9 spacing steps, shadow, radius
│   ├── functions.php               supports, enqueue, market-aware titles
│   ├── templates/                  8 block templates
│   ├── parts/                      header, footer
│   └── assets/css/design-system.css   components from D5
└── plugins/colourpix-core/
    ├── colourpix-core.php          bootstrap, autoloader, requirement checks
    ├── includes/
    │   ├── class-dependencies.php          U1–U12 gate
    │   ├── products/class-product-schema.php   industry CPT, taxonomy, 13 product meta keys
    │   ├── products/class-tier.php             A/B/C, with the recommended mapping
    │   ├── pricing/class-configuration.php     immutable config, canonical mm
    │   ├── pricing/class-price-result.php      four outcomes, none of them a guess
    │   ├── pricing/class-price-token.php       HMAC-signed, expiring, config-bound
    │   ├── pricing/class-pricing-service.php   the only route to a price
    │   ├── pricing/class-calculation-outcome.php
    │   ├── pricing/interface-calculation-rules.php   the U3 seam
    │   ├── artwork/class-artwork-status.php    six states, transitions, checkout gate
    │   ├── artwork/class-upload-token.php      single-order, expiring, upload-only
    │   ├── quotes/class-quote-status.php       Phase 1 §4.6 vocabulary + pipeline mapping
    │   └── orders/class-market.php             UK/US, captured on the order
    └── tests/
```

## What is verified, and what is not

**Verified**

| Check | Result |
|---|---|
| PHP syntax, all 15 files | Parsed against the PHP 8.1 grammar — 0 errors |
| Autoloader resolution | All 13 declared symbols autoloadable; all cross-class references resolve |
| `theme.json` | Valid JSON, version 3; all design-system tokens present |
| Token parity with D1 | 17 palette entries match the measured palette exactly |

**Not verified — and this matters**

This machine has no PHP runtime, no Composer, no WP-CLI and no WordPress install. So:

- **Nothing has been executed.** Syntax was checked with a parser, which catches malformed code but not a wrong hook name, a wrong argument order, or a function that does not exist in the WordPress version you deploy to.
- **The theme has never been activated.** Block template markup is well-formed, but no template has been rendered by WordPress.
- **The plugin has never been loaded.** `register_post_type`, `register_post_meta`, `register_post_status` and the WooCommerce hooks are written from the documented APIs, not observed working.
- **No WooCommerce integration is wired.** Nothing yet hooks `woocommerce_add_to_cart_validation`, cart item data, or order line meta. The classes those hooks will call exist; the hooks do not.

Treat this as a reviewed skeleton, not as working software. The first real test is activating it on a WordPress 6.6+ install with WooCommerce.

## Three decisions worth knowing

**1. An unconfigured product is never purchasable.** `Tier::for_product()` falls back to Tier C when a product has neither explicit tier meta nor a recognised category. The most restrictive outcome is the default, so a half-imported catalogue cannot accidentally sell something at a price nobody set.

**2. Prices return `not_priceable` until U3 is marked resolved.** `Dependencies::is_resolved('U3')` defaults to false, so `Pricing_Service::price()` currently returns `not_priceable` for every product. That is correct behaviour, not a bug to work around: a missing cost must look missing. Marking a dependency resolved is a deliberate act, and nothing infers resolution from the presence of data.

**3. Tier B calculation rules are deliberately absent.** `Calculation_Rules` is an interface with no implementation, attached via the `colourpix_pricing_rules` filter. With nothing registered, tier B returns `not_priceable`. The rules come from U3 and are configuration, not code to be invented here.

## Deliberate omissions

| Omitted | Why |
|---|---|
| Dark theme | The token set exists in D1, but a half-applied dark mode across WooCommerce templates is worse than none. Light only until someone decides it is wanted. |
| Fraunces / Manrope WOFF2 | Font files are not in the repository. `theme.json` declares both families with full fallback stacks, so the theme is usable immediately and the type hierarchy is correct; only the letterforms differ. See "Adding the fonts" below. |
| Mobile navigation drawer | P2 in the Phase 2 review, not yet approved. The header uses WordPress's built-in overlay menu meanwhile. |
| "From" price rule | P2. Undefined, so no card renders a "from" price yet. |
| Quote and artwork storage | Entities and state machines exist; persistence does not. Phase 4. |

## Adding the fonts

1. Put `fraunces-variable.woff2` and `manrope-variable.woff2` in `assets/fonts/`.
2. Add a `fontFace` array to each family in `theme.json`, with `src` as `file:./assets/fonts/…` and `fontDisplay: "swap"`.
3. Do not load them from Google Fonts. It adds a third-party dependency and discloses visitor IPs, which bears on U11 — D1 §3.

## Installing locally

```bash
wp core download && wp config create --dbname=colourpix --dbuser=root
wp core install --url=colourpix.test --title=Colourpix --admin_user=admin --admin_email=dev@example.invalid
wp plugin install woocommerce --activate
wp theme activate colourpix && wp plugin activate colourpix-core
```

Copy `wp-content/themes/colourpix` and `wp-content/plugins/colourpix-core` into the install, or symlink them.

## WooCommerce integration

Wired on 17 October 2026 across three classes and 13 hooks.

| Concern | Where | Hooks |
|---|---|---|
| Tier C blocked from the cart | `Products\Purchasability` | `woocommerce_is_purchasable`, `woocommerce_get_price_html`, `woocommerce_loop_add_to_cart_link` |
| Add-to-cart validated against the price token | `Orders\Cart` | `woocommerce_add_to_cart_validation` |
| Configuration carried on the line | `Orders\Cart` | `woocommerce_add_cart_item_data`, `woocommerce_get_item_data`, `woocommerce_add_to_cart_quantity` |
| Line price set from the token | `Orders\Cart` | `woocommerce_before_calculate_totals` |
| Held prices re-validated before checkout | `Orders\Cart` | `woocommerce_check_cart_items` |
| Configuration and price snapshotted | `Orders\Order_Snapshot` | `woocommerce_checkout_create_order_line_item`, `woocommerce_order_item_display_meta_key`, `woocommerce_order_item_meta_end` |

### The quantity convention

**A cart line is one configured production job, and its WooCommerce quantity is always 1.** The packaging quantity — 1,000 units, 2,500 units — lives in the configuration, not in the cart quantity, because WooCommerce multiplies line price by cart quantity and would otherwise bill a thousand times the job total. `Cart::force_single_job()` enforces it.

Two different configurations of the same product become two cart lines rather than one line of quantity two, because the configuration array participates in WooCommerce's cart item key.

### Four decisions in this wiring

1. **Tier C is blocked twice.** Once as display (`is_purchasable`, price HTML, loop button) and once as a server gate in `validate_add_to_cart()`. The display filter is presentation; a direct POST would walk straight past it.
2. **The price is never read from the request.** Only the *configuration* comes from the browser. The total comes from the token the server signed for exactly that configuration, and a changed dimension, material, finish or quantity invalidates it.
3. **No "run once" guard on `before_calculate_totals`.** The usual guard exists for snippets that multiply or discount an existing price, where running twice compounds. This assigns an absolute value, so it is idempotent — and a guard would leave a stale price on screen after `revalidate_cart()` refreshed it.
4. **Expired lines re-validate, and the session is written back.** `cart_contents` is mutated directly, so `set_session()` is called; without it the refreshed token is lost next request and the customer sees the expiry notice repeatedly. A price change is reported in the currency the line was priced in, not the visitor's current one.

### A hazard worth knowing about

Every one of these callbacks takes untyped parameters and casts internally. The plugin declares `strict_types=1`, and WordPress hooks pass whatever the caller happened to have — a product ID arriving as the string `"123"` would be a `TypeError`, which means a fatal error on add-to-cart. The first draft of this integration had typed signatures on all 13 callbacks. If you add a hook, follow the same pattern.

## Configurator endpoint

`Rest\Price_Controller`, registered on `rest_api_init`. This is the only thing that issues price tokens, and therefore the only route by which anything reaches the cart.

### `POST /wp-json/colourpix/v1/price`

```json
{
  "product_id": 42,
  "width": 90, "depth": 60, "height": 140, "unit": "mm",
  "material": "sbs350", "print": "cmyk", "finishes": ["matte"],
  "quantity": 1000, "market": "uk"
}
```

Returns `Price_Result::to_response()` plus two additions:

- `display` — money already formatted in the priced currency, the dimension string in the requested unit, and `expires_at` so the interface can say how long the price is held. The configurator never formats money itself.
- `configuration` — the canonical configuration the server actually priced, in millimetres. This is what must be submitted alongside the token when adding to the cart.

Three response shapes, matching the prototype's tier B screen:

| `status` | Means | `total` |
|---|---|---|
| `priced` | Validated, token issued | a number |
| `unsupported` | Cannot be produced as configured; `constraint` names what failed | `null` |
| `quote_only` | Tier C | `null` |
| `not_priceable` | Producible, but U3 has not supplied cost inputs | `null` |

**Until U3 is marked resolved, every request returns `not_priceable`.** That is the gate working, not a fault.

### `GET /wp-json/colourpix/v1/options/<product_id>`

Materials, print methods, finishes, quantity tiers, minimum and dimension limits — so the configurator builds its controls from the catalogue instead of from hardcoded lists. A product with no configured options renders as unconfigured rather than offering choices that do not exist.

### Why it is public, and what bounds it

A shopper has to see a price before they have an account, so `permission_callback` is `__return_true`. Nothing here mutates state or reveals anything the product page does not. Abuse is bounded by `Rest\Rate_Limit` — 60 requests per client per minute, object cache where available and transients otherwise, keyed on user ID when logged in so a shared office NAT does not rate-limit colleagues against each other. `REMOTE_ADDR` only: forwarded headers are spoofable, and trusting them would let a caller mint a fresh bucket per request, which is worse than no limit because it looks like one.

### Allowlist validation

`Products\Option_Validator` checks every submitted slug against the product's own option meta — the pattern carried over from `src/server/enquiryValidation.ts`. Sanitising turns `<script>` into `script`; it does not stop someone pricing a material we do not stock.

It runs inside `Pricing_Service`, not in the controller, so the cart path is covered by the same checks. A product with no configured options rejects every option rather than accepting any — the same safety direction as `Tier::for_product()` falling back to quote-only. Absence of configuration never widens what is possible.

## Configurator front end

`Products\Configurator` renders the controls inside WooCommerce's add-to-cart form, so the fields post with it and `Orders\Cart` finds them where it expects. Behaviour is in `assets/js/configurator.js`.

Tier A renders stock sizes and the quantity tier ladder; tier B renders numeric dimensions with a unit toggle, material, print coverage, finishes and quantity. Both post the same configuration shape. Tier C gets a quote panel where the price panel would be.

### The gate

Add to basket starts disabled with a reason beside it, and is disabled again **the instant any input changes** — before any network request — because at that moment the held price belongs to a configuration the customer is no longer asking for. It re-enables only when the server returns a validated token.

### Verified behaviour

PHP cannot run on this machine, but the front end is plain JavaScript, so it was tested against a stubbed endpoint. Ten behaviours, all passing:

| | Behaviour |
|---|---|
| 1 | Starts locked, no token held |
| 2 | A priced response unlocks, renders the total, unit line and itemised basis |
| 3 | Editing any input re-locks and clears the token **synchronously**, before the request leaves |
| 4 | The pending state shows the spinner and keeps the button disabled |
| 5 | Unsupported shows no price, names the constraint, and keeps the gate shut |
| 6 | The quote link carries the full configuration, so nothing entered is thrown away |
| 7 | Submitting without a token is blocked client-side as well as server-side |
| 8 | A 429 surfaces the rate-limit message rather than a generic failure |
| 9 | Unit switching converts the display and leaves canonical millimetres untouched |
| 10 | A slow earlier response never overwrites a newer one |

### A bug this testing found

The first implementation let the visible dimension inputs be the form's source of truth. Toggling mm → in → mm turned **90mm into 89mm** — display rounding feeding back into the stored value, which is precisely the round-trip drift rule 4 of the handoff spec forbids. On a 10,000-unit run that is a different cutting die.

Fixed by splitting the fields: the visible input carries no `name` and is never posted; a hidden sibling holds canonical millimetres. Switching units re-renders the display *from* canonical rather than converting what is displayed, and the payload always sends millimetres with `unit: "mm"` regardless of what the customer is looking at. Verified: canonical values are byte-identical across a mm → in → mm round trip, and typing `4` in inches stores `101.6`.

The lesson generalises — if you add a dimension control anywhere, the thing the user types is not the thing you store.

## Exercising it — `wp colourpix`

Nothing can be priced until a product carries stock sizes or dimension limits, option allowlists, quantity tiers and a minimum. No such product exists until U2 supplies one, so there is a seeding command.

```bash
wp colourpix seed                      # three fixture products, one per tier
wp colourpix dependency resolve U3     # dev installs only — see below
wp colourpix status                    # what is configured, what is blocked
wp colourpix seed --remove             # clean up
```

`seed` creates:

| Product | Tier | What it exercises |
|---|---|---|
| `[FIXTURE] Tuck-end carton` | A | Stock sizes, the quantity ladder, itemised basis |
| `[FIXTURE] Custom-size carton` | B | Dimensions, option allowlists, and the **unsupported path** — set width above 400mm, the kraft limit the prototype demonstrates |
| `[FIXTURE] Rigid box` | C | Quote-only: must never reach the basket |

Everything it creates is prefixed `[FIXTURE]`, flagged in meta, and removable in one command. The command refuses to run on a production environment without `--force`.

### Two things the seed deliberately does not do

**It does not mark U3 resolved.** That gate is what stops unverified prices being published, and a seeding script that quietly flips it would hollow out the safety property the whole plugin is built around. The command tells you the exact incantation instead, with a warning. Resolving a dependency is a commercial decision, not a developer convenience.

**Its numbers are not prices.** `Fixtures\Example_Rules` supplies invented tier B arithmetic so the pending, priced and unsupported states can be walked before U3 exists. It registers only behind the `colourpix_fixture_rules_enabled` option, which `seed` sets and `seed --remove` clears, and it stamps every price it produces with the rules version `fixture-0.1.0-DO-NOT-SHIP` so it is obvious in any order it ever touches. Delete the file when real rules arrive.

One bug worth recording, caught while checking the fixture: deriving each basis line independently from the total made the 500-unit tier produce a **negative** die-cutting charge of −£11.19, which renders as a broken basis. Setup is now fixed and the remainder split proportionally, so every tier sums exactly with no negative lines. A real rule set builds a total up from its lines and will not have this problem; a fixture working backwards from a total does.

## Industry content migration

The 22 industry records transfer rather than being rewritten — they are the one genuine content asset in the React project, and their slugs are the only SEO continuity available.

```bash
node tools/extract-industries.mjs          # TypeScript -> JSON, run from the repo root
wp colourpix migrate industries --dry-run  # report, change nothing
wp colourpix migrate industries            # import as drafts
```

**Extraction, not transcription.** `tools/extract-industries.mjs` evaluates the module's own data and writes `migrations/industries.json`. Hand-copying 22 records across 21KB would introduce errors nobody would catch until a page was wrong. Verified after generating: 22 slugs identical to the source and in the same order, group counts exact at 5/6/5/6, every record retaining its 3 features and 4+ specs, and all 22 producing balanced, escaped block markup.

Re-running the import updates by slug rather than duplicating. That also means it will overwrite editorial changes, so once editors start work, stop running it.

### Two deliberate refusals

**It imports as drafts.** Twelve of the 22 records assert turnaround times, food-contact certification, recyclability, compostability or regulatory compliance — 35 claim phrases in total, none evidenced. Phase 1 §5 forbids publishing unverified claims, so each record lands as a draft with its own claims recorded in `_cpx_unverified_claims` and listed in the command output. `--publish` exists for after they clear the checklist in `docs/phase-2/intake/`.

The worst offender is `custom-bakery-boxes`, carrying six at once: food-safe, food-grade, food contact, compostable, certified and grease-resistant.

**It imports no imagery.** Every image is third-party stock showing other companies' packaging (audit F2). Pulling it into the media library would make the problem permanent and harder to find. The original URLs are kept in `_cpx_placeholder_hero` and `_cpx_placeholder_gallery` so the photography brief survives, no featured image is set, and the designed placeholder renders in its place.

## Artwork persistence

Seven classes in `includes/artwork/`. These are customers' print-ready files — unreleased packaging designs, commercially sensitive to the people who send them — so the storage design is the part worth reading.

### Storage is defended in layers

| | Layer | Notes |
|---|---|---|
| 1 | Outside the web root | Define `COLOURPIX_ARTWORK_DIR` in `wp-config.php`. Nothing below the document root exists to serve. **Strongest — prefer this.** |
| 2 | `.htaccess` + `web.config` deny | Automatic under uploads. **Does nothing on nginx.** |
| 3 | Random directory and filename | A guessed or leaked path is not enough; the stored name is generated, never the customer's. |
| 4 | Authenticated delivery only | `Artwork\Delivery` streams the bytes after checking who is asking. |

`wp colourpix status` now reports which layer is actually in force, because the weak case is silent — on nginx layer 2 protects nothing, and it prints the location block you need.

**Path containment was tested** against a real directory tree: parent traversal, deep traversal, traversal mid-path, Windows separators, absolute paths, null bytes, and a sibling directory whose name shares the base prefix are all refused; the legitimate file resolves. The symlink-escape case is handled by resolving `realpath` before the prefix check but could not be executed on this machine, which does not permit creating symlinks.

### Upload

`/artwork/upload/<token>/` — no account needed, because the person with the print-ready file is usually a designer who is not the account holder. The token authorises uploading to **one order line** and grants no read access to anything, including the file just sent. A per-form nonce sits alongside it, so a token pasted into a third-party page cannot post on a visitor's behalf.

Validation rejects before anything is written: size, extension allowlist, and a `finfo` sniff that must agree with the extension. The extension is a claim; the bytes are the evidence.

### On malware scanning

This plugin ships no scanner. A site attaches one on `colourpix_artwork_scan`.

With nothing attached, the result recorded is **`not-performed`** — not `clean`. The file is stored and the order proceeds to artwork review, but nothing anywhere claims it was scanned. Recording an unscanned file as clean is exactly how that fiction ends up in an audit. Resolving U7 means attaching a real scanner, not flipping a flag.

### Status transitions

`Artwork\Status_Service` is the only way status changes. It refuses illegal transitions, appends to a per-line audit trail of who did what and when, and fires `colourpix_artwork_status_changed` for notifications and the U12 production handoff.

The rule it exists to hold: **production may start only on Approved.** `Received` satisfies the checkout gate but `allows_production()` is false for it, and `order_cleared_for_production()` counts only Approved and Not_Required. `Approved` has no onward transitions — a change after sign-off is a new revision, not a quiet reversal of something someone has already relied on.

Previous files are kept as revisions rather than overwritten, so when a customer answers "changes needed" with a new file, the rejected one still explains why the change was asked for.

## Quote persistence

Six classes in `includes/quotes/`. The React project persisted nothing — enquiries were emailed and discarded (audit F5), so a customer asking "what did you quote me?" had no answer on file. This is new work.

`Quote` is a private post type using the Phase 1 §4.6 statuses, carrying contact details, the requested specification, uploaded files, the priced lines, currency, validity, approval, the converted order and a full audit trail.

### Expiry is computed, never swept

`Quote::effective_status()` derives expiry on read. A quote whose validity date has passed reads as Expired from that instant.

This is the difference between a guard and a decoration. If expiry depended on a cron sweep, every quote would stay acceptable through the window between lapsing and the sweep firing — and WP-Cron on a quiet site can be hours late or never fire at all. The guard asks the computed status, not the stored one.

### Approval is bound to the numbers

Pricing a quote and approving it are separate acts, because approval authority is a commercial question (U3) and whoever builds a quote is not necessarily the person who may commit to it.

Approval records a fingerprint of the lines, currency and validity. `is_approved()` re-hashes and compares, so **editing anything a customer would be agreeing to silently voids the approval**. Re-pricing calls `revoke_approval()` explicitly as well.

### The refusal matrix, tested

`Acceptance_Guard::check()` re-checks everything at the moment of acceptance, cheapest first, and every branch refuses rather than repairs — nothing re-prices, extends a date, or converts "close enough". Verified against a port of the logic:

| Condition | Outcome |
|---|---|
| Fully in order | allowed |
| Already converted | refused — one quote, one order |
| Validity passed, stored status still Quoted | refused as expired |
| Validity one second away | allowed |
| New / Under review / Awaiting information / Declined | refused |
| Never approved | refused |
| **Price edited after approval** | refused |
| **Validity extended after approval** | refused |
| **Currency changed after approval** | refused |
| Zero total | refused |

A short transient lock sits in front of the checks so two clicks on a slow connection cannot both pass the already-converted test.

### Access

`/quote/<reference>/?k=<token>`. No account needed — quotes get forwarded to whoever signs them off. The token grants read plus the accept/decline decision on one quote, and is a different key family from the artwork upload token, which is upload-only and must never become a read credential by accident.

The reference is **not** a secret: it gets printed and forwarded, so it cannot carry security. A valid reference with a bad token returns the same "we could not find that quote" as a reference that does not exist, so the page cannot be used to enumerate which quotes are real.

An expired quote stays viewable — the customer needs to read what they were offered to ask for a refresh — but the accept control is absent rather than present-and-disabled.

### Submission

`[colourpix_quote_form]` renders the request form; `Quote_Form` handles its own POST on `template_redirect`. On success it redirects straight to the new quote's own page, which shows the server-issued reference — a confirmation with no reference is the tell-tale of a form that did not persist (audit P0-01). On failure it falls through to the render with errors inline and **every field the customer typed still in place**; a form that discards input is how an enquiry gets abandoned.

Pre-fills from the query string, which is how the configurator's unsupported path hands over a configuration it could not price, and how industry pages carry their context. Pre-filled values go through the same allowlist as typed ones.

`Quote_Validator` is pure — no superglobals, no side effects — which is what makes it testable. It carries over the discipline from `src/server/enquiryValidation.ts`: length bounds, email syntax, honeypot, and slug allowlists checked against the real catalogue and the migrated industries rather than a hardcoded list that could drift.

Two departures from the original, both from audit F3: quantity was free text capped at 50 characters and dimensions were free text capped at 80. Neither can be priced, tiered, or checked against a production limit, so both are structured, and dimensions normalise to canonical millimetres at the boundary.

**29 validator cases pass**, covering acceptance, honeypot, contact validation, allowlist rejection, quantity bounds, dimension handling and unit conversion. Three worth calling out:

- **Partial dimensions are refused.** A width and a height with no depth cannot be costed, and inferring the missing one is the silent repair this project avoids throughout.
- **The honeypot short-circuits everything.** A caught submission returns the same confirmation a human sees and stores nothing. Telling a bot it was spotted only helps it try again differently.
- **Unit is validated against the value.** 300 inches is refused as oversized; 300mm is not. Getting this backwards is how someone orders a three-metre box.

Rate limited to 5 submissions per client per hour — far tighter than the 60/minute on price checks, because a quote submission costs a person's attention rather than a database read. Attachments go through the same `Artwork\Storage` validation as post-order artwork, up to 5 files, and are rolled back off disk if the quote fails to save.

### Still missing

Nothing emails yet — neither the customer's confirmation nor the internal notification. `colourpix_quote_created` fires with the quote ID for exactly that, but no listener is attached, and transactional email delivery is U9.

Quotes convert to a `pending` order, not `processing`: the customer has agreed a price, not paid, and payment handling is U6.

## Admin

Three classes in `includes/admin/`, all gated on `manage_woocommerce` — approving artwork for production and committing to a price both have money attached.

### Artwork queue

`Colourpix → Artwork`, oldest first, with a count badge on the menu. What goes wrong with artwork review is not difficulty, it is a file sitting unlooked-at while the customer assumes it is in hand, so the queue is ordered to surface the oldest rather than the newest.

**Only actions the status machine permits are rendered.** A button that produces an error is worse than no button. Verified against the transition table:

| Status | Offers |
|---|---|
| Received | Start checking |
| Being checked | Approve · Request changes |
| Artwork needed / Changes needed / Approved / Not required | nothing — waiting on someone else |

So **Approve is never offered on a file nobody has opened**, and Approved is terminal. The approve action is the one with consequences: production may start, the lead time begins, responsibility passes.

Request-changes takes one fault per line and will not submit empty. The placeholder text is the house style — name the measured value and the required one, because "artwork rejected" tells a designer nothing they can act on.

Where no scanner is configured, the queue says so on the file itself. Reviewers open these on their own machines, and an unscanned file should not look checked.

### Quote screens

The quote editor carries three boxes: what was asked for (with downloadable attachments), the pricing table, and status with approval and the customer link.

**Pricing and approving are separate actions.** Saving prices does not issue the quote; the screen says so under the save button. And because approval is bound to the exact figures approved, the pricing box warns *before* you edit an approved quote that doing so withdraws the approval — rather than letting someone find out when a customer cannot accept.

The list table shows effective status, so a quote past its validity reads as Expired there too, and flags a priced-but-unapproved quote as "Not approved" rather than leaving it looking ready.

Quote attachments now stream through `Delivery::quote_url()`, staff-only. A quote's access token lets a customer view and accept it; it is deliberately not a way to read files off the server.

## Transactional email

Four classes in `includes/email/`. Every event the plugin fires now has a listener — `colourpix_quote_created`, `colourpix_quote_issued`, `colourpix_quote_accepted`, `colourpix_artwork_status_changed`.

| Trigger | To customer | To us |
|---|---|---|
| Quote submitted | Confirmation with the reference and link | New enquiry, with a link to price it |
| Quote approved | The quote, total and expiry, with accept link | — |
| Quote accepted | — | Accepted, with the order |
| Artwork received | "Received, not yet checked" | New file to check |
| Changes requested | The faults, with a re-upload link | — |
| Artwork approved | Production starts, lead time starts now | — |
| Stalled 15+ days | — | Needs a person |

### Choices worth knowing

**`wp_mail_content_type` is attached per send and removed in a `finally`.** Leaving that global filter attached turns every other plugin's plain-text mail into raw HTML in the recipient's client. It is the most common way a plugin breaks mail it does not own.

**Not every transition emails.** `received → in-preflight` is internal bookkeeping; mailing someone "we have opened your file" trains them to ignore us, which is expensive the day we need them to read one.

**The received email says "not yet checked" in the subject line.** Phase 1 §4.5 turns on a customer never mistaking receipt for approval, and the subject line is the part most people read.

**Approval, not pricing, issues the quote.** `colourpix_quote_issued` fires from `Quote::approve()`, so a priced-but-unsigned quote is never sent — it is not an offer yet.

**The approval email gives no delivery date.** Lead times are U4, and the worst moment to invent one is when a customer starts counting.

**Every button prints its raw URL beneath it.** Corporate mail clients strip and rewrite links; a customer who cannot click still needs to get there.

### Reminders have a stopping rule

Three reminders at 3, 7 and 14 days, then stop and raise it internally once. An order in "artwork needed" is someone who paid attention once and did not come back — a reminder helps, four is harassment, and one that keeps arriving after they have given up teaches them our mail is noise.

The third one says plainly that it is the last automatic message and that the order is not cancelled. Going quiet without warning reads as having been forgotten.

Simulated across 60 days of daily cron:

| Scenario | Result |
|---|---|
| Never uploads | Exactly 3 reminders (days 3, 7, 14), 1 escalation, then silence |
| Cron fires twice daily | Still 3 and 1 — a same-day guard, not just a counter |
| Uploads on day 5 | One reminder, then nothing |
| Uploads on day 1 | No mail at all |
| **Cron silent for a month, then runs** | **One reminder, not three in a burst** |

That last row is the one that matters on a quiet site, where WP-Cron fires only when someone visits.

### Still missing

Delivery infrastructure is U9. This composes and hands to `wp_mail`; on a default `mail()` host a good share of it will land in spam. An SMTP or relay plugin is a launch requirement, not an optimisation.

`wp colourpix status` now reports the notification recipient and whether the reminder sweep is scheduled.

## Customer account

Two endpoints added to My Account, in `includes/account/`.

### `/my-account/artwork/`

Artwork obligations spread across orders, and a customer should never have to open six orders to find which one is holding up production. This is all of it in one place, with a count in the account menu.

Every artwork state lands in exactly one place — verified, no gaps and no double-listing:

| State | Where it appears |
|---|---|
| Artwork needed · Changes needed | **Needs you**, with the faults and an upload button |
| Received · Being checked | **With us** — present, so the page does not read as "nothing is happening" |
| Approved · Not required | Neither — settled |

"Changes needed" sits with the customer rather than with us even though a file exists, because the next move is theirs.

### `/my-account/quotes/`

Reference, status, total, validity and a link. "View and accept" only appears where the guard would actually permit acceptance — approved and in date; otherwise it is just "View", since a button that fails is worse than no button. Status is the computed one, so a lapsed quote reads as Expired here too.

**Quotes are matched on customer ID only, never on email address.** Matching on email would make registering an address a way to read someone else's pricing. Quotes requested while signed out stay reachable through the emailed link, and the empty state says so rather than leaving someone to conclude theirs was lost.

### Order detail

Already handled by `Order_Snapshot` on `woocommerce_order_item_meta_end`: specification, quantity, and the artwork chip per line, in the market the order was placed in. Now also the preflight faults where changes were requested — "Changes needed" on its own tells a customer nothing, so the faults appear wherever the status does: the email, the account area, and the order.

### A performance note

The menu badge, the artwork tab and the "with us" table all want the same orders. They now share one memoized fetch per request, rather than three — the badge alone would otherwise have loaded 50 orders on every account page, including ones showing none of it.

## Review fixes, 19 October 2026

A static review of everything in `wp-content` found two outright breakages. Both are fixed; the remaining findings are listed below for a second pass.

**Every quote query returned nothing.** `Quote_Status::register_post_status()` set `exclude_from_search => true` on all seven statuses. `WP_Query` resolves `post_status => 'any'` to *every status whose `exclude_from_search` is false* — so `'any'` matched **0 of 7** quote statuses, silently emptying three things at once: the customer quote view 404'd for every quote, the account Quotes tab was always empty, and the reference-uniqueness check never fired. Submitting the form redirected to a page that could not find the quote just created.

Fixed twice over, because one of those fixes is a trap waiting to be re-sprung:

1. The flag is now `false`, with a comment saying why it must stay that way. Quotes were never exposed to site search by it anyway — the post type sets `exclude_from_search` and `publicly_queryable` itself.
2. All three queries now pass `Quote_Status::all_values()` explicitly, so they no longer depend on a registration detail in another file. A query that looks explicit should be explicit.

**Five shortcodes printed their own names.** The theme's templates reference `colourpix_market_selector`, `colourpix_trading_details`, `colourpix_industry_formats`, `colourpix_related_industries` and `colourpix_guide_applies_to`; none was registered. WordPress prints unregistered shortcodes literally, and the first two live in the header and footer parts — so raw `[colourpix_market_selector]` text appeared on **every page of the site**. The footer one was the sharpest irony: designed to render nothing until U10, it rendered its own name instead.

All five now live in `includes/content/class-shortcodes.php`. Each renders real content or renders nothing; none invents a relationship the catalogue does not hold:

- **Market selector** renders an honest **indicator**, not a switcher. `Market::remember()` still has no caller, and switching also needs the cart-change confirmation from `03-ux-flows.md` §5 because every price restates. A control that looks like it switches and does not — or one that silently repriced a basket — would be worse than a label.
- **Trading details** renders an empty string until verified details exist, which is the designed state (U10), not an oversight.
- **Industry formats** uses a curated per-industry list where set; otherwise it lists the formats we make under a heading claiming no more than that, rather than inventing "recommended for this industry".
- **Guide applies-to** renders only where an editor has said which formats a guide covers. Inferring it from page content would put rigid-box foil advice at the bottom of a pouch page.

### Second pass — all ten closed

**Market switching now works.** `Market::maybe_switch()` runs on `template_redirect`, nonce-checked, and the shortcode renders a real switcher. Switching with items in the basket asks first, inline, because every price restates (`03-ux-flows.md` §5) — a basket that silently changes currency between one page and the next is how a customer stops trusting the checkout total. The confirmation is two links rather than an interstitial page, so nobody loses their place answering it.

**Requote carries the specification, and requires the token.** The expired-quote page said the specification was saved and carried nothing. It now does — but the link includes `k=<token>`, and the form verifies it before loading anything. The reference alone could not be the credential: it gets printed on PDFs and forwarded around offices, so accepting it by itself would have let anyone read a quantity, dimensions and project notes by guessing a number. Anything the customer has already typed wins over the stored values.

**Content types moved to `init`** (priority 5, ahead of the rewrite endpoints that depend on them), in a shared `register_content_types()` that activation reuses. Hook registration stays on `plugins_loaded`, since those callbacks translate nothing until they run.

**The dependency gate is in use.** `Dependencies::claim()` now renders the production-and-delivery line on every configurator, gated on U1 and U4 — so the slot reads as visibly reserved rather than silently absent, and the real sentence cannot ship early by accident. A `[colourpix_claim depends="U1,U4"]…[/colourpix_claim]` shortcode gives editors the same mechanism in content.

**Customers can retrieve what they sent.** The order line now offers a download when a file exists and `Delivery` would authorise the viewer.

**The acceptance lock is genuinely atomic.** `add_option()` — a single INSERT against a unique index — replaces the get-then-set on a transient, whose window between read and write is precisely where a double-click lands. A lock older than 30 seconds is treated as abandoned, so a request that fataled mid-acceptance cannot block the quote forever.

**The rate limiter had the same shape of bug** and got the same treatment: `wp_cache_add()` then increment, never get-then-set. Concurrent requests could otherwise all see "no key" and all reset the counter — a limiter that stops limiting under exactly the load it exists for.

**Two pieces of dead code removed**, both with a note explaining what they would have done had anything called them:

- `Pricing_Service::revalidate()` returned an empty cost basis. Nothing called it — the cart re-validates through `price()`, which keeps the itemisation — so it was deleted rather than fixed.
- `Order_Snapshot::hide_internal_meta_keys()` was hiding meta WooCommerce already hides, and doing it the wrong way: an empty display key shows an unlabelled value, where `woocommerce_hidden_order_itemmeta` is the actual filter for this.

**Reminders reschedule on `init`** as well as activation, so an update that never reactivates does not leave the site with no sweep.

Security review found nothing of substance: tokens compare with `hash_equals`, SQL is prepared, path containment is tested, uploads are type-sniffed against the claimed extension, redirects are all `wp_safe_redirect`, and admin actions check capability and nonce together.

## Checkout enforces the artwork contract

Three specified safety mechanisms were inert, found while looking for the next load-bearing gap:

- `Artwork_Status::satisfies_checkout()` — written, **never called**
- `Product_Schema::META_ARTWORK_TIMING` — registered, **never read**, so Workflow A and B were indistinguishable
- **No checkout validation hooks at all**

So checkout enforced nothing: a customer could order a printed product with no file and nothing objected. A specified safety check with no caller is not a safety check — the same shape as `Market::remember()` in the last review.

### Workflow A now exists

Pre-order upload turned out to need no upload endpoint and no JavaScript upload flow. WooCommerce already serves the add-to-cart form as `multipart/form-data`, so the file travels with the add-to-cart POST. Nothing is staged that the customer did not then try to buy.

`Artwork\Staging` holds the file between upload and order, because at upload time there is no order for it to belong to. Two consequences, both handled rather than left:

- **The cart reference is signed.** A staged path sitting in a cart session is attacker-controllable; without a signature, editing the session would attach any staged file to your own order. `Staging::verify()` checks it before promotion, and a failed check falls back to asking for the artwork rather than claiming we have it.
- **Abandoned baskets are swept.** A daily purge deletes staged directories older than seven days that no order line references — closing the orphan gap flagged in `03-ux-flows.md` §3.

Promotion does not move the file on disk. Only its ownership changes, from staged to belonging to an order line. Moving it would add a filesystem operation that can half-fail during checkout, for nothing: the path is random either way.

### Timing is a product decision, with a sensible default

`artwork_timing()` returns `pre-order`, `post-order` or `either`, defaulting to **either** — the customer chooses, which is what the prototype's PDP shows. Only a product explicitly set to `pre-order` demands a file up front, because forcing it turns an abandoned upload into an abandoned sale.

### The two gates

| Gate | Behaviour |
|---|---|
| Artwork requirement | A line whose product demands pre-order artwork and has none blocks checkout, naming the product |
| Policy acceptance | A basket containing anything needing artwork requires the artwork approval policy checkbox |

The policy checkbox is deliberately **separate from the terms checkbox**. It governs reprint liability — we print what was approved — and burying that inside general terms is how it becomes contested later (U8). The accepted wording is snapshotted onto the order alongside the flag, so rewording the policy cannot retrospectively change what someone agreed to. Same reasoning as snapshotting the configuration and price.

**"Satisfied" means received, not approved.** Holding checkout until preflight passes would block the customer on our own review queue. So the order confirmation states the sequence explicitly, and that **the lead time starts at approval, not at purchase** — the expectation that otherwise goes wrong, on the day someone is counting.

Gate matrix verified, 20 assertions: no-artwork products never blocked; Workflow B proceeds with nothing uploaded; `either` works both ways; `pre-order` without a file blocks and names the product; policy demanded only where artwork is involved; a mixed basket reports the one bad line.

## Product admin

`Admin\Product_Admin` adds a **Colourpix** tab to the WooCommerce product editor. Until now everything the configurator, pricing service and checkout gate read from a product could only be set by code or WP-CLI.

Six sections: pricing tier and minimum, artwork requirement and timing, dimension limits, option allowlists, stock sizes, quantity tiers.

### Saving voids outstanding prices

The part that matters, and the easiest to miss. Every save bumps the product's specification version. That version is part of `Configuration::fingerprint()`, and a price token is bound to that fingerprint — so bumping it stops every outstanding token for the product verifying.

A customer holding a price from before an edit cannot spend it; they are re-priced at add-to-cart. Without this, changing a tier table would leave yesterday's prices live in every open basket, and the first anyone would know is the reconciliation.

### What the panel refuses, and what it only flags

| Input | Behaviour |
|---|---|
| Stock size missing a dimension | Refused — a partial size cannot be ordered, and guessing the third one is not ours to do |
| Duplicate size slug or tier quantity | First kept, duplicate reported |
| Tier with a quantity but no price | Dropped, reported |
| Dimension min above max | That axis refused, others still saved |
| **Ladder where more units cost more per unit** | **Flagged, saved anyway** |

That last row is a deliberate asymmetry. An inverted ladder is nearly always a typo and would publish as a real price, so it warrants a warning — but there are legitimate reasons for one, and refusing the save would throw away the rest of someone's work to protect them from a decision that might be correct. Fourteen save assertions cover these.

The panel also shows the resolved tier (including what a product inherits from its category) and, while U3 is unresolved, states plainly that prices will return "not priceable" whatever is entered — so nobody fills in a tier table and concludes the plugin is broken.

Option allowlists are textareas, one slug per line, rather than repeaters: they get copied straight off the intake sheets in `docs/phase-2/intake/`, and pasting a list beats clicking "add row" nine times.

## First activation

[`first-activation.md`](first-activation.md) is the runbook: install, configure, and a 35-step walkthrough in dependency order, plus a table separating this codebase's **deliberate refusals** from actual failures — which matters here, because a system that declines to publish an unverified lead time looks a lot like a broken one.

Writing it surfaced **four defects, since fixed**, plus a fifth found while fixing them:

1. **No add-to-cart form rendered at all** — the blocker. `Purchasability::filter_is_purchasable()` only ever downgraded, and WooCommerce's `is_purchasable()` returns false without a price, which a Colourpix product deliberately has not got. Every configurable product was unbuyable and the configurator never hooked. Tier A and B now return true directly; the signed price token remains the real gate.
2. **A zero price would have been published in structured data.** Fixed by removing the offer node rather than inventing a fixture price — the £0.00 problem is worse when syndicated to search engines than when shown on a page.
3. **Order meta was written as post meta**, which silently fails under High-Performance Order Storage, the default since WooCommerce 8.2. Market would have read as UK on every order and artwork-policy acceptance — a liability record — would not have persisted at all. All four call sites now use the order CRUD.
4. **Compatibility is now declared**: HPOS compatible.
5. **Block checkout is declared incompatible, deliberately.** The checkout gates fire on `woocommerce_checkout_process` and `woocommerce_review_order_before_submit`, neither of which runs in the block checkout. Declaring compatibility would have meant the gate silently never firing while orders were taken. WooCommerce now serves the shortcode checkout instead; porting the gates to the Store API is its own piece of work.

A consequence of fix 1 worth knowing: configurable products now show **Configure** in the shop loop rather than an ajax Add to cart, which would have posted without a price token and failed.

## Next, in order

1. **Activate it, seed, and migrate.** The PHP remains unproven until WordPress loads it. Expect to fix hook names and argument signatures — that is what the first run is for.
2. **Walk the three tiers** against the fixtures, including the unsupported path and the Tier C block.
3. **Clear the claims** on the 12 flagged industries, then re-run the migration with `--publish`.
4. **Set `COLOURPIX_ARTWORK_DIR`** before any real artwork is accepted, and attach a scanner.
4. **Quote and artwork persistence.** The entities, the admin screens, the tokenised customer views.
5. **Migrate content.** 22 industries and 4 group terms from `src/data/industries.ts` into the CPT.
6. **Initialise git.** There is still no `.git` here (audit F9), and Phase 1 §3.2.6 requires version control. A `.gitignore` is now in place for it.

**Phase 4 remains blocked on U2 and U3** regardless of how much of the above is done. The intake pack in `docs/phase-2/intake/` is what unblocks it.
