<?php
/**
 * Synchronize lib/data.ts from neomotors_db MySQL tables
 */
require_once __DIR__ . '/config/db.php';
$pdo = get_db();

$categories = $pdo->query("SELECT * FROM categories ORDER BY number ASC")->fetchAll();
$brands = $pdo->query("SELECT * FROM brands ORDER BY models_count DESC, name ASC")->fetchAll();
$products = $pdo->query("SELECT * FROM products ORDER BY collection_id ASC, id ASC")->fetchAll();

$ts = "export interface Product {\n";
$ts .= "  id: string\n";
$ts .= "  slug: string\n";
$ts .= "  name: string\n";
$ts .= "  brand: string\n";
$ts .= "  collectionId: string\n";
$ts .= "  collectionName: string\n";
$ts .= "  price: number\n";
$ts .= "  priceFormatted: string\n";
$ts .= "  originalPrice?: string\n";
$ts .= "  scale: string\n";
$ts .= "  material: string\n";
$ts .= "  image: string\n";
$ts .= "  gallery: string[]\n";
$ts .= "  tag: string\n";
$ts .= "  year: number\n";
$ts .= "  chassisNumber: string\n";
$ts .= "  editionSize: number\n";
$ts .= "  stockLeft: number\n";
$ts .= "  description: string\n";
$ts .= "  story: string\n";
$ts .= "  specs: {\n";
$ts .= "    origin: string\n";
$ts .= "    lacquer: string\n";
$ts .= "    chassis: string\n";
$ts .= "    wheels: string\n";
$ts .= "    camber: string\n";
$ts .= "    packaging: string\n";
$ts .= "    weight: string\n";
$ts .= "  }\n";
$ts .= "}\n\n";

$ts .= "export interface Collection {\n";
$ts .= "  id: string\n";
$ts .= "  number: string\n";
$ts .= "  tag: string\n";
$ts .= "  badge: string\n";
$ts .= "  title: string\n";
$ts .= "  marques: string\n";
$ts .= "  copy: string\n";
$ts .= "  lead: string\n";
$ts .= "  image: string\n";
$ts .= "  color: string\n";
$ts .= "  heroBanner: string\n";
$ts .= "  specimenCount: number\n";
$ts .= "}\n\n";

$ts .= "export interface Brand {\n";
$ts .= "  name: string\n";
$ts .= "  slug: string\n";
$ts .= "  origin: string\n";
$ts .= "  founded: string\n";
$ts .= "  specialty: string\n";
$ts .= "  desc: string\n";
$ts .= "  longDesc: string\n";
$ts .= "  modelsCount: number\n";
$ts .= "  logoText: string\n";
$ts .= "  tagline: string\n";
$ts .= "  image: string\n";
$ts .= "}\n\n";

// Collections
$ts .= "export const COLLECTIONS: Collection[] = [\n";
foreach ($categories as $c) {
    $ts .= "  {\n";
    $ts .= "    id: " . json_encode($c['id']) . ",\n";
    $ts .= "    number: " . json_encode($c['number']) . ",\n";
    $ts .= "    tag: " . json_encode($c['tag']) . ",\n";
    $ts .= "    badge: " . json_encode($c['badge']) . ",\n";
    $ts .= "    title: " . json_encode($c['title']) . ",\n";
    $ts .= "    marques: " . json_encode($c['marques']) . ",\n";
    $ts .= "    copy: " . json_encode($c['copy']) . ",\n";
    $ts .= "    lead: " . json_encode($c['lead']) . ",\n";
    $ts .= "    image: " . json_encode($c['image']) . ",\n";
    $ts .= "    color: " . json_encode($c['color']) . ",\n";
    $ts .= "    heroBanner: " . json_encode($c['hero_banner']) . ",\n";
    $ts .= "    specimenCount: " . (int)$c['specimen_count'] . ",\n";
    $ts .= "  },\n";
}
$ts .= "]\n\n";

// Brands
$ts .= "export const BRANDS: Brand[] = [\n";
foreach ($brands as $b) {
    $ts .= "  {\n";
    $ts .= "    name: " . json_encode($b['name']) . ",\n";
    $ts .= "    slug: " . json_encode($b['slug']) . ",\n";
    $ts .= "    origin: " . json_encode($b['origin']) . ",\n";
    $ts .= "    founded: " . json_encode($b['founded']) . ",\n";
    $ts .= "    specialty: " . json_encode($b['specialty']) . ",\n";
    $ts .= "    desc: " . json_encode($b['desc_text']) . ",\n";
    $ts .= "    longDesc: " . json_encode($b['long_desc']) . ",\n";
    $ts .= "    modelsCount: " . (int)$b['models_count'] . ",\n";
    $ts .= "    logoText: " . json_encode($b['logo_text']) . ",\n";
    $ts .= "    tagline: " . json_encode($b['tagline']) . ",\n";
    $ts .= "    image: " . json_encode($b['image']) . ",\n";
    $ts .= "  },\n";
}
$ts .= "]\n\n";

// Products
$ts .= "export const PRODUCTS: Product[] = [\n";
foreach ($products as $p) {
    $gallery = json_decode($p['gallery'] ?? '[]', true) ?: [];
    $specs = json_decode($p['specs'] ?? '{}', true) ?: [];

    $ts .= "  {\n";
    $ts .= "    id: " . json_encode($p['id']) . ",\n";
    $ts .= "    slug: " . json_encode($p['slug']) . ",\n";
    $ts .= "    name: " . json_encode($p['name']) . ",\n";
    $ts .= "    brand: " . json_encode($p['brand']) . ",\n";
    $ts .= "    collectionId: " . json_encode($p['collection_id']) . ",\n";
    $ts .= "    collectionName: " . json_encode($p['collection_name']) . ",\n";
    $ts .= "    price: " . (float)$p['price'] . ",\n";
    $ts .= "    priceFormatted: " . json_encode($p['price_formatted']) . ",\n";
    if (!empty($p['original_price'])) {
        $ts .= "    originalPrice: " . json_encode($p['original_price']) . ",\n";
    }
    $ts .= "    scale: " . json_encode($p['scale']) . ",\n";
    $ts .= "    material: " . json_encode($p['material']) . ",\n";
    $ts .= "    image: " . json_encode($p['image']) . ",\n";
    $ts .= "    gallery: " . json_encode($gallery, JSON_UNESCAPED_SLASHES) . ",\n";
    $ts .= "    tag: " . json_encode($p['tag']) . ",\n";
    $ts .= "    year: " . (int)$p['year'] . ",\n";
    $ts .= "    chassisNumber: " . json_encode($p['chassis_number']) . ",\n";
    $ts .= "    editionSize: " . (int)$p['edition_size'] . ",\n";
    $ts .= "    stockLeft: " . (int)$p['stock_left'] . ",\n";
    $ts .= "    description: " . json_encode($p['description']) . ",\n";
    $ts .= "    story: " . json_encode($p['story']) . ",\n";
    $ts .= "    specs: {\n";
    foreach ($specs as $sk => $sv) {
        $ts .= "      " . $sk . ": " . json_encode($sv) . ",\n";
    }
    $ts .= "    },\n";
    $ts .= "  },\n";
}
$ts .= "]\n";

file_put_contents(__DIR__ . '/../lib/data.ts', $ts);
echo "Successfully synchronized lib/data.ts with MySQL database!\n";

