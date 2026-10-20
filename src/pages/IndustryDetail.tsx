import { Navigate, useParams } from "react-router-dom";
import Reveal from "../components/Reveal";
import LazyImage from "../components/LazyImage";
import Button from "../components/Button";
import IndustryCard from "../components/IndustryCard";
import QuoteForm from "../components/QuoteForm";
import { getIndustry, industries } from "../data/industries";

export default function IndustryDetail() {
  const { slug } = useParams();
  const industry = getIndustry(slug ?? "");

  if (!industry) return <Navigate to="/industries" replace />;

  const related = industries.filter((i) => i.group === industry.group && i.slug !== industry.slug).slice(0, 4);

  return (
    <div>
      <section className="border-b border-line bg-white">
        <div className="mx-auto grid max-w-7xl items-center gap-12 px-5 py-16 lg:grid-cols-2 lg:px-8 lg:py-20">
          <Reveal>
            <p className="text-xs font-semibold uppercase tracking-wider text-accent-blue">{industry.group}</p>
            <h1 className="mt-3 font-display text-4xl font-semibold tracking-tight text-ink sm:text-5xl">
              {industry.name}
            </h1>
            <p className="mt-4 text-lg text-muted">{industry.tagline}</p>
            <p className="mt-5 leading-relaxed text-ink-soft">{industry.description}</p>
            <div className="mt-8 flex flex-wrap gap-4">
              <Button to={`/quote?industry=${industry.slug}`} size="lg">
                <span>Get a Free Quote</span>
              </Button>
              <Button to="/industries" variant="secondary" size="lg">
                <span>All Industries</span>
              </Button>
            </div>
          </Reveal>
          <Reveal delay={0.1}>
            <div className="overflow-hidden rounded-3xl border border-line shadow-xl shadow-ink/10">
              <LazyImage src={industry.heroImage} alt={`${industry.name} realistic packaging mockup`} priority aspect="aspect-[6/5]" />
            </div>
          </Reveal>
        </div>
      </section>

      <section className="mx-auto max-w-7xl px-5 py-16 lg:px-8">
        <Reveal className="mx-auto max-w-2xl text-center">
          <h2 className="font-display text-3xl font-semibold tracking-tight text-ink">Why brands choose us for {industry.name.toLowerCase()}</h2>
        </Reveal>
        <div className="mt-12 grid grid-cols-1 gap-6 sm:grid-cols-3">
          {industry.features.map((feature, idx) => (
            <Reveal key={feature.title} delay={idx * 0.08} className="rounded-2xl border border-line bg-white p-6 transition-transform duration-300 hover:-translate-y-1 hover:shadow-lg">
              <div className="flex h-10 w-10 items-center justify-center rounded-full bg-accent-gradient text-sm font-bold text-white">
                {idx + 1}
              </div>
              <h3 className="mt-4 font-display text-lg font-semibold text-ink">{feature.title}</h3>
              <p className="mt-2 text-sm leading-relaxed text-muted">{feature.desc}</p>
            </Reveal>
          ))}
        </div>
      </section>

      <section className="border-y border-line bg-white">
        <div className="mx-auto grid max-w-7xl gap-10 px-5 py-16 lg:grid-cols-2 lg:px-8">
          <Reveal className="grid grid-cols-2 gap-4">
            {industry.galleryImages.map((src, idx) => (
              <LazyImage key={src} src={src} alt={`${industry.name} mockup ${idx + 1}`} aspect="aspect-square" className="rounded-2xl" />
            ))}
          </Reveal>
          <Reveal delay={0.1}>
            <p className="text-xs font-semibold uppercase tracking-wider text-accent-blue">Specifications</p>
            <h2 className="mt-3 font-display text-3xl font-semibold tracking-tight text-ink">Materials & finishing options</h2>
            <ul className="mt-6 space-y-3">
              {industry.specs.map((spec) => (
                <li key={spec} className="flex items-start gap-3 text-ink-soft">
                  <span className="mt-1 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-accent-gradient">
                    <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="white" strokeWidth={3} strokeLinecap="round" strokeLinejoin="round">
                      <path d="M20 6 9 17l-5-5" />
                    </svg>
                  </span>
                  {spec}
                </li>
              ))}
            </ul>
          </Reveal>
        </div>
      </section>

      <section className="mx-auto max-w-5xl px-5 py-20 lg:px-8">
        <Reveal className="mb-10 text-center">
          <p className="text-xs font-semibold uppercase tracking-wider text-accent-blue">Request a quote</p>
          <h2 className="mt-3 font-display text-3xl font-semibold tracking-tight text-ink">
            Get custom {industry.name.toLowerCase()} pricing
          </h2>
          <p className="mx-auto mt-3 max-w-xl text-muted">Fill in a few details and our team will send a tailored quote within one business day.</p>
        </Reveal>
        <Reveal delay={0.1}>
          <QuoteForm defaultIndustry={industry.slug} />
        </Reveal>
      </section>

      {related.length > 0 && (
        <section className="border-t border-line bg-white">
          <div className="mx-auto max-w-7xl px-5 py-16 lg:px-8">
            <Reveal className="mb-10 text-center">
              <h2 className="font-display text-3xl font-semibold tracking-tight text-ink">Related industries</h2>
            </Reveal>
            <div className="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4">
              {related.map((item, idx) => (
                <Reveal key={item.slug} delay={idx * 0.08}>
                  <IndustryCard industry={item} />
                </Reveal>
              ))}
            </div>
          </div>
        </section>
      )}
    </div>
  );
}
