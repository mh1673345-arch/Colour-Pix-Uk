/**
 * Business Configuration for Colourpix
 *
 * Centralized, truthful configuration for business contact information.
 * Any fields requiring legal verification or business owner input are explicitly documented
 * rather than displaying misleading US placeholders or fabricated UK details.
 */

export interface BusinessConfig {
  brandName: string;
  tagline: string;
  email: string;
  operatingHours: string;
  coverage: string;
  // Fields requiring verified business owner input before commercial publishing:
  phone: string | null;
  phoneDisplay: string;
  registeredAddress: string | null;
  addressDisplay: string;
  companyNumber: string | null;
  vatNumber: string | null;
}

export const businessConfig: BusinessConfig = {
  brandName: "Colourpix Custom Packaging",
  tagline: "Premium custom packaging and printed boxes",
  email: "hello@colourpix.com",
  operatingHours: "Mon – Fri, 9:00am – 5:30pm (GMT)",
  coverage: "Bespoke production & delivery across the United Kingdom",

  // Telephone: Owner verification required for public telephone line.
  // Set to real UK phone number once approved by business owner (e.g., "0800 123 4567" or "+44 20 7946 0192").
  phone: null,
  phoneDisplay: "Direct consultation via email & enquiry form",

  // Physical Trading Address: Owner verification required for registered UK entity or operating facility.
  registeredAddress: null,
  addressDisplay: "UK Operations & Distribution (Consultation by appointment)",

  // Legal Registration: To be provided by business owner prior to full commercial trading
  companyNumber: null,
  vatNumber: null,
};
