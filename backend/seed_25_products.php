<?php
/**
 * NEO / MOTORS - 25 Authentic Diecast Cars Seeder
 * Seeds the 3 canonical cult collections, authentic brands, and 25 diecast cars with distinct images into neomotors_db.
 */

require_once __DIR__ . '/config/db.php';

$pdo = get_db();

echo "Starting seed for NEO / MOTORS database (3 Canonical Collections + 25 Unique Cars)...\n";

// Clean up old categories if hypercar-prototypes exists
$pdo->exec("DELETE FROM categories WHERE id = 'hypercar-prototypes'");

// 1. Categories (The 3 Canonical Pillars)
$categories = [
    [
        'id' => 'european-icons',
        'number' => '01',
        'tag' => 'CONTINENTAL PRESTIGE',
        'badge' => '10 ARCHIVE SPECIMENS',
        'title' => 'European Icons',
        'marques' => 'Porsche • Ferrari • BMW • Mercedes • Audi • Pagani • Koenigsegg',
        'copy' => 'Stuttgart, Maranello & Sant’Agata Bolognese silhouette perfection.',
        'lead' => 'Precision aerodynamic arches, iconic boxer engines, and race homologation royalty from the world’s most revered continental workshops.',
        'image' => 'https://images.unsplash.com/photo-1614162692292-7ac56d7f7f1e?auto=format&fit=crop&w=1200&q=85',
        'color' => '#8A1538',
        'hero_banner' => 'https://images.unsplash.com/photo-1503376780353-7e6692767b70?auto=format&fit=crop&w=1600&q=85',
        'specimen_count' => 10
    ],
    [
        'id' => 'jdm-legends',
        'number' => '02',
        'tag' => 'MIDNIGHT TOKYO',
        'badge' => '8 CULT EDITIONS',
        'title' => 'JDM Legends',
        'marques' => 'Skyline GT-R • RX-7 FD • Supra • NSX • Lancer Evolution • Silvia',
        'copy' => 'Precision rev-limit folklore and Kanagawa midnight touge mastery.',
        'lead' => 'The apex of Japanese golden-era sports engineering — twin-turbo inline sixes, rotary apex seals, and aerodynamic widebody silhouettes.',
        'image' => 'https://images.unsplash.com/photo-1617814076367-b759c7d7e738?auto=format&fit=crop&w=1200&q=85',
        'color' => '#1B365D',
        'hero_banner' => 'https://images.unsplash.com/photo-1511919884226-fd3cad34687c?auto=format&fit=crop&w=1600&q=85',
        'specimen_count' => 8
    ],
    [
        'id' => 'detroit-muscle',
        'number' => '03',
        'tag' => 'DETROIT STEEL',
        'badge' => '7 V8 LEGENDS',
        'title' => 'American Muscle',
        'marques' => 'Shelby GT500 • Corvette Stingray • Charger • Camaro • GT40 • HEMI Cuda • GTO',
        'copy' => 'Raw big-block displacement, fastback muscle, and dragstrip provenance.',
        'lead' => 'The raw, thunderous power of Woodward Avenue and Quarter-Mile supremacy — sculpted steel fastbacks, shaker hoods, and racing stripes.',
        'image' => 'https://images.unsplash.com/photo-1584345604476-8ec5e12e42dd?auto=format&fit=crop&w=1200&q=85',
        'color' => '#7C3A21',
        'hero_banner' => 'https://images.unsplash.com/photo-1552519507-da3b142c6e3d?auto=format&fit=crop&w=1600&q=85',
        'specimen_count' => 7
    ]
];

