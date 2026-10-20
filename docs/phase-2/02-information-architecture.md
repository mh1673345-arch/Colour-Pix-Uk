# D2 — Information Architecture

**Status:** Proposed for approval (Phase 2 acceptance criterion 2)

---

## 1. The organising decision

The catalogue has two legitimate entry axes, and the existing project already proves which one carries demand:

- **Format** — 6 records, thin content (`slug`, `name`, `blurb`, 3 bullets), no detail pages built.
- **Industry / application** — 22 records, rich content (tagline, description, hero, gallery, 3 features, 4+ specs), detail pages built and working.

Buyers search by application ("custom candle boxes"), not by structural engineering term ("rigid box, magnetic closure"). The 22 industry pages are the search surface; the 6 formats are how production thinks.

**Decision:** format is the **shop spine** — it owns the purchase path, because price and configuration are properties of structure, not of application. Industry is the **demand surface** — it owns discovery, SEO and content, and routes into the correct format with context pre-applied.

This means an industry page is not a category listing. It is a landing page that answers "can you make packaging for my product" and then hands over to a format PDP with the industry pre-selected. That is already the pattern the existing code uses for quotes (`/quote?industry=...`, audit FIX-10) — Phase 2 extends it to the whole purchase path.

## 2. URL structure

Clean paths throughout. The existing `HashRouter` fragment URLs (`/#/industries/cosmetic-boxes`) are abandoned — audit §A establishes they have no indexed value to preserve, so there is no redirect debt.

```
/                                   Home
/packaging/                         All Packaging (shop root)
/packaging/<format>/                Format category   — 6 pages
/packaging/<format>/<product>/      Product detail    — new, see §3
/industries/                        Industry hub
/industries/<industry>/             Industry landing  — 22 pages, slugs preserved
/quote/                             Quote request
/quote/<reference>/                 Quote view (tokenised, no account required)
/artwork/upload/<token>/            Post-order artwork submission
/account/                           My Account
/account/orders/<id>/               Order detail incl. artwork status
/cart/  /checkout/  /order/<id>/    Commerce
/guides/<topic>/                    Product education — 6 pages
/about/  /contact/  /samples/       Company and conversion
/delivery/  /artwork-policy/  /returns/  /terms/  /privacy/   Policy
```

**Industry slugs are preserved exactly** as the only genuine SEO continuity available, in case any have acquired links: `cosmetic-boxes`, `custom-apparel-boxes`, `custom-bakery-boxes`, `custom-candle-boxes`, `custom-cbd-boxes`, `custom-cereal-boxes`, `custom-display-boxes`, `custom-food-boxes`, `custom-gable-boxes`, `custom-gift-boxes`, `custom-mailer-boxes`, `custom-mylar-bags`, `custom-pharma-boxes`, `custom-printed-pizza-boxes`, `custom-rigid-packaging`, `custom-soap-boxes`, `custom-tuck-boxes`, `electronics-packaging`, `luxury-packaging`, `personalised-packaging`, `toy-packaging`, `vape-boxes`.

**WordPress mapping:** `/packaging/` is the WooCommerce shop base with product categories beneath it. Industries are a custom post type (not a product category) because they are content pages with their own templates, galleries and feature blocks — modelling them as product categories would force WooCommerce archive behaviour onto editorial pages.

## 3. Format and product hierarchy

The 6 formats become WooCommerce product categories. Each contains between one and several purchasable products — this is the distinction Phase 1 §2 requires between "online-order products" and "quote-required products", made concrete.

| Format category | Products beneath it | Price tier | Basis |
|---|---|---|---|
| **Folding Cartons** `folding-cartons` | Standard tuck-end carton (stock sizes); Custom-size folding carton | **A** / **B** | Highest-volume, most standardisable format. Stock sizes can be tier-priced; custom dimensions need calculation. |
| **Corrugated Mailers** `corrugated-mailers` | Standard mailer (stock sizes); Custom-size mailer | **A** / **B** | Same logic. Self-locking construction is well-bounded. |
| **Bags & Pouches** `bags-pouches` | Stand-up pouch; Flat pouch | **B** | Film structure and barrier choices drive cost; needs calculation, not a fixed table. |
| **Rigid Boxes** `rigid-boxes` | Rigid box enquiry | **C** | Wraps, magnets, inserts and hand-assembly make reliable automatic pricing unrealistic. |
| **Retail Displays** `retail-displays` | Display enquiry | **C** | Structural engineering per product. Quote only. |
| **Inserts & Trays** `inserts-trays` | Insert / tray enquiry | **C** | Usually priced as part of a parent box project. Quote only. |

**This mapping is a recommendation, not a decision.** It is the shape the design supports; which products actually land in tier A, B or C depends entirely on U2 (real specifications) and U3 (real cost inputs). The designs render all three tiers, so the business can reassign a product between tiers without new design work.

