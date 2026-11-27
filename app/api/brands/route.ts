import { NextRequest, NextResponse } from 'next/server'
import { fetchFromPhpBackend } from '@/lib/server-db'
import { BRANDS } from '@/lib/data'

export async function GET(request: NextRequest) {
  const { searchParams } = new URL(request.url)
  const slug = searchParams.get('slug') || ''

  const params: Record<string, string> = {}
  if (slug) params.slug = slug

  // Fetch live brands from MySQL database
  const result = await fetchFromPhpBackend('brands.php', params)

  if (result && result.success && result.data) {
    return NextResponse.json(result)
  }

  // Fallback
  if (slug) {
    const single = BRANDS.find((b) => b.slug === slug)
    if (single) {
      return NextResponse.json({ success: true, data: single })
    }
    return NextResponse.json({ success: false, error: 'Brand not found' }, { status: 404 })
  }

  return NextResponse.json({ success: true, data: BRANDS, count: BRANDS.length })
}

