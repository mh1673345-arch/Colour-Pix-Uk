import { Link } from "react-router-dom";
import { industries } from "../data/industries";
import { businessConfig } from "../config/business";

export default function Footer() {
  const featured = industries.slice(0, 10);

  return (
    <footer className="border-t border-line bg-white">
      <div className="mx-auto max-w-7xl px-5 py-14 lg:px-8">
        <div className="grid grid-cols-2 gap-10 md:grid-cols-4">
          <div className="col-span-2 md:col-span-1">
            <Link to="/" className="flex items-center gap-2 text-lg font-extrabold tracking-tight">
              <span className="flex h-9 w-9 items-center justify-center rounded-xl bg-ink text-white">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={2} strokeLinecap="round" strokeLinejoin="round">
                  <rect x="2" y="4" width="20" height="16" rx="2" />
                  <path d="M10 4v4" />
                  <path d="M2 10h20" />
                </svg>
              </span>
              <span className="font-display">
                Colour<span className="text-gradient">pix</span>
              </span>
            </Link>
            <p className="mt-4 max-w-xs text-sm leading-relaxed text-muted">
              Premium custom packaging, designed and printed for brands that care about every detail.
            </p>
          </div>

          <div>
            <p className="mb-4 text-xs font-semibold uppercase tracking-wider text-muted">Company</p>
            <ul className="space-y-2.5 text-sm text-ink-soft">
              <li><Link to="/" className="hover:text-accent-blue">Home</Link></li>
              <li><Link to="/products" className="hover:text-accent-blue">Products</Link></li>
              <li><Link to="/industries" className="hover:text-accent-blue">Industries</Link></li>
              <li><Link to="/about" className="hover:text-accent-blue">About</Link></li>
              <li><Link to="/contact" className="hover:text-accent-blue">Contact</Link></li>
              <li><Link to="/quote" className="hover:text-accent-blue">Get a Quote</Link></li>
            </ul>
          </div>

          <div>
            <p className="mb-4 text-xs font-semibold uppercase tracking-wider text-muted">Popular industries</p>
            <ul className="space-y-2.5 text-sm text-ink-soft">
              {featured.map((i) => (
                <li key={i.slug}>
                  <Link to={`/industries/${i.slug}`} className="hover:text-accent-blue">
                    {i.name}
                  </Link>
                </li>
              ))}
            </ul>
          </div>

          <div>
            <p className="mb-4 text-xs font-semibold uppercase tracking-wider text-muted">Get in touch</p>
            <ul className="space-y-2.5 text-sm text-ink-soft">
              <li>
                <a href={`mailto:${businessConfig.email}`} className="hover:text-accent-blue transition-colors">
                  {businessConfig.email}
                </a>
              </li>
              {businessConfig.phone ? (
                <li>
                  <a href={`tel:${businessConfig.phone}`} className="hover:text-accent-blue transition-colors">
                    {businessConfig.phone}
                  </a>
                </li>
              ) : (
                <li className="text-muted text-xs">
                  {businessConfig.coverage}
                </li>
              )}
              <li>{businessConfig.operatingHours}</li>
            </ul>
          </div>
        </div>

        <div className="mt-12 flex flex-col items-center justify-between gap-4 border-t border-line pt-8 text-xs text-muted md:flex-row">
          <p>© {new Date().getFullYear()} Colourpix Custom Packaging. All rights reserved.</p>
          <p className="flex items-center gap-1">
            Crafted with <span className="text-gradient font-semibold">care</span> for brands that stand out.
          </p>
        </div>
      </div>
    </footer>
  );
}
