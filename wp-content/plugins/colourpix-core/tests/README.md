# colourpix-core tests

No tests here yet, and no PHP runtime on the machine this was scaffolded on — so nothing in the plugin has been executed. See `docs/phase-3/README.md`.

## What to test first

These are the behaviours where a bug is expensive rather than merely annoying. They are also all testable without WordPress bootstrapped, because the classes are deliberately free of WordPress calls in their core paths.

### Price_Token

The whole point of this class is that a browser cannot present a price the server did not issue.

- A token issued for one configuration fails `verify()` against a different one.
- A tampered payload fails, and a tampered signature fails.
- An expired token fails `verify()` and reports true from `is_expired()`.
- A malformed token (no dot, three dots, empty) returns null rather than throwing.
- Verification uses `hash_equals`, so a timing-based forgery is not viable.

### Configuration

- `from_input()` with `unit: 'in'` normalises to millimetres once, and `width_mm` is the millimetre value.
- Fingerprints are stable across option ordering: the same finishes in a different order produce one fingerprint.
- Any change to a priced attribute changes the fingerprint.
- `for_display('in')` does not mutate the stored millimetre values.

### Tier

- A product with explicit tier meta uses it.
- A product with no meta but a known category uses the recommended mapping.
- **A product with neither is Tier C.** This is the safety property: an unconfigured product is never purchasable.
- An invalid stored tier value falls through to the category, not to a fatal.

### Pricing_Service

- Returns `quote_only` for Tier C before doing anything else.
- Returns `not_priceable` while U3 is unresolved, for every tier and every configuration.
- Returns `unsupported` with a populated constraint when a dimension exceeds its limit, and no price.
- Returns `unsupported` below the minimum order quantity.
- Tier A with an off-ladder quantity is `unsupported`, never interpolated.
- `is_purchasable()` is false for every result that is not `priced` with a token.

### Artwork_Status

- `satisfies_checkout()` is true for `Received` but `allows_production()` is false for it. This is the distinction Phase 1 §4.5 exists to protect.
- `Approved` has no allowed transitions.
- `can_transition_to()` rejects skipping preflight.

### Market

- `for_order()` returns the captured market, not the visitor's current one.
- An order with no captured market falls back to the default, never to the current session.

### Upload_Token

- A token for order A line 1 does not verify for order A line 2.
- A token with a scope other than `upload` is rejected.
- An expired token is rejected.

## Running them

Once PHP and Composer are available:

```bash
composer require --dev phpunit/phpunit yoast/phpunit-polyfills
vendor/bin/phpunit
```

The WordPress-dependent paths (`register_post_type`, meta reads, cookies) need the WordPress test suite or a mocking layer such as Brain Monkey. Keep that boundary visible: the value objects above should stay testable without it.
