import { NextRequest, NextResponse } from 'next/server'
import { fetchFromPhpBackend } from '@/lib/server-db'
import { PRODUCTS, Product } from '@/lib/data'

export async function GET(request: NextRequest) {
  const { searchParams } = new URL(request.url)
  const collection = searchParams.get('collection') || ''
  const brand = searchParams.get('brand') || ''
  const search = searchParams.get('search') || ''
  const slug = searchParams.get('slug') || ''
  const id = searchParams.get('id') || ''

  const params: Record<string, string> = {}
  if (collection && collection !== 'all') params.collection = collection
  if (brand && brand !== 'all') params.brand = brand
  if (search) params.search = search
  if (slug) params.slug = slug
  if (id) params.id = id

  // Fetch live from MySQL database via PHP backend
  const result = await fetchFromPhpBackend('products.php', params)

  if (result && result.success && result.data) {
    return NextResponse.json(result)
  }

  // Graceful fallback to rich synchronized dataset in lib/data.ts
  if (slug || id) {
    const single = PRODUCTS.find((p) => p.slug === (slug || id) || p.id === (slug || id))
    if (single) {
      return NextResponse.json({ success: true, data: single })
    }
    return NextResponse.json({ success: false, error: 'Product not found' }, { status: 404 })
  }

  let filtered = [...PRODUCTS]
  if (params.collection) {
    filtered = filtered.filter((p) => p.collectionId === params.collection)
  }
  if (params.brand) {
    filtered = filtered.filter((p) => p.brand.toLowerCase() === params.brand.toLowerCase())
  }
  if (params.search) {
    const q = params.search.toLowerCase()
    filtered = filtered.filter(
      (p) =>
        p.name.toLowerCase().includes(q) ||
        p.brand.toLowerCase().includes(q) ||
        p.description.toLowerCase().includes(q)
    )
  }

  return NextResponse.json({ success: true, data: filtered, count: filtered.length })
}

