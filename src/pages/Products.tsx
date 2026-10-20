import Reveal from "../components/Reveal";
import Button from "../components/Button";
import ProductCard from "../components/ProductCard";
import { products } from "../data/products";

export default function Products() {
  return (
    <div>
      <section className="border-b border-line bg-white">
        <div className="mx-auto max-w-7xl px-5 py-16 text-center lg:px-8">
          <Reveal>
            <p className="text-xs font-semibold uppercase tracking-wider text-accent-blue">Our Products</p>
            <h1 className="mx-auto mt-3 max-w-3xl font-display text-4xl font-semibold tracking-tight text-ink sm:text-5xl">
              Packaging structures for every product, material and budget
            </h1>
            <p className="mx-auto mt-5 max-w-2xl text-muted">
              Six core packaging formats, fully customisable in size, material and finish — engineered and printed in-house
              from concept to delivery.
            </p>
          </Reveal>
        </div>
      </section>

      <section className="mx-auto max-w-7xl px-5 py-16 lg:px-8">
        <h2 className="sr-only">Our Packaging Formats</h2>
        <div className="grid grid-cols-1 gap-8 sm:grid-cols-2 lg:grid-cols-3">
          {products.map((product, idx) => (
            <Reveal key={product.slug} delay={(idx % 3) * 0.08}>
              <ProductCard product={product} priority={idx < 3} />
            </Reveal>
          ))}
        </div>
      </section>

      <section className="border-t border-line bg-white">
        <div className="mx-auto max-w-5xl px-5 py-16 text-center lg:px-8">
          <Reveal>
            <h2 className="font-display text-3xl font-semibold tracking-tight text-ink">
              Not sure which format fits your product?
            </h2>
            <p className="mx-auto mt-4 max-w-xl text-muted">
              Tell us about your product dimensions, industry and volume — we'll recommend the ideal structure and materials, free of charge.
            </p>
            <div className="mt-8">
              <Button to="/quote" size="lg">
                <span>Get a Free Quote</span>
              </Button>
            </div>
          </Reveal>
        </div>
      </section>
    </div>
  );
}
