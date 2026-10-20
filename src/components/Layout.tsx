import { useEffect } from "react";
import { AnimatePresence } from "framer-motion";
import { Outlet, useLocation } from "react-router-dom";
import Header from "./Header";
import Footer from "./Footer";
import PageTransition from "./PageTransition";
import { getIndustry } from "../data/industries";

export default function Layout() {
  const location = useLocation();

  useEffect(() => {
    window.scrollTo({ top: 0, behavior: "instant" as ScrollBehavior });

    // Set unique page title for WCAG 2.4.2 accessibility and SEO
    const path = location.pathname;
    if (path === "/") {
      document.title = "Colourpix | Premium Custom Packaging & Printed Boxes (UK)";
    } else if (path === "/products") {
      document.title = "Bespoke Packaging Products & Box Formats | Colourpix";
    } else if (path === "/industries") {
      document.title = "Packaging by Industry (22 Categories) | Colourpix";
    } else if (path.startsWith("/industries/")) {
      const slug = path.replace("/industries/", "");
      const industry = getIndustry(slug);
      document.title = industry ? `${industry.name} Packaging | Colourpix UK` : "Industry Packaging | Colourpix";
    } else if (path === "/quote") {
      document.title = "Get a Free Custom Packaging Quote | Colourpix";
    } else if (path === "/about") {
      document.title = "About Colourpix | UK Custom Packaging Specialists";
    } else if (path === "/contact") {
      document.title = "Contact Colourpix | UK Packaging Enquiries";
    } else {
      document.title = "Page Not Found (404) | Colourpix";
    }
  }, [location.pathname]);

  return (
    <div className="flex min-h-screen flex-col bg-paper text-ink">
      <a
        href="#main-content"
        className="sr-only focus:not-sr-only focus:fixed focus:top-4 focus:left-4 focus:z-[100] focus:rounded-xl focus:bg-ink focus:px-4 focus:py-2.5 focus:text-sm focus:font-semibold focus:text-white focus:shadow-xl focus:outline-none focus:ring-2 focus:ring-accent-blue"
      >
        Skip to main content
      </a>
      <Header />
      <main id="main-content" tabIndex={-1} className="flex-1 outline-none">
        <AnimatePresence mode="wait" initial={false}>
          <PageTransition key={location.pathname}>
            <Outlet />
          </PageTransition>
        </AnimatePresence>
      </main>
      <Footer />
    </div>
  );
}
