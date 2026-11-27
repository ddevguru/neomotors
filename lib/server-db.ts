import { exec } from 'child_process'
import { promisify } from 'util'
import path from 'path'

const execPromise = promisify(exec)

/**
 * Fetch GET from PHP Backend API:
 * 1. Tries http://127.0.0.1:8000/backend/api/... (if PHP web server is running)
 * 2. If port 8000 is not reachable, executes `php backend/api/...` directly via CLI with MySQL connection!
 */
export async function fetchFromPhpBackend(endpoint: string, queryParams: Record<string, string> = {}) {
  // 1. Try PHP Web Server on port 8000
  try {
    const url = new URL(`http://127.0.0.1:8000/backend/api/${endpoint}`)
    for (const [k, v] of Object.entries(queryParams)) {
      if (v) url.searchParams.set(k, v)
    }

    const res = await fetch(url.toString(), {
      headers: { Accept: 'application/json' },
      signal: AbortSignal.timeout(1200),
    })

    if (res.ok) {
      const data = await res.json()
      if (data && data.success) {
        return data
      }
    }
  } catch (webErr) {
    // Port 8000 not reachable or timed out - continue to CLI fallback
  }

  // 2. Direct PHP CLI invocation which connects to MySQL `neomotors_db`
  try {
    const scriptPath = path.join(process.cwd(), 'backend', 'api', endpoint)
    const queryString = Object.entries(queryParams)
      .filter(([_, v]) => Boolean(v))
      .map(([k, v]) => `${encodeURIComponent(k)}=${encodeURIComponent(v)}`)
      .join('&')

    const env = {
      ...process.env,
      QUERY_STRING: queryString,
      REQUEST_METHOD: 'GET',
    }

    const { stdout } = await execPromise(`php "${scriptPath}"`, { env, timeout: 6000 })
    const jsonStart = stdout.indexOf('{')
    if (jsonStart !== -1) {
      const parsed = JSON.parse(stdout.substring(jsonStart))
      return parsed
    }
  } catch (cliErr) {
    console.error(`[Server-DB] Error querying ${endpoint} via PHP CLI:`, cliErr)
  }

  return null
}

/**
 * POST to PHP Backend API:
 * 1. Tries http://127.0.0.1:8000/backend/api/... with POST JSON
 * 2. Falls back to CLI execution if port 8000 is not running
 */
export async function postToPhpBackend(endpoint: string, body: any = {}, queryParams: Record<string, string> = {}) {
  // 1. Try PHP Web Server on port 8000
  try {
    const url = new URL(`http://127.0.0.1:8000/backend/api/${endpoint}`)
    for (const [k, v] of Object.entries(queryParams)) {
      if (v) url.searchParams.set(k, v)
    }

    const res = await fetch(url.toString(), {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        Accept: 'application/json',
      },
      body: JSON.stringify(body),
      signal: AbortSignal.timeout(2000),
    })

    const data = await res.json()
    return data
  } catch (webErr) {
    // Port 8000 not reachable or timed out - continue to CLI fallback
  }

  // 2. Direct PHP CLI execution
  try {
    const scriptPath = path.join(process.cwd(), 'backend', 'api', endpoint)
    const queryString = Object.entries(queryParams)
      .filter(([_, v]) => Boolean(v))
      .map(([k, v]) => `${encodeURIComponent(k)}=${encodeURIComponent(v)}`)
      .join('&')

    const jsonInput = JSON.stringify(body).replace(/"/g, '\\"')
    const cmd = `php -r "$_SERVER['REQUEST_METHOD'] = 'POST'; $_SERVER['QUERY_STRING'] = '${queryString}'; parse_str('${queryString}', $_GET); ob_start(); require '${scriptPath.replace(/\\/g, '/')}';"`
    
    // Pass JSON payload via stdin using node child_process
    const { spawn } = await import('child_process')
    return new Promise((resolve) => {
      const child = spawn('php', [scriptPath], {
        env: {
          ...process.env,
          REQUEST_METHOD: 'POST',
          QUERY_STRING: queryString,
          CONTENT_TYPE: 'application/json',
        },
      })

      let stdout = ''
      let stderr = ''

      child.stdout.on('data', (d) => { stdout += d.toString() })
      child.stderr.on('data', (d) => { stderr += d.toString() })

      child.stdin.write(JSON.stringify(body))
      child.stdin.end()

      child.on('close', () => {
        const jsonStart = stdout.indexOf('{')
        if (jsonStart !== -1) {
          try {
            resolve(JSON.parse(stdout.substring(jsonStart)))
            return
          } catch (e) {}
        }
        resolve({ success: false, error: stderr || 'Execution failed' })
      })
    })
  } catch (cliErr: any) {
    return { success: false, error: cliErr?.message || 'Server error' }
  }
}
