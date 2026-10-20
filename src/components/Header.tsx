import { useEffect, useRef, useState } from "react";
import { Link, NavLink, useLocation } from "react-router-dom";
import { AnimatePresence, motion, useReducedMotion } from "framer-motion";
import { industries, industryGroups } from "../data/industries";
import { cn } from "../utils/cn";
import Button from "./Button";

const navLinkClass = ({ isActive }: { isActive: boolean }) =>
  cn(
    "relative px-1 py-2 text-sm font-medium transition-colors duration-200",
    isActive ? "text-ink" : "text-ink-soft hover:text-ink"
  );

export default function Header() {
  const [menuOpen, setMenuOpen] = useState(false);
  const [mobileOpen, setMobileOpen] = useState(false);
  const closeTimeout = useRef<ReturnType<typeof setTimeout> | null>(null);
  const location = useLocation();
  const prefersReducedMotion = useReducedMotion();

  useEffect(() => {
    setMenuOpen(false);
    setMobileOpen(false);
  }, [location.pathname]);

  useEffect(() => {
    const handleKeyDown = (e: KeyboardEvent) => {
      if (e.key === "Escape") {
        setMenuOpen(false);
        setMobileOpen(false);
      }
    };
    window.addEventListener("keydown", handleKeyDown);
    return () => window.removeEventListener("keydown", handleKeyDown);
  }, []);

  const openMenu = () => {
    if (closeTimeout.current) clearTimeout(closeTimeout.current);
    setMenuOpen(true);
  };
  const scheduleClose = () => {
    closeTimeout.current = setTimeout(() => setMenuOpen(false), 150);
  };

  return (
    <header className="sticky top-0 z-50 border-b border-line/70 bg-paper/90 backdrop-blur supports-[backdrop-filter]:bg-paper/70">
      <div className="mx-auto flex h-18 max-w-7xl items-center justify-between gap-6 px-5 py-3 lg:px-8">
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

        <nav className="hidden items-center gap-7 lg:flex">
          <NavLink to="/" className={navLinkClass} end>
            Home
          </NavLink>
          <NavLink to="/products" className={navLinkClass}>
            Products
          </NavLink>

          <div
            className="relative"
            onMouseEnter={openMenu}
            onMouseLeave={scheduleClose}
          >
            <button
              className={cn(
                "flex items-center gap-1 px-1 py-2 text-sm font-medium transition-colors duration-200",
                menuOpen || location.pathname.startsWith("/industries") ? "text-ink" : "text-ink-soft hover:text-ink"
              )}
              onClick={() => setMenuOpen((v) => !v)}
              aria-expanded={menuOpen}
              aria-haspopup="true"
              aria-controls="industries-megamenu"
            >
              Industries
              <svg
                className={cn("h-3.5 w-3.5 transition-transform duration-300", menuOpen && "rotate-180")}
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                strokeWidth={2}
              >
                <path d="m6 9 6 6 6-6" />
              </svg>
            </button>

            <AnimatePresence>
              {menuOpen && (
                <motion.div
                  id="industries-megamenu"
                  initial={{ opacity: 0, y: prefersReducedMotion ? 0 : -8 }}
                  animate={{ opacity: 1, y: 0 }}
                  exit={{ opacity: 0, y: prefersReducedMotion ? 0 : -8 }}
                  transition={{ duration: 0.2, ease: [0.22, 1, 0.36, 1] }}
                  className="fixed inset-x-0 top-[72px] z-40 border-b border-line bg-white shadow-xl shadow-ink/5"
                >
                  <div className="mx-auto grid max-w-7xl grid-cols-4 gap-8 px-8 py-10">
                    {industryGroups.map((group) => (
                      <div key={group}>
                        <p className="mb-3 text-xs font-semibold uppercase tracking-wider text-muted">{group}</p>
                        <ul className="space-y-2.5">
                          {industries
                            .filter((i) => i.group === group)
                            .map((i) => (
                              <li key={i.slug}>
                                <Link
                                  to={`/industries/${i.slug}`}
                                  onClick={() => setMenuOpen(false)}
                                  className="text-sm text-ink-soft transition-colors duration-200 hover:text-accent-blue"
                                >
                                  {i.name}
                                </Link>
                              </li>
                            ))}
                        </ul>
                      </div>
                    ))}
                  </div>
                  <div className="border-t border-line bg-paper-dim/60 px-8 py-4">
                    <div className="mx-auto flex max-w-7xl items-center justify-between">
                      <p className="text-sm text-muted">Don't see your industry? We build custom packaging for any product.</p>
                      <Link
                        to="/industries"
                        onClick={() => setMenuOpen(false)}
                        className="text-sm font-semibold text-ink hover:text-accent-blue"
                      >
                        View all industries →
                      </Link>
                    </div>
                  </div>
                </motion.div>
              )}
            </AnimatePresence>
          </div>

          <NavLink to="/about" className={navLinkClass}>
            About
          </NavLink>
          <NavLink to="/contact" className={navLinkClass}>
            Contact
          </NavLink>
        </nav>

        <div className="hidden items-center gap-3 lg:flex">
          <Button to="/quote" size="sm">
            <span>Get a Free Quote</span>
          </Button>
        </div>

        <button
          className="flex h-10 w-10 items-center justify-center rounded-full border border-line lg:hidden"
          onClick={() => setMobileOpen((v) => !v)}
          aria-label="Toggle menu"
          aria-expanded={mobileOpen}
          aria-controls="mobile-navigation"
        >
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={2} strokeLinecap="round">
            {mobileOpen ? <path d="M6 6l12 12M18 6 6 18" /> : <path d="M3 6h18M3 12h18M3 18h18" />}
          </svg>
        </button>
      </div>

      <AnimatePresence>
        {mobileOpen && (
          <motion.div
            id="mobile-navigation"
            role="region"
            aria-label="Mobile Navigation"
            initial={{ height: 0, opacity: 0 }}
            animate={{ height: "auto", opacity: 1 }}
            exit={{ height: 0, opacity: 0 }}
            transition={{ duration: 0.25, ease: [0.22, 1, 0.36, 1] }}
            className="overflow-hidden border-t border-line bg-white lg:hidden"
          >
            <div className="space-y-4 px-5 py-5" onClick={() => setMobileOpen(false)}>
              <Link to="/" className="block text-sm font-medium text-ink">
                Home
              </Link>
              <Link to="/products" className="block text-sm font-medium text-ink">
                Products
              </Link>
              <Link to="/industries" className="block text-sm font-medium text-ink">
                Industries
              </Link>
              <div className="grid grid-cols-2 gap-x-4 gap-y-2 border-l border-line pl-3">
                {industries.map((i) => (
                  <Link key={i.slug} to={`/industries/${i.slug}`} className="text-xs text-ink-soft hover:text-accent-blue">
                    {i.name}
                  </Link>
                ))}
              </div>
              <Link to="/about" className="block text-sm font-medium text-ink">
                About
              </Link>
              <Link to="/contact" className="block text-sm font-medium text-ink">
                Contact
              </Link>
              <Button to="/quote" className="w-full">
                <span>Get a Free Quote</span>
              </Button>
            </div>
          </motion.div>
        )}
      </AnimatePresence>
    </header>
  );
}
