import { useState, type FormEvent, type ChangeEvent } from "react";
import { useSearchParams } from "react-router-dom";
import { motion, AnimatePresence } from "framer-motion";
import { industries } from "../data/industries";
import { products } from "../data/products";
import { submitQuoteEnquiry } from "../services/enquiryClient";
import { businessConfig } from "../config/business";
import Button from "./Button";

const inputClass =
  "w-full rounded-xl border border-line bg-white px-4 py-3 text-sm text-ink placeholder:text-muted/70 transition-colors duration-200 focus:border-accent-blue focus:outline-none focus:ring-2 focus:ring-accent-blue/20";

const inputErrorClass =
  "w-full rounded-xl border border-red-300 bg-red-50/20 px-4 py-3 text-sm text-ink placeholder:text-muted/70 transition-colors duration-200 focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-200";

const labelClass = "mb-1.5 block text-sm font-medium text-ink-soft";

export default function QuoteForm({
  defaultIndustry,
  defaultProduct,
}: {
  defaultIndustry?: string;
  defaultProduct?: string;
}) {
  const [searchParams] = useSearchParams();
  const [submitted, setSubmitted] = useState(false);
  const [loading, setLoading] = useState(false);
  const [errorMessage, setErrorMessage] = useState<string | null>(null);
  const [enquiryRef, setEnquiryRef] = useState<string | null>(null);
  const [fieldErrors, setFieldErrors] = useState<Record<string, string>>({});

  const rawIndustry = defaultIndustry || searchParams.get("industry") || "";
  const isValidIndustry = industries.some((i) => i.slug === rawIndustry) || rawIndustry === "other";
  const initialIndustry = isValidIndustry ? rawIndustry : "";

  const rawProduct = defaultProduct || searchParams.get("product") || "";
  const isValidProduct = products.some((p) => p.slug === rawProduct) || rawProduct === "other";
  const initialProduct = isValidProduct ? rawProduct : "";

  const [formData, setFormData] = useState({
    name: "",
    email: "",
    phone: "",
    company: "",
    industry: initialIndustry,
    product: initialProduct,
    quantity: "",
    dimensions: "",
    message: "",
    _hp: "", // Honeypot field for anti-spam
  });

  const handleChange = (e: ChangeEvent<HTMLInputElement | HTMLSelectElement | HTMLTextAreaElement>) => {
    const { name, value } = e.target;
    setFormData((prev) => ({ ...prev, [name]: value }));
    if (fieldErrors[name]) {
      setFieldErrors((prev) => {
        const updated = { ...prev };
        delete updated[name];
        return updated;
      });
    }
  };

  const handleSubmit = async (e: FormEvent<HTMLFormElement>) => {
    e.preventDefault();
    setLoading(true);
    setErrorMessage(null);
    setFieldErrors({});

    const result = await submitQuoteEnquiry({
      name: formData.name,
      email: formData.email,
      phone: formData.phone || undefined,
      company: formData.company || undefined,
      industry: formData.industry || undefined,
      product: formData.product || undefined,
      quantity: formData.quantity || undefined,
      dimensions: formData.dimensions || undefined,
      message: formData.message || undefined,
      _hp: formData._hp || undefined,
    });

    setLoading(false);

    if (result.ok) {
      setSubmitted(true);
      setEnquiryRef(result.enquiryId || null);
    } else {
      setErrorMessage(result.message);
      if (result.fieldErrors) {
        setFieldErrors(result.fieldErrors);
      }
    }
  };

  const handleReset = () => {
    setSubmitted(false);
    setErrorMessage(null);
    setFieldErrors({});
    setFormData({
      name: "",
      email: "",
      phone: "",
      company: "",
      industry: initialIndustry,
      product: initialProduct,
      quantity: "",
      dimensions: "",
      message: "",
      _hp: "",
    });
  };

  // Pre-formatted mailto fallback URL to ensure customer never loses their quotation specs
  const fallbackMailto = `mailto:${businessConfig.email}?subject=${encodeURIComponent(
    `Quote Request: ${formData.name || "Custom Packaging"} (${formData.product || "Bespoke Boxes"})`
  )}&body=${encodeURIComponent(
    `Name: ${formData.name}\nEmail: ${formData.email}\nPhone: ${formData.phone}\nCompany: ${formData.company}\nPackaging Type: ${formData.product}\nIndustry: ${formData.industry}\nQuantity: ${formData.quantity}\nDimensions: ${formData.dimensions}\n\nProject Details:\n${formData.message}`
  )}`;

  if (submitted) {
    return (
      <motion.div
        role="status"
        aria-live="polite"
        initial={{ opacity: 0, scale: 0.97 }}
        animate={{ opacity: 1, scale: 1 }}
        transition={{ duration: 0.4, ease: [0.22, 1, 0.36, 1] }}
        className="rounded-2xl border border-line bg-white p-10 text-center shadow-sm"
      >
        <div className="mx-auto mb-5 flex h-14 w-14 items-center justify-center rounded-full bg-accent-gradient">
          <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="white" strokeWidth={2.5} strokeLinecap="round" strokeLinejoin="round">
            <path d="M20 6 9 17l-5-5" />
          </svg>
        </div>
        <h3 className="font-display text-2xl font-semibold text-ink">Quote request confirmed</h3>
        {enquiryRef && (
          <p className="mt-1 text-xs font-mono font-medium text-muted">Reference: {enquiryRef}</p>
        )}
        <p className="mx-auto mt-3 max-w-md text-sm text-muted">
          Your packaging brief has been recorded. Our UK technical design specialists will review your dimensions and print specifications within one business day.
        </p>
        <Button variant="secondary" className="mt-6" onClick={handleReset}>
          <span>Submit another request</span>
        </Button>
      </motion.div>
    );
  }

  return (
    <form onSubmit={handleSubmit} aria-busy={loading} className="rounded-2xl border border-line bg-white p-6 shadow-sm sm:p-8">
      {/* Anti-spam honeypot (invisible to humans) */}
      <div style={{ display: "none" }} aria-hidden="true">
        <label htmlFor="_hp_quote">Leave this field empty</label>
        <input
          id="_hp_quote"
          name="_hp"
          type="text"
          tabIndex={-1}
          autoComplete="off"
          value={formData._hp}
          onChange={handleChange}
        />
      </div>

      {/* Recoverable Error Banner */}
      {errorMessage && (
        <div role="alert" className="mb-6 rounded-xl border border-red-200 bg-red-50/80 p-4 text-sm text-red-800">
          <div className="flex items-start gap-3">
            <svg className="h-5 w-5 shrink-0 text-red-600 mt-0.5" viewBox="0 0 20 20" fill="currentColor">
              <path fillRule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clipRule="evenodd" />
            </svg>
            <div className="flex-1">
              <p className="font-semibold">Unable to complete transmission</p>
              <p className="mt-0.5 text-xs text-red-700 leading-relaxed">{errorMessage}</p>
              <p className="mt-2 text-xs text-red-600">Your details have been preserved. You can retry below or send directly via email:</p>
              <a
                href={fallbackMailto}
                className="mt-2 inline-flex items-center gap-1 text-xs font-semibold text-red-900 underline hover:text-red-700"
              >
                <span>Click here to email your quote specs directly to {businessConfig.email}</span>
                <svg className="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={2}>
                  <path d="M5 12h14M13 5l7 7-7 7" />
                </svg>
              </a>
            </div>
          </div>
        </div>
      )}

      <div className="grid gap-5 sm:grid-cols-2">
        <div>
          <label className={labelClass} htmlFor="name">
            Full name <span className="text-red-500">*</span>
          </label>
          <input
            id="name"
            name="name"
            required
            autoComplete="name"
            value={formData.name}
            onChange={handleChange}
            className={fieldErrors.name ? inputErrorClass : inputClass}
            placeholder="Jane Doe"
          />
          {fieldErrors.name && <p className="mt-1 text-xs text-red-600">{fieldErrors.name}</p>}
        </div>

        <div>
          <label className={labelClass} htmlFor="email">
            Email address <span className="text-red-500">*</span>
          </label>
          <input
            id="email"
            name="email"
            type="email"
            required
            autoComplete="email"
            value={formData.email}
            onChange={handleChange}
            className={fieldErrors.email ? inputErrorClass : inputClass}
            placeholder="jane@brand.com"
          />
          {fieldErrors.email && <p className="mt-1 text-xs text-red-600">{fieldErrors.email}</p>}
        </div>

        <div>
          <label className={labelClass} htmlFor="phone">Phone number</label>
          <input
            id="phone"
            name="phone"
            type="tel"
            autoComplete="tel"
            value={formData.phone}
            onChange={handleChange}
            className={fieldErrors.phone ? inputErrorClass : inputClass}
            placeholder="e.g. 020 7946 0192 or +44 20 7946 0192"
          />
          {fieldErrors.phone && <p className="mt-1 text-xs text-red-600">{fieldErrors.phone}</p>}
        </div>

        <div>
          <label className={labelClass} htmlFor="company">Company / brand name</label>
          <input
            id="company"
            name="company"
            autoComplete="organization"
            value={formData.company}
            onChange={handleChange}
            className={fieldErrors.company ? inputErrorClass : inputClass}
            placeholder="Your brand name"
          />
        </div>

        <div>
          <label className={labelClass} htmlFor="industry">Industry category</label>
          <select
            id="industry"
            name="industry"
            value={formData.industry}
            onChange={handleChange}
            className={fieldErrors.industry ? inputErrorClass : inputClass}
          >
            <option value="" disabled>Select your industry</option>
            {industries.map((i) => (
              <option key={i.slug} value={i.slug}>{i.name}</option>
            ))}
            <option value="other">Other industry</option>
          </select>
        </div>

        <div>
          <label className={labelClass} htmlFor="product">Packaging format</label>
          <select
            id="product"
            name="product"
            value={formData.product}
            onChange={handleChange}
            className={fieldErrors.product ? inputErrorClass : inputClass}
          >
            <option value="" disabled>Select a packaging format</option>
            {products.map((p) => (
              <option key={p.slug} value={p.slug}>{p.name}</option>
            ))}
            <option value="other">Custom structure / Not sure yet</option>
          </select>
        </div>

        <div>
          <label className={labelClass} htmlFor="quantity">Estimated quantity</label>
          <input
            id="quantity"
            name="quantity"
            value={formData.quantity}
            onChange={handleChange}
            className={inputClass}
            placeholder="e.g. 500 units, 2,500 units"
          />
        </div>

        <div>
          <label className={labelClass} htmlFor="dimensions">Box dimensions (L x W x H)</label>
          <input
            id="dimensions"
            name="dimensions"
            value={formData.dimensions}
            onChange={handleChange}
            className={inputClass}
            placeholder="e.g. 200 x 150 x 75 mm (or 8 x 5 x 3 in)"
          />
        </div>
      </div>

      <div className="mt-5">
        <label className={labelClass} htmlFor="message">Project details & finishes</label>
        <textarea
          id="message"
          name="message"
          rows={5}
          value={formData.message}
          onChange={handleChange}
          className={fieldErrors.message ? inputErrorClass : inputClass}
          placeholder="Tell us about desired card stock, finishes (matte, soft-touch, foil), delivery timelines, and artwork readiness."
        />
        {fieldErrors.message && <p className="mt-1 text-xs text-red-600">{fieldErrors.message}</p>}
      </div>

      <div className="mt-6 flex flex-col items-start gap-4 sm:flex-row sm:items-center sm:justify-between">
        <p className="text-xs text-muted">
          Your project details are sent securely for quotation purposes. No spam, ever.
        </p>
        <Button type="submit" size="lg" className="w-full sm:w-auto" disabled={loading}>
          <AnimatePresence mode="wait" initial={false}>
            <motion.span
              key={loading ? "loading" : "idle"}
              initial={{ opacity: 0, y: 4 }}
              animate={{ opacity: 1, y: 0 }}
              exit={{ opacity: 0, y: -4 }}
              transition={{ duration: 0.15 }}
            >
              {loading ? "Transmitting enquiry…" : "Request my free quote"}
            </motion.span>
          </AnimatePresence>
        </Button>
      </div>
    </form>
  );
}
