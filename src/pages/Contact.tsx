import { useState, type FormEvent, type ChangeEvent } from "react";
import Reveal from "../components/Reveal";
import Button from "../components/Button";
import { businessConfig } from "../config/business";
import { submitContactEnquiry } from "../services/enquiryClient";

const inputClass =
  "w-full rounded-xl border border-line bg-white px-4 py-3 text-sm text-ink placeholder:text-muted/70 transition-colors duration-200 focus:border-accent-blue focus:outline-none focus:ring-2 focus:ring-accent-blue/20";

const inputErrorClass =
  "w-full rounded-xl border border-red-300 bg-red-50/20 px-4 py-3 text-sm text-ink placeholder:text-muted/70 transition-colors duration-200 focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-200";

const labelClass = "mb-1.5 block text-sm font-medium text-ink-soft";

export default function Contact() {
  const [sent, setSent] = useState(false);
  const [loading, setLoading] = useState(false);
  const [errorMessage, setErrorMessage] = useState<string | null>(null);
  const [enquiryRef, setEnquiryRef] = useState<string | null>(null);
  const [fieldErrors, setFieldErrors] = useState<Record<string, string>>({});

  const [formData, setFormData] = useState({
    name: "",
    email: "",
    message: "",
    _hp: "",
  });

  const handleChange = (e: ChangeEvent<HTMLInputElement | HTMLTextAreaElement>) => {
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

  const handleSubmit = async (e: FormEvent) => {
    e.preventDefault();
    setLoading(true);
    setErrorMessage(null);
    setFieldErrors({});

    const result = await submitContactEnquiry({
      name: formData.name,
      email: formData.email,
      message: formData.message,
      _hp: formData._hp || undefined,
    });

    setLoading(false);

    if (result.ok) {
      setSent(true);
      setEnquiryRef(result.enquiryId || null);
    } else {
      setErrorMessage(result.message);
      if (result.fieldErrors) {
        setFieldErrors(result.fieldErrors);
      }
    }
  };

  const handleReset = () => {
    setSent(false);
    setErrorMessage(null);
    setFieldErrors({});
    setFormData({
      name: "",
      email: "",
      message: "",
      _hp: "",
    });
  };

  const fallbackMailto = `mailto:${businessConfig.email}?subject=${encodeURIComponent(
    `Contact Enquiry from ${formData.name || "Customer"}`
  )}&body=${encodeURIComponent(
    `Name: ${formData.name}\nEmail: ${formData.email}\n\nMessage:\n${formData.message}`
  )}`;

  return (
    <div>
      <section className="border-b border-line bg-white">
        <div className="mx-auto max-w-7xl px-5 py-16 text-center lg:px-8">
          <Reveal>
            <p className="text-xs font-semibold uppercase tracking-wider text-accent-blue">Contact</p>
            <h1 className="mx-auto mt-3 max-w-2xl font-display text-4xl font-semibold tracking-tight text-ink sm:text-5xl">
              We'd love to hear about your project
            </h1>
          </Reveal>
        </div>
      </section>

      <section className="mx-auto grid max-w-6xl gap-12 px-5 py-16 lg:grid-cols-2 lg:px-8">
        <Reveal>
          <h2 className="font-display text-2xl font-semibold text-ink">Contact details</h2>
          <div className="mt-6 space-y-5">
            <div className="flex items-start gap-4 rounded-xl border border-line bg-white p-4">
              <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-accent-gradient text-white">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="white" strokeWidth={2}>
                  <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z" />
                  <polyline points="22,6 12,13 2,6" />
                </svg>
              </span>
              <div>
                <p className="text-xs font-semibold uppercase tracking-wider text-muted">Email</p>
                <a href={`mailto:${businessConfig.email}`} className="mt-0.5 inline-block text-sm font-medium text-ink hover:text-accent-blue">
                  {businessConfig.email}
                </a>
              </div>
            </div>

            <div className="flex items-start gap-4 rounded-xl border border-line bg-white p-4">
              <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-accent-gradient text-white">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="white" strokeWidth={2}>
                  <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z" />
                </svg>
              </span>
              <div>
                <p className="text-xs font-semibold uppercase tracking-wider text-muted">Telephone Consultation</p>
                {businessConfig.phone ? (
                  <a href={`tel:${businessConfig.phone}`} className="mt-0.5 inline-block text-sm font-medium text-ink hover:text-accent-blue">
                    {businessConfig.phone}
                  </a>
                ) : (
                  <p className="mt-0.5 text-sm text-ink">{businessConfig.phoneDisplay}</p>
                )}
              </div>
            </div>

            <div className="flex items-start gap-4 rounded-xl border border-line bg-white p-4">
              <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-accent-gradient text-white">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="white" strokeWidth={2}>
                  <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z" />
                  <circle cx="12" cy="10" r="3" />
                </svg>
              </span>
              <div>
                <p className="text-xs font-semibold uppercase tracking-wider text-muted">Coverage & Service</p>
                <p className="mt-0.5 text-sm text-ink">{businessConfig.coverage}</p>
              </div>
            </div>

            <div className="flex items-start gap-4 rounded-xl border border-line bg-white p-4">
              <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-accent-gradient text-white">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="white" strokeWidth={2}>
                  <circle cx="12" cy="12" r="10" />
                  <polyline points="12 6 12 12 16 14" />
                </svg>
              </span>
              <div>
                <p className="text-xs font-semibold uppercase tracking-wider text-muted">Hours</p>
                <p className="mt-0.5 text-sm text-ink">{businessConfig.operatingHours}</p>
              </div>
            </div>
          </div>
        </Reveal>

        <Reveal delay={0.1}>
          {sent ? (
            <div role="status" aria-live="polite" className="rounded-2xl border border-line bg-white p-8 text-center shadow-sm">
              <div className="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-full bg-accent-gradient">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="white" strokeWidth={2.5} strokeLinecap="round" strokeLinejoin="round">
                  <path d="M20 6 9 17l-5-5" />
                </svg>
              </div>
              <h3 className="font-display text-xl font-semibold text-ink">Message received</h3>
              {enquiryRef && (
                <p className="mt-1 text-xs font-mono font-medium text-muted">Reference: {enquiryRef}</p>
              )}
              <p className="mt-2 text-sm text-muted">Thanks for reaching out — our team has received your message and will respond within one business day.</p>
              <Button variant="secondary" className="mt-6" onClick={handleReset}>
                <span>Send another message</span>
              </Button>
            </div>
          ) : (
            <form onSubmit={handleSubmit} aria-busy={loading} className="space-y-4 rounded-2xl border border-line bg-white p-6 shadow-sm">
              {/* Anti-spam honeypot */}
              <div style={{ display: "none" }} aria-hidden="true">
                <label htmlFor="_hp_contact">Leave this field empty</label>
                <input
                  id="_hp_contact"
                  name="_hp"
                  type="text"
                  tabIndex={-1}
                  autoComplete="off"
                  value={formData._hp}
                  onChange={handleChange}
                />
              </div>

              {/* Error Alert Banner */}
              {errorMessage && (
                <div role="alert" className="rounded-xl border border-red-200 bg-red-50/80 p-4 text-sm text-red-800">
                  <p className="font-semibold">Unable to send message</p>
                  <p className="mt-0.5 text-xs text-red-700 leading-relaxed">{errorMessage}</p>
                  <p className="mt-2 text-xs text-red-600">Your details are preserved. You can retry or email us directly:</p>
                  <a
                    href={fallbackMailto}
                    className="mt-1.5 inline-flex items-center gap-1 text-xs font-semibold text-red-900 underline hover:text-red-700"
                  >
                    <span>Click here to email {businessConfig.email}</span>
                    <svg className="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={2}>
                      <path d="M5 12h14M13 5l7 7-7 7" />
                    </svg>
                  </a>
                </div>
              )}

              <div>
                <label htmlFor="contact-name" className={labelClass}>
                  Your name <span className="text-red-500">*</span>
                </label>
                <input
                  id="contact-name"
                  name="name"
                  required
                  autoComplete="name"
                  value={formData.name}
                  onChange={handleChange}
                  placeholder="Jane Doe"
                  className={fieldErrors.name ? inputErrorClass : inputClass}
                />
                {fieldErrors.name && <p className="mt-1 text-xs text-red-600">{fieldErrors.name}</p>}
              </div>

              <div>
                <label htmlFor="contact-email" className={labelClass}>
                  Email address <span className="text-red-500">*</span>
                </label>
                <input
                  id="contact-email"
                  name="email"
                  required
                  type="email"
                  autoComplete="email"
                  value={formData.email}
                  onChange={handleChange}
                  placeholder="jane@brand.com"
                  className={fieldErrors.email ? inputErrorClass : inputClass}
                />
                {fieldErrors.email && <p className="mt-1 text-xs text-red-600">{fieldErrors.email}</p>}
              </div>

              <div>
                <label htmlFor="contact-message" className={labelClass}>
                  How can we help? <span className="text-red-500">*</span>
                </label>
                <textarea
                  id="contact-message"
                  name="message"
                  required
                  rows={5}
                  value={formData.message}
                  onChange={handleChange}
                  placeholder="Tell us about your packaging questions or requirements..."
                  className={fieldErrors.message ? inputErrorClass : inputClass}
                />
                {fieldErrors.message && <p className="mt-1 text-xs text-red-600">{fieldErrors.message}</p>}
              </div>

              <Button type="submit" className="w-full" size="lg" disabled={loading}>
                <span>{loading ? "Transmitting message…" : "Send message"}</span>
              </Button>
            </form>
          )}
        </Reveal>
      </section>
    </div>
  );
}