**Unresolved:** *Labels & Stickers* appears in the Next.js project's navigation but not in the React catalogue (audit F7). If confirmed, it becomes a seventh format with its own tier A/B split — roll-label pricing is highly standardisable. Flagged for U2.

## 4. Navigation

### Primary header

```
[Logo]   Packaging ▾   Industries ▾   Guides   About      [ Market: UK ▾ ]  [Search]  [Account]  [Cart]   [Get a Quote]
```

- **Packaging ▾** — a 6-item panel, one row per format: name, one-line structural description, and a "from" price or a "Quote only" chip, so the tier is visible before the click. Footer link: "All packaging".
- **Industries ▾** — the 22 industries in their 4 existing groups as columns: Food & Beverage, Lifestyle & Retail, Retail & Beauty, Specialty & Industrial. This reuses the `industryGroups` taxonomy the header already imports.
- **Get a Quote** — the only filled button in the header. Present on every page because tier C products cannot be bought and that must never be a dead end.
- **Market selector** — UK/US. Persistent, in the header, not buried in the footer. Changes currency, units and copy variant.
- Search is a visible control, not an icon-only affordance: the catalogue is small but the industry vocabulary is large, and buyers arrive with a product noun in mind.

### Mobile

Hamburger opens a full-height drawer with Packaging and Industries as accordion sections (industries nested by group, collapsed by default — 22 items must not dump into a flat scroll). Market selector sits at the top of the drawer where it is a conscious choice, not a mis-tap. Cart and Get a Quote persist in a sticky bottom bar. The existing project already has a `MobileStickyCta` component and `Escape`-to-dismiss behaviour to build on.

### Footer

Four columns — Packaging (6 formats), Industries (4 group links, not 22 items), Help (delivery, artwork policy, returns, FAQs, contact), Company (about, samples, terms, privacy, cookies). Below: verified registered company details, or nothing. Never a plausible-looking placeholder (audit B5, U10).

## 5. Internal linking

Each link below exists to move a buyer one step closer to either a cart or a quote.

| From | To | Mechanism |
|---|---|---|
| Industry page | Format PDP | Primary CTA, carrying `?industry=<slug>` so the configurator and quote form pre-select. Extends the existing FIX-10 pattern. |
| Industry page | 3 sibling industries | "Related applications", within the same group |
| Format category | Industry pages that use it | "Commonly used for" — the reverse edge, so category pages inherit industry search intent |
| PDP | Guides | Contextual: finish selector links to `/guides/finishes/`, dimension inputs to `/guides/sizes-and-dimensions/`, upload step to `/guides/artwork-guidelines/` |
| PDP (tier C) | Quote | Pre-filled with format and any partial configuration already entered |
| Guides | Formats and industries | Every education page ends with the formats it applies to |
| Quote confirmation | Samples | The natural next step while a quote is being prepared |

**Rule:** no page in the shop spine is a dead end. Every template resolves to add-to-cart, request-a-quote, or request-a-sample.

## 6. Page inventory

| Group | Pages | Template |
|---|---|---|
| Core | Home, About, Contact, Search, 404 | 5 bespoke |
| Shop | All Packaging, 6 format categories, product details, Cart, Checkout, Order confirmation | 6 templates |
| Account | Dashboard, Orders, Order detail, Artwork, Quotes, Addresses | 6 account views |
| Industries | Hub + 22 landing pages | 2 templates |
| Guides | Materials, Printing methods, Finishes, Sizes & dimensions, Artwork guidelines, Packaging FAQs | 1 template, 6 pages |
| Conversion | Get a Quote, Quote view, Request a Sample, Upload Artwork, Artwork Approval | 5 bespoke |
| Policy | Delivery & Production Times, Artwork Approval Policy, Returns/Reprints/Cancellations, Terms of Sale, Privacy & Cookies, Shipping & Tax | 1 template, 6 pages |

**Roughly 60 pages from 11 templates.** The 22 industry pages and 6 guides are content instances, not design work.

## 7. Phase 1 sitemap reconciliation

Phase 1 §6 listed the target sitemap. Three deliberate departures:

1. **"Product category landing pages" and "Product detail pages" are nested under `/packaging/`** rather than sitting at the root, so the shop has one coherent prefix and WooCommerce's category hierarchy maps without rewrite gymnastics.
2. **"Product education" is consolidated under `/guides/`** — Phase 1 listed six separate top-level items (Materials, Printing methods, Finishes, Sizes, Artwork guidelines, FAQs). One prefix with six pages is the same content with a clearer hierarchy and one template.
3. **"Upload Artwork" and "Artwork Approval" are tokenised URLs, not public pages.** Phase 1 §6 lists them under Conversion; they are per-order, access-controlled views. Phase 1 §3.2.5 requires artwork be protected from unauthorised access, which a public page cannot satisfy.

Everything else in Phase 1 §6 is carried as listed.
