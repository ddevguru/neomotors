import { NextRequest, NextResponse } from 'next/server'
import { postToPhpBackend } from '@/lib/server-db'

export async function POST(req: NextRequest) {
  try {
    const body = await req.json()
    const result = await postToPhpBackend('auth.php', body, { action: 'login' })

    if (result && result.success) {
      return NextResponse.json(result)
    }
    return NextResponse.json(result || { success: false, error: 'Sign in failed' }, { status: 401 })
  } catch (err: any) {
    return NextResponse.json({ success: false, error: err?.message || 'Server error' }, { status: 500 })
  }
}

