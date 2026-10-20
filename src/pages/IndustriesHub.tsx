import { useMemo, useState } from "react";
import Reveal from "../components/Reveal";
import IndustryCard from "../components/IndustryCard";
import { industries, industryGroups } from "../data/industries";
import { cn } from "../utils/cn";

export default function IndustriesHub() {
  const [activeGroup, setActiveGroup] = useState<string>("All");

  const filtered = useMemo(
    () => (activeGroup === "All" ? industries : industries.filter((i) => i.group === activeGroup)),
    [activeGroup]
  );

  return (
    <div>
      <section className="border-b border-line bg-white">
        <div className="mx-auto max-w-7xl px-5 py-16 text-center lg:px-8">
          <Reveal>
            <p className="text-xs font-semibold uppercase tracking-wider text-accent-blue">Industries</p>
            <h1 className="mx-auto mt-3 max-w-3xl font-display text-4xl font-semibold tracking-tight text-ink sm:text-5xl">
              Packaging expertise across 22 industries
            </h1>
            <p className="mx-auto mt-5 max-w-2xl text-muted">
              Every category has its own compliance, protection and presentation needs. Explore our dedicated solutions,
              or get in touch if your industry isn't listed — we build custom packaging for any product.
            </p>
          </Reveal>
        </div>
      </section>

      <section className="mx-auto max-w-7xl px-5 py-12 lg:px-8">
        <h2 className="sr-only">Explore Industries by Category</h2>
        <Reveal className="flex flex-wrap items-center justify-center gap-2.5">
          {["All", ...industryGroups].map((group) => (
            <button
              key={group}
              type="button"
              aria-pressed={activeGroup === group}
              onClick={() => setActiveGroup(group)}
              className={cn(
                "rounded-full border px-4 py-2 text-sm font-medium transition-all duration-300",
                "focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent-blue focus-visible:ring-offset-2",
                activeGroup === group
                  ? "border-transparent bg-ink text-white shadow-md"
                  : "border-line bg-white text-ink-soft hover:border-accent-blue/40 hover:text-ink"
              )}
            >
              {group}
            </button>
          ))}
        </Reveal>

        <div className="mt-10 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4">
          {filtered.map((industry, idx) => (
            <Reveal key={industry.slug} delay={(idx % 4) * 0.05}>
              <IndustryCard industry={industry} priority={idx < 4} />
            </Reveal>
          ))}
        </div>
      </section>
    </div>
  );
}
