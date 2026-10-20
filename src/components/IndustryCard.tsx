import { Link } from "react-router-dom";
import type { Industry } from "../data/industries";
import LazyImage from "./LazyImage";

export default function IndustryCard({ industry, priority = false }: { industry: Industry; priority?: boolean }) {
  return (
    <Link
      to={`/industries/${industry.slug}`}
      className="group block overflow-hidden rounded-2xl border border-line bg-card shadow-sm transition-all duration-300 ease-out hover:-translate-y-1.5 hover:border-transparent hover:shadow-xl hover:shadow-ink/10"
    >
      <div className="relative">
        <LazyImage src={industry.heroImage} alt={`${industry.name} packaging mockup`} priority={priority} aspect="aspect-[4/3]" />
        <div className="pointer-events-none absolute inset-0 bg-gradient-to-t from-black/30 via-transparent to-transparent opacity-0 transition-opacity duration-300 group-hover:opacity-100" />
      </div>
      <div className="p-5">
        <h3 className="font-display text-lg font-semibold text-ink">{industry.name}</h3>
        <p className="mt-1.5 text-sm leading-relaxed text-muted">{industry.tagline}</p>
        <span className="mt-3 inline-flex items-center gap-1.5 text-sm font-semibold text-ink transition-colors duration-200 group-hover:text-gradient">
          Explore
          <svg className="h-3.5 w-3.5 transition-transform duration-300 group-hover:translate-x-1" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={2}>
            <path d="M5 12h14M13 5l7 7-7 7" />
          </svg>
        </span>
      </div>
    </Link>
  );
}
