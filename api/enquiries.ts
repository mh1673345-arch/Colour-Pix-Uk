/**
 * Production Serverless API Endpoint: POST /api/enquiries
 *
 * Compatible with Vercel, Netlify Functions, Cloudflare Pages, and Node.js runtimes.
 */

import { handleEnquirySubmission } from "../src/server/enquiryDelivery";

export async function POST(request: Request): Promise<Response> {
  try {
    const clientIp = request.headers.get("x-forwarded-for")?.split(",")[0]?.trim() || "127.0.0.1";
    const body = await request.json();
    const result = await handleEnquirySubmission(body, clientIp, process.env);

    return new Response(JSON.stringify(result.body), {
      status: result.status,
      headers: { "Content-Type": "application/json" },
    });
  } catch {
    return new Response(
      JSON.stringify({
        success: false,
        code: "INTERNAL_ERROR",
        message: "Failed to parse request body.",
      }),
      {
        status: 400,
        headers: { "Content-Type": "application/json" },
      }
    );
  }
}

// Node.js HTTP handler compatibility (for standard Node servers / Express)
export default async function handler(req: { method: string; body: unknown; headers: Record<string, string | string[] | undefined>; socket?: { remoteAddress?: string } }, res: { status: (code: number) => { json: (body: unknown) => void } }) {
  if (req.method !== "POST") {
    return res.status(405).json({ success: false, message: "Method Not Allowed" });
  }

  const rawIp = (req.headers["x-forwarded-for"] as string)?.split(",")[0]?.trim() || req.socket?.remoteAddress || "127.0.0.1";
  const result = await handleEnquirySubmission(req.body, rawIp, process.env);
  return res.status(result.status).json(result.body);
}
