/**
 * Normalisasi nomor WhatsApp dari berbagai format input CMS
 * (mis. "0812-3456-7890", "+62 812 3456 7890", "62812...")
 * menjadi format internasional digit-saja yang valid untuk https://wa.me/ ("6281234567890").
 */
export function normalizeWhatsAppNumber(raw) {
  if (!raw) return ''
  let digits = String(raw).replace(/\D/g, '')
  if (!digits) return ''

  if (digits.startsWith('00')) {
    digits = digits.slice(2)
  }

  if (digits.startsWith('0')) {
    digits = '62' + digits.slice(1)
  } else if (digits.startsWith('8')) {
    digits = '62' + digits
  }

  return digits
}

/**
 * Bangun URL WhatsApp yang aman dengan payload pesan ter-encode penuh.
 */
export function buildWhatsAppUrl(rawPhone, message = '') {
  const phone = normalizeWhatsAppNumber(rawPhone)
  if (!phone) return ''
  if (!message) return `https://wa.me/${phone}`
  return `https://wa.me/${phone}?text=${encodeURIComponent(message)}`
}
