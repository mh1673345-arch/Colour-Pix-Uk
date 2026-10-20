/**
 * Server-side Enquiry Delivery Engine for Colourpix
 *
 * Handles provider dispatch, transactional email formatting with HTML escaping,
 * timeout controls, rate limiting, and truthful delivery status verification.
 */

import { escapeHtml, validateEnquiryPayload } from "./enquiryValidation.ts";
import type { EnquiryPayload, EnquiryApiResponse } from "../types/enquiry";

export interface ServerEnv {
  RESEND_API_KEY?: string;
  ENQUIRY_NOTIFICATION_EMAIL?: string;
  ENQUIRY_FROM_EMAIL?: string;
  ENQUIRY_WEBHOOK_URL?: string;
  RATE_LIMIT_MAX_PER_MINUTE?: string;
}

// In-memory sliding window rate-limiter by client IP
const rateLimitMap = new Map<string, { count: number; expiresAt: number }>();

function checkRateLimit(ip: string, maxPerMin: number): boolean {
  const now = Date.now();
  const entry = rateLimitMap.get(ip);

  if (!entry || now > entry.expiresAt) {
    rateLimitMap.set(ip, { count: 1, expiresAt: now + 60_000 });
    return true;
  }

  if (entry.count >= maxPerMin) {
    return false;
  }

  entry.count += 1;
  return true;
}

/**
 * Builds safe HTML email content with all user input escaped.
 */
function buildEmailHtml(payload: EnquiryPayload, enquiryId: string): { subject: string; html: string } {
  if (payload.type === "quote") {
    const subject = `[Colourpix Quote Request] ${payload.name} (${payload.product || "Custom Packaging"})`;
    const html = `
      <div style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #121212; max-width: 600px; margin: 0 auto; line-height: 1.6;">
        <h2 style="color: #121212; border-bottom: 2px solid #e8e5de; padding-bottom: 8px;">New Custom Packaging Quote Request</h2>
        <p><strong>Enquiry Reference:</strong> ${enquiryId}</p>
        <table style="width: 100%; border-collapse: collapse; margin-top: 16px;">
          <tr><td style="padding: 8px; border: 1px solid #e8e5de; background: #faf9f6; width: 35%;"><strong>Customer Name:</strong></td><td style="padding: 8px; border: 1px solid #e8e5de;">${escapeHtml(payload.name)}</td></tr>
          <tr><td style="padding: 8px; border: 1px solid #e8e5de; background: #faf9f6;"><strong>Email:</strong></td><td style="padding: 8px; border: 1px solid #e8e5de;"><a href="mailto:${escapeHtml(payload.email)}">${escapeHtml(payload.email)}</a></td></tr>
          <tr><td style="padding: 8px; border: 1px solid #e8e5de; background: #faf9f6;"><strong>Telephone:</strong></td><td style="padding: 8px; border: 1px solid #e8e5de;">${payload.phone ? escapeHtml(payload.phone) : "Not specified"}</td></tr>
          <tr><td style="padding: 8px; border: 1px solid #e8e5de; background: #faf9f6;"><strong>Company / Brand:</strong></td><td style="padding: 8px; border: 1px solid #e8e5de;">${payload.company ? escapeHtml(payload.company) : "Not specified"}</td></tr>
          <tr><td style="padding: 8px; border: 1px solid #e8e5de; background: #faf9f6;"><strong>Industry Sector:</strong></td><td style="padding: 8px; border: 1px solid #e8e5de;">${payload.industry ? escapeHtml(payload.industry) : "Not specified"}</td></tr>
          <tr><td style="padding: 8px; border: 1px solid #e8e5de; background: #faf9f6;"><strong>Packaging Format:</strong></td><td style="padding: 8px; border: 1px solid #e8e5de;">${payload.product ? escapeHtml(payload.product) : "Not specified"}</td></tr>
          <tr><td style="padding: 8px; border: 1px solid #e8e5de; background: #faf9f6;"><strong>Estimated Quantity:</strong></td><td style="padding: 8px; border: 1px solid #e8e5de;">${payload.quantity ? escapeHtml(payload.quantity) : "Not specified"}</td></tr>
          <tr><td style="padding: 8px; border: 1px solid #e8e5de; background: #faf9f6;"><strong>Dimensions (L x W x H):</strong></td><td style="padding: 8px; border: 1px solid #e8e5de;">${payload.dimensions ? escapeHtml(payload.dimensions) : "Not specified"}</td></tr>
        </table>
        <h3 style="margin-top: 24px; color: #121212;">Project Details & Specifications</h3>
        <div style="background: #faf9f6; border: 1px solid #e8e5de; border-radius: 8px; padding: 12px; white-space: pre-wrap;">${payload.message ? escapeHtml(payload.message) : "No additional specifications provided."}</div>
        <p style="margin-top: 24px; font-size: 12px; color: #6f6c66;">Received via Colourpix UK Web Platform on ${new Date().toUTCString()}</p>
      </div>
    `;
    return { subject, html };
  } else {
    const subject = `[Colourpix Contact Enquiry] ${payload.name}`;
    const html = `
      <div style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #121212; max-width: 600px; margin: 0 auto; line-height: 1.6;">
        <h2 style="color: #121212; border-bottom: 2px solid #e8e5de; padding-bottom: 8px;">New General Contact Enquiry</h2>
        <p><strong>Enquiry Reference:</strong> ${enquiryId}</p>
        <table style="width: 100%; border-collapse: collapse; margin-top: 16px;">
          <tr><td style="padding: 8px; border: 1px solid #e8e5de; background: #faf9f6; width: 35%;"><strong>Customer Name:</strong></td><td style="padding: 8px; border: 1px solid #e8e5de;">${escapeHtml(payload.name)}</td></tr>
          <tr><td style="padding: 8px; border: 1px solid #e8e5de; background: #faf9f6;"><strong>Email:</strong></td><td style="padding: 8px; border: 1px solid #e8e5de;"><a href="mailto:${escapeHtml(payload.email)}">${escapeHtml(payload.email)}</a></td></tr>
        </table>
        <h3 style="margin-top: 24px; color: #121212;">Message Content</h3>
        <div style="background: #faf9f6; border: 1px solid #e8e5de; border-radius: 8px; padding: 12px; white-space: pre-wrap;">${escapeHtml(payload.message)}</div>
        <p style="margin-top: 24px; font-size: 12px; color: #6f6c66;">Received via Colourpix UK Web Platform on ${new Date().toUTCString()}</p>
      </div>
    `;
    return { subject, html };
  }
}