$catStmt = $pdo->prepare('
    INSERT INTO categories (id, number, tag, badge, title, marques, copy, `lead`, image, color, hero_banner, specimen_count)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ON DUPLICATE KEY UPDATE 
        number=VALUES(number), tag=VALUES(tag), badge=VALUES(badge), title=VALUES(title),
        marques=VALUES(marques), copy=VALUES(copy), `lead`=VALUES(`lead`), image=VALUES(image),
        color=VALUES(color), hero_banner=VALUES(hero_banner), specimen_count=VALUES(specimen_count)
');

foreach ($categories as $c) {
    $catStmt->execute([
        $c['id'], $c['number'], $c['tag'], $c['badge'], $c['title'], $c['marques'],
        $c['copy'], $c['lead'], $c['image'], $c['color'], $c['hero_banner'], $c['specimen_count']
    ]);
}
echo "Categories (3 pillars) seeded successfully.\n";

// 2. Brands
$brands = [
    [
        'slug' => 'mini-gt',
        'name' => 'MINI GT',
        'origin' => 'HONG KONG / USA',
        'founded' => 'EST. 2017',
        'specialty' => 'Exacting 1:64 Diecast Precision & Modern Supercars',
        'desc_text' => 'Exacting 1:64 Diecast Precision with official manufacturer CAD tooling and soft rubber tires.',
        'long_desc' => 'MINI GT marks the start of a new era in 1:64 scale. Born from the minds of TS-Model, each casting balances price and museum-quality detail with realistic brake calipers, rolling wheels, and authentic manufacturer liveries.',
        'models_count' => 6,
        'logo_text' => 'MINI GT',
        'tagline' => '1:64 Scale Reimagined',
        'image' => 'https://images.unsplash.com/photo-1503376780353-7e6692767b70?auto=format&fit=crop&w=800&q=85'
    ],
    [
        'slug' => 'tarmac-works',
        'name' => 'TARMAC WORKS',
        'origin' => 'HONG KONG',
        'founded' => 'EST. 2014',
        'specialty' => 'Motorsport, FIA GT & Japanese Tuning Culture',
        'desc_text' => 'Motorsport & FIA GT Icons crafted for race car purists and touring car aficionados.',
        'long_desc' => 'Tarmac Works specializes in tarmac motorsport legends — Macau Grand Prix touring champions, GT3 endurance warfare, and custom tuner editions with opening parts and high-detail decals.',
        'models_count' => 5,
        'logo_text' => 'TARMAC',
        'tagline' => 'Pure Motorsport DNA',
        'image' => 'https://images.unsplash.com/photo-1553440569-bcc63803a83d?auto=format&fit=crop&w=800&q=85'
    ],
    [
        'slug' => 'pop-race',
        'name' => 'POP RACE',
        'origin' => 'HONG KONG',
        'founded' => 'EST. 2019',
        'specialty' => 'Stage Liveries, Pandem Bodykits & Working Features',
        'desc_text' => 'Stage Liveries & Custom Tuners featuring active engine bays and opening hoods.',
        'long_desc' => 'POP RACE captures the wild energy of Japanese drift stages and bespoke time attack monsters. Renowned for functional parts, detailed titanium exhaust tips, and authentic sponsor graphics.',
        'models_count' => 4,
        'logo_text' => 'POP RACE',
        'tagline' => 'Radical Custom Culture',
        'image' => 'https://images.unsplash.com/photo-1511919884226-fd3cad34687c?auto=format&fit=crop&w=800&q=85'
    ],
    [
        'slug' => 'hot-wheels',
        'name' => 'HOT WHEELS',
        'origin' => 'EL SEGUNDO, USA',
        'founded' => 'EST. 1968',
        'specialty' => 'Redline & Collector Real Riders',
        'desc_text' => 'Redline & Premium Heritage with diecast metal chassis and Real Riders rubber wheels.',
        'long_desc' => 'Since 1968, Hot Wheels has shaped car enthusiast culture worldwide. The Premium Collector Series delivers full diecast metal/metal construction and licensed motorsport replicas.',
        'models_count' => 4,
        'logo_text' => 'HOT WHEELS',
        'tagline' => 'The Definitive Icon',
        'image' => 'https://images.unsplash.com/photo-1584345604476-8ec5e12e42dd?auto=format&fit=crop&w=800&q=85'
    ],
    [
        'slug' => 'bburago',
        'name' => 'BBURAGO',
        'origin' => 'ITALY',
        'founded' => 'EST. 1974',
        'specialty' => 'Official Ferrari Lineage & Maranello Heritage',
        'desc_text' => 'Official Ferrari & Exotic Lineage with authorized factory CAD accuracy.',
        'long_desc' => 'Italian craftsmanship at scale. Bburago holds the prestigious official Ferrari diecast license, capturing Maranello hypercars and Formula 1 contenders down to the exact Rosso Corsa paint codes.',
        'models_count' => 3,
        'logo_text' => 'BBURAGO',
        'tagline' => 'Italian Exotics Mastered',
        'image' => 'https://images.unsplash.com/photo-1592198084033-aade902d1aae?auto=format&fit=crop&w=800&q=85'
    ],
    [
        'slug' => 'tomica',
        'name' => 'TOMICA',
        'origin' => 'TOKYO, JAPAN',
        'founded' => 'EST. 1970',
        'specialty' => 'Cult Japanese Castings & Vintage Neo Series',
        'desc_text' => 'Cult Japanese Castings with iconic suspension damping and showroom authenticity.',
        'long_desc' => 'Tomica Limited Vintage (TLV) represents the pinnacle of Japanese miniature fidelity. Exacting scale, working suspension, and period-correct Japanese classic automobiles.',
        'models_count' => 2,
        'logo_text' => 'TOMICA',
        'tagline' => 'Japanese Heritage Craft',
        'image' => 'https://images.unsplash.com/photo-1617814076367-b759c7d7e738?auto=format&fit=crop&w=800&q=85'
    ],
    [
        'slug' => 'matchbox',
        'name' => 'MATCHBOX',
        'origin' => 'UNITED KINGDOM',
        'founded' => 'EST. 1953',
        'specialty' => 'Historical Workhorses & Collector Reissues',
        'desc_text' => 'British heritage packaging and rugged, authentic utility machines.',
        'long_desc' => 'The pioneer of miniature diecast. Matchbox continues to celebrate original utility classics and grand touring sports coupes with historic charm.',
        'models_count' => 2,
        'logo_text' => 'MATCHBOX',
        'tagline' => 'The Original Pioneer',
        'image' => 'https://images.unsplash.com/photo-1552519507-da3b142c6e3d?auto=format&fit=crop&w=800&q=85'
    ],
    [
        'slug' => 'majorette',
        'name' => 'MAJORETTE',
        'origin' => 'FRANCE',
        'founded' => 'EST. 1961',
        'specialty' => 'European Hot Hatches & Dakar Legends',
        'desc_text' => 'French precision with working suspension and transparent acrylic headlight lenses.',
        'long_desc' => 'France’s proudest miniature icon, crafting distinct European silhouettes with suspension travel and opening doors that purists cherish.',
        'models_count' => 0,
        'logo_text' => 'MAJORETTE',
        'tagline' => 'French Miniature Precision',
        'image' => 'https://images.unsplash.com/photo-1493238792000-8113da705763?auto=format&fit=crop&w=800&q=85'
    ],
    [
        'slug' => 'kinsmart',
        'name' => 'KINSMART',
        'origin' => 'HONG KONG',
        'founded' => 'EST. 1992',
        'specialty' => 'Exotic Supercar Editions & Pullback Classics',
        'desc_text' => 'Accurate exotic proportions with opening scissor doors and alloy body shell.',
        'long_desc' => 'Delivering accessible exotic automotive scale with durable zinc alloys and opening doors for modern supercar enthusiasts.',
        'models_count' => 0,
        'logo_text' => 'KINSMART',
        'tagline' => 'Exotics for Every Collector',
        'image' => 'https://images.unsplash.com/photo-1614162692292-7ac56d7f7f1e?auto=format&fit=crop&w=800&q=85'
    ]
];

$brandStmt = $pdo->prepare('
    INSERT INTO brands (slug, name, origin, founded, specialty, desc_text, long_desc, models_count, logo_text, tagline, image)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ON DUPLICATE KEY UPDATE 
        name=VALUES(name), origin=VALUES(origin), founded=VALUES(founded), specialty=VALUES(specialty),
        desc_text=VALUES(desc_text), long_desc=VALUES(long_desc), models_count=VALUES(models_count),
        logo_text=VALUES(logo_text), tagline=VALUES(tagline), image=VALUES(image)
');

foreach ($brands as $b) {
    $brandStmt->execute([
        $b['slug'], $b['name'], $b['origin'], $b['founded'], $b['specialty'],
        $b['desc_text'], $b['long_desc'], $b['models_count'], $b['logo_text'], $b['tagline'], $b['image']
    ]);
}
echo "Brands seeded successfully.\n";

// 3. Clear products table to ensure clean 25 items
$pdo->exec("DELETE FROM products");

// 25 Authentic Diecast Products
$products = [
    // ==========================================
    // CHAPTER 01: EUROPEAN ICONS (10 Models)
    // ==========================================
    [
        'id' => 'porsche-911-gt3-rs',
        'slug' => 'porsche-911-gt3-rs',
        'name' => 'Porsche 911 GT3 RS (992)',
        'brand' => 'MINI GT',
        'brand_slug' => 'mini-gt',
        'collection_id' => 'european-icons',
        'collection_name' => 'European Icons',
        'price' => 1899.00,
        'price_formatted' => '₹1,899',
        'original_price' => '₹2,299',
        'scale' => '1:64',
        'material' => 'Diecast Zinc Alloy + ABS Resin',
        'image' => 'https://images.unsplash.com/photo-1503376780353-7e6692767b70?auto=format&fit=crop&w=1200&q=85',
        'gallery' => json_encode([
            'https://images.unsplash.com/photo-1503376780353-7e6692767b70?auto=format&fit=crop&w=1200&q=85',
            'https://images.unsplash.com/photo-1614162692292-7ac56d7f7f1e?auto=format&fit=crop&w=1200&q=85'
        ]),
        'tag' => 'EDITORIAL PICK',
        'year' => 2023,
        'chassis_number' => 'NM-992-GT3-042',
        'edition_size' => 999,
        'stock_left' => 4,
        'description' => 'The pinnacle of Weissach aerodynamics in exacting 1:64 scale. Featuring an authentic swan-neck carbon wing, authentic DRS louvers, and staggered Michelin Cup 2 R rubber rolling wheels.',
        'story' => 'Engineered directly from Porsche OEM CAD files, this 1:64 replica captures the visceral road-legal track weapon in stunning Arctic Grey with Weissach package carbon fiber accents.',
        'specs' => json_encode([
            'origin' => 'Stuttgart, Germany',
            'lacquer' => '4-stage OEM Arctic Grey with UV-cured gloss clear coat',
            'chassis' => 'Full diecast metal underbody with engraved chassis serial plate',
            'wheels' => 'Forged magnesium-style lightweight rims with real rubber tires',
            'camber' => 'Authentic 1.8° negative track camber setup',
            'packaging' => 'Museum-grade magnetic acrylic display case + numbered certificate',
            'weight' => '68 grams'
        ]),
        'is_featured' => 1
    ],
    [
        'id' => 'mercedes-benz-300-sl',
        'slug' => 'mercedes-benz-300-sl',
        'name' => 'Mercedes-Benz 300 SL Gullwing',
        'brand' => 'TARMAC WORKS',
        'brand_slug' => 'tarmac-works',
        'collection_id' => 'european-icons',
        'collection_name' => 'European Icons',
        'price' => 2450.00,
        'price_formatted' => '₹2,450',
        'original_price' => '₹2,899',
        'scale' => '1:64',
        'material' => 'Diecast Zinc Alloy + Photo-Etched Chrome',
        'image' => 'https://images.unsplash.com/photo-1553440569-bcc63803a83d?auto=format&fit=crop&w=1200&q=85',
        'gallery' => json_encode([
            'https://images.unsplash.com/photo-1553440569-bcc63803a83d?auto=format&fit=crop&w=1200&q=85'
        ]),
        'tag' => 'LIMITED EDITION',
        'year' => 1954,
        'chassis_number' => 'NM-300SL-019',
        'edition_size' => 500,
        'stock_left' => 2,
        'description' => 'The most iconic silhouette in motorsport history. Featuring fully articulated upward-opening gullwing doors, tartan plaid upholstered interior, and mirror-finished chrome bumpers.',
        'story' => 'Born for the Carrera Panamericana and Mille Miglia, the W198 Gullwing changed automotive design forever. Hand-polished silver lacquer captures the unmistakable tubular spaceframe body.',
        'specs' => json_encode([
            'origin' => 'Stuttgart, Germany',
            'lacquer' => 'Classic DB180 Silver metallic with hand-rubbed mirror finish',
            'chassis' => 'Diecast chassis with authentic twin-pipe exhaust route',
            'wheels' => 'Color-matched hubcap wheels with vintage Avon rubber tires',
            'camber' => 'Period-correct swing-axle geometry',
            'packaging' => 'Leatherette presentation case with commemorative brass coin',
            'weight' => '72 grams'
        ]),
        'is_featured' => 1
    ],
    [
        'id' => 'lamborghini-countach-lpi800',
        'slug' => 'lamborghini-countach-lpi800',
        'name' => 'Lamborghini Countach LPI 800-4',
        'brand' => 'POP RACE',
        'brand_slug' => 'pop-race',
        'collection_id' => 'european-icons',
        'collection_name' => 'European Icons',
        'price' => 2199.00,
        'price_formatted' => '₹2,199',
        'original_price' => '₹2,650',
        'scale' => '1:64',
        'material' => 'Diecast Metal + Carbon Detailing',
        'image' => 'https://images.unsplash.com/photo-1544829099-b9a0c07fad1a?auto=format&fit=crop&w=1200&q=85',
        'gallery' => json_encode([
            'https://images.unsplash.com/photo-1544829099-b9a0c07fad1a?auto=format&fit=crop&w=1200&q=85'
        ]),
        'tag' => 'VAULT EXCLUSIVE',
        'year' => 2022,
        'chassis_number' => 'NM-LPI800-088',
        'edition_size' => 800,
        'stock_left' => 5,
        'description' => 'A futuristic tribute to Marcello Gandini’s wedge masterpiece. Finished in Bianco Siderale pearl with gold telephone-dial alloy wheels and red leather cockpit simulation.',
        'story' => '50 years after the original LP400 stunned Geneva, Lamborghini reimagined the Countach with supercapacitor hybrid V12 power. This 1:64 model preserves every angular intake and periscopio roof strake.',
        'specs' => json_encode([
            'origin' => 'Sant\'Agata Bolognese, Italy',
            'lacquer' => 'Tri-coat Bianco Siderale with blue iridescent undertone',
            'chassis' => 'Full metal alloy casting with quad matte black exhausts',
            'wheels' => 'Vintage phone-dial heritage wheels finished in bronze-gold',
            'camber' => 'Supercar low-slung aggressive stance',
            'packaging' => 'Satin black velvet-lined acrylic vitrine',
            'weight' => '69 grams'
        ]),
        'is_featured' => 1
    ],
    [
        'id' => 'ferrari-f40-competizione',
        'slug' => 'ferrari-f40-competizione',
        'name' => 'Ferrari F40 Competizione #40',
        'brand' => 'BBURAGO',
        'brand_slug' => 'bburago',
        'collection_id' => 'european-icons',
        'collection_name' => 'European Icons',
        'price' => 2699.00,
        'price_formatted' => '₹2,699',
        'original_price' => '₹3,199',
        'scale' => '1:64',
        'material' => 'Diecast Zinc Alloy + Carbon Kevlar Weave Decal',
        'image' => 'https://images.unsplash.com/photo-1493238792000-8113da705763?auto=format&fit=crop&w=1200&q=85',
        'gallery' => json_encode([
            'https://images.unsplash.com/photo-1493238792000-8113da705763?auto=format&fit=crop&w=1200&q=85'
        ]),
        'tag' => 'ARCHIVE GRAIL',
        'year' => 1989,
        'chassis_number' => 'NM-F40-COMP-01',
        'edition_size' => 400,
        'stock_left' => 1,
        'description' => 'Enzo Ferrari’s final masterstroke enhanced with race-spec front canards, deep chin splitter, and adjustable carbon rear wing. Authentic Rosso Corsa paint with Lexan sliding window details.',
        'story' => 'Built for French importer Charles Pozzi to contest the IMSA GTO championship, the F40 Competizione pushed the twin-turbo Tipo F120B V8 past 700 brake horsepower.',
        'specs' => json_encode([
            'origin' => 'Maranello, Italy',
            'lacquer' => 'Rosso Corsa 300/12 with lightweight single-stage lacquer',
            'chassis' => 'Exposed tubular subframe casting with center triple exhaust',
            'wheels' => 'OZ Racing 5-spoke center-lock racing wheels in matte grey',
            'camber' => '2.2° negative IMSA race camber',
            'packaging' => 'Carbon fiber texture presentation box with serial metal card',
            'weight' => '71 grams'
        ]),
        'is_featured' => 1
    ],
    [
        'id' => 'bmw-m3-e30-sport-evolution',
        'slug' => 'bmw-m3-e30-sport-evolution',
        'name' => 'BMW M3 E30 Sport Evolution',
        'brand' => 'MINI GT',
        'brand_slug' => 'mini-gt',
        'collection_id' => 'european-icons',
        'collection_name' => 'European Icons',
        'price' => 1950.00,
        'price_formatted' => '₹1,950',
        'original_price' => '₹2,300',
        'scale' => '1:64',
        'material' => 'Diecast Zinc Alloy + Rubber Tires',
        'image' => 'https://images.unsplash.com/photo-1555353540-64580b51c258?auto=format&fit=crop&w=1200&q=85',
        'gallery' => json_encode([
            'https://images.unsplash.com/photo-1555353540-64580b51c258?auto=format&fit=crop&w=1200&q=85'
        ]),
        'tag' => 'HOMOLOGATION HERO',
        'year' => 1990,
        'chassis_number' => 'NM-E30-SE-055',
        'edition_size' => 600,
        'stock_left' => 3,
        'description' => 'The ultimate touring car homologation icon. Box flared wheel arches, adjustable front splitter, and high-revving S14 inline-four engine bay precision in 1:64 scale.',
        'story' => 'Produced in only 600 units to qualify BMW for Group A racing, the Sport Evolution remains the holy grail of Bavarian performance sedans.',
        'specs' => json_encode([
            'origin' => 'Munich, Germany',
            'lacquer' => 'Jet Black gloss with red accent striping',
            'chassis' => 'Metal casting underbody with dual exhaust tip',
            'wheels' => 'BBS cross-spoke composite wheels with low profile rubber',
            'camber' => 'Track spec 1.5° negative camber',
            'packaging' => 'Collector blister card with magnetic acrylic box',
            'weight' => '65 grams'
        ]),
        'is_featured' => 1
    ],
    [
        'id' => 'porsche-918-spyder-weissach',
        'slug' => 'porsche-918-spyder-weissach',
        'name' => 'Porsche 918 Spyder Weissach',
        'brand' => 'MINI GT',
        'brand_slug' => 'mini-gt',
        'collection_id' => 'european-icons',
        'collection_name' => 'European Icons',
        'price' => 2250.00,
        'price_formatted' => '₹2,250',
        'original_price' => '₹2,600',
        'scale' => '1:64',
        'material' => 'Diecast Zinc Alloy + Carbon Decal',
        'image' => 'https://images.unsplash.com/photo-1614162692292-7ac56d7f7f1e?auto=format&fit=crop&w=1200&q=85',
        'gallery' => json_encode([
            'https://images.unsplash.com/photo-1614162692292-7ac56d7f7f1e?auto=format&fit=crop&w=1200&q=85'
        ]),
        'tag' => 'HYBRID TITAN',
        'year' => 2015,
        'chassis_number' => 'NM-918-WS-918',
        'edition_size' => 918,
        'stock_left' => 3,
        'description' => 'Liquid Metal Silver with Salzburg racing stripes and top-exit flame-spitting exhaust conduits. Complete with carbon fiber roof panels and magnesium wheels.',
        'story' => 'The holy trinity pioneer that shattered the 7-minute Nürburgring Nordschleife barrier. 887 horsepower delivered through high-revving 4.6L V8 and dual electric motors.',
        'specs' => json_encode([
            'origin' => 'Stuttgart-Zuffenhausen, Germany',
            'lacquer' => 'Liquid Metal Silver with Salzburg red and white livery',
            'chassis' => 'Full carbon-texture rear diffuser with top-exit exhausts',
            'wheels' => 'Weissach lightweight magnesium wheels with Acid Green brake calipers',
            'camber' => 'Ring lap record negative camber',
            'packaging' => 'Premium acrylic case with brushed aluminum baseplate',
            'weight' => '68 grams'
        ]),
        'is_featured' => 1
    ],
    [
        'id' => 'audi-sport-quattro-s1-e2',
        'slug' => 'audi-sport-quattro-s1-e2',
        'name' => 'Audi Sport Quattro S1 E2 Rally',
        'brand' => 'POP RACE',
        'brand_slug' => 'pop-race',
        'collection_id' => 'european-icons',
        'collection_name' => 'European Icons',
        'price' => 2350.00,
        'price_formatted' => '₹2,350',
        'original_price' => '₹2,750',
        'scale' => '1:64',
        'material' => 'Diecast Zinc Alloy + Photo-Etch Wing',
        'image' => 'https://images.unsplash.com/photo-1603584173870-7f23fdae1b7a?auto=format&fit=crop&w=1200&q=85',
        'gallery' => json_encode([
            'https://images.unsplash.com/photo-1603584173870-7f23fdae1b7a?auto=format&fit=crop&w=1200&q=85'
        ]),
        'tag' => 'GROUP B MONSTER',
        'year' => 1985,
        'chassis_number' => 'NM-S1E2-ROHRL',
        'edition_size' => 700,
        'stock_left' => 4,
        'description' => 'The wildest winged monster of Group B rally folklore. Massive front snow-plow wing, roof spoiler, and authentic HB Audi Sport livery with rally pod lamps.',
        'story' => 'Piloted by Walter Röhrl through dust and gravel, the turbocharged 5-cylinder S1 E2 pushed over 500 hp and permanently reshaped four-wheel drive rally motorsport.',
        'specs' => json_encode([
            'origin' => 'Ingolstadt, Germany',
            'lacquer' => 'HB International Audi Sport yellow and white rally warpaint',
            'chassis' => 'Heavy alloy base with dual rally skid plates',
            'wheels' => 'Turbofan aerodynamic rally wheels with gravel rubber tread',
            'camber' => 'High-travel rally suspension rake',
            'packaging' => 'Rally diorama display showcase with driver plaque',
            'weight' => '74 grams'
        ]),
        'is_featured' => 1
    ],
    [
        'id' => 'pagani-zonda-cinque',
        'slug' => 'pagani-zonda-cinque',
        'name' => 'Pagani Zonda Cinque Coupé',
        'brand' => 'TARMAC WORKS',
        'brand_slug' => 'tarmac-works',
        'collection_id' => 'european-icons',
        'collection_name' => 'European Icons',
        'price' => 2800.00,
        'price_formatted' => '₹2,800',
        'original_price' => '₹3,300',
        'scale' => '1:64',
        'material' => 'Diecast Zinc Alloy + Carbon-Titanium Texture',
        'image' => 'https://images.unsplash.com/photo-1525609004556-c46c7d6cf023?auto=format&fit=crop&w=1200&q=85',
        'gallery' => json_encode([
            'https://images.unsplash.com/photo-1525609004556-c46c7d6cf023?auto=format&fit=crop&w=1200&q=85'
        ]),
        'tag' => '1 OF 5 BESPOKE',
        'year' => 2009,
        'chassis_number' => 'NM-ZONDA-CINQUE-05',
        'edition_size' => 500,
        'stock_left' => 2,
        'description' => 'Commissioned for only five lucky patrons worldwide. Roof-mounted air intake scoop, carbon-titanium weave finish, and signature quad titanium exhaust rocket array.',
        'story' => 'Horacio Pagani’s rolling mechanical sculpture powered by the screaming AMG 7.3L naturally aspirated V12. The Cinque introduced carbo-titanium weaving into automotive folklore.',
        'specs' => json_encode([
            'origin' => 'San Cesario sul Panaro, Italy',
            'lacquer' => 'Pearl White with central bare carbon fiber stripe and red pinstripe',
            'chassis' => 'Full flat underbody diffuser with carbon weave texture',
            'wheels' => 'APP forged aluminum/magnesium rims with central locking nut',
            'camber' => 'Track spec 2.1° negative camber',
            'packaging' => 'Handmade Italian leather display plinth with glass dust cover',
            'weight' => '69 grams'
        ]),
        'is_featured' => 1
    ],
    [
        'id' => 'koenigsegg-jesko-attack',
        'slug' => 'koenigsegg-jesko-attack',
        'name' => 'Koenigsegg Jesko Attack (Tang Orange)',
        'brand' => 'MINI GT',
        'brand_slug' => 'mini-gt',
        'collection_id' => 'european-icons',
        'collection_name' => 'European Icons',
        'price' => 2450.00,
        'price_formatted' => '₹2,450',
        'original_price' => '₹2,900',
        'scale' => '1:64',
        'material' => 'Diecast Zinc Alloy + Active Aero Wing',
        'image' => 'https://images.unsplash.com/photo-1563720223185-11003d516935?auto=format&fit=crop&w=1200&q=85',
        'gallery' => json_encode([
            'https://images.unsplash.com/photo-1563720223185-11003d516935?auto=format&fit=crop&w=1200&q=85'
        ]),
        'tag' => '300MPH WEAPON',
        'year' => 2021,
        'chassis_number' => 'NM-JESKO-ATK-125',
        'edition_size' => 750,
        'stock_left' => 4,
        'description' => '1,400 kg of downforce captured at 1:64 scale. Colossal top-mounted boomerang rear wing, dihedral synchro-helix door details, and 1,600 hp twin-turbo flat-plane V8 simulation.',
        'story' => 'Named after Christian von Koenigsegg’s father Jesko, this Swedish megacar features the revolutionary 9-speed Light Speed Transmission (LST) and advanced active aero.',
        'specs' => json_encode([
            'origin' => 'Ängelholm, Sweden',
            'lacquer' => 'Tang Orange metallic with carbon fiber accents',
            'chassis' => 'Aerodynamic carbon undertray with venturi tunnels',
            'wheels' => 'Aircore hollow carbon fiber wheels with Michelin Cup 2 tires',
            'camber' => 'Downforce track attack stance',
            'packaging' => 'Museum acrylic magnetic display case with engraved ghost logo',
            'weight' => '67 grams'
        ]),
        'is_featured' => 1
    ],
    [
        'id' => 'ferrari-daytona-sp3',
        'slug' => 'ferrari-daytona-sp3',
        'name' => 'Ferrari Daytona SP3 Icona Series',
        'brand' => 'BBURAGO',
        'brand_slug' => 'bburago',
        'collection_id' => 'european-icons',
        'collection_name' => 'European Icons',
        'price' => 2350.00,
        'price_formatted' => '₹2,350',
        'original_price' => '₹2,700',
        'scale' => '1:64',
        'material' => 'Diecast Zinc Alloy + Tinted Glass',
        'image' => 'https://images.unsplash.com/photo-1592198084033-aade902d1aae?auto=format&fit=crop&w=1200&q=85',
        'gallery' => json_encode([
            'https://images.unsplash.com/photo-1592198084033-aade902d1aae?auto=format&fit=crop&w=1200&q=85'
        ]),
        'tag' => 'ICONA SERIES',
        'year' => 2022,
        'chassis_number' => 'NM-SP3-ICONA-599',
        'edition_size' => 599,
        'stock_left' => 3,
        'description' => 'Flavio Manzoni’s dramatic tribute to the 1967 24 Hours of Daytona 1-2-3 finish. Horizontal rear strakes, wraparound windscreen, and naturally aspirated 829 hp V12.',
        'story' => 'The third member of Ferrari’s exclusive Icona lineup, combining retro endurance prototype styling with cutting-edge carbon monocoque engineering.',
        'specs' => json_encode([
            'origin' => 'Maranello, Italy',
            'lacquer' => 'Rosso Magma deep metallic multi-coat',
            'chassis' => 'Diecast floor pan with authentic underbody chimney vents',
            'wheels' => 'Forged silver turbine 5-spoke wheels with Pirelli P Zero Corsa',
            'camber' => 'Aggressive track camber stance',
            'packaging' => 'Ferrari Icona official collector clamshell and acrylic box',
            'weight' => '68 grams'
        ]),
        'is_featured' => 1
    ],

    // ==========================================
    // CHAPTER 02: JDM LEGENDS (8 Models)
    // ==========================================
    [
        'id' => 'nissan-skyline-gtr-r34',
        'slug' => 'nissan-skyline-gtr-r34',
        'name' => 'Nissan Skyline GT-R R34 V-Spec II',
        'brand' => 'POP RACE',
        'brand_slug' => 'pop-race',
        'collection_id' => 'jdm-legends',
        'collection_name' => 'JDM Legends',
        'price' => 2150.00,
        'price_formatted' => '₹2,150',
        'original_price' => '₹2,500',
        'scale' => '1:64',
        'material' => 'Diecast Metal + Carbon Fiber Decals',
        'image' => 'https://images.unsplash.com/photo-1617814076367-b759c7d7e738?auto=format&fit=crop&w=1200&q=85',
        'gallery' => json_encode([
            'https://images.unsplash.com/photo-1617814076367-b759c7d7e738?auto=format&fit=crop&w=1200&q=85'
        ]),
        'tag' => 'COLLECTOR SERIES',
        'year' => 2000,
        'chassis_number' => 'NM-BNR34-077',
        'edition_size' => 750,
        'stock_left' => 3,
        'description' => 'Godzilla in its purest form. Bayside Blue lacquer with working opening hood that reveals the twin-turbo RB26DETT engine bay with twin ceramic turbos and intake plenum.',
        'story' => 'The undisputed monarch of Japanese sports car culture. From the Tokyo Bayshore Expressway (Wangan) to Suzuka, the R34 GT-R V-Spec II remains automotive perfection.',
        'specs' => json_encode([
            'origin' => 'Tochigi, Japan',
            'lacquer' => 'Iconic TV2 Bayside Blue with deep pearl lacquer',
            'chassis' => 'Full metal chassis with carbon rear diffuser plate',
            'wheels' => 'Forged 6-spoke NISMO LMGT4 style wheels in bronze',
            'camber' => '2.0° negative track camber',
            'packaging' => 'Acrylic display case with etched carbon-weave base plaque',
            'weight' => '70 grams'
        ]),
        'is_featured' => 1
    ],
    [
        'id' => 'mazda-rx7-spirit-r',
        'slug' => 'mazda-rx7-spirit-r',
        'name' => 'Mazda RX-7 Spirit R Type-A (FD3S)',
        'brand' => 'MINI GT',
        'brand_slug' => 'mini-gt',
        'collection_id' => 'jdm-legends',
        'collection_name' => 'JDM Legends',
        'price' => 1799.00,
        'price_formatted' => '₹1,799',
        'original_price' => '₹2,150',
        'scale' => '1:64',
        'material' => 'Diecast Zinc Alloy + Rubber Tires',
        'image' => 'https://images.unsplash.com/photo-1511919884226-fd3cad34687c?auto=format&fit=crop&w=1200&q=85',
        'gallery' => json_encode([
            'https://images.unsplash.com/photo-1511919884226-fd3cad34687c?auto=format&fit=crop&w=1200&q=85'
        ]),
        'tag' => 'ROTARY CULT',
        'year' => 2002,
        'chassis_number' => 'NM-FD3S-SR-012',
        'edition_size' => 850,
        'stock_left' => 4,
        'description' => 'The final chapter of the twin-rotor FD3S. Titanium Gray metallic, red Recaro bucket seats visible through crystal-clear windows, and gunmetal BBS 17-inch mesh wheels.',
        'story' => 'Limited to only 1,500 real units worldwide, the Spirit R Type-A represents the zenith of sequential twin-turbo 13B-REW rotary engineering.',
        'specs' => json_encode([
            'origin' => 'Hiroshima, Japan',
            'lacquer' => 'Titanium Gray Metallic 25G with high-clarity clear coat',
            'chassis' => 'Diecast underbody with twin oil cooler detailing',
            'wheels' => 'BBS manufactured lightweight cross-spoke wheels',
            'camber' => 'Period OEM sport balance camber',
            'packaging' => 'Commemorative Spirit R packaging with rotary rotor badge',
            'weight' => '64 grams'
        ]),
        'is_featured' => 1
    ],
    [
        'id' => 'toyota-supra-rz',
        'slug' => 'toyota-supra-rz',
        'name' => 'Toyota Supra RZ Twin Turbo (JZA80)',
        'brand' => 'TARMAC WORKS',
        'brand_slug' => 'tarmac-works',
        'collection_id' => 'jdm-legends',
        'collection_name' => 'JDM Legends',
        'price' => 2050.00,
        'price_formatted' => '₹2,050',
        'original_price' => '₹2,400',
        'scale' => '1:64',
        'material' => 'Diecast Zinc Alloy + Acrylic Lenses',
        'image' => 'https://images.unsplash.com/photo-1607603750909-40c592822946?auto=format&fit=crop&w=1200&q=85',
        'gallery' => json_encode([
            'https://images.unsplash.com/photo-1607603750909-40c592822946?auto=format&fit=crop&w=1200&q=85'
        ]),
        'tag' => '2JZ HIGH BOOST',
        'year' => 1997,
        'chassis_number' => 'NM-JZA80-RZ-2JZ',
        'edition_size' => 900,
        'stock_left' => 5,
        'description' => 'The legendary 2JZ-GTE bulletproof powerhouse. Finished in Super White with active front spoiler lip, iconic hoop rear wing, and 5-spoke polished wheels with fat rubber.',
        'story' => 'Cast from laser-scanned JZA80 chassis geometry, this 1:64 model immortalizes the quarter-mile and highway roll racing king of the 1990s.',
        'specs' => json_encode([
            'origin' => 'Toyota City, Japan',
            'lacquer' => 'Super White 040 multi-layer mirror gloss',
            'chassis' => 'Solid diecast base with single big-bore cannon exhaust',
            'wheels' => 'OEM polished 17-inch staggered 5-spoke wheels with Toyo rubber',
            'camber' => 'Authentic rear squat drag setup',
            'packaging' => 'Clear display showcase with chrome foil typography',
            'weight' => '66 grams'
        ]),
        'is_featured' => 1
    ],
    [
        'id' => 'honda-nsx-r-na1',
        'slug' => 'honda-nsx-r-na1',
        'name' => 'Honda NSX-R (NA1)',
        'brand' => 'TOMICA',
        'brand_slug' => 'tomica',
        'collection_id' => 'jdm-legends',
        'collection_name' => 'JDM Legends',
        'price' => 2299.00,
        'price_formatted' => '₹2,299',
        'original_price' => '₹2,700',
        'scale' => '1:64',
        'material' => 'Diecast Zinc Alloy + Red Recaro Interior',
        'image' => 'https://images.unsplash.com/photo-1580273916550-e323be2ae537?auto=format&fit=crop&w=1200&q=85',
        'gallery' => json_encode([
            'https://images.unsplash.com/photo-1580273916550-e323be2ae537?auto=format&fit=crop&w=1200&q=85'
        ]),
        'tag' => 'SUZUKA HONED',
        'year' => 1992,
        'chassis_number' => 'NM-NA1-NSXR-001',
        'edition_size' => 600,
        'stock_left' => 2,
        'description' => 'Ayrton Senna’s lightweight dream tuned on Suzuka Circuit. Championship White paint with red Honda badge, white Enkei forged alloy wheels, and titanium shift knob detailing.',
        'story' => 'Stripped of sound deadening and air conditioning, the original NSX-R weighed only 1,230 kg and proved that a naturally aspirated mid-engine V6 could out-handle Ferrari.',
        'specs' => json_encode([
            'origin' => 'Tochigi, Japan',
            'lacquer' => 'Championship White NH-0 with black painted roof canopy',
            'chassis' => 'All-aluminum simulation chassis with dual chrome exhaust tips',
            'wheels' => 'Forged Enkei lightweight white multi-spoke wheels',
            'camber' => 'Suzuka track tuned 1.7° negative camber',
            'packaging' => 'Red velvet collector gift box with Ayrton Senna tribute leaflet',
            'weight' => '62 grams'
        ]),
        'is_featured' => 1
    ],
    [
        'id' => 'nissan-skyline-gtr-r32-calsonic',
        'slug' => 'nissan-skyline-gtr-r32-calsonic',
        'name' => 'Nissan Skyline GT-R R32 Calsonic Gr.A #12',
        'brand' => 'TARMAC WORKS',
        'brand_slug' => 'tarmac-works',
        'collection_id' => 'jdm-legends',
        'collection_name' => 'JDM Legends',
        'price' => 2399.00,
        'price_formatted' => '₹2,399',
        'original_price' => '₹2,800',
        'scale' => '1:64',
        'material' => 'Diecast Zinc Alloy + Tampo Racing Liveries',
        'image' => 'https://images.unsplash.com/photo-1570125909232-eb263c188f7e?auto=format&fit=crop&w=1200&q=85',
        'gallery' => json_encode([
            'https://images.unsplash.com/photo-1570125909232-eb263c188f7e?auto=format&fit=crop&w=1200&q=85'
        ]),
        'tag' => 'JTCC UNDEFEATED',
        'year' => 1993,
        'chassis_number' => 'NM-R32-CALSONIC-12',
        'edition_size' => 700,
        'stock_left' => 3,
        'description' => '29 races, 29 victories. Kazuyoshi Hoshino’s legendary blue #12 Calsonic race car with authentic center-lock BBS turbofan wheels and side-exit exhaust flame conduit.',
        'story' => 'The car that earned the GT-R its fearsome "Godzilla" moniker from Australian motorsport media after crushing all Group A competition.',
        'specs' => json_encode([
            'origin' => 'Atsugi, Japan',
            'lacquer' => 'Calsonic Royal Blue with full sponsor decal tampo print',
            'chassis' => 'Full race flat floor with right-side door exhaust exit',
            'wheels' => 'Center-lock racing rims with Yokohama Advan slick racing tires',
            'camber' => 'Extreme 3.2° Group A touring car camber',
            'packaging' => 'Pit lane pit-box style showcase acrylic vitrine',
            'weight' => '71 grams'
        ]),
        'is_featured' => 1
    ],
    [
        'id' => 'subaru-impreza-22b-sti',
        'slug' => 'subaru-impreza-22b-sti',
        'name' => 'Subaru Impreza 22B STi',
        'brand' => 'POP RACE',
        'brand_slug' => 'pop-race',
        'collection_id' => 'jdm-legends',
        'collection_name' => 'JDM Legends',
        'price' => 2250.00,
        'price_formatted' => '₹2,250',
        'original_price' => '₹2,600',
        'scale' => '1:64',
        'material' => 'Diecast Zinc Alloy + Opening Hood',
        'image' => 'https://images.unsplash.com/photo-1568605117036-5fe5e7bab0b7?auto=format&fit=crop&w=1200&q=85',
        'gallery' => json_encode([
            'https://images.unsplash.com/photo-1568605117036-5fe5e7bab0b7?auto=format&fit=crop&w=1200&q=85'
        ]),
        'tag' => 'WRC HOMOLOGATION',
        'year' => 1998,
        'chassis_number' => 'NM-22B-STI-400',
        'edition_size' => 400,
        'stock_left' => 2,
        'description' => 'The ultimate widebody boxer homologation special. Sonic Blue Mica with Peter Stevens widebody blister arches, gold BBS wheels, and functional hood vent revealing the EJ22 turbo boxer.',
        'story' => 'Built to celebrate Subaru’s third consecutive FIA World Rally Championship manufacturers’ title and 40th anniversary. Sold out within 48 hours in Japan.',
        'specs' => json_encode([
            'origin' => 'Gunma, Japan',
            'lacquer' => 'Sonic Blue Mica 74F with deep pearl clear coat',
            'chassis' => 'All-wheel drive underbody with differential casting',
            'wheels' => 'Gold 17-inch BBS forged wheels with Bridgestone Potenza tires',
            'camber' => 'Aggressive tarmac rally setup',
            'packaging' => 'WRC victory acrylic display case with gold foil plaque',
            'weight' => '67 grams'
        ]),
        'is_featured' => 1
    ],
    [
        'id' => 'mitsubishi-lancer-evo-vi-tme',
        'slug' => 'mitsubishi-lancer-evo-vi-tme',
        'name' => 'Mitsubishi Lancer Evolution VI Tommi Mäkinen',
        'brand' => 'TOMICA',
        'brand_slug' => 'tomica',
        'collection_id' => 'jdm-legends',
        'collection_name' => 'JDM Legends',
        'price' => 2100.00,
        'price_formatted' => '₹2,100',
        'original_price' => '₹2,450',
        'scale' => '1:64',
        'material' => 'Diecast Zinc Alloy + Working Suspension',
        'image' => 'https://images.unsplash.com/photo-1618843479313-40f8afb4b4d8?auto=format&fit=crop&w=1200&q=85',
        'gallery' => json_encode([
            'https://images.unsplash.com/photo-1618843479313-40f8afb4b4d8?auto=format&fit=crop&w=1200&q=85'
        ]),
        'tag' => 'RALLY LEGEND',
        'year' => 2000,
        'chassis_number' => 'NM-EVO6-TME-007',
        'edition_size' => 650,
        'stock_left' => 3,
        'description' => 'The Evo 6.5 dedicated to 4-time WRC champion Tommi Mäkinen. Passion Red with signature Ralliart racing stripes, titanium turbine simulation, and white Enkei multi-spoke rims.',
        'story' => 'Commemorating Mäkinen’s four straight WRC driver championships, the TME featured quicker steering and lower ride height for blistering tarmac pace.',
        'specs' => json_encode([
            'origin' => 'Kurashiki, Japan',
            'lacquer' => 'Passion Red with black and silver Ralliart side striping',
            'chassis' => 'Super AYC active yaw control transmission casing detail',
            'wheels' => 'Enkei white tarmac rally multi-spoke wheels',
            'camber' => 'Period-correct high traction rally alignment',
            'packaging' => 'Ralliart branded collector display case',
            'weight' => '65 grams'
        ]),
        'is_featured' => 1
    ],
    [
        'id' => 'nissan-silvia-s15-spec-r',
        'slug' => 'nissan-silvia-s15-spec-r',
        'name' => 'Nissan Silvia S15 Spec-R Aero',
        'brand' => 'MINI GT',
        'brand_slug' => 'mini-gt',
        'collection_id' => 'jdm-legends',
        'collection_name' => 'JDM Legends',
        'price' => 1850.00,
        'price_formatted' => '₹1,850',
        'original_price' => '₹2,199',
        'scale' => '1:64',
        'material' => 'Diecast Zinc Alloy + Aero Bodykit',
        'image' => 'https://images.unsplash.com/photo-1578632767115-351597cf2477?auto=format&fit=crop&w=1200&q=85',
        'gallery' => json_encode([
            'https://images.unsplash.com/photo-1578632767115-351597cf2477?auto=format&fit=crop&w=1200&q=85'
        ]),
        'tag' => 'DRIFT MONARCH',
        'year' => 2001,
        'chassis_number' => 'NM-S15-SPECR-15',
        'edition_size' => 800,
        'stock_left' => 4,
        'description' => 'The pinnacle of the rear-wheel-drive S-chassis. Sparkling Silver with factory Aero package high spoiler, side skirts, and tuned SR20DET twin-cam turbo engine details.',
        'story' => 'Regarded by drifters worldwide as the sharpest handling Japanese coupe of its generation, dominating D1GP and touge passes alike.',
        'specs' => json_encode([
            'origin' => 'Yokohama, Japan',
            'lacquer' => 'Sparkling Silver Metallic WK1 with high gloss finish',
            'chassis' => 'Diecast metal chassis with angled titanium tip exhaust',
            'wheels' => 'Work Emotion CR Kiwami style bronze concave wheels',
            'camber' => '3.0° drift spec front negative camber',
            'packaging' => 'Collector slide-box with magnetic closure',
            'weight' => '63 grams'
        ]),
        'is_featured' => 1
    ],

    // ==========================================
    // CHAPTER 03: AMERICAN MUSCLE (7 Models)
    // ==========================================
    [
        'id' => 'shelby-gt500-1967',
        'slug' => 'shelby-gt500-1967',
        'name' => '1967 Shelby GT500 Eleanor Fastback',
        'brand' => 'HOT WHEELS',
        'brand_slug' => 'hot-wheels',
        'collection_id' => 'detroit-muscle',
        'collection_name' => 'American Muscle',
        'price' => 1999.00,
        'price_formatted' => '₹1,999',
        'original_price' => '₹2,399',
        'scale' => '1:64',
        'material' => 'Diecast Metal Body + Real Riders Rubber',
        'image' => 'https://images.unsplash.com/photo-1584345604476-8ec5e12e42dd?auto=format&fit=crop&w=1200&q=85',
        'gallery' => json_encode([
            'https://images.unsplash.com/photo-1584345604476-8ec5e12e42dd?auto=format&fit=crop&w=1200&q=85'
        ]),
        'tag' => 'DETROIT RAW',
        'year' => 1967,
        'chassis_number' => 'NM-GT500-ELE-67',
        'edition_size' => 999,
        'stock_left' => 3,
        'description' => 'The ultimate cinematic muscle machine. Pepper Gray metallic with dual black Le Mans stripes, side exhaust outlets, functional hood pins, and massive 428 Cobra Jet V8 under the hood.',
        'story' => 'Carroll Shelby turned the handsome Mustang pony car into a thundering apex predator with fiberglass body enhancements, twin Holley 4-barrel carburetors, and race-bred suspension.',
        'specs' => json_encode([
            'origin' => 'Los Angeles, California, USA',
            'lacquer' => 'Pepper Gray metallic with gloss black twin racing stripes',
            'chassis' => 'Heavy diecast zinc metal chassis with dual side pipe exits',
            'wheels' => 'Authentic Real Riders Halibrand 10-spoke alloy wheels with Goodyear tires',
            'camber' => 'Period solid rear axle straight line stance',
            'packaging' => 'American Muscle Series acrylic showcase box',
            'weight' => '78 grams (Heavyweight metal/metal)'
        ]),
        'is_featured' => 1
    ],
    [
        'id' => 'chevrolet-corvette-c2-split-window',
        'slug' => 'chevrolet-corvette-c2-split-window',
        'name' => '1963 Corvette C2 Sting Ray Split-Window',
        'brand' => 'HOT WHEELS',
        'brand_slug' => 'hot-wheels',
        'collection_id' => 'detroit-muscle',
        'collection_name' => 'American Muscle',
        'price' => 2200.00,
        'price_formatted' => '₹2,200',
        'original_price' => '₹2,550',
        'scale' => '1:64',
        'material' => 'Diecast Zinc Alloy + Chrome Trim',
        'image' => 'https://images.unsplash.com/photo-1506015391300-4802dc74de2e?auto=format&fit=crop&w=1200&q=85',
        'gallery' => json_encode([
            'https://images.unsplash.com/photo-1506015391300-4802dc74de2e?auto=format&fit=crop&w=1200&q=85'
        ]),
        'tag' => 'STINGRAY TIMELESS',
        'year' => 1963,
        'chassis_number' => 'NM-C2-SPLIT-63',
        'edition_size' => 630,
        'stock_left' => 2,
        'description' => 'Larry Shinoda’s masterpiece produced for only one single model year. Distinctive split rear window spine, hidden pop-up quad headlights, and fuel-injected 327 V8 badge.',
        'story' => 'The 1963 Split-Window Corvette redefined American high performance with independent rear suspension and aerospace-inspired wind-tunnel styling.',
        'specs' => json_encode([
            'origin' => 'St. Louis, Missouri, USA',
            'lacquer' => 'Daytona Blue metallic with hand-painted chrome pinstripe trims',
            'chassis' => 'Full diecast frame with transverse leaf spring mold detail',
            'wheels' => 'Turbine finned cast aluminum wheels with knock-off spinners',
            'camber' => 'Period Sting Ray independent rear suspension stance',
            'packaging' => 'Classic wooden-look collector showcase with acrylic cover',
            'weight' => '72 grams'
        ]),
        'is_featured' => 1
    ],
    [
        'id' => 'dodge-charger-rt-1969',
        'slug' => 'dodge-charger-rt-1969',
        'name' => '1969 Dodge Charger R/T 440 Magnum',
        'brand' => 'HOT WHEELS',
        'brand_slug' => 'hot-wheels',
        'collection_id' => 'detroit-muscle',
        'collection_name' => 'American Muscle',
        'price' => 2050.00,
        'price_formatted' => '₹2,050',
        'original_price' => '₹2,400',
        'scale' => '1:64',
        'material' => 'Diecast Metal Body & Chassis',
        'image' => 'https://images.unsplash.com/photo-1588258219511-64e629cb8325?auto=format&fit=crop&w=1200&q=85',
        'gallery' => json_encode([
            'https://images.unsplash.com/photo-1588258219511-64e629cb8325?auto=format&fit=crop&w=1200&q=85'
        ]),
        'tag' => 'B-BODY ICON',
        'year' => 1969,
        'chassis_number' => 'NM-CHG-440-69',
        'edition_size' => 850,
        'stock_left' => 4,
        'description' => 'The king of American B-body muscle. Triple Black finish with divided front grille, round taillights, bumblebee tail stripe, and heavy-duty 440 Magnum V8 under the hood.',
        'story' => 'With its flying buttress roofline and concealed headlamps, the ’69 Charger was the ultimate symbol of street intimidation and NASCAR aerodynamic warfare.',
        'specs' => json_encode([
            'origin' => 'Hamtramck, Michigan, USA',
            'lacquer' => 'Deep Pitch Black gloss with white bumblebee rear stripe',
            'chassis' => 'Solid metal base with dual dual-exhaust pipe route',
            'wheels' => 'Magnum 500 steel wheels with Goodyear Polyglas white-letter tires',
            'camber' => 'Heavy muscle rear-rake drag posture',
            'packaging' => 'Numbered acrylic display case with vintage Dodge emblem',
            'weight' => '76 grams'
        ]),
        'is_featured' => 1
    ],
    [
        'id' => 'chevrolet-camaro-ss-1969',
        'slug' => 'chevrolet-camaro-ss-1969',
        'name' => '1969 Chevrolet Camaro SS 396',
        'brand' => 'MATCHBOX',
        'brand_slug' => 'matchbox',
        'collection_id' => 'detroit-muscle',
        'collection_name' => 'American Muscle',
        'price' => 1899.00,
        'price_formatted' => '₹1,899',
        'original_price' => '₹2,199',
        'scale' => '1:64',
        'material' => 'Diecast Zinc Alloy + Rubber Tires',
        'image' => 'https://images.unsplash.com/photo-1514316454349-750a7fd3da3a?auto=format&fit=crop&w=1200&q=85',
        'gallery' => json_encode([
            'https://images.unsplash.com/photo-1514316454349-750a7fd3da3a?auto=format&fit=crop&w=1200&q=85'
        ]),
        'tag' => 'SS BIG BLOCK',
        'year' => 1969,
        'chassis_number' => 'NM-CAM69-SS-396',
        'edition_size' => 900,
        'stock_left' => 5,
        'description' => 'Hugger Orange with white hockey-stick side stripes, cowl induction hood, front and rear spoilers, and deep 396 Turbo-Jet big block detailing.',
        'story' => 'The 1969 redesign transformed the Camaro into a wide, menacing street fighter that won both Trans-Am road races and Saturday night drag strip shootouts.',
        'specs' => json_encode([
            'origin' => 'Norwood, Ohio, USA',
            'lacquer' => 'Hugger Orange with white hockey-stick stripes',
            'chassis' => 'Full diecast underbody with front subframe detail',
            'wheels' => 'Rally wheels with stainless steel center caps and trim rings',
            'camber' => 'Period street muscle stance',
            'packaging' => 'Vintage collector blister packaging with protective clamshell',
            'weight' => '70 grams'
        ]),
        'is_featured' => 1
    ],
    [
        'id' => 'ford-gt40-mkii-le-mans-1966',
        'slug' => 'ford-gt40-mkii-le-mans-1966',
        'name' => 'Ford GT40 Mk II #2 Le Mans Winner',
        'brand' => 'MINI GT',
        'brand_slug' => 'mini-gt',
        'collection_id' => 'detroit-muscle',
        'collection_name' => 'American Muscle',
        'price' => 2400.00,
        'price_formatted' => '₹2,400',
        'original_price' => '₹2,800',
        'scale' => '1:64',
        'material' => 'Diecast Metal + Photo-Etched Grille',
        'image' => 'https://images.unsplash.com/photo-1541348263662-e0c8de4259ba?auto=format&fit=crop&w=1200&q=85',
        'gallery' => json_encode([
            'https://images.unsplash.com/photo-1541348263662-e0c8de4259ba?auto=format&fit=crop&w=1200&q=85'
        ]),
        'tag' => 'LE MANS ROYALTY',
        'year' => 1966,
        'chassis_number' => 'NM-GT40-MK2-02',
        'edition_size' => 660,
        'stock_left' => 3,
        'description' => 'The machine that beat Ferrari at Circuit de la Sarthe. 40-inch roof height, massive 7.0L FE 427 V8, and iconic black livery with silver racing stripes driven by Bruce McLaren and Chris Amon.',
        'story' => 'Ford’s historic 1-2-3 photo finish at the 1966 24 Hours of Le Mans broke European dominance forever and etched American endurance engineering into folklore.',
        'specs' => json_encode([
            'origin' => 'Slough, UK / Dearborn, USA',
            'lacquer' => 'Gloss Black with twin silver Le Mans stripes and #2 roundels',
            'chassis' => 'Aerodynamic belly pan with quad exhaust pipe setup',
            'wheels' => 'Halibrand magnesium pin-drive knock-off wheels with gold spokes',
            'camber' => 'Period Mulsanne straight low-drag camber',
            'packaging' => 'Commemorative Le Mans 1966 presentation acrylic box',
            'weight' => '70 grams'
        ]),
        'is_featured' => 1
    ],
    [
        'id' => 'plymouth-hemi-cuda-1970',
        'slug' => 'plymouth-hemi-cuda-1970',
        'name' => '1970 Plymouth HEMI \'Cuda 426',
        'brand' => 'HOT WHEELS',
        'brand_slug' => 'hot-wheels',
        'collection_id' => 'detroit-muscle',
        'collection_name' => 'American Muscle',
        'price' => 1950.00,
        'price_formatted' => '₹1,950',
        'original_price' => '₹2,250',
        'scale' => '1:64',
        'material' => 'Full Diecast Metal Body + Real Riders',
        'image' => 'https://images.unsplash.com/photo-1619405399517-d7fce0f13302?auto=format&fit=crop&w=1200&q=85',
        'gallery' => json_encode([
            'https://images.unsplash.com/photo-1619405399517-d7fce0f13302?auto=format&fit=crop&w=1200&q=85'
        ]),
        'tag' => 'QUARTER MILE KING',
        'year' => 1970,
        'chassis_number' => 'NM-CUDA-HEMI-70',
        'edition_size' => 700,
        'stock_left' => 4,
        'description' => 'Plum Crazy Purple High Impact color with functional shaker hood scoop, hockey stick 426 HEMI rear quarter graphics, and dual chrome exhaust tips extending through rear valance.',
        'story' => 'One of the rarest and most valuable muscle cars on Earth today. Only a handful of authentic 426 HEMI 4-speed Cudas were produced, defining peak Detroit insanity.',
        'specs' => json_encode([
            'origin' => 'Detroit, Michigan, USA',
            'lacquer' => 'High-Impact Plum Crazy Purple with matte black shaker scoop',
            'chassis' => 'Heavy metal chassis with Dana 60 rear axle mold',
            'wheels' => 'Rallye wheels with Firestone Wide Oval RWL tires',
            'camber' => 'Aggressive muscle drag stance',
            'packaging' => 'Acrylic showcase with mirrored floor plate',
            'weight' => '75 grams'
        ]),
        'is_featured' => 1
    ],
    [
        'id' => 'pontiac-gto-the-judge-1968',
        'slug' => 'pontiac-gto-the-judge-1968',
        'name' => '1968 Pontiac GTO The Judge 400 Ram Air IV',
        'brand' => 'MATCHBOX',
        'brand_slug' => 'matchbox',
        'collection_id' => 'detroit-muscle',
        'collection_name' => 'American Muscle',
        'price' => 1850.00,
        'price_formatted' => '₹1,850',
        'original_price' => '₹2,150',
        'scale' => '1:64',
        'material' => 'Diecast Zinc Alloy + Rubber Tires',
        'image' => 'https://images.unsplash.com/photo-1552519507-da3b142c6e3d?auto=format&fit=crop&w=1200&q=85',
        'gallery' => json_encode([
            'https://images.unsplash.com/photo-1552519507-da3b142c6e3d?auto=format&fit=crop&w=1200&q=85'
        ]),
        'tag' => 'THE JUDGE',
        'year' => 1968,
        'chassis_number' => 'NM-GTO-JUDGE-68',
        'edition_size' => 650,
        'stock_left' => 3,
        'description' => 'Carousel Red with signature "The Judge" fender decals, pedestal rear wing, functional hood-mounted tachometer, and Ram Air IV 400 cubic-inch V8 power.',
        'story' => 'Conceived by John DeLorean to capture the youth muscle culture, The Judge became one of the most celebrated and flamboyant street warriors of the late 1960s.',
        'specs' => json_encode([
            'origin' => 'Pontiac, Michigan, USA',
            'lacquer' => 'Carousel Red with tri-color psychedelic Judge decals',
            'chassis' => 'Diecast base with quad-link rear suspension molding',
            'wheels' => 'Pontiac Rally II steel wheels without trim rings',
            'camber' => 'Authentic Detroit factory stance',
            'packaging' => 'Collector presentation box with commemorative booklet',
            'weight' => '71 grams'
        ]),
        'is_featured' => 1
    ]
];

$prodStmt = $pdo->prepare('
    INSERT INTO products (
        id, slug, name, brand, brand_slug, collection_id, collection_name, price, price_formatted,
        original_price, scale, material, image, gallery, tag, year, chassis_number, edition_size,
        stock_left, description, story, specs, is_featured
    ) VALUES (
        ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?
    )
');

$count = 0;
foreach ($products as $p) {
    $prodStmt->execute([
        $p['id'], $p['slug'], $p['name'], $p['brand'], $p['brand_slug'],
        $p['collection_id'], $p['collection_name'], $p['price'], $p['price_formatted'],
        $p['original_price'], $p['scale'], $p['material'], $p['image'], $p['gallery'],
        $p['tag'], $p['year'], $p['chassis_number'], $p['edition_size'], $p['stock_left'],
        $p['description'], $p['story'], $p['specs'], $p['is_featured']
    ]);
    $count++;
}

echo "Successfully seeded {$count} authentic diecast car products into MySQL neomotors_db!\n";

// Update category specimen counts based on actual products
$pdo->exec('
    UPDATE categories c 
    SET specimen_count = (SELECT COUNT(*) FROM products p WHERE p.collection_id = c.id)
');
// Update brand models count based on actual products
$pdo->exec('
    UPDATE brands b 
    SET models_count = (SELECT COUNT(*) FROM products p WHERE p.brand = b.name OR p.brand_slug = b.slug)
');

echo "Category and brand counts synchronized!\n";
echo "Done.\n";
