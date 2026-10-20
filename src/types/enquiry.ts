/**
 * Enquiry Types and Contracts for Colourpix
 *
 * Defines the shared schema for Quote and Contact enquiries across
 * client forms, serverless API routes, and transactional dispatchers.
 */

export type EnquiryType = "quote" | "contact";

export interface QuoteEnquiryData {
  type: "quote";
  name: string;
  email: string;
  phone?: string;
  company?: string;
  industry?: string;
  product?: string;
  quantity?: string;
  dimensions?: string;
  message?: string;
  /** Anti-spam honeypot field. Must be empty for human submissions. */
  _hp?: string;
}

export interface ContactEnquiryData {
  type: "contact";
  name: string;
  email: string;
  message: string;
  /** Anti-spam honeypot field. Must be empty for human submissions. */
  _hp?: string;
}

export type EnquiryPayload = QuoteEnquiryData | ContactEnquiryData;

export interface EnquiryApiResponse {
  success: boolean;
  message: string;
  enquiryId?: string;
  code?:
    | "SUCCESS"
    | "VALIDATION_FAILED"
    | "SPAM_DETECTED"
    | "RATE_LIMITED"
    | "PROVIDER_NOT_CONFIGURED"
    | "PROVIDER_ERROR"
    | "PAYLOAD_TOO_LARGE"
    | "INTERNAL_ERROR";
  fieldErrors?: Record<string, string>;
}
