import { NextRequest, NextResponse } from 'next/server'
import { postToPhpBackend } from '@/lib/server-db'

export async function POST(req: NextRequest) {
  try {
    const body = await req.json()
    const result = await postToPhpBackend('auth.php', body, { action: 'register' })

    if (result && result.success) {
      return NextResponse.json(result, { status: 201 })
    }
    return NextResponse.json(result || { success: false, error: 'Registration failed' }, { status: 400 })
  } catch (err: any) {
    return NextResponse.json({ success: false, error: err?.message || 'Server error' }, { status: 500 })
  }
}

