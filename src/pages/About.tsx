import Reveal from "../components/Reveal";
import LazyImage from "../components/LazyImage";
import Button from "../components/Button";

const values = [
  { title: "Precision craftsmanship", desc: "Every die-line is engineered and quality-checked before it reaches the press." },
  { title: "Sustainable by default", desc: "FSC-certified board, soy-based inks and recyclable materials wherever possible." },
  { title: "Partnership, not transactions", desc: "Dedicated account specialists who know your brand, not just your order number." },
];

const team = [
  { name: "Maya Chen", role: "Head of Structural Design", image: "https://images.pexels.com/photos/7717254/pexels-photo-7717254.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=400&h=400" },
  { name: "David Osei", role: "Director of Production", image: "https://images.pexels.com/photos/14950779/pexels-photo-14950779.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=400&h=400" },
  { name: "Priya Patel", role: "VP of Client Success", image: "https://images.pexels.com/photos/38740728/pexels-photo-38740728.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=400&h=400" },
];

export default function About() {
  return (
    <div>
      <section className="border-b border-line bg-white">
        <div className="mx-auto grid max-w-7xl items-center gap-12 px-5 py-16 lg:grid-cols-2 lg:px-8 lg:py-20">
          <Reveal>
            <p className="text-xs font-semibold uppercase tracking-wider text-accent-blue">About Colourpix</p>
            <h1 className="mt-3 font-display text-4xl font-semibold tracking-tight text-ink sm:text-5xl">
              Packaging specialists obsessed with the details
            </h1>
            <p className="mt-5 leading-relaxed text-muted">
              For over 14 years, Colourpix has partnered with thousands of brands — from first-time founders to
              established retailers — to design, print and deliver packaging that protects products and tells their story.
              We combine structural engineering, premium print finishing and a genuinely helpful team to make custom
              packaging simple.
            </p>
            <div className="mt-8">
              <Button to="/quote" size="lg">
                <span>Start your project</span>
              </Button>
            </div>
          </Reveal>
          <Reveal delay={0.1}>
            <LazyImage
              src="https://images.pexels.com/photos/7180812/pexels-photo-7180812.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=1000"
              alt="Colourpix packaging design team collaborating in studio"
              priority
              aspect="aspect-[6/5]"
              className="rounded-3xl border border-line shadow-xl shadow-ink/10"
            />
          </Reveal>
        </div>
      </section>

      <section className="mx-auto max-w-7xl px-5 py-20 lg:px-8">
        <Reveal className="mx-auto max-w-2xl text-center">
          <h2 className="font-display text-3xl font-semibold tracking-tight text-ink">What we stand for</h2>
        </Reveal>
        <div className="mt-12 grid grid-cols-1 gap-6 sm:grid-cols-3">
          {values.map((value, idx) => (
            <Reveal key={value.title} delay={idx * 0.08} className="rounded-2xl border border-line bg-white p-6 transition-transform duration-300 hover:-translate-y-1 hover:shadow-lg">
              <h3 className="font-display text-lg font-semibold text-ink">{value.title}</h3>
              <p className="mt-2 text-sm leading-relaxed text-muted">{value.desc}</p>
            </Reveal>
          ))}
        </div>
      </section>

      <section className="border-t border-line bg-white">
        <div className="mx-auto max-w-7xl px-5 py-20 lg:px-8">
          <Reveal className="mx-auto max-w-2xl text-center">
            <h2 className="font-display text-3xl font-semibold tracking-tight text-ink">Meet a few of our team</h2>
          </Reveal>
          <div className="mt-12 grid grid-cols-1 gap-8 sm:grid-cols-3">
            {team.map((member, idx) => (
              <Reveal key={member.name} delay={idx * 0.08} className="text-center">
                <LazyImage src={member.image} alt={member.name} aspect="aspect-square" className="mx-auto w-40 rounded-full" />
                <p className="mt-4 font-display text-lg font-semibold text-ink">{member.name}</p>
                <p className="text-sm text-muted">{member.role}</p>
              </Reveal>
            ))}
          </div>
        </div>
      </section>
    </div>
  );
}
