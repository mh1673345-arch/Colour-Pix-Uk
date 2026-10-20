/**
 * Client-side Enquiry Dispatch Service for Colourpix
 *
 * Handles HTTP dispatch, timeout protection, duplicate prevention,
 * and error handling without logging sensitive personal data.
 */

import type { QuoteEnquiryData, ContactEnquiryData, EnquiryApiResponse, EnquiryPayload } from "../types/enquiry";

let isSubmissionInFlight = false;

const DEFAULT_ENDPOINT = "/api/enquiries";

export interface ClientSubmitResult {
  ok: boolean;
  message: string;
  enquiryId?: string;
  code?: string;
  fieldErrors?: Record<string, string>;
}

async function sendEnquiry(payload: EnquiryPayload): Promise<ClientSubmitResult> {
  if (isSubmissionInFlight) {
    return {
      ok: false,
      code: "IN_FLIGHT",
      message: "A submission is already in progress. Please wait a moment.",
    };
  }

  isSubmissionInFlight = true;

  try {
    const endpoint = (import.meta.env.VITE_ENQUIRY_API_ENDPOINT as string) || DEFAULT_ENDPOINT;
    const controller = new AbortController();
    const timeoutId = setTimeout(() => controller.abort(), 10_000); // 10-second client timeout

    const res = await fetch(endpoint, {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
        Accept: "application/json",
      },
      body: JSON.stringify(payload),
      signal: controller.signal,
    });

    clearTimeout(timeoutId);

    let data: EnquiryApiResponse;
    try {
      data = (await res.json()) as EnquiryApiResponse;
    } catch {
      return {
        ok: false,
        code: "INVALID_RESPONSE",
        message: "Unable to parse server response. Please contact hello@colourpix.com directly.",
      };
    }

    if (res.ok && data.success) {
      return {
        ok: true,
        message: data.message || "Enquiry successfully received.",
        enquiryId: data.enquiryId,
      };
    }

    return {
      ok: false,
      code: data.code || `HTTP_${res.status}`,
      message: data.message || "We were unable to confirm delivery of your enquiry.",
      fieldErrors: data.fieldErrors,
      enquiryId: data.enquiryId,
    };
  } catch (err: unknown) {
    const isTimeout = err instanceof DOMException && err.name === "AbortError";
    return {
      ok: false,
      code: isTimeout ? "TIMEOUT" : "NETWORK_ERROR",
      message: isTimeout
        ? "Network connection timed out before delivery could be confirmed. Your entries have been preserved below."
        : "Network communication error. Please check your connection or contact hello@colourpix.com directly.",
    };
  } finally {
    isSubmissionInFlight = false;
  }
}

export async function submitQuoteEnquiry(data: Omit<QuoteEnquiryData, "type">): Promise<ClientSubmitResult> {
  const payload: QuoteEnquiryData = {
    ...data,
    type: "quote",
  };
  return sendEnquiry(payload);
}

export async function submitContactEnquiry(data: Omit<ContactEnquiryData, "type">): Promise<ClientSubmitResult> {
  const payload: ContactEnquiryData = {
    ...data,
    type: "contact",
  };
  return sendEnquiry(payload);
}
