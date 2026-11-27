/**
 * NEO / MOTORS - API Data Fetcher Client
 * Connects the Next.js storefront with the PHP MySQL backend.
 * Provides live synchronization with MySQL database and graceful fallback.
 */

import { COLLECTIONS, PRODUCTS, BRANDS, Product, Collection, Brand } from './data'

const getApiBase = () => {
  if (typeof window !== 'undefined') {
    // In client browser, use internal API route or direct PHP backend
    return process.env.NEXT_PUBLIC_API_URL || '/api'
  }
  return process.env.NEXT_PUBLIC_API_URL || 'http://127.0.0.1:8000/backend/api'
}

/**
 * Fetch all categories / collections from MySQL database
 */
export async function getCollections(): Promise<Collection[]> {
  const base = getApiBase()
  const endpoints = base.includes('/backend/api')
    ? [`${base}/collections.php`, '/api/collections']
    : [`${base}/collections`, 'http://localhost:8000/backend/api/collections.php']

  for (const url of endpoints) {
    try {
      const res = await fetch(url, {
        next: { revalidate: 15 },
        headers: { Accept: 'application/json' },
      })
      if (!res.ok) continue
      const json = await res.json()
      if (json.success && Array.isArray(json.data) && json.data.length > 0) {
        return json.data.map((item: any) => ({
          id: item.id,
          number: item.number || '01',
          tag: item.tag || 'CURATED ARCHIVE',
          badge: item.badge || `${item.specimenCount || item.specimen_count || 0} MODELS`,
          title: item.title,
          marques: item.marques || '',
          copy: item.copy || '',
          lead: item.lead || item.copy || '',
          image: item.image,
          color: item.color || '#8A1538',
          heroBanner: item.heroBanner || item.hero_banner || item.image,
          specimenCount: Number(item.specimenCount || item.specimen_count || item.live_specimen_count) || 0,
        }))
      }
    } catch (err) {
      // try next endpoint
    }
  }

  return COLLECTIONS
}

/**
 * Fetch products from MySQL database with optional filters
 */
export async function getProducts(filters?: {
  collection?: string
  brand?: string
  search?: string
}): Promise<Product[]> {
  const base = getApiBase()
  const isPhpDirect = base.includes('/backend/api')
  const endpointBase = isPhpDirect ? `${base}/products.php` : `${base}/products`

  const tryFetch = async (targetBase: string) => {
    const url = new URL(targetBase, typeof window !== 'undefined' ? window.location.origin : 'http://127.0.0.1:3000')
    if (filters?.collection && filters.collection !== 'all') url.searchParams.set('collection', filters.collection)
    if (filters?.brand && filters.brand !== 'all') url.searchParams.set('brand', filters.brand)
    if (filters?.search) url.searchParams.set('search', filters.search)

    const res = await fetch(url.toString(), {
      next: { revalidate: 15 },
      headers: { Accept: 'application/json' },
    })
    if (!res.ok) throw new Error(`HTTP error ${res.status}`)
    const json = await res.json()
    if (json.success && Array.isArray(json.data) && json.data.length > 0) {
      return json.data.map((p: any) => ({
        id: p.id,
        slug: p.slug || p.id,
        name: p.name,
        brand: p.brand,
        collectionId: p.collectionId || p.collection_id,
        collectionName: p.collectionName || p.collection_name,
        price: Number(p.price) || 0,
        priceFormatted: p.priceFormatted || p.price_formatted || `₹${Number(p.price).toLocaleString('en-IN')}`,
        originalPrice: p.originalPrice || p.original_price || undefined,
        scale: p.scale || '1:64',
        material: p.material || 'Diecast Zinc Alloy',
        image: p.image,
        gallery: Array.isArray(p.gallery) && p.gallery.length > 0 ? p.gallery : (typeof p.gallery === 'string' ? JSON.parse(p.gallery || '[]') : [p.image]),
        tag: p.tag || 'FEATURED',
        year: Number(p.year) || 2024,
        chassisNumber: p.chassisNumber || p.chassis_number || 'NM-001',
        editionSize: Number(p.editionSize || p.edition_size) || 999,
        stockLeft: Number(p.stockLeft ?? p.stock_left) ?? 5,
        description: p.description || '',
        story: p.story || '',
        specs: typeof p.specs === 'object' && p.specs !== null ? p.specs : (typeof p.specs === 'string' ? JSON.parse(p.specs || '{}') : {
          origin: 'Global Archive',
          lacquer: 'OEM Clear Coat',
          chassis: 'Diecast Metal',
          wheels: 'Real Rubber Tires',
          camber: 'Neutral',
          packaging: 'Collector Box',
          weight: '68 grams'
        })
      }))
    }
    return null
  }

  try {
    const data = await tryFetch(endpointBase)
    if (data && data.length > 0) return data
  } catch (err) {
    // Try fallback endpoint
    try {
      const fallbackUrl = isPhpDirect ? '/api/products' : 'http://localhost:8000/backend/api/products.php'
      const data = await tryFetch(fallbackUrl)
      if (data && data.length > 0) return data
    } catch (e2) {
      // Continue to local dataset
    }
  }

  // Filter fallback static data
  let result = [...PRODUCTS]
  if (filters?.collection && filters.collection !== 'all') {
    result = result.filter(p => p.collectionId === filters.collection)
  }
  if (filters?.brand && filters.brand !== 'all') {
    result = result.filter(p => p.brand.toLowerCase() === filters.brand?.toLowerCase())
  }
  if (filters?.search) {
    const q = filters.search.toLowerCase()
    result = result.filter(p => p.name.toLowerCase().includes(q) || p.brand.toLowerCase().includes(q))
  }
  return result
}

