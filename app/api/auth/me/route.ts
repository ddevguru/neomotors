import { NextRequest, NextResponse } from 'next/server'
import { fetchFromPhpBackend } from '@/lib/server-db'

export async function GET(req: NextRequest) {
  try {
    const token = req.headers.get('Authorization') || req.nextUrl.searchParams.get('token') || ''
    const userId = req.nextUrl.searchParams.get('user_id') || ''

    const result = await fetchFromPhpBackend('auth.php', { token, user_id: userId })
    if (result && result.success) {
      return NextResponse.json(result)
    }
    return NextResponse.json(result || { success: false, error: 'Unauthorized' }, { status: 401 })
  } catch (err: any) {
    return NextResponse.json({ success: false, error: err?.message || 'Server error' }, { status: 500 })
  }
}

