import { Link } from "react-router-dom";
import type { Product } from "../data/products";
import LazyImage from "./LazyImage";

export default function ProductCard({ product, priority = false }: { product: Product; priority?: boolean }) {
  return (
    <div className="group flex flex-col justify-between overflow-hidden rounded-2xl border border-line bg-card shadow-sm transition-all duration-300 ease-out hover:-translate-y-1.5 hover:shadow-xl hover:shadow-ink/10">
      <div>
        <LazyImage src={product.image} alt={`${product.name} packaging mockup`} priority={priority} aspect="aspect-[4/3]" />
        <div className="p-6 pb-0">
          <h3 className="font-display text-xl font-semibold text-ink">{product.name}</h3>
          <p className="mt-2 text-sm leading-relaxed text-muted">{product.blurb}</p>
          <ul className="mt-4 space-y-2">
            {product.points.map((point) => (
              <li key={point} className="flex items-start gap-2 text-sm text-ink-soft">
                <span className="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-accent-gradient" />
                {point}
              </li>
            ))}
          </ul>
        </div>
      </div>
      <div className="p-6 pt-5">
        <Link
          to={`/quote?product=${product.slug}`}
          className="inline-flex w-full items-center justify-center gap-1.5 rounded-xl border border-line bg-white py-2.5 text-sm font-semibold text-ink transition-all duration-200 hover:border-transparent hover:bg-ink hover:text-white"
        >
          <span>Request Quote</span>
          <svg className="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={2}>
            <path d="M5 12h14M13 5l7 7-7 7" />
          </svg>
        </Link>
      </div>
    </div>
  );
}
