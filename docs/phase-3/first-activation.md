# First Activation Runbook

**Status of the thing you are about to run:** 49 PHP files that parse cleanly, autoload correctly, and have **never been executed**. There is no PHP runtime on the machine this was written on. Logic has been verified by porting it and simulating, which catches wrong reasoning but not a wrong hook name, a wrong argument order, or a function that does not exist in your WordPress version.

Expect the first hour to be fixing those. That is what the first run is for.

**Before you start:** turn on `WP_DEBUG` and keep `debug.log` open. Most of what goes wrong on a first run announces itself there and nowhere else.

---

## Four defects this runbook found — all fixed

Writing this meant predicting what breaks, and four predictions were checkable immediately. All four were real, and all four are now fixed. Recorded here because the reasoning matters if any of them resurfaces.

**1. No add-to-cart form rendered at all.** `Purchasability::filter_is_purchasable()` only ever *downgraded* — false for Tier C, otherwise deferring to WooCommerce, whose `is_purchasable()` returns false without a price. A Colourpix product has no price by design: the configurator obtains one for a specific configuration, and the catalogue cannot hold it. So every configurable product was unbuyable, no form rendered, and the configurator never got its hook. Tier A and B now return true directly. Nothing is weakened — the real gate is the signed price token, and an unconfigured product cannot produce one.

**2. No price in structured data.** Resolved by *not* giving fixtures a price. Inventing one would break the discipline the whole project runs on; the actual risk was WooCommerce publishing an **offer priced at zero** to search engines, which is the £0.00 problem syndicated and cached. The offer node is now removed for any product we price ourselves. Name, description and images still index.

**3. Order meta written as post meta.** Four call sites in `Checkout::record_policy()` and `Market::capture_on_order()` / `for_order()`. Under High-Performance Order Storage — the default for new installs since WooCommerce 8.2 — an order is not a post, so those writes landed in `wp_postmeta` against an unrelated ID and the reads came back empty. Silently. Every order would have read as UK/GBP, and artwork-policy acceptance, which governs reprint liability, would not have been recorded at all. All four now use the order CRUD.

**4. Compatibility was not declared**, so WooCommerce would have flagged the plugin as HPOS-incompatible.

### And a fifth, found while fixing the fourth

Declaring feature compatibility meant deciding about the **block-based cart and checkout**, which is the default on new WooCommerce installs. The checkout gates hang off classic hooks — `woocommerce_checkout_process` for validation, `woocommerce_review_order_before_submit` for the artwork approval field — and **neither fires in the block checkout**.

The plugin therefore declares `cart_checkout_blocks` **incompatible**, which makes WooCommerce serve the shortcode cart and checkout so the gates actually run. Claiming compatibility would have been the expensive lie: the block checkout would render, the artwork gate would silently never fire, and orders would be taken for products that cannot be produced.

**What you will see:** if your install uses the block checkout, it will switch to the shortcode one when this plugin activates. That is deliberate. Supporting block checkout means porting the gates to the Store API, and is its own piece of work.

---

## Install

```bash
wp core download
wp config create --dbname=colourpix --dbuser=root --dbpass=
wp core install --url=colourpix.test --title="Colourpix" \
  --admin_user=admin --admin_email=dev@example.invalid
wp plugin install woocommerce --activate
```

Copy or symlink the two directories into the install:

```
wp-content/themes/colourpix      -> <install>/wp-content/themes/colourpix
wp-content/plugins/colourpix-core -> <install>/wp-content/plugins/colourpix-core
```

```bash
wp theme activate colourpix
wp plugin activate colourpix-core
```

**Turn on debugging before anything else.** You want the notices, not a white page.

```php
define( 'WP_DEBUG', true );
define( 'WP_DEBUG_LOG', true );
define( 'WP_DEBUG_DISPLAY', false );
define( 'SCRIPT_DEBUG', true );
```

Then watch `wp-content/debug.log` throughout.

## Configure

1. **Permalinks.** Settings → Permalinks, choose Post name, then set the WooCommerce **shop base to `packaging`** (WooCommerce → Settings → Products, or the Permalinks screen). The theme templates and the IA both assume `/packaging/`. Re-save permalinks after activating — the plugin flushes on activation, but a re-save costs nothing and rules out a whole class of 404.