/**
 * Fetch single product by slug or id from MySQL database
 */
export async function getProductBySlug(slug: string): Promise<Product | null> {
  const base = getApiBase()
  const isPhpDirect = base.includes('/backend/api')
  const endpointBase = isPhpDirect ? `${base}/products.php` : `${base}/products`

  const tryFetch = async (targetBase: string) => {
    const url = new URL(targetBase, typeof window !== 'undefined' ? window.location.origin : 'http://127.0.0.1:3000')
    url.searchParams.set('slug', slug)

    const res = await fetch(url.toString(), {
      next: { revalidate: 15 },
      headers: { Accept: 'application/json' },
    })
    if (!res.ok) throw new Error(`HTTP error ${res.status}`)
    const json = await res.json()
    if (json.success && json.data) {
      const p = json.data
      return {
        id: p.id,
        slug: p.slug || p.id,
        name: p.name,
        brand: p.brand,
        collectionId: p.collectionId || p.collection_id,
        collectionName: p.collectionName || p.collection_name,
        price: Number(p.price) || 0,
        priceFormatted: p.priceFormatted || p.price_formatted || `₹${Number(p.price).toLocaleString('en-IN')}`,
        originalPrice: p.originalPrice || p.original_price || undefined,
        scale: p.scale || '1:64',
        material: p.material || 'Diecast Zinc Alloy',
        image: p.image,
        gallery: Array.isArray(p.gallery) && p.gallery.length > 0 ? p.gallery : (typeof p.gallery === 'string' ? JSON.parse(p.gallery || '[]') : [p.image]),
        tag: p.tag || 'FEATURED',
        year: Number(p.year) || 2024,
        chassisNumber: p.chassisNumber || p.chassis_number || 'NM-001',
        editionSize: Number(p.editionSize || p.edition_size) || 999,
        stockLeft: Number(p.stockLeft ?? p.stock_left) ?? 5,
        description: p.description || '',
        story: p.story || '',
        specs: typeof p.specs === 'object' && p.specs !== null ? p.specs : (typeof p.specs === 'string' ? JSON.parse(p.specs || '{}') : {})
      }
    }
    return null
  }

  try {
    const data = await tryFetch(endpointBase)
    if (data) return data
  } catch (err) {
    try {
      const fallbackUrl = isPhpDirect ? '/api/products' : 'http://localhost:8000/backend/api/products.php'
      const data = await tryFetch(fallbackUrl)
      if (data) return data
    } catch (e2) {}
  }

  return PRODUCTS.find(p => p.slug === slug || p.id === slug) || null
}

/**
 * Fetch all brands from MySQL database
 */
export async function getBrands(): Promise<Brand[]> {
  const base = getApiBase()
  const endpoints = base.includes('/backend/api')
    ? [`${base}/brands.php`, '/api/brands']
    : [`${base}/brands`, 'http://localhost:8000/backend/api/brands.php']

  for (const url of endpoints) {
    try {
      const res = await fetch(url, {
        next: { revalidate: 15 },
        headers: { Accept: 'application/json' },
      })
      if (!res.ok) continue
      const json = await res.json()
      if (json.success && Array.isArray(json.data) && json.data.length > 0) {
        return json.data.map((b: any) => ({
          name: b.name,
          slug: b.slug,
          origin: b.origin,
          founded: b.founded,
          specialty: b.specialty,
          desc: b.desc || b.desc_text,
          longDesc: b.longDesc || b.long_desc || b.desc_text,
          modelsCount: Number(b.modelsCount || b.models_count || b.live_models_count) || 0,
          logoText: b.logoText || b.logo_text || b.name,
          tagline: b.tagline || 'Automotive Scale Art',
          image: b.image
        }))
      }
    } catch (err) {}
  }

  return BRANDS
}
