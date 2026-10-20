const img = (id: number, w = 1200, h = 900) =>
  `https://images.pexels.com/photos/${id}/pexels-photo-${id}.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=${w}&h=${h}`;

export type Product = {
  slug: string;
  name: string;
  blurb: string;
  image: string;
  points: string[];
};

export const products: Product[] = [
  {
    slug: "folding-cartons",
    name: "Folding Cartons",
    blurb: "Lightweight, fully-printed retail cartons for everyday products.",
    image: img(9594420),
    points: ["Full-colour offset & digital print", "Matte, gloss & soft-touch finish", "Low minimums, fast turnaround"],
  },
  {
    slug: "rigid-boxes",
    name: "Rigid Boxes",
    blurb: "Heavyweight, premium-feel boxes for luxury and gifting lines.",
    image: img(17109147),
    points: ["Magnetic, drawer & flip-top styles", "Fabric & leatherette wraps", "Custom foam & pulp inserts"],
  },
  {
    slug: "corrugated-mailers",
    name: "Corrugated Mailers",
    blurb: "Durable, brand-forward e-commerce shipping boxes.",
    image: img(4464887),
    points: ["Self-locking, tape-free assembly", "Drop-test engineered flutes", "Kerbside recyclable stock"],
  },
  {
    slug: "bags-pouches",
    name: "Bags & Pouches",
    blurb: "Flexible mylar and kraft pouches for food, CBD and retail.",
    image: img(4829069),
    points: ["Stand-up & flat pouch styles", "High-barrier, resealable film", "Matte, gloss & holographic finish"],
  },
  {
    slug: "retail-displays",
    name: "Retail Displays",
    blurb: "Counter and floor displays engineered to convert shoppers.",
    image: img(9660945),
    points: ["Counter, floor & pallet formats", "Easy pop-up assembly", "Full-colour brand wraps"],
  },
  {
    slug: "inserts-trays",
    name: "Inserts & Trays",
    blurb: "Precision-fit foam, card and pulp trays that protect product.",
    image: img(8015895),
    points: ["Die-cut & foam-moulded options", "Anti-static & ESD-safe liners", "Engineered for drop protection"],
  },
];