2. **Protected artwork storage.** Before any real file is accepted, put this in `wp-config.php` so artwork lives outside the document root:

   ```php
   define( 'COLOURPIX_ARTWORK_DIR', '/var/colourpix-artwork' );
   ```

   Without it the plugin falls back to `wp-content/uploads/colourpix-artwork/` guarded by `.htaccess`, **which does nothing on nginx**. `wp colourpix status` tells you which protection is actually in force.

3. **Check the install before touching the UI:**

   ```bash
   wp colourpix status
   ```

   Expect: WooCommerce active, fixture rules disabled, all twelve dependencies open, artwork directory present and writable, reminders scheduled.

4. **Seed test data:**

   ```bash
   wp colourpix seed
   wp colourpix dependency resolve U3    # dev only, never production
   ```

   `seed` creates three fixture products, one per tier, all prefixed `[FIXTURE]`, and enables the invented tier B arithmetic. Without resolving U3 every price returns "not priceable" — correct behaviour, but you cannot walk the purchase path.

5. **Migrate the industry content:**

   ```bash
   wp colourpix migrate industries --dry-run
   wp colourpix migrate industries
   ```

   22 industries import **as drafts**, because 12 of them carry unevidenced claims. That is intended.

6. **Create the pages the code links to.** None of these exist, and several are linked from the header, footer and checkout:

   | Page | Needs |
   |---|---|
   | `/quote/` | the `[colourpix_quote_form]` shortcode — **required**, the quote path is dead without it |
   | `/artwork-policy/` | linked from the checkout policy checkbox |
   | `/packaging/` | shop page (WooCommerce creates this) |
   | `/delivery/` `/returns/` `/terms/` `/privacy/` `/samples/` `/about/` `/contact/` | footer links |
   | `/guides/...` | header link |

   Until they exist, those links 404. That is a missing page, not a bug.

## Walk it, in this order

Each step depends on the one before. Stop at the first thing that breaks rather than pressing on.

**A. The storefront renders**
1. Load the home page. The header and footer should render with no literal `[colourpix_…]` text anywhere.
2. The header should show a market switcher reading `UK GBP · mm` with a `US USD` link beside it.
3. The footer company block should be **empty**. That is correct until U10.

**B. Market switching**
4. Click `US`. Prices and units should restate, and the indicator should flip.
5. Switch back to UK.

**C. Configurator — Tier B**
6. Open `[FIXTURE] Custom-size carton`.
7. The price panel should show a pending state, then a price with an itemised basis.
8. Set width to 450 with 400gsm kraft selected. Expect **no price**, a named constraint, and a quote link carrying your configuration.
9. Set quantity to 250 (below the 1,000 minimum). Expect the minimum-quantity refusal.
10. Return to a valid configuration. Toggle mm/in — **the numbers must convert, not reinterpret**. 90mm becomes 3.5in; toggling back must give 90mm, not 89mm.
11. Add to cart.

**D. Cart and checkout**
12. The cart line should show the full configuration and the artwork state.
13. Switch market with the basket full. Expect a confirmation prompt, not a silent restate.
14. Go to checkout. Expect the **artwork approval policy checkbox**, separate from the terms checkbox.
15. Try to place the order without ticking it. Expect a refusal.
16. Tick it and place the order.

**E. Artwork, Workflow B**
17. The order confirmation should list what happens next, and state that the lead time starts at **approval**, not purchase.
18. Follow the "Send artwork" link. It should work without logging in.
19. Upload a PDF. Expect "Received, not yet checked" — in the page, the email subject, and the order.

**F. Artwork, Workflow A**
20. Open `[FIXTURE] Tuck-end carton` — set to require artwork *before* ordering.
21. Try to add to cart with no file. Expect a refusal.
22. Attach a PDF and add to cart. The line should read "Received".

**G. Admin — artwork**
23. Colourpix → Artwork. Both uploads should be listed, oldest first, with a count badge on the menu.
24. On a received file, only **Start checking** should be offered. Approve must not appear on a file nobody has opened.
25. Start checking, then request changes with two faults, one per line.
26. Confirm the customer gets the faults by email, on the upload page, in the account area and on the order.
27. Re-upload, check, approve. Confirm the approval email says production and the lead time start now.

