/**
 * Server-side Enquiry Validation for Colourpix
 *
 * Implements strict, untrusted input sanitization, length boundaries,
 * email syntax validation, allowed slug verification, honeypot detection,
 * and HTML escaping for notification dispatchers.
 */

import { industries } from "../data/industries.ts";
import { products } from "../data/products.ts";
import type { EnquiryPayload, QuoteEnquiryData, ContactEnquiryData } from "../types/enquiry";

const EMAIL_REGEX = /^[a-zA-Z0-9.!#$%&'*+/=?^_`{|}~-]+@[a-zA-Z0-9](?:[a-zA-Z0-9-]{0,61}[a-zA-Z0-9])?(?:\.[a-zA-Z0-9](?:[a-zA-Z0-9-]{0,61}[a-zA-Z0-9])?)+$/;

const VALID_INDUSTRY_SLUGS = new Set([...industries.map((i) => i.slug), "other", ""]);
const VALID_PRODUCT_SLUGS = new Set([...products.map((p) => p.slug), "other", ""]);

export interface ValidationResult {
  isValid: boolean;
  isSpam: boolean;
  fieldErrors: Record<string, string>;
  sanitizedPayload?: EnquiryPayload;
}

/**
 * Escapes unsafe HTML characters to prevent XSS / HTML injection in email notifications.
 */
export function escapeHtml(str: string): string {
  return str
    .replace(/&/g, "&amp;")
    .replace(/</g, "&lt;")
    .replace(/>/g, "&gt;")
    .replace(/"/g, "&quot;")
    .replace(/'/g, "&#039;");
}

/**
 * Validates and sanitizes incoming enquiry requests.
 */
export function validateEnquiryPayload(raw: unknown): ValidationResult {
  const errors: Record<string, string> = {};

  if (!raw || typeof raw !== "object") {
    return {
      isValid: false,
      isSpam: false,
      fieldErrors: { form: "Invalid request payload format." },
    };
  }

  const data = raw as Record<string, unknown>;

  // 1. Anti-spam honeypot detection
  const honeypot = typeof data._hp === "string" ? data._hp.trim() : "";
  if (honeypot.length > 0) {
    return {
      isValid: false,
      isSpam: true,
      fieldErrors: { _hp: "Automated submission rejected." },
    };
  }

  // 2. Enquiry type check
  const type = data.type;
  if (type !== "quote" && type !== "contact") {
    return {
      isValid: false,
      isSpam: false,
      fieldErrors: { type: "Unsupported enquiry type. Must be 'quote' or 'contact'." },
    };
  }

  // 3. Name validation
  const rawName = typeof data.name === "string" ? data.name.trim() : "";
  if (!rawName) {
    errors.name = "Full name is required.";
  } else if (rawName.length < 2) {
    errors.name = "Full name must be at least 2 characters.";
  } else if (rawName.length > 120) {
    errors.name = "Full name must not exceed 120 characters.";
  }

  // 4. Email validation
  const rawEmail = typeof data.email === "string" ? data.email.trim() : "";
  if (!rawEmail) {
    errors.email = "Email address is required.";
  } else if (rawEmail.length > 150) {
    errors.email = "Email address must not exceed 150 characters.";
  } else if (!EMAIL_REGEX.test(rawEmail)) {
    errors.email = "Please provide a valid email address.";
  }

  if (type === "quote") {
    // 5. Quote specific fields
    const rawPhone = typeof data.phone === "string" ? data.phone.trim() : "";
    if (rawPhone && rawPhone.length > 30) {
      errors.phone = "Phone number must not exceed 30 characters.";
    }

    const rawCompany = typeof data.company === "string" ? data.company.trim() : "";
    if (rawCompany && rawCompany.length > 120) {
      errors.company = "Company name must not exceed 120 characters.";
    }

    const rawIndustry = typeof data.industry === "string" ? data.industry.trim() : "";
    if (rawIndustry && !VALID_INDUSTRY_SLUGS.has(rawIndustry)) {
      errors.industry = "Invalid industry selected.";
    }

    const rawProduct = typeof data.product === "string" ? data.product.trim() : "";
    if (rawProduct && !VALID_PRODUCT_SLUGS.has(rawProduct)) {
      errors.product = "Invalid packaging format selected.";
    }

    const rawQuantity = typeof data.quantity === "string" ? data.quantity.trim() : "";
    if (rawQuantity && rawQuantity.length > 50) {
      errors.quantity = "Quantity must not exceed 50 characters.";
    }

    const rawDimensions = typeof data.dimensions === "string" ? data.dimensions.trim() : "";
    if (rawDimensions && rawDimensions.length > 80) {
      errors.dimensions = "Dimensions must not exceed 80 characters.";
    }

    const rawMessage = typeof data.message === "string" ? data.message.trim() : "";
    if (rawMessage && rawMessage.length > 3000) {
      errors.message = "Project details must not exceed 3,000 characters.";
    }

    if (Object.keys(errors).length > 0) {
      return { isValid: false, isSpam: false, fieldErrors: errors };
    }

    const sanitizedQuote: QuoteEnquiryData = {
      type: "quote",
      name: rawName,
      email: rawEmail,
      phone: rawPhone || undefined,
      company: rawCompany || undefined,
      industry: rawIndustry || undefined,
      product: rawProduct || undefined,
      quantity: rawQuantity || undefined,
      dimensions: rawDimensions || undefined,
      message: rawMessage || undefined,
    };

    return { isValid: true, isSpam: false, fieldErrors: {}, sanitizedPayload: sanitizedQuote };
  } else {
    // 6. Contact specific fields
    const rawMessage = typeof data.message === "string" ? data.message.trim() : "";
    if (!rawMessage) {
      errors.message = "Message is required.";
    } else if (rawMessage.length < 5) {
      errors.message = "Message must be at least 5 characters.";
    } else if (rawMessage.length > 3000) {
      errors.message = "Message must not exceed 3,000 characters.";
    }

    if (Object.keys(errors).length > 0) {
      return { isValid: false, isSpam: false, fieldErrors: errors };
    }

    const sanitizedContact: ContactEnquiryData = {
      type: "contact",
      name: rawName,
      email: rawEmail,
      message: rawMessage,
    };

    return { isValid: true, isSpam: false, fieldErrors: {}, sanitizedPayload: sanitizedContact };
  }
}
