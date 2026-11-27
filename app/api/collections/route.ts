import { NextRequest, NextResponse } from 'next/server'
import { fetchFromPhpBackend } from '@/lib/server-db'
import { COLLECTIONS } from '@/lib/data'

export async function GET(request: NextRequest) {
  const { searchParams } = new URL(request.url)
  const id = searchParams.get('id') || ''

  const params: Record<string, string> = {}
  if (id) params.id = id

  // Fetch live categories from MySQL database
  const result = await fetchFromPhpBackend('collections.php', params)

  if (result && result.success && result.data) {
    return NextResponse.json(result)
  }

  // Fallback to synchronized collections
  if (id) {
    const single = COLLECTIONS.find((c) => c.id === id)
    if (single) {
      return NextResponse.json({ success: true, data: single })
    }
    return NextResponse.json({ success: false, error: 'Category not found' }, { status: 404 })
  }

  return NextResponse.json({ success: true, data: COLLECTIONS, count: COLLECTIONS.length })
}

