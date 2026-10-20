export type Industry = {
  slug: string;
  name: string;
  group: string;
  tagline: string;
  description: string;
  heroImage: string;
  galleryImages: string[];
  features: { title: string; desc: string }[];
  specs: string[];
};

const img = (id: number, w = 1200, h = 900) =>
  `https://images.pexels.com/photos/${id}/pexels-photo-${id}.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=${w}&h=${h}`;

export const industries: Industry[] = [
  {
    slug: "cosmetic-boxes",
    name: "Cosmetic Boxes",
    group: "Retail & Beauty",
    tagline: "Shelf-ready boxes that make beauty brands shine.",
    description:
      "From skincare serums to makeup palettes, our cosmetic boxes combine precise die-lines with premium finishes so your product looks as good as it performs — in-store and on social media.",
    heroImage: img(8015792),
    galleryImages: [img(8015485), img(8015878)],
    features: [
      { title: "Premium finishes", desc: "Soft-touch lamination, foil stamping and spot UV for a tactile unboxing moment." },
      { title: "Insert-ready", desc: "Custom foam and card inserts keep bottles, jars and compacts secure in transit." },
      { title: "Fast turnaround", desc: "Digital proofs within 24 hours, production in as little as 7 business days." },
    ],
    specs: ["Recyclable paperboard & rigid stock", "Matte / gloss / soft-touch lamination", "Foil, emboss & spot UV", "Window cut-outs available"],
  },
  {
    slug: "custom-apparel-boxes",
    name: "Custom Apparel Boxes",
    group: "Lifestyle & Retail",
    tagline: "Fold-worthy packaging for clothing & accessories brands.",
    description:
      "Give garments a boutique-quality presentation with sturdy apparel boxes, collapsible mailers and tissue-ready inserts designed around your sizing and fabric weight.",
    heroImage: img(9594421),
    galleryImages: [img(4464885), img(9594419)],
    features: [
      { title: "Garment-safe interiors", desc: "Tissue paper, poly liners and belly bands protect fabric from creasing." },
      { title: "Collapsible structures", desc: "Flat-ship, easy-assemble boxes that reduce storage and freight costs." },
      { title: "Full-wrap branding", desc: "Edge-to-edge CMYK printing turns every box into a brand touchpoint." },
    ],
    specs: ["Corrugated & rigid chipboard", "Collapsible rigid options", "Custom sizing by garment type", "Tissue, ribbon & sticker add-ons"],
  },
  {
    slug: "custom-bakery-boxes",
    name: "Custom Bakery Boxes",
    group: "Food & Beverage",
    tagline: "Food-safe boxes baked for freshness and visual appeal.",
    description:
      "Cupcakes, cakes, cookies and pastries deserve packaging that keeps them fresh and photogenic. Our bakery boxes use grease-resistant board with optional display windows.",
    heroImage: img(15807279),
    galleryImages: [img(7966082), img(15063294)],
    features: [
      { title: "Food-grade board", desc: "Grease and moisture-resistant stock certified for direct food contact." },
      { title: "Window options", desc: "PET or PLA display windows show off your bakes without extra plastic waste." },
      { title: "Locking tabs", desc: "Tuck-top and auto-lock bases for secure transport, no tape required." },
    ],
    specs: ["Grease-resistant kraft or SBS board", "Compostable window film options", "Cupcake inserts & dividers", "Sizes from single-serve to multi-tier"],
  },
  {
    slug: "custom-candle-boxes",
    name: "Custom Candle Boxes",
    group: "Lifestyle & Retail",
    tagline: "Protective, giftable packaging for candle makers.",
    description:
      "Glass jars and delicate wax pours need cushioning as much as beauty. We build snug-fit candle boxes with custom inserts that double as elegant gift presentation.",
    heroImage: img(7309497),
    galleryImages: [img(7233944), img(4041328)],
    features: [
      { title: "Snug-fit inserts", desc: "Die-cut cradles hold glass and tin vessels secure against breakage." },
      { title: "Scent-safe seals", desc: "Tight closures help contain fragrance until the box is opened." },
      { title: "Gift-ready finishes", desc: "Ribbon cut-outs, foil edging and sleeve options for seasonal lines." },
    ],
    specs: ["Rigid & folding carton options", "Foam, card or kraft inserts", "Foil, emboss & spot UV", "Multi-pack & single-unit sizing"],
  },
  {
    slug: "custom-cbd-boxes",
    name: "Custom CBD Boxes",
    group: "Specialty & Industrial",
    tagline: "Compliant, tamper-evident packaging for CBD brands.",
    description:
      "Build trust with child-resistant features, compliant labelling space and discreet, premium presentation for tinctures, edibles and topicals.",
    heroImage: img(12672328),
    galleryImages: [img(17605585), img(6958455)],
    features: [
      { title: "Compliance-ready", desc: "Dedicated panels for warnings, lab results and dosage information." },
      { title: "Tamper-evident seals", desc: "Optional security seals and child-resistant closures." },
      { title: "Discreet luxury", desc: "Matte finishes and minimal branding for a clinical, premium feel." },
    ],
    specs: ["Rigid & folding carton stock", "Child-resistant closure options", "Tamper-evident seal add-ons", "QR-ready panels for lab reports"],
  },
  {
    slug: "custom-cereal-boxes",
    name: "Custom Cereal Boxes",
    group: "Food & Beverage",
    tagline: "Bold, shelf-dominating boxes for breakfast brands.",
    description:
      "Stand out in a crowded aisle with vibrant, food-safe cereal cartons engineered for stacking strength and resealable freshness.",
    heroImage: img(7203976),
    galleryImages: [img(9603485), img(4464887)],
    features: [
      { title: "Stacking strength", desc: "Reinforced flutes keep boxes crisp through pallet stacking and shipping." },
      { title: "Resealable options", desc: "Inner liners and reclose tabs lock in freshness after opening." },
      { title: "Vivid shelf graphics", desc: "High-definition offset printing for standout retail shelf presence." },
    ],
    specs: ["SBS board with optional lamination", "Reclosable tab designs", "Inner poly liner compatible", "Standard & family sizing"],
  },
  {
    slug: "custom-display-boxes",
    name: "Custom Display Boxes",
    group: "Lifestyle & Retail",
    tagline: "Point-of-sale displays that sell while you sleep.",
    description:
      "Counter, floor and pallet displays engineered for easy retailer assembly and maximum shelf impact — built to match your brand system.",
    heroImage: img(9660945),
    galleryImages: [img(7427217), img(3912290)],
    features: [
      { title: "Retailer-friendly", desc: "Pop-up and easy-fold structures assemble in under a minute." },
      { title: "Structural strength", desc: "Engineered corrugated grades support heavier product loads." },
      { title: "Full brand wrap", desc: "High-impact graphics designed to convert at the point of sale." },
    ],
    specs: ["Counter, floor & pallet formats", "Single/double-wall corrugated", "Custom shelf & divider layouts", "Flat-pack shipping"],
  },
  {
    slug: "custom-food-boxes",
    name: "Custom Food Boxes",
    group: "Food & Beverage",
    tagline: "Food-safe packaging for restaurants, delis & brands.",
    description:
      "From takeout containers to grocery cartons, our food boxes meet food-contact safety standards while keeping your branding front and centre.",
    heroImage: img(12725398),
    galleryImages: [img(15063294), img(7203976)],
    features: [
      { title: "Food-contact safe", desc: "Certified coatings and board grades suitable for direct food contact." },
      { title: "Grease & moisture barriers", desc: "Options for hot, cold, wet and oily foods without leaks." },
      { title: "Compostable options", desc: "Kraft and PLA-lined choices for sustainability-led brands." },
    ],
    specs: ["Kraft, SBS & corrugated options", "Grease/moisture-resistant coatings", "Compostable liner available", "Leak-resistant locking bases"],
  },
  {
    slug: "custom-gable-boxes",
    name: "Custom Gable Boxes",
    group: "Lifestyle & Retail",
    tagline: "Handle-top boxes for gifting, food and favours.",
    description:
      "The classic barn-style gable box, reimagined with your branding — perfect for gift sets, party favours, lunch boxes and takeaway treats.",
    heroImage: img(7464264),
    galleryImages: [img(6169864), img(4397883)],
    features: [
      { title: "Built-in handle", desc: "Integrated carry handle removes the need for bags or extra packaging." },
      { title: "Easy self-assembly", desc: "Pre-scored folds pop into shape in seconds, no glue required." },
      { title: "Versatile sizing", desc: "From single-treat favours to full meal and gift-set formats." },
    ],
    specs: ["Kraft, white or printed board", "Pre-scored, flat-shipped", "Matte, gloss or soft-touch finish", "Custom window options"],
  },
  {
    slug: "custom-gift-boxes",
    name: "Custom Gift Boxes",
    group: "Retail & Beauty",
    tagline: "Unboxing moments worth sharing.",
    description:
      "Rigid lid-and-base, magnetic closure and collapsible gift boxes finished with ribbon, foil and custom inserts for an elevated gifting experience.",
    heroImage: img(13975271),
    galleryImages: [img(4397883), img(4464917)],
    features: [
      { title: "Premium structures", desc: "Lid-and-base, magnetic-flap and drawer-style rigid formats." },
      { title: "Custom inserts", desc: "Foam, card and velvet inserts tailored to your product shape." },
      { title: "Seasonal flexibility", desc: "Quick-turn short runs for seasonal and limited-edition gift lines." },
    ],
    specs: ["Rigid, folding & collapsible formats", "Ribbon, foil & emboss detailing", "Custom insert engineering", "Low minimums for seasonal runs"],
  },
  {
    slug: "custom-mailer-boxes",
    name: "Custom Mailer Boxes",
    group: "Specialty & Industrial",
    tagline: "E-commerce packaging built to survive the journey.",
    description:
      "Self-locking corrugated mailers designed for drop-test durability, brand-forward unboxing and kerbside recyclability.",
    heroImage: img(4464887),
    galleryImages: [img(6347512), img(9594428)],
    features: [
      { title: "Self-locking tabs", desc: "Tape-free assembly that still resists crushing and tampering." },
      { title: "Drop-test engineered", desc: "Flute profiles chosen for your product weight and shipping distance." },
      { title: "Branded interiors", desc: "Interior printing and tissue for a premium reveal moment." },
    ],
    specs: ["E-flute, B-flute & double-wall", "Self-locking, tape-free design", "Interior + exterior printing", "Curbside recyclable stock"],
  },
  {
    slug: "custom-mylar-bags",
    name: "Custom Mylar Bags",
    group: "Food & Beverage",
    tagline: "High-barrier pouches for freshness-critical products.",
    description:
      "Stand-up, flat and child-resistant mylar bags with matte, gloss or holographic finishes — built to lock in freshness and lock out light and moisture.",
    heroImage: img(4829069),
    galleryImages: [img(8015878), img(17605585)],
    features: [
      { title: "High-barrier film", desc: "Blocks light, oxygen and moisture to extend shelf life." },
      { title: "Resealable zippers", desc: "Press-to-close or child-resistant zip options available." },
      { title: "Statement finishes", desc: "Matte, gloss, holographic and spot-gloss printing options." },
    ],
    specs: ["Stand-up, flat & 3-side-seal styles", "Resealable / child-resistant zips", "Matte, gloss & holographic finishes", "Food & CR-compliant options"],
  },
  {
    slug: "custom-pharma-boxes",
    name: "Custom Pharma Boxes",
    group: "Specialty & Industrial",
    tagline: "Precision packaging for pharmaceutical & health products.",
    description:
      "Tamper-evident, compliance-ready cartons with space for dosage information, batch coding and tactile accessibility features.",
    heroImage: img(33394283),
    galleryImages: [img(35285858), img(8015792)],
    features: [
      { title: "Tamper-evident seals", desc: "Security features that signal an unopened, trustworthy product." },
      { title: "Compliance layout", desc: "Pre-designed panels for dosage, warnings and batch/lot coding." },
      { title: "Precision die-lines", desc: "Tight-tolerance folds that hold blister packs and vials securely." },
    ],
    specs: ["Pharma-grade SBS board", "Tamper-evident & CR options", "Braille/tactile printing available", "Serialisation-ready layouts"],
  },
  {
    slug: "custom-printed-pizza-boxes",
    name: "Custom Printed Pizza Boxes",
    group: "Food & Beverage",
    tagline: "Hot, fresh branding that travels well.",
    description:
      "Grease-resistant corrugated pizza boxes with vented or solid lids, sized for every pie and printed edge-to-edge with your branding.",
    heroImage: img(29336191),
    galleryImages: [img(8165432), img(12725398)],
    features: [
      { title: "Grease-resistant liners", desc: "Keeps boxes crisp and clean through delivery and pickup." },
      { title: "Heat-retention flutes", desc: "Corrugated structure helps hold heat longer on the way to the table." },
      { title: "Vented lid options", desc: "Steam-release vents to keep crusts from going soggy." },
    ],
    specs: ["E-flute corrugated board", "Grease-resistant coating", "Vented or solid lid options", "Sizes 6\" to 20\""],
  },
  {
    slug: "custom-rigid-packaging",
    name: "Custom Rigid Packaging",
    group: "Specialty & Industrial",
    tagline: "The gold standard in premium presentation.",
    description:
      "Dense, luxurious rigid boxes for electronics, spirits, beauty and gifting lines that demand a heavyweight, high-end unboxing experience.",
    heroImage: img(15757520),
    galleryImages: [img(17109147), img(13975271)],
    features: [
      { title: "Heavyweight board", desc: "1.5-3mm greyboard wrapped in your choice of paper, fabric or leatherette." },
      { title: "Magnetic & drawer styles", desc: "Flip-top, magnetic-closure and slide-drawer formats available." },
      { title: "Engineered inserts", desc: "Foam, pulp and velvet trays contour precisely to your product." },
    ],
    specs: ["1.5-3mm rigid greyboard", "Paper, fabric & leatherette wraps", "Magnetic, drawer & flip-top styles", "Custom foam/pulp inserts"],
  },
  {
    slug: "custom-soap-boxes",
    name: "Custom Soap Boxes",
    group: "Retail & Beauty",
    tagline: "Natural, eco-forward packaging for handmade soaps.",
    description:
      "Kraft and recycled board soap boxes with sleeve, tuck and window styles built for bar soaps, bath bombs and handmade cosmetics.",
    heroImage: img(6366358),
    galleryImages: [img(3940337), img(8015485)],
    features: [
      { title: "Eco-forward stock", desc: "Recycled kraft and FSC-certified board options." },
      { title: "Sleeve & tuck styles", desc: "Fast-assembly structures ideal for handmade and small-batch soap." },
      { title: "Window cut-outs", desc: "Let the natural texture and colour of your soap show through." },
    ],
    specs: ["Recycled kraft or SBS board", "Sleeve, tuck-end & window styles", "Soy or water-based inks", "Low minimum order quantities"],
  },
  {
    slug: "custom-tuck-boxes",
    name: "Custom Tuck Boxes",
    group: "Lifestyle & Retail",
    tagline: "Versatile, affordable packaging for everyday products.",
    description:
      "Reverse-tuck, straight-tuck and auto-lock bottom boxes — a reliable, economical workhorse for supplements, small goods and accessories.",
    heroImage: img(8015895),
    galleryImages: [img(9594428), img(8015792)],
    features: [
      { title: "Fast assembly", desc: "Auto-lock bottoms and tuck flaps assemble in seconds on the line." },
      { title: "Cost-efficient", desc: "Material-efficient die-lines keep per-unit costs low at scale." },
      { title: "Fully customisable", desc: "Any size, any finish — from matte kraft to glossy full colour." },
    ],
    specs: ["SBS, kraft or recycled board", "Reverse-tuck & auto-lock styles", "Any size, full customisation", "Matte, gloss & soft-touch finishes"],
  },
  {
    slug: "electronics-packaging",
    name: "Electronics Packaging",
    group: "Specialty & Industrial",
    tagline: "Protective, premium packaging for gadgets & devices.",
    description:
      "Anti-static, shock-absorbing inserts paired with rigid or corrugated outer boxes for a premium tech unboxing experience that protects what's inside.",
    heroImage: img(2942361),
    galleryImages: [img(10343717), img(9660945)],
    features: [
      { title: "Shock-absorbing inserts", desc: "Foam, pulp and moulded fibre trays cradle delicate components." },
      { title: "Anti-static options", desc: "ESD-safe liners and bags protect sensitive circuitry." },
      { title: "Premium unboxing", desc: "Magnetic-close rigid boxes that mirror flagship tech brands." },
    ],
    specs: ["Rigid & telescoping box styles", "Moulded fibre or foam inserts", "ESD-safe liner options", "Cable & accessory compartments"],
  },
  {
    slug: "luxury-packaging",
    name: "Luxury Packaging",
    group: "Retail & Beauty",
    tagline: "Where craftsmanship meets brand prestige.",
    description:
      "Hand-finished rigid boxes, fabric wraps, debossed leatherette and metallic foils for brands that need packaging to feel as premium as the product.",
    heroImage: img(31452056),
    galleryImages: [img(38053190), img(27818304)],
    features: [
      { title: "Hand-finished details", desc: "Hot-foil, deboss, letterpress and hand-tied ribbon finishing." },
      { title: "Premium materials", desc: "Fabric, leatherette, specialty papers and metallic substrates." },
      { title: "Bespoke structures", desc: "Fully custom engineering for one-of-a-kind brand experiences." },
    ],
    specs: ["Rigid board, fabric & leatherette", "Foil, deboss & letterpress", "Hand-finishing & ribbon detailing", "Bespoke structural engineering"],
  },
  {
    slug: "personalised-packaging",
    name: "Personalised Packaging",
    group: "Retail & Beauty",
    tagline: "Made-to-order packaging for every name, every occasion.",
    description:
      "Variable-data printing and short-run digital production make it easy to personalise boxes by name, date or design — perfect for subscription and gifting brands.",
    heroImage: img(4464881),
    galleryImages: [img(27818304), img(13975271)],
    features: [
      { title: "Variable data printing", desc: "Unique names, numbers or messages on every single box." },
      { title: "Short-run friendly", desc: "Digital print runs economically from as few as 50 units." },
      { title: "Occasion-ready", desc: "Templates for birthdays, weddings, subscriptions and corporate gifting." },
    ],
    specs: ["Digital variable-data printing", "Low minimum quantities", "Rigid & folding carton formats", "Rapid proofing & turnaround"],
  },
  {
    slug: "toy-packaging",
    name: "Toy Packaging",
    group: "Lifestyle & Retail",
    tagline: "Playful, safe and compliant packaging for toy brands.",
    description:
      "Vivid, durable packaging with child-safety compliance built in — from window boxes to blister cards and collectible display cartons.",
    heroImage: img(18864022),
    galleryImages: [img(4887257), img(9660945)],
    features: [
      { title: "Child-safety compliant", desc: "Rounded corners, safe closures and compliant warning labelling." },
      { title: "Window & blister styles", desc: "Showcase the product while keeping it secure for retail display." },
      { title: "Vivid, durable print", desc: "Bright, scuff-resistant printing built for high shelf traffic." },
    ],
    specs: ["Corrugated & folding carton stock", "Window & blister-ready die-lines", "Child-safety compliant finishing", "Collector-grade print quality"],
  },
  {
    slug: "vape-boxes",
    name: "Vape Boxes",
    group: "Specialty & Industrial",
    tagline: "Compliant, tamper-evident packaging for vape brands.",
    description:
      "Child-resistant, tamper-evident boxes for e-liquids, devices and pods — built with compliance labelling space and premium shelf presence.",
    heroImage: img(6958455),
    galleryImages: [img(4829069), img(17605585)],
    features: [
      { title: "Tamper-evident seals", desc: "Security seals and CR closures for compliant retail sale." },
      { title: "Compliance panels", desc: "Dedicated space for warnings, nicotine content and batch codes." },
      { title: "Premium shelf presence", desc: "Foil, soft-touch and spot UV finishes that stand out behind the counter." },
    ],
    specs: ["Rigid & folding carton board", "Child-resistant / tamper-evident", "Foil & soft-touch finishing", "Compliance-ready layouts"],
  },
];

export const industryGroups = Array.from(new Set(industries.map((i) => i.group)));

export const getIndustry = (slug: string) => industries.find((i) => i.slug === slug);
