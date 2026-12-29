import axios from 'axios'

function getBaseApiUrl() {
  const envUrl = (import.meta.env.VITE_API_URL || '').trim()
  if (typeof window !== 'undefined') {
    const host = window.location.hostname
    const isLocalHost = host === 'localhost' || host === '127.0.0.1'
    const isPrivateLan =
      /^192\.168\./.test(host) ||
      /^10\./.test(host) ||
      /^172\.(1[6-9]|2\d|3[0-1])\./.test(host) ||
      /^100\./.test(host)

    // Saat dijalankan lokal (vite dev / vite preview di localhost atau IP LAN),
    // gunakan relative path '/api' agar otomatis di-proxy ke backend Laravel lokal tanpa CORS/DNS error.
    if (isLocalHost || isPrivateLan) {
      return '/api'
    }
  }
  // Same-Origin default di produksi: jika VITE_API_URL kosong atau '/api', gunakan '/api' tanpa CORS preflight.
  if (!envUrl || envUrl === '/api') {
    return '/api'
  }
  return envUrl
}

const API_URL = getBaseApiUrl()

const api = axios.create({
  baseURL: API_URL,
  headers: { 'Content-Type': 'application/json' },
})

api.interceptors.request.use((config) => {
  const token = localStorage.getItem('auth_token')
  if (token) {
    config.headers.Authorization = `Bearer ${token}`
  }
  return config
})

function upgradeInsecureStorageUrls(value) {
  if (typeof window === 'undefined' || window.location.protocol !== 'https:') {
    return value
  }
  const insecurePrefix = `http://${window.location.host}/storage/`
  if (typeof value === 'string') {
    return value.startsWith(insecurePrefix)
      ? `/storage/${value.slice(insecurePrefix.length)}`
      : value
  }
  if (Array.isArray(value)) {
    return value.map(upgradeInsecureStorageUrls)
  }
  if (value && typeof value === 'object') {
    const out = {}
    for (const [k, v] of Object.entries(value)) {
      out[k] = upgradeInsecureStorageUrls(v)
    }
    return out
  }
  return value
}

api.interceptors.response.use(
  (response) => {
    if (response?.data) {
      response.data = upgradeInsecureStorageUrls(response.data)
    }
    return response
  },
  (error) => {
    if (error.response && error.response.status === 401) {
      localStorage.removeItem('auth_token')
      if (
        typeof window !== 'undefined' &&
        window.location.pathname.startsWith('/admin') &&
        window.location.pathname !== '/admin/login'
      ) {
        window.location.href = '/admin/login'
      }
    }
    return Promise.reject(error)
  }
)

export default api