**H. Quotes**
28. Open a `[FIXTURE] Rigid box` — Tier C. There should be **no price and no add-to-cart**, a quote panel instead.
29. Request a quote. The confirmation must show a reference like `CPX-Q-01001`. **A confirmation with no reference means it did not persist.**
30. In admin, price the quote and save. It should not be sendable yet.
31. Approve it. Confirm the customer email arrives with the total and expiry.
32. Open the customer link, accept, and confirm an order is raised at the quoted price.
33. Edit the quote's price after approval and confirm the approval is withdrawn.

**I. Account**
34. `/my-account/artwork/` — anything needing the customer, plus a "With us" list.
35. `/my-account/quotes/` — the quote, its status, and a working link.

## Expected refusals — not bugs

This codebase refuses things on purpose, and the refusals look like faults if you do not know them.

| What you see | Why |
|---|---|
| "Pending U1, U4" where a delivery estimate belongs | The dependency gate. No lead time may publish until production location and carriers are confirmed. |
| "Not priceable" on every product | U3 unresolved. Resolve it on a dev install to proceed. |
| Empty company details in the footer | U10. An empty block ships; a plausible placeholder does not. |
| Industries are drafts | 12 of 22 carry unevidenced claims. Clear them, then re-run with `--publish`. |
| Headings in Georgia, not Fraunces | Font files are not in the repository. Hierarchy is correct; letterforms are not. |
| Grey hatched image placeholders | All source imagery was third-party stock and cannot ship. The placeholder is a designed state. |
| Tier C has no price or add-to-cart | By design. It routes to a quote. |
| "Received, not yet checked" rather than a thank-you | Deliberate wording. A customer must never read receipt as approval. |
| An artwork file marked "not malware-scanned" | No scanner is configured. The plugin ships none and will not claim a scan it did not do (U7). |
| 404 on `/delivery/`, `/terms/` etc. | Those pages have not been created. |
| The checkout looks like the old shortcode one, not the block checkout | Deliberate. The artwork gates only fire on classic hooks, so the plugin declares itself incompatible with block checkout rather than letting the gate silently not run. |
| A configurable product shows **Configure** in the shop loop instead of Add to cart | Deliberate. It has no price until it is configured, so an ajax add-to-cart would fail. |
| No price in a product's structured data | Deliberate. We cannot state a price before configuration, and publishing zero would be worse. |

## Telling a real bug from a missing dependency

The question to ask is: **does this look like the system declining to state something, or like the system failing?** Declining is designed. Failing is not.

**Real bugs — stop and investigate:**

| Symptom | What it means |
|---|---|
| White screen, or a PHP fatal in `debug.log` | A hook signature or a function that does not exist in your WP/WC version. The most likely category on a first run. |
| A price of **£0.00** anywhere | Must never happen. Missing cost data renders "not priceable", never zero. A zero means a code path returned a price it should have refused. |
| Add-to-cart does nothing, or no form renders | Defect 1 above, most likely. |
| Literal `[colourpix_…]` text on a page | A shortcode failed to register — the registration is conditional on WooCommerce. |
| An order placed on a pre-order product with no artwork | The checkout gate did not fire. |
| mm → in → mm changing the number | The canonical-millimetre split broke. A 1mm drift on a 10,000-unit run is a different cutting die. |
| Market resets on every page, or an order shows the wrong currency | Defect 3 above, under HPOS. |
| A quote page 404ing, or the account Quotes tab empty with quotes in admin | The post-status query regression has returned. |
| Two orders from one quote acceptance | The acceptance lock failed. |
| Any email arriving as raw HTML source | The `wp_mail_content_type` filter leaked — check it is still removed in a `finally`. |

**Not bugs:** anything in the table above this one, and anything where the interface names a dependency reference (U1–U12). Those are the system doing its job.

**A useful bisect:** `wp colourpix status` reports WooCommerce, the fixture rules, open dependencies, the notification address, the reminder schedule and which artwork protection is in force. Most "why is nothing happening" questions are answered there before you open a file.

## What to write down

The point of the first run is the list it produces. For each failure capture: the step number above, the exact message or `debug.log` entry, the WordPress and WooCommerce versions, and whether HPOS is enabled. Hook-signature failures tend to arrive in clusters — fixing one often fixes several.

Once the walkthrough completes end to end, the honest status changes from "parses" to "works on one install", which is the first time any of this has been true.
