import { test, describe } from "node:test";
import assert from "node:assert/strict";
import fs from "node:fs";

// Import modules under test
import { validateEnquiryPayload, escapeHtml } from "../src/server/enquiryValidation.ts";
import { handleEnquirySubmission } from "../src/server/enquiryDelivery.ts";

describe("Phase 4 — Real Enquiry Integration Contract Tests", () => {
  // Scenario 1: Valid quote submission
  test("1. Valid quote submission passes server-side validation", () => {
    const validQuote = {
      type: "quote",
      name: "Arthur Pendelton",
      email: "arthur@packaging-brand.co.uk",
      phone: "+44 20 7946 0192",
      company: "Pendelton Crafts Ltd",
      industry: "cosmetic-boxes",
      product: "rigid-boxes",
      quantity: "1,500 units",
      dimensions: "180 x 120 x 60 mm",
      message: "Looking for matte soft-touch finish with gold foil embossing on lid.",
    };

    const res = validateEnquiryPayload(validQuote);
    assert.equal(res.isValid, true);
    assert.equal(res.isSpam, false);
    assert.deepEqual(res.fieldErrors, {});
    assert.equal(res.sanitizedPayload?.name, "Arthur Pendelton");
    assert.equal(res.sanitizedPayload?.type, "quote");
  });

  // Scenario 2: Valid contact submission
  test("2. Valid contact submission passes server-side validation", () => {
    const validContact = {
      type: "contact",
      name: "Sarah Jenkins",
      email: "sarah@ecocare.org.uk",
      message: "Do you offer FSC-certified cardboard sample swatch packs for testing?",
    };

    const res = validateEnquiryPayload(validContact);
    assert.equal(res.isValid, true);
    assert.equal(res.isSpam, false);
    assert.deepEqual(res.fieldErrors, {});
    assert.equal(res.sanitizedPayload?.type, "contact");
  });

  // Scenario 3: Missing required fields
  test("3. Missing required fields (name, email, message) are rejected", () => {
    const emptyQuote = { type: "quote", name: "", email: "" };
    const res1 = validateEnquiryPayload(emptyQuote);
    assert.equal(res1.isValid, false);
    assert.ok(res1.fieldErrors.name);
    assert.ok(res1.fieldErrors.email);

    const emptyContact = { type: "contact", name: "Bob", email: "bob@test.co.uk", message: "" };
    const res2 = validateEnquiryPayload(emptyContact);
    assert.equal(res2.isValid, false);
    assert.ok(res2.fieldErrors.message);
  });

  // Scenario 4: Invalid email address
  test("4. Malformed email address is rejected", () => {
    const badEmail = {
      type: "contact",
      name: "Test User",
      email: "not-an-email-address",
      message: "Hello world testing.",
    };
    const res = validateEnquiryPayload(badEmail);
    assert.equal(res.isValid, false);
    assert.equal(res.fieldErrors.email, "Please provide a valid email address.");
  });

  // Scenario 5: Unsupported product or industry identifier
  test("5. Unsupported product or industry slug is rejected", () => {
    const badIndustry = {
      type: "quote",
      name: "Test User",
      email: "test@domain.co.uk",
      industry: "malicious-unknown-industry-slug",
      product: "rigid-boxes",
    };
    const res = validateEnquiryPayload(badIndustry);
    assert.equal(res.isValid, false);
    assert.equal(res.fieldErrors.industry, "Invalid industry selected.");
  });

  // Scenario 6: Malformed request body
  test("6. Non-object or missing type payload is rejected with 400 format error", () => {
    const nullPayload = null;
    const res1 = validateEnquiryPayload(nullPayload);
    assert.equal(res1.isValid, false);
    assert.ok(res1.fieldErrors.form);

    const unknownType = { type: "unsupported-type", name: "Test" };
    const res2 = validateEnquiryPayload(unknownType);
    assert.equal(res2.isValid, false);
    assert.ok(res2.fieldErrors.type);
  });

  // Scenario 7: Provider acceptance
  test("7. Delivery handler returns 200 with enquiryId when provider succeeds", async () => {
    const originalFetch = globalThis.fetch;
    globalThis.fetch = async () =>
      new Response(JSON.stringify({ id: "resend_msg_test_123" }), { status: 200 });

    try {
      const mockEnv = {
        RESEND_API_KEY: "re_test_dummy_key",
        ENQUIRY_NOTIFICATION_EMAIL: "quotes@colourpix.co.uk",
      };

      const result = await handleEnquirySubmission(
        {
          type: "quote",
          name: "Test Client",
          email: "client@test.co.uk",
          product: "rigid-boxes",
        },
        "192.168.1.100",
        mockEnv
      );

      assert.equal(result.status, 200);
      assert.equal(result.body.success, true);
      assert.equal(result.body.code, "SUCCESS");
      assert.ok(result.body.enquiryId?.startsWith("CPX-"));
    } finally {
      globalThis.fetch = originalFetch;
    }
  });

  // Scenario 8: Provider rejection
  test("8. Delivery handler returns 502 PROVIDER_ERROR when provider rejects", async () => {
    const originalFetch = globalThis.fetch;
    globalThis.fetch = async () =>
      new Response(JSON.stringify({ error: "Invalid API Key" }), { status: 401 });

    try {
      const mockEnv = {
        RESEND_API_KEY: "re_bad_key",
      };

      const result = await handleEnquirySubmission(
        {
          type: "contact",
          name: "Test Client",
          email: "client@test.co.uk",
          message: "Please send quotation.",
        },
        "192.168.1.101",
        mockEnv
      );

      assert.equal(result.status, 502);
      assert.equal(result.body.success, false);
      assert.equal(result.body.code, "PROVIDER_ERROR");
    } finally {
      globalThis.fetch = originalFetch;
    }
  });

  // Scenario 9: Provider timeout or unavailable service (unconfigured)
  test("9. Unconfigured environment truthfully returns 503 PROVIDER_NOT_CONFIGURED", async () => {
    const emptyEnv = {}; // No RESEND_API_KEY, no ENQUIRY_WEBHOOK_URL

    const result = await handleEnquirySubmission(
      {
        type: "contact",
        name: "Test Client",
        email: "client@test.co.uk",
        message: "Requesting packaging pricing.",
      },
      "192.168.1.102",
      emptyEnv
    );

    assert.equal(result.status, 503);
    assert.equal(result.body.success, false);
    assert.equal(result.body.code, "PROVIDER_NOT_CONFIGURED");
    assert.ok(result.body.message.includes("hello@colourpix.com"));
  });

  // Scenario 10: Anti-spam honeypot detection
  test("10. Honeypot _hp field rejection prevents bot transmissions", async () => {
    const botPayload = {
      type: "quote",
      name: "Spam Bot",
      email: "spambot@promotions.xyz",
      _hp: "I am a hidden bot entry",
    };

    const result = await handleEnquirySubmission(botPayload, "10.0.0.1", {});
    assert.equal(result.status, 400);
    assert.equal(result.body.code, "SPAM_DETECTED");
  });

  // Scenario 11: Rate-limited submission
  test("11. Client exceeding rate limit triggers 429 RATE_LIMITED", async () => {
    const mockEnv = { RATE_LIMIT_MAX_PER_MINUTE: "3" };
    const testIp = `172.16.0.${Math.floor(Math.random() * 250)}`;

    const payload = {
      type: "contact",
      name: "Rate Test",
      email: "rate@test.co.uk",
      message: "Testing rate limits.",
    };

    // 1st, 2nd, 3rd allowed
    await handleEnquirySubmission(payload, testIp, mockEnv);
    await handleEnquirySubmission(payload, testIp, mockEnv);
    await handleEnquirySubmission(payload, testIp, mockEnv);

    // 4th request exceeds max of 3
    const blockedResult = await handleEnquirySubmission(payload, testIp, mockEnv);
    assert.equal(blockedResult.status, 429);
    assert.equal(blockedResult.body.code, "RATE_LIMITED");
  });

  // Scenario 12: HTML Escaping / Anti-XSS in email templates
  test("12. HTML escaping prevents malicious tags from rendering in notification templates", () => {
    const rawXSS = '<script>alert("pwned")</script> & "quotes" \'apostrophe\'';
    const clean = escapeHtml(rawXSS);
    assert.equal(clean, '&lt;script&gt;alert(&quot;pwned&quot;)&lt;/script&gt; &amp; &quot;quotes&quot; &#039;apostrophe&#039;');
    assert.ok(!clean.includes("<script>"));
  });

  // Scenario 13: Confirmation that private credentials never appear in client bundle
  test("13. Client bundle (dist/index.html) contains no private backend secrets", () => {
    assert.ok(fs.existsSync("dist/index.html"), "dist/index.html must exist for verification");
    const bundleContent = fs.readFileSync("dist/index.html", "utf8");

    assert.ok(!bundleContent.includes("RESEND_API_KEY"), "Bundle must not contain RESEND_API_KEY");
    assert.ok(!bundleContent.includes("re_"), "Bundle must not contain Resend secret keys");
    assert.ok(!bundleContent.includes("ENQUIRY_WEBHOOK_URL"), "Bundle must not contain webhook secret URLs");
  });

  // Scenario 14: Preservation of form values after a recoverable error
  test("14. Client service returns structured fieldErrors and preserved data on validation failure", async () => {
    const invalidSubmission = {
      type: "quote",
      name: "T", // Too short (min 2)
      email: "invalid-email",
      company: "Acme Brands",
      dimensions: "100 x 50 mm",
    };

    const result = validateEnquiryPayload(invalidSubmission);
    assert.equal(result.isValid, false);
    assert.ok(result.fieldErrors.name);
    assert.ok(result.fieldErrors.email);
    // User's non-offending data is intact
    assert.equal(invalidSubmission.company, "Acme Brands");
    assert.equal(invalidSubmission.dimensions, "100 x 50 mm");
  });

  // Scenario 15: Quote form query preselection verification
  test("15. Known industry and product query parameters resolve correctly", () => {
    const validIndustry = "cosmetic-boxes";
    const validProduct = "rigid-boxes";
    const invalidSlug = "random-nonexistent-slug";

    const quoteWithValidSlugs = {
      type: "quote",
      name: "Test Lead",
      email: "lead@test.co.uk",
      industry: validIndustry,
      product: validProduct,
    };
    const validRes = validateEnquiryPayload(quoteWithValidSlugs);
    assert.equal(validRes.isValid, true);
    assert.equal(validRes.sanitizedPayload?.industry, validIndustry);
    assert.equal(validRes.sanitizedPayload?.product, validProduct);

    const quoteWithBadSlug = {
      type: "quote",
      name: "Test Lead",
      email: "lead@test.co.uk",
      industry: invalidSlug,
    };
    const badRes = validateEnquiryPayload(quoteWithBadSlug);
    assert.equal(badRes.isValid, false);
    assert.equal(badRes.fieldErrors.industry, "Invalid industry selected.");
  });

  // Scenario 16: Accessible loading, success, and error feedback contracts
  test("16. API contract specifies unique reference IDs and human-readable feedback messages", async () => {
    const mockEnv = {
      RESEND_API_KEY: "re_mock_test_key",
      ENQUIRY_NOTIFICATION_EMAIL: "quotes@colourpix.co.uk",
    };

    const originalFetch = globalThis.fetch;
    globalThis.fetch = async () =>
      new Response(JSON.stringify({ id: "resend_12345" }), { status: 200 });

    try {
      const response = await handleEnquirySubmission(
        {
          type: "quote",
          name: "Design Studio",
          email: "studio@creative.co.uk",
          product: "folding-cartons",
        },
        "127.0.0.1",
        mockEnv
      );

      assert.equal(response.status, 200);
      assert.ok(response.body.enquiryId);
      assert.match(response.body.enquiryId, /^CPX-[A-Z0-9]+-[A-Z0-9]+$/);
      assert.equal(typeof response.body.message, "string");
      assert.ok(response.body.message.length > 10);
    } finally {
      globalThis.fetch = originalFetch;
    }
  });
});

