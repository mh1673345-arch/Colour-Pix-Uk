import { Link } from "react-router-dom";
import Reveal from "../components/Reveal";
import LazyImage from "../components/LazyImage";
import Button from "../components/Button";
import IndustryCard from "../components/IndustryCard";
import ProductCard from "../components/ProductCard";
import { industries } from "../data/industries";
import { products } from "../data/products";

const stats = [
  { value: "14+", label: "Years in packaging" },
  { value: "6,000+", label: "Brands served" },
  { value: "48hr", label: "Design proof turnaround" },
  { value: "No", label: "Minimum order headaches" },
];

const steps = [
  { title: "Share your vision", desc: "Tell us about your product, industry and brand — we'll recommend the right structure and materials." },
  { title: "Free design proof", desc: "Our design team turns your brief into a print-ready digital mockup within 48 hours." },
  { title: "Production & QC", desc: "Precision die-cutting, printing and finishing with quality checks at every stage." },
  { title: "Fast, tracked delivery", desc: "Packaging arrives on time, every time, with real-time shipment tracking." },
];

export default function Home() {
  const featuredIndustries = industries.slice(0, 8);

  return (
    <div>
      {/* Hero */}
      <section className="relative overflow-hidden border-b border-line">
        <div className="mx-auto grid max-w-7xl items-center gap-12 px-5 py-16 sm:py-20 lg:grid-cols-2 lg:px-8 lg:py-28">
          <Reveal>
            <p className="mb-4 inline-flex items-center gap-2 rounded-full border border-line bg-white px-4 py-1.5 text-xs font-semibold uppercase tracking-wider text-muted">
              <span className="h-1.5 w-1.5 rounded-full bg-accent-gradient" />
              Custom Packaging, Done Right
            </p>
            <h1 className="font-display text-4xl font-semibold leading-[1.1] tracking-tight text-ink sm:text-5xl lg:text-6xl">
              Packaging that makes your product impossible to ignore
            </h1>
            <p className="mt-6 max-w-lg text-lg leading-relaxed text-muted">
              Colourpix designs, prints and ships premium custom boxes, mailers, bags and displays for 22+ industries —
              from first sketch to your warehouse door.
            </p>
            <div className="mt-8 flex flex-wrap items-center gap-4">
              <Button to="/quote" size="lg">
                <span>Get a Free Quote</span>
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={2}>
                  <path d="M5 12h14M13 5l7 7-7 7" />
                </svg>
              </Button>
              <Button to="/industries" variant="secondary" size="lg">
                <span>Browse Industries</span>
              </Button>
            </div>
            <div className="mt-12 grid grid-cols-2 gap-6 sm:grid-cols-4">
              {stats.map((s) => (
                <div key={s.label}>
                  <p className="font-display text-2xl font-semibold text-ink">{s.value}</p>
                  <p className="mt-1 text-xs text-muted">{s.label}</p>
                </div>
              ))}
            </div>
          </Reveal>

          <Reveal delay={0.1} className="relative">
            <div className="relative rounded-3xl border border-line bg-white p-3 shadow-2xl shadow-ink/10">
              <LazyImage
                src="https://images.pexels.com/photos/4464921/pexels-photo-4464921.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=1000"
                alt="Realistic custom packaging boxes mockup on marble surface"
                priority
                aspect="aspect-[6/5]"
                className="rounded-2xl"
              />
              <div className="absolute -bottom-6 -left-6 hidden rounded-2xl border border-line bg-white p-4 shadow-xl sm:block">
                <p className="text-xs font-semibold uppercase tracking-wider text-muted">Proof delivered</p>
                <p className="font-display text-xl font-semibold text-gradient">Within 48 hours</p>
              </div>
            </div>
            <div className="absolute -right-6 -top-6 hidden h-24 w-24 rounded-full bg-accent-gradient opacity-20 blur-2xl sm:block" />
          </Reveal>
        </div>
      </section>

      {/* Industries */}
      <section className="mx-auto max-w-7xl px-5 py-20 lg:px-8">
        <Reveal className="mx-auto max-w-2xl text-center">
          <p className="text-xs font-semibold uppercase tracking-wider text-accent-blue">Industries we serve</p>
          <h2 className="mt-3 font-display text-3xl font-semibold tracking-tight text-ink sm:text-4xl">
            One packaging partner for every product
          </h2>
          <p className="mt-4 text-muted">
            From cosmetics to cannabis, apparel to electronics — explore dedicated packaging solutions engineered for your category.
          </p>
        </Reveal>

        <div className="mt-12 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4">
          {featuredIndustries.map((industry, idx) => (
            <Reveal key={industry.slug} delay={(idx % 4) * 0.05}>
              <IndustryCard industry={industry} priority={idx < 4} />
            </Reveal>
          ))}
        </div>

        <div className="mt-10 text-center">
          <Button to="/industries" variant="secondary" size="lg">
            <span>View all 22 industries</span>
          </Button>
        </div>
      </section>

      {/* Products */}
      <section className="border-y border-line bg-white">
        <div className="mx-auto max-w-7xl px-5 py-20 lg:px-8">
          <Reveal className="mx-auto max-w-2xl text-center">
            <p className="text-xs font-semibold uppercase tracking-wider text-accent-blue">Product range</p>
            <h2 className="mt-3 font-display text-3xl font-semibold tracking-tight text-ink sm:text-4xl">
              Built for every structure and material
            </h2>
            <p className="mt-4 text-muted">
              Whatever your product needs, we engineer the structure, select the materials and finish it to brand.
            </p>
          </Reveal>

          <div className="mt-12 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
            {products.map((product, idx) => (
              <Reveal key={product.slug} delay={(idx % 3) * 0.08}>
                <ProductCard product={product} priority={idx < 3} />
              </Reveal>
            ))}
          </div>

          <div className="mt-10 text-center">
            <Button to="/products" variant="secondary" size="lg">
              <span>Explore all products</span>
            </Button>
          </div>
        </div>
      </section>

      {/* Process */}
      <section className="mx-auto max-w-7xl px-5 py-20 lg:px-8">
        <Reveal className="mx-auto max-w-2xl text-center">
          <p className="text-xs font-semibold uppercase tracking-wider text-accent-blue">How it works</p>
          <h2 className="mt-3 font-display text-3xl font-semibold tracking-tight text-ink sm:text-4xl">
            From brief to boxed in four simple steps
          </h2>
        </Reveal>

        <div className="mt-14 grid grid-cols-1 gap-10 sm:grid-cols-2 lg:grid-cols-4">
          {steps.map((step, idx) => (
            <Reveal key={step.title} delay={idx * 0.08} className="relative">
              <div className="flex h-11 w-11 items-center justify-center rounded-full bg-ink font-display text-lg font-semibold text-white">
                {idx + 1}
              </div>
              <h3 className="mt-5 font-display text-lg font-semibold text-ink">{step.title}</h3>
              <p className="mt-2 text-sm leading-relaxed text-muted">{step.desc}</p>
            </Reveal>
          ))}
        </div>
      </section>

      {/* CTA */}
      <section className="mx-auto max-w-7xl px-5 pb-24 lg:px-8">
        <Reveal>
          <div className="relative overflow-hidden rounded-3xl border border-line bg-ink px-8 py-16 text-center sm:px-16">
            <div className="absolute inset-0 bg-accent-gradient opacity-10" />
            <div className="relative">
              <h2 className="font-display text-3xl font-semibold tracking-tight text-white sm:text-4xl">
                Ready to design packaging your customers remember?
              </h2>
              <p className="mx-auto mt-4 max-w-xl text-white/70">
                Get a free, no-obligation quote today. Our packaging specialists respond within one business day.
              </p>
              <div className="mt-8 flex flex-wrap items-center justify-center gap-4">
                <Button to="/quote" size="lg">
                  <span>Get a Free Quote</span>
                </Button>
                <Link to="/contact" className="text-sm font-semibold text-white/80 underline-offset-4 hover:text-white hover:underline">
                  Or talk to our team →
                </Link>
              </div>
            </div>
          </div>
        </Reveal>
      </section>
    </div>
  );
}
