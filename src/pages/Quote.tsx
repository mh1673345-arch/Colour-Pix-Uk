import Reveal from "../components/Reveal";
import QuoteForm from "../components/QuoteForm";

const perks = [
  { title: "No minimum headaches", desc: "Short runs and bulk orders both welcome." },
  { title: "Free design support", desc: "Our in-house designers refine your artwork at no extra cost." },
  { title: "Transparent pricing", desc: "Clear, itemised quotes with no hidden tooling fees." },
];

export default function Quote() {
  return (
    <div>
      <section className="border-b border-line bg-white">
        <div className="mx-auto max-w-7xl px-5 py-16 text-center lg:px-8">
          <Reveal>
            <p className="text-xs font-semibold uppercase tracking-wider text-accent-blue">Get Started</p>
            <h1 className="mx-auto mt-3 max-w-2xl font-display text-4xl font-semibold tracking-tight text-ink sm:text-5xl">
              Get your free custom packaging quote
            </h1>
            <p className="mx-auto mt-5 max-w-xl text-muted">
              Tell us a little about your project and a packaging specialist will follow up within one business day.
            </p>
          </Reveal>
        </div>
      </section>

      <section className="mx-auto max-w-5xl px-5 py-16 lg:px-8">
        <div className="mb-10 grid grid-cols-1 gap-6 sm:grid-cols-3">
          {perks.map((perk, idx) => (
            <Reveal key={perk.title} delay={idx * 0.08} className="rounded-2xl border border-line bg-white p-5 text-center">
              <p className="font-display text-base font-semibold text-ink">{perk.title}</p>
              <p className="mt-1.5 text-sm text-muted">{perk.desc}</p>
            </Reveal>
          ))}
        </div>
        <Reveal delay={0.15}>
          <QuoteForm />
        </Reveal>
      </section>
    </div>
  );
}
