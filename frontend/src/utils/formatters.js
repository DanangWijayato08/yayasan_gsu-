/**
 * Format angka menjadi mata uang Rupiah penuh (contoh: Rp100.000).
 */
export function formatRupiah(value) {
  return 'Rp' + Number(value || 0).toLocaleString('id-ID')
}

/**
 * Format angka Rupiah ringkas untuk ringkasan kampanye (contoh: Rp1,2M atau Rp850Jt).
 */
export function formatCompactRupiah(value) {
  const num = Number(value || 0)
  if (num >= 1_000_000_000) {
    return `Rp${(num / 1_000_000_000).toLocaleString('id-ID', { minimumFractionDigits: 1, maximumFractionDigits: 1 })}M`
  }
  if (num >= 1_000_000) {
    return `Rp${Math.round(num / 1_000_000).toLocaleString('id-ID')}Jt`
  }
  return formatRupiah(num)
}

/**
 * Normalisasi URL Google Maps Embed yang aman untuk iframe.
 */
export function resolveGoogleMapsEmbedUrl(rawEmbed, fallbackAddress = '') {
  let url = typeof rawEmbed === 'string' ? rawEmbed.trim() : ''

  if (!url) {
    const query = fallbackAddress || 'Yayasan GSU'
    return `https://maps.google.com/maps?q=${encodeURIComponent(query)}&z=17&hl=id&output=embed`
  }

  const iframeMatch = url.match(/src=["']([^"']+)["']/i)
  if (iframeMatch) {
    url = iframeMatch[1]
  }

  if (url.includes('/maps/embed') || url.includes('output=embed')) {
    if (url.includes('output=embed') && !url.includes('z=')) {
      url += '&z=17&hl=id'
    }
    return url
  }

  const placeMatch = url.match(/\/maps\/place\/([^/@]+)/i)
  if (placeMatch) {
    const place = decodeURIComponent(placeMatch[1].replace(/\+/g, ' '))
    return `https://maps.google.com/maps?q=${encodeURIComponent(place)}&z=17&hl=id&output=embed`
  }

  const coordMatch = url.match(/@(-?\d+\.\d+),(-?\d+\.\d+)/)
  if (coordMatch) {
    return `https://maps.google.com/maps?q=${coordMatch[1]},${coordMatch[2]}&z=17&hl=id&output=embed`
  }

  if (url.includes('maps.app.goo.gl') || (!url.startsWith('http://') && !url.startsWith('https://'))) {
    const query = url.includes('maps.app.goo.gl') ? (fallbackAddress || 'Yayasan GSU') : url
    return `https://maps.google.com/maps?q=${encodeURIComponent(query)}&z=17&hl=id&output=embed`
  }

  return url
}

/**
 * Bangun URL Google Maps yang valid untuk dibuka langsung di tab/aplikasi Maps
 * (TIDAK pernah mengembalikan URL /maps/embed atau output=embed).
 */
export function resolveGoogleMapsDirectUrl(rawEmbed, fallbackAddress = '') {
  const raw = typeof rawEmbed === 'string' ? rawEmbed.trim() : ''
  const isEmbedUrl = raw.includes('/maps/embed') || raw.includes('output=embed') || raw.includes('<iframe')

  if (raw && !isEmbedUrl && (raw.includes('maps.app.goo.gl') || raw.includes('google.com/maps'))) {
    return raw
  }

  const destination = (fallbackAddress || '').trim() || 'Yayasan Gerakan Sedekah Umat'
  return `https://www.google.com/maps/dir/?api=1&destination=${encodeURIComponent(destination)}`
}
