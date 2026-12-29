const CACHE_PREFIX = 'gsu_public_v1_'
const DEFAULT_MAX_AGE_MS = 24 * 60 * 60 * 1000 // 24 jam

export function readPublicCache(key, maxAgeMs = DEFAULT_MAX_AGE_MS) {
  if (typeof window === 'undefined') return null
  try {
    const raw = window.localStorage.getItem(CACHE_PREFIX + key)
    if (!raw) return null
    const parsed = JSON.parse(raw)
    if (!parsed || typeof parsed !== 'object' || !('data' in parsed)) return null
    if (maxAgeMs > 0 && typeof parsed.ts === 'number' && Date.now() - parsed.ts > maxAgeMs) {
      return null
    }
    return parsed.data
  } catch {
    return null
  }
}

export function writePublicCache(key, data) {
  if (typeof window === 'undefined' || data === null || data === undefined) return
  try {
    window.localStorage.setItem(
      CACHE_PREFIX + key,
      JSON.stringify({ ts: Date.now(), data })
    )
  } catch {
    // Abaikan jika storage penuh atau private mode
  }
}

export function clearPublicCaches() {
  if (typeof window === 'undefined') return
  try {
    const keysToDelete = []
    for (let i = 0; i < window.localStorage.length; i += 1) {
      const k = window.localStorage.key(i)
      if (k && k.startsWith(CACHE_PREFIX)) {
        keysToDelete.push(k)
      }
    }
    keysToDelete.forEach((k) => window.localStorage.removeItem(k))
  } catch {
    // Abaikan jika storage tidak tersedia
  }
}