/**
 * Core Request Handler for POST /api/enquiries
 */
export async function handleEnquirySubmission(
  rawBody: unknown,
  clientIp = "127.0.0.1",
  env: ServerEnv = process.env
): Promise<{ status: number; body: EnquiryApiResponse }> {
  // 1. Rate Limiting Check
  const maxPerMinute = parseInt(env.RATE_LIMIT_MAX_PER_MINUTE || "5", 10);
  if (!checkRateLimit(clientIp, maxPerMinute)) {
    return {
      status: 429,
      body: {
        success: false,
        code: "RATE_LIMITED",
        message: "Too many submission attempts. Please wait 60 seconds before trying again.",
      },
    };
  }

  // 2. Validate Payload
  const validation = validateEnquiryPayload(rawBody);
  if (validation.isSpam) {
    // Honeypot triggered: return simulated silent drop response to confuse bots
    return {
      status: 400,
      body: {
        success: false,
        code: "SPAM_DETECTED",
        message: "Automated submission rejected.",
      },
    };
  }

  if (!validation.isValid || !validation.sanitizedPayload) {
    return {
      status: 400,
      body: {
        success: false,
        code: "VALIDATION_FAILED",
        message: "Please correct the errors in the form fields.",
        fieldErrors: validation.fieldErrors,
      },
    };
  }

  const payload = validation.sanitizedPayload;
  const enquiryId = `CPX-${Date.now().toString(36).toUpperCase()}-${Math.random().toString(36).substring(2, 6).toUpperCase()}`;

  // 3. Provider Check
  const resendApiKey = env.RESEND_API_KEY;
  const webhookUrl = env.ENQUIRY_WEBHOOK_URL;
  const toEmail = env.ENQUIRY_NOTIFICATION_EMAIL || "hello@colourpix.com";
  const fromEmail = env.ENQUIRY_FROM_EMAIL || "Colourpix Enquiries <onboarding@resend.dev>";

  // If no delivery provider credentials configured, report honest status
  if (!resendApiKey && !webhookUrl) {
    return {
      status: 503,
      body: {
        success: false,
        code: "PROVIDER_NOT_CONFIGURED",
        enquiryId,
        message:
          "Enquiry service is pending delivery configuration. Please email hello@colourpix.com directly with your project specifications.",
      },
    };
  }

  // 4. Dispatch to Delivery Provider
  try {
    const controller = new AbortController();
    const timeoutId = setTimeout(() => controller.abort(), 8000); // 8-second timeout

    if (resendApiKey) {
      const emailContent = buildEmailHtml(payload, enquiryId);

      const res = await fetch("https://api.resend.com/emails", {
        method: "POST",
        headers: {
          Authorization: `Bearer ${resendApiKey}`,
          "Content-Type": "application/json",
        },
        body: JSON.stringify({
          from: fromEmail,
          to: [toEmail],
          reply_to: payload.email,
          subject: emailContent.subject,
          html: emailContent.html,
        }),
        signal: controller.signal,
      });

      clearTimeout(timeoutId);

      if (!res.ok) {
        return {
          status: 502,
          body: {
            success: false,
            code: "PROVIDER_ERROR",
            enquiryId,
            message: "Delivery provider rejected the transmission. Please contact hello@colourpix.com directly.",
          },
        };
      }

      return {
        status: 200,
        body: {
          success: true,
          code: "SUCCESS",
          enquiryId,
          message: "Enquiry accepted and notification dispatched successfully.",
        },
      };
    }

    if (webhookUrl) {
      const res = await fetch(webhookUrl, {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
          enquiryId,
          timestamp: new Date().toISOString(),
          payload,
        }),
        signal: controller.signal,
      });

      clearTimeout(timeoutId);

      if (!res.ok) {
        return {
          status: 502,
          body: {
            success: false,
            code: "PROVIDER_ERROR",
            enquiryId,
            message: "Delivery webhook reported an error. Please contact hello@colourpix.com directly.",
          },
        };
      }

      return {
        status: 200,
        body: {
          success: true,
          code: "SUCCESS",
          enquiryId,
          message: "Enquiry accepted and webhook dispatched successfully.",
        },
      };
    }

    clearTimeout(timeoutId);
    return {
      status: 500,
      body: {
        success: false,
        code: "INTERNAL_ERROR",
        message: "Unexpected delivery pipeline state.",
      },
    };
  } catch {
    return {
      status: 504,
      body: {
        success: false,
        code: "PROVIDER_ERROR",
        enquiryId,
        message: "Delivery request timed out. Please contact hello@colourpix.com directly to confirm your enquiry.",
      },
    };
  }
}
