<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { useRoute } from 'vue-router'
import ProgressBar from '../common/ProgressBar.vue'
import { publicService } from '@/services/api/client'
import { buildWhatsAppUrl } from '@/utils/whatsapp'
import { formatRupiah as formatRp } from '@/utils/formatters'
import { readPublicCache, writePublicCache } from '@/utils/publicCache'

const route = useRoute()
const cachedDonation = readPublicCache('donation')
const settings = ref(cachedDonation)
const loadingSettings = ref(!cachedDonation)
const amounts = computed(() =>
  settings.value?.suggested_amounts?.length
    ? settings.value.suggested_amounts
    : [10000, 25000, 50000, 100000, 500000]
)
const selectedAmount = ref(50000)
const customAmount = ref('')
const amountError = ref('')
const method = ref('qris')
const form = ref({ name: '', email: '', phone: '' })
const submitted = ref(false)
const copied = ref(false)
const step = ref(1)
const showQrisModal = ref(false)
const downloadingQris = ref(false)

const finalAmount = computed(() => {
  const raw = String(customAmount.value ?? '').trim()
  if (raw !== '') {
    if (!/^\d+$/.test(raw)) return 0
    const parsed = Number.parseInt(raw, 10)
    return Number.isFinite(parsed) && parsed > 0 ? parsed : 0
  }
  const preset = Number(selectedAmount.value)
  return Number.isFinite(preset) && preset > 0 ? preset : 0
})

const collectedAmount = computed(() => Number(settings.value?.collected_amount ?? 0))
const targetAmount = computed(() => Number(settings.value?.target_amount ?? 0))
const hasTargetProgress = computed(() => Number.isFinite(targetAmount.value) && targetAmount.value > 0)

const activeProgramTitle = computed(() => {
  const fromQuery = typeof route.query.program === 'string' ? route.query.program.trim() : ''
  return fromQuery || settings.value?.title || 'Setiap Rupiah Membawa Harapan'
})

const campaignDescription = computed(() => {
  const desc = typeof settings.value?.description === 'string' ? settings.value.description.trim() : ''
  return desc || 'Setiap donasi yang Anda titipkan disalurkan secara amanah dan transparan kepada penerima manfaat.'
})

const hasQris = computed(() => Boolean(settings.value?.qris_image && String(settings.value.qris_image).trim() !== ''))
const hasBankAccount = computed(() =>
  Boolean(settings.value?.bank_account_number && String(settings.value.bank_account_number).trim() !== '')
)
const hasWhatsapp = computed(() =>
  Boolean(settings.value?.whatsapp_number && String(settings.value.whatsapp_number).trim() !== '')
)

const directWhatsAppUrl = computed(() => {
  if (!hasWhatsapp.value) return ''
  const msg =
    `Assalamu'alaikum Admin Yayasan Gerakan Sedekah Umat,\n` +
    `Saya ingin mengonfirmasi donasi untuk "${activeProgramTitle.value}".\n` +
    `Berikut saya lampirkan bukti transfer/pembayaran QRIS saya. Terima kasih.`
  return buildWhatsAppUrl(settings.value.whatsapp_number, msg)
})

async function copyAccountNumber() {
  const acc = String(settings.value?.bank_account_number || '').trim()
  if (!acc) return

  try {
    if (navigator.clipboard?.writeText) {
      await navigator.clipboard.writeText(acc)
    } else {
      const textarea = document.createElement('textarea')
      textarea.value = acc
      textarea.setAttribute('readonly', '')
      textarea.style.position = 'fixed'
      textarea.style.opacity = '0'
      document.body.appendChild(textarea)
      textarea.select()
      document.execCommand('copy')
      document.body.removeChild(textarea)
    }
    copied.value = true
    setTimeout(() => {
      copied.value = false
    }, 2500)
  } catch {
    copied.value = false
  }
}

async function downloadQris() {
  if (!hasQris.value || downloadingQris.value) return
  const src = settings.value.qris_image
  downloadingQris.value = true

  try {
    const response = await fetch(src)
    if (!response.ok) throw new Error('Gagal mengunduh berkas QRIS')
    const blob = await response.blob()
    const blobUrl = URL.createObjectURL(blob)
    const link = document.createElement('a')
    link.href = blobUrl
    link.download = 'QRIS-Yayasan-GSU.png'
    document.body.appendChild(link)
    link.click()
    document.body.removeChild(link)
    setTimeout(() => URL.revokeObjectURL(blobUrl), 1500)
  } catch {
    const link = document.createElement('a')
    link.href = src
    link.download = 'QRIS-Yayasan-GSU.png'
    link.target = '_blank'
    link.rel = 'noopener noreferrer'
    document.body.appendChild(link)
    link.click()
    document.body.removeChild(link)
  } finally {
    downloadingQris.value = false
  }
}

function handleKeydown(event) {
  if (event.key === 'Escape' && showQrisModal.value) {
    showQrisModal.value = false
  }
}

onMounted(async () => {
  window.addEventListener('keydown', handleKeydown)
  if (settings.value?.suggested_amounts?.length) {
    selectedAmount.value = settings.value.suggested_amounts[0]
  }
  try {
    const response = await publicService.donationSettings()
    settings.value = response.data
    if (response.data) {
      writePublicCache('donation', response.data)
    }
    if (settings.value?.suggested_amounts?.length) {
      selectedAmount.value = settings.value.suggested_amounts[0]
    }
  } catch {
    if (!settings.value) settings.value = null
  } finally {
    loadingSettings.value = false
  }
})

onUnmounted(() => {
  window.removeEventListener('keydown', handleKeydown)
})

function pick(a) {
  selectedAmount.value = a
  customAmount.value = ''
  amountError.value = ''
  step.value = 2
}

function onCustomAmountInput(event) {
  const cleaned = String(event.target.value || '').replace(/\D/g, '')
  customAmount.value = cleaned
  amountError.value = ''
}

function nextOrSubmit() {
  amountError.value = ''
  if (!Number.isFinite(finalAmount.value) || finalAmount.value <= 0) {
    amountError.value = 'Masukkan nominal donasi yang valid (lebih dari Rp0).'
    step.value = 1
    return
  }

  if (step.value === 1) {
    step.value = 2
    return
  }

  if (step.value === 2) {
    step.value = 3
    return
  }

  if (!hasWhatsapp.value) {
    submitted.value = true
    setTimeout(() => (submitted.value = false), 4000)
    return
  }

  const rawPhone = settings.value.whatsapp_number
  const donorName = form.value.name?.trim() || 'Hamba Allah'
  const methodLabel = method.value === 'qris' ? 'QRIS' : method.value === 'transfer' ? 'Transfer Bank' : 'E-Wallet'

  let msg = `*Konfirmasi Donasi Yayasan GSU*\n`
  msg += `--------------------------------\n`
  msg += `Nama Donatur : ${donorName}\n`
  if (form.value.phone?.trim()) msg += `No. WhatsApp : ${form.value.phone.trim()}\n`
  if (form.value.email?.trim()) msg += `Email        : ${form.value.email.trim()}\n`
  msg += `Nominal      : ${formatRp(finalAmount.value)}\n`
  msg += `Metode Bayar : ${methodLabel}\n`
  msg += `Program      : ${activeProgramTitle.value}\n`
  msg += `--------------------------------\n`
  msg += `Mohon konfirmasi dan info penyaluran. Terima kasih.`

  const waUrl = buildWhatsAppUrl(rawPhone, msg)
  if (waUrl) {
    window.open(waUrl, '_blank', 'noopener,noreferrer')
  }
  submitted.value = true
  setTimeout(() => (submitted.value = false), 3500)
}

const actionButtonLabel = computed(() => {
  if (step.value === 1) return `Lanjut ke Data Donatur (${formatRp(finalAmount.value)})`
  if (step.value === 2) return `Lanjut ke Pembayaran (${formatRp(finalAmount.value)})`
  return hasWhatsapp.value
    ? `Konfirmasi Donasi ${formatRp(finalAmount.value)} via WhatsApp`
    : `Selesaikan Donasi ${formatRp(finalAmount.value)}`
})
</script>

<template>
  <div class="donate-layout">
    <!-- KOLOM KIRI (ATAS DI MOBILE): Saluran Donasi Langsung (QRIS & Transfer Bank) -->
    <aside class="donate-direct card" aria-label="Saluran Donasi Langsung">
      <div class="donate-direct__head">
        <span class="donate-direct__badge">
          <i class="fa-solid fa-bolt"></i> Saluran Donasi Langsung
        </span>
        <h2>QRIS &amp; Transfer Bank</h2>
        <p>
          <template v-if="hasQris && hasBankAccount">
            Pindai kode QRIS atau salin nomor rekening resmi Yayasan Gerakan Sedekah Umat untuk berdonasi langsung.
          </template>
          <template v-else-if="hasQris">
            Pindai kode QRIS resmi Yayasan Gerakan Sedekah Umat untuk berdonasi langsung melalui m-Banking atau E-Wallet.
          </template>
          <template v-else-if="hasBankAccount">
            Salin nomor rekening resmi Yayasan Gerakan Sedekah Umat untuk berdonasi melalui transfer bank.
          </template>
          <template v-else>
            Gunakan saluran resmi Yayasan Gerakan Sedekah Umat untuk menyalurkan donasi Anda.
          </template>
        </p>
      </div>

      <div v-if="loadingSettings" class="donate-direct__loading">
        <i class="fa-solid fa-spinner fa-spin"></i>
        <span>Memuat saluran donasi...</span>
      </div>

      <template v-else>
        <!-- Blok QRIS -->
        <section v-if="hasQris" class="direct-block direct-qris" aria-label="Pembayaran QRIS">
          <div class="direct-block__title">
            <i class="fa-solid fa-qrcode"></i>
            <span>Scan QRIS (Semua Bank &amp; E-Wallet)</span>
          </div>

          <div class="direct-qris__frame">
            <img
              :src="settings.qris_image"
              alt="Kode QRIS Resmi Yayasan Gerakan Sedekah Umat"
              class="direct-qris__img"
            />
          </div>

          <p class="direct-qris__caption">
            Scan lewat m-Banking (BCA, Mandiri, BNI, BRI, dll.) atau E-Wallet (GoPay, OVO, DANA, LinkAja, ShopeePay).
          </p>

          <div class="direct-qris__actions">
            <button type="button" class="direct-btn direct-btn--outline" @click="showQrisModal = true">
              <i class="fa-solid fa-magnifying-glass-plus"></i>
              <span>Perbesar QRIS</span>
            </button>
            <button
              type="button"
              class="direct-btn direct-btn--secondary"
              :disabled="downloadingQris"
              @click="downloadQris"
            >
              <i :class="downloadingQris ? 'fa-solid fa-spinner fa-spin' : 'fa-solid fa-download'"></i>
              <span>{{ downloadingQris ? 'Mengunduh...' : 'Unduh QRIS' }}</span>
            </button>
          </div>
        </section>

        <!-- Blok Transfer Bank -->
        <section v-if="hasBankAccount" class="direct-block direct-bank" aria-label="Transfer Bank">
          <div class="direct-block__title">
            <i class="fa-solid fa-building-columns"></i>
            <span>Transfer Rekening Bank</span>
          </div>

          <div class="direct-bank__card">
            <div class="direct-bank__details">
              <span class="direct-bank__name">{{ settings?.bank_name || 'Bank Syariah Indonesia' }}</span>
              <strong class="direct-bank__number">{{ settings.bank_account_number }}</strong>
              <span class="direct-bank__holder">
                a.n. {{ settings?.bank_account_holder || 'Yayasan Gerakan Sedekah Umat' }}
              </span>
            </div>

            <button
              type="button"
              class="donate__copy-btn"
              :class="{ 'donate__copy-btn--copied': copied }"
              @click="copyAccountNumber"
            >
              <i class="fa-solid" :class="copied ? 'fa-check' : 'fa-copy'"></i>
              <span>{{ copied ? 'Nomor rekening disalin!' : 'Salin Rekening' }}</span>
            </button>
          </div>
        </section>

        <!-- Pesan jika keduanya belum diisi -->
        <div v-if="!hasQris && !hasBankAccount" class="direct-empty">
          <i class="fa-solid fa-circle-info"></i>
          <span>Informasi rekening &amp; QRIS sedang diperbarui. Silakan konfirmasi melalui formulir atau WhatsApp resmi kami.</span>
        </div>

        <!-- Instruksi Pembayaran -->
        <div v-if="settings?.payment_instruction" class="direct-instruction">
          <i class="fa-solid fa-circle-info"></i>
          <div>
            <strong>Petunjuk Pembayaran</strong>
            <p>{{ settings.payment_instruction }}</p>
          </div>
        </div>

        <!-- Tombol Konfirmasi WhatsApp Langsung -->
        <a
          v-if="hasWhatsapp"
          :href="directWhatsAppUrl"
          target="_blank"
          rel="noopener noreferrer"
          class="direct-wa-btn"
        >
          <i class="fa-brands fa-whatsapp"></i>
          <span>Konfirmasi Donasi via WhatsApp</span>
        </a>
      </template>
    </aside>

    <!-- KOLOM KANAN (BAWAH DI MOBILE): Form Donasi & Konfirmasi 3 Langkah -->
    <div class="donate__panel card">
      <div class="donate__campaign">
        <div class="donate__campaign-head">
          <span>{{ route.query.program ? 'Program Pilihan' : 'Kampanye Aktif' }}</span>
          <strong>{{ activeProgramTitle }}</strong>
        </div>

        <template v-if="hasTargetProgress">
          <ProgressBar :current="collectedAmount" :target="targetAmount" color="primary" />
          <div class="donate__campaign-figures">
            <span><strong>{{ formatRp(collectedAmount) }}</strong> terkumpul</span>
            <span>Target <strong>{{ formatRp(targetAmount) }}</strong></span>
          </div>
        </template>
        <p v-else class="donate__campaign-desc">
          {{ campaignDescription }}
        </p>
      </div>

      <div class="donate__steps">
        <div class="donate__step" :class="{ 'donate__step--active': step >= 1, 'donate__step--done': step > 1 }">
          <div class="donate__step-num">1</div>
          <span>Nominal</span>
        </div>
        <div class="donate__step-line"></div>
        <div class="donate__step" :class="{ 'donate__step--active': step >= 2, 'donate__step--done': step > 2 }">
          <div class="donate__step-num">2</div>
          <span>Data</span>
        </div>
        <div class="donate__step-line"></div>
        <div class="donate__step" :class="{ 'donate__step--active': step >= 3, 'donate__step--done': step > 3 }">
          <div class="donate__step-num">3</div>
          <span>Bayar</span>
        </div>
      </div>

      <div v-show="step >= 1">
        <h3 class="donate__step-title">Pilih Nominal</h3>
        <div class="donate__amounts">
          <button
            v-for="a in amounts"
            :key="a"
            type="button"
            class="donate__amount"
            :class="{ 'donate__amount--active': selectedAmount === a && !customAmount }"
            @click="pick(a)"
          >
            {{ formatRp(a) }}
          </button>
        </div>
        <input
          id="donation-custom-amount"
          name="custom_amount"
          :value="customAmount"
          type="text"
          inputmode="numeric"
          pattern="[0-9]*"
          placeholder="Atau masukkan nominal lain (contoh: 75000)"
          class="donate__input"
          @input="onCustomAmountInput"
        />
        <p v-if="amountError" class="donate__error" role="alert">
          <i class="fa-solid fa-circle-exclamation"></i> {{ amountError }}
        </p>
      </div>

      <div v-show="step >= 2">
        <h3 class="donate__step-title">Data Donatur</h3>
        <div class="donate__fields">
          <input id="donor-name" name="donor_name" v-model="form.name" type="text" placeholder="Nama Lengkap (Opsional, kosongkan untuk Hamba Allah)" class="donate__input" />
          <input id="donor-email" name="donor_email" v-model="form.email" type="email" placeholder="Alamat Email (Opsional)" class="donate__input" />
          <input id="donor-phone" name="donor_phone" v-model="form.phone" type="tel" placeholder="Nomor WhatsApp (Opsional)" class="donate__input" />
        </div>
      </div>

      <div v-show="step >= 3">
        <h3 class="donate__step-title">Metode Pembayaran</h3>

        <!-- Pilihan Metode -->
        <div class="donate__methods">
          <button
            type="button"
            class="donate__method"
            :class="{ 'donate__method--active': method === 'qris' }"
            @click="method = 'qris'"
          >
            <i class="fa-solid fa-qrcode"></i> QRIS
          </button>
          <button
            type="button"
            class="donate__method"
            :class="{ 'donate__method--active': method === 'transfer' }"
            @click="method = 'transfer'"
          >
            <i class="fa-solid fa-building-columns"></i> Transfer Bank
          </button>
          <button
            type="button"
            class="donate__method"
            :class="{ 'donate__method--active': method === 'ewallet' }"
            @click="method = 'ewallet'"
          >
            <i class="fa-solid fa-wallet"></i> E-Wallet
          </button>
        </div>

        <!-- Konten Metode QRIS -->
        <div v-if="method === 'qris'" class="donate__method-content donate__qris-box">
          <div v-if="hasQris" class="donate__qris-img-wrap">
            <img :src="settings.qris_image" alt="QRIS Yayasan Gerakan Sedekah Umat" class="donate__qris-img" />
          </div>
          <div v-else class="donate__qris-placeholder">
            <div class="donate__qris-placeholder-icon"><i class="fa-solid fa-qrcode"></i></div>
            <p>Scan barcode QRIS dengan aplikasi m-Banking atau e-Wallet pilihan Anda.</p>
          </div>
          <div class="donate__qris-hint">
            <i class="fa-solid fa-shield-halved"></i> Terverifikasi atas nama: <strong>{{ settings?.bank_account_holder || 'Yayasan Gerakan Sedekah Umat' }}</strong>
          </div>
        </div>

        <!-- Konten Metode Transfer Bank -->
        <div v-else-if="method === 'transfer'" class="donate__method-content donate__bank">
          <template v-if="hasBankAccount">
            <div class="donate__bank-top">
              <div class="donate__bank-icon"><i class="fa-solid fa-building-columns"></i></div>
              <div class="donate__bank-info">
                <span class="donate__bank-name">{{ settings?.bank_name || 'Rekening Resmi Yayasan' }}</span>
                <strong class="donate__bank-acc">{{ settings.bank_account_number }}</strong>
                <span class="donate__bank-holder">a.n. {{ settings?.bank_account_holder || 'Yayasan Gerakan Sedekah Umat' }}</span>
              </div>
              <button
                type="button"
                class="donate__copy-btn"
                :class="{ 'donate__copy-btn--copied': copied }"
                :title="copied ? 'Nomor rekening disalin!' : 'Salin Nomor Rekening'"
                @click="copyAccountNumber"
              >
                <i class="fa-solid" :class="copied ? 'fa-check' : 'fa-copy'"></i>
                <span>{{ copied ? 'Disalin!' : 'Salin' }}</span>
              </button>
            </div>
            <p v-if="settings?.payment_instruction" class="donate__bank-instruct">
              <i class="fa-solid fa-circle-info"></i> {{ settings.payment_instruction }}
            </p>
          </template>
          <p v-else class="donate__ewallet-hint">
            Nomor rekening bank sedang diperbarui oleh pengurus. Silakan gunakan metode <strong>QRIS</strong> di atas untuk berdonasi langsung.
          </p>
        </div>

        <!-- Konten Metode E-Wallet -->
        <div v-else-if="method === 'ewallet'" class="donate__method-content donate__ewallet-box">
          <div class="donate__ewallet-grid">
            <span class="ewallet-pill"><i class="fa-solid fa-wallet"></i> GoPay</span>
            <span class="ewallet-pill"><i class="fa-solid fa-wallet"></i> OVO</span>
            <span class="ewallet-pill"><i class="fa-solid fa-wallet"></i> DANA</span>
            <span class="ewallet-pill"><i class="fa-solid fa-wallet"></i> ShopeePay</span>
          </div>
          <p class="donate__ewallet-hint">
            Donasi e-wallet dapat dibayarkan melalui QRIS di panel samping atau konfirmasi langsung melalui layanan WhatsApp resmi kami.
          </p>
        </div>
      </div>

      <button type="button" class="btn btn-primary donate__submit" @click="nextOrSubmit">
        <i :class="step < 3 ? 'fa-solid fa-arrow-right' : hasWhatsapp ? 'fa-brands fa-whatsapp' : 'fa-solid fa-heart'"></i>
        {{ actionButtonLabel }}
      </button>

      <transition name="fade">
        <p v-if="submitted" class="donate__success">
          <i class="fa-solid fa-circle-check"></i>
          {{ hasWhatsapp ? 'Terima kasih! Silakan lanjutkan konfirmasi melalui WhatsApp.' : 'Terima kasih! Silakan selesaikan pembayaran melalui QRIS atau rekening resmi di samping.' }}
        </p>
      </transition>
    </div>

    <!-- MODAL / LIGHTBOX PERBESAR QRIS -->
    <Teleport to="body">
      <transition name="fade">
        <div
          v-if="showQrisModal && hasQris"
          class="qris-lightbox"
          role="dialog"
          aria-modal="true"
          aria-label="Pratinjau QRIS Ukuran Penuh"
          @click.self="showQrisModal = false"
        >
          <div class="qris-lightbox__dialog">
            <div class="qris-lightbox__head">
              <div>
                <strong>QRIS Resmi Yayasan Gerakan Sedekah Umat</strong>
                <span>Pindai langsung dari aplikasi m-Banking atau E-Wallet Anda</span>
              </div>
              <button
                type="button"
                class="qris-lightbox__close"
                aria-label="Tutup tampilan QRIS"
                @click="showQrisModal = false"
              >
                <i class="fa-solid fa-xmark"></i>
              </button>
            </div>

            <div class="qris-lightbox__body">
              <img
                :src="settings.qris_image"
                alt="QRIS Ukuran Penuh Yayasan Gerakan Sedekah Umat"
                class="qris-lightbox__img"
              />
            </div>

            <div class="qris-lightbox__foot">
              <button
                type="button"
                class="direct-btn direct-btn--secondary"
                :disabled="downloadingQris"
                @click="downloadQris"
              >
                <i :class="downloadingQris ? 'fa-solid fa-spinner fa-spin' : 'fa-solid fa-download'"></i>
                <span>{{ downloadingQris ? 'Mengunduh...' : 'Unduh QRIS' }}</span>
              </button>
              <button type="button" class="direct-btn direct-btn--outline" @click="showQrisModal = false">
                Tutup
              </button>
            </div>
          </div>
        </div>
      </transition>
    </Teleport>
  </div>
</template>

<style scoped>
.donate-layout {
  display: grid;
  grid-template-columns: minmax(0, 1fr) minmax(0, 1.05fr);
  gap: 28px;
  align-items: start;
  max-width: 1120px;
  margin: 0 auto;
}

.donate-direct,
.donate__panel {
  padding: 32px;
  background: var(--color-surface);
  border: 1px solid var(--color-border);
  border-radius: var(--radius-md);
  box-shadow: var(--shadow-sm);
}

/* ===== KOLOM KIRI: SALURAN DONASI LANGSUNG ===== */
.donate-direct {
  display: flex;
  flex-direction: column;
  gap: 20px;
}

.donate-direct__head {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.donate-direct__badge {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  align-self: flex-start;
  padding: 5px 12px;
  border-radius: var(--radius-full);
  background: rgba(15, 138, 95, 0.1);
  color: var(--color-secondary);
  font-size: 0.78rem;
  font-weight: 700;
  letter-spacing: 0.03em;
  text-transform: uppercase;
}

.donate-direct__head h2 {
  font-size: 1.45rem;
  font-weight: 700;
  color: var(--color-text);
  margin: 0;
}

.donate-direct__head p {
  margin: 0;
  font-size: 0.9rem;
  color: var(--color-text-muted);
  line-height: 1.6;
}

.donate-direct__loading {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 10px;
  padding: 36px 16px;
  color: var(--color-text-muted);
  font-size: 0.92rem;
}

.direct-block {
  display: flex;
  flex-direction: column;
  gap: 14px;
  padding: 20px;
  border-radius: var(--radius-md);
  border: 1px solid var(--color-border);
  background: var(--color-accent);
}

.direct-block__title {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 0.92rem;
  font-weight: 700;
  color: var(--color-text);
}

.direct-block__title i {
  color: var(--color-secondary);
}

.direct-qris__frame {
  background: #ffffff;
  border: 1px solid var(--color-border);
  border-radius: var(--radius-sm);
  padding: 18px;
  display: flex;
  align-items: center;
  justify-content: center;
  box-shadow: var(--shadow-xs);
}

.direct-qris__img {
  width: 100%;
  max-width: 280px;
  max-height: 360px;
  height: auto;
  object-fit: contain;
  display: block;
}

.direct-qris__caption {
  margin: 0;
  font-size: 0.84rem;
  line-height: 1.55;
  color: var(--color-text-muted);
  text-align: center;
}

.direct-qris__actions {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 10px;
}

.direct-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  padding: 11px 14px;
  border-radius: var(--radius-sm);
  font-size: 0.86rem;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.2s ease;
  border: 1px solid transparent;
}

.direct-btn:disabled {
  opacity: 0.65;
  cursor: not-allowed;
}

.direct-btn--outline {
  background: #ffffff;
  color: var(--color-text);
  border-color: var(--color-border);
}

.direct-btn--outline:hover:not(:disabled) {
  border-color: var(--color-secondary);
  color: var(--color-secondary);
  transform: translateY(-1px);
}

.direct-btn--secondary {
  background: var(--color-secondary);
  color: #ffffff;
  border-color: var(--color-secondary);
}

.direct-btn--secondary:hover:not(:disabled) {
  background: var(--color-secondary-dark);
  border-color: var(--color-secondary-dark);
  transform: translateY(-1px);
}

.direct-bank {
  background: rgba(15, 138, 95, 0.04);
  border-color: rgba(15, 138, 95, 0.2);
}

.direct-bank__card {
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.direct-bank__details {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.direct-bank__name {
  font-size: 0.78rem;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  color: var(--color-text-muted);
  font-weight: 700;
}

.direct-bank__number {
  font-family: var(--font-heading);
  font-size: 1.45rem;
  color: var(--color-text);
  letter-spacing: 0.04em;
  word-break: break-word;
}

.direct-bank__holder {
  font-size: 0.88rem;
  color: var(--color-text-muted);
}

.direct-empty {
  display: flex;
  align-items: flex-start;
  gap: 10px;
  padding: 16px;
  border-radius: var(--radius-sm);
  background: var(--color-accent);
  border: 1px solid var(--color-border);
  color: var(--color-text-muted);
  font-size: 0.88rem;
  line-height: 1.55;
}

.direct-empty i {
  color: var(--color-secondary);
  margin-top: 3px;
}

.direct-instruction {
  display: flex;
  align-items: flex-start;
  gap: 10px;
  padding: 14px 16px;
  border-radius: var(--radius-sm);
  background: rgba(15, 138, 95, 0.06);
  border: 1px dashed rgba(15, 138, 95, 0.28);
  font-size: 0.85rem;
  line-height: 1.55;
  color: var(--color-text-muted);
}

.direct-instruction i {
  color: var(--color-secondary);
  margin-top: 3px;
  flex-shrink: 0;
}

.direct-instruction strong {
  display: block;
  color: var(--color-text);
  margin-bottom: 2px;
}

.direct-instruction p {
  margin: 0;
}

.direct-wa-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 10px;
  width: 100%;
  padding: 14px 18px;
  border-radius: var(--radius-sm);
  background: #16a34a;
  color: #ffffff;
  font-size: 0.94rem;
  font-weight: 700;
  text-decoration: none;
  transition: all 0.2s ease;
  box-shadow: var(--shadow-xs);
}

.direct-wa-btn:hover {
  background: #15803d;
  transform: translateY(-1px);
  color: #ffffff;
}

.direct-wa-btn i {
  font-size: 1.15rem;
}

/* ===== KOLOM KANAN: FORM DONASI 3 LANGKAH ===== */
.donate__campaign {
  background: var(--color-accent);
  border: 1px solid var(--color-border);
  border-radius: var(--radius-sm);
  padding: 20px 22px;
  margin-bottom: 28px;
}

.donate__campaign-head {
  display: flex;
  flex-direction: column;
  gap: 2px;
  margin-bottom: 10px;
  font-size: 0.82rem;
  color: var(--color-text-muted);
}

.donate__campaign-head strong {
  display: block;
  font-size: 1.08rem;
  color: var(--color-text);
}

.donate__campaign-desc {
  margin: 0;
  font-size: 0.88rem;
  line-height: 1.6;
  color: var(--color-text-muted);
}

.donate__campaign-figures {
  display: flex;
  justify-content: space-between;
  margin-top: 8px;
  font-size: 0.8rem;
  color: var(--color-text-muted);
}

.donate__campaign-figures strong {
  color: var(--color-text);
}

.donate__steps {
  display: flex;
  align-items: center;
  gap: 0;
  margin-bottom: 28px;
}

.donate__step {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 6px;
  flex: 1;
}

.donate__step-num {
  width: 32px;
  height: 32px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 0.8rem;
  font-weight: 700;
  background: var(--color-accent);
  border: 1px solid var(--color-border);
  color: var(--color-text-muted);
  transition: all 0.2s ease;
}

.donate__step--active .donate__step-num,
.donate__step--done .donate__step-num {
  background: var(--color-secondary);
  border-color: var(--color-secondary);
  color: #fff;
}

.donate__step span {
  font-size: 0.72rem;
  font-weight: 600;
  color: var(--color-text-muted);
  text-transform: uppercase;
  letter-spacing: 0.04em;
}

.donate__step--active span {
  color: var(--color-secondary);
}

.donate__step-line {
  flex: 0 0 24px;
  height: 1px;
  background: var(--color-border);
  margin: 0 4px 22px;
}

.donate__step-title {
  font-size: 0.95rem;
  margin: 24px 0 14px;
  color: var(--color-text);
}

.donate__amounts {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 10px;
}

.donate__amount {
  padding: 13px 12px;
  border: 1px solid var(--color-border);
  border-radius: var(--radius-sm);
  font-weight: 600;
  font-size: 0.9rem;
  transition: all 0.2s ease;
  background: #fff;
  color: var(--color-text);
  cursor: pointer;
}

.donate__amount:hover {
  border-color: var(--color-secondary);
  color: var(--color-secondary);
  transform: translateY(-2px);
  box-shadow: var(--shadow-xs);
}

.donate__amount--active {
  background: var(--color-primary);
  border-color: var(--color-primary-dark);
  color: #ffffff;
  box-shadow: var(--shadow-xs);
}

.donate__input {
  width: 100%;
  padding: 14px 18px;
  border: 1.5px solid var(--color-border);
  border-radius: var(--radius-sm);
  font-size: 0.92rem;
  margin-top: 12px;
  background: #fff;
  transition: all 0.25s ease;
}

.donate__input:focus {
  outline: none;
  border-color: var(--color-secondary);
  box-shadow: 0 0 0 4px rgba(15, 138, 95, 0.08);
}

.donate__fields {
  display: flex;
  flex-direction: column;
}

.donate__methods {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 10px;
  margin-bottom: 18px;
}

.donate__method {
  padding: 11px 10px;
  border: 1px solid var(--color-border);
  border-radius: var(--radius-sm);
  background: #ffffff;
  color: var(--color-text);
  font-size: 0.86rem;
  font-weight: 600;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
  cursor: pointer;
  transition: all 0.2s ease;
}

.donate__method--active {
  border-color: var(--color-secondary);
  background: rgba(15, 138, 95, 0.08);
  color: var(--color-secondary);
}

.donate__method-content {
  margin-top: 14px;
}

/* QRIS Box (Step 3) */
.donate__qris-box {
  background: #ffffff;
  border: 1.5px solid var(--color-border);
  border-radius: var(--radius-md);
  padding: 24px;
  text-align: center;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 14px;
  box-shadow: 0 4px 16px -2px rgba(8, 36, 26, 0.05);
}

.donate__qris-img-wrap {
  background: #fff;
  padding: 12px;
  border: 1px solid var(--color-border);
  border-radius: var(--radius-sm);
  max-width: 240px;
  box-shadow: var(--shadow-sm);
}

.donate__qris-img {
  width: 100%;
  height: auto;
  object-fit: contain;
  display: block;
  border-radius: 4px;
}

.donate__qris-placeholder {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 12px;
  padding: 18px;
  color: var(--color-text-muted);
}

.donate__qris-placeholder-icon {
  width: 64px;
  height: 64px;
  border-radius: 16px;
  background: rgba(15, 138, 95, 0.08);
  color: var(--color-secondary);
  font-size: 2rem;
  display: flex;
  align-items: center;
  justify-content: center;
}

.donate__qris-placeholder p {
  max-width: 380px;
  font-size: 0.9rem;
  line-height: 1.6;
  margin: 0;
}

.donate__qris-hint {
  font-size: 0.84rem;
  color: var(--color-text-muted);
  display: flex;
  align-items: center;
  gap: 6px;
}

.donate__qris-hint i {
  color: var(--color-secondary);
}

/* Bank Box (Step 3) */
.donate__bank {
  background: rgba(15, 138, 95, 0.04);
  border: 1.5px solid rgba(15, 138, 95, 0.16);
  border-radius: var(--radius-md);
  padding: 20px;
}

.donate__bank-top {
  display: flex;
  align-items: center;
  gap: 16px;
}

.donate__bank-icon {
  width: 48px;
  height: 48px;
  border-radius: 14px;
  background: var(--color-secondary);
  color: #fff;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1.2rem;
  flex-shrink: 0;
}

.donate__bank-info {
  flex: 1;
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.donate__bank-name {
  font-size: 0.8rem;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  color: var(--color-text-muted);
  font-weight: 700;
}

.donate__bank-acc {
  font-family: var(--font-heading);
  font-size: 1.28rem;
  color: var(--color-text);
  letter-spacing: 0.03em;
}

.donate__bank-holder {
  font-size: 0.85rem;
  color: var(--color-text-muted);
}

.donate__copy-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
  padding: 10px 16px;
  border: 1px solid var(--color-secondary);
  border-radius: var(--radius-full);
  background: #ffffff;
  color: var(--color-secondary);
  font-size: 0.84rem;
  font-weight: 700;
  cursor: pointer;
  transition: all 0.2s ease;
  align-self: flex-start;
}

.donate__copy-btn:hover {
  background: var(--color-secondary);
  color: #ffffff;
  transform: translateY(-1px);
}

.donate__copy-btn--copied {
  background: var(--color-secondary);
  color: #ffffff;
  border-color: var(--color-secondary);
}

.donate__bank-instruct {
  margin-top: 14px;
  padding-top: 12px;
  border-top: 1px dashed rgba(15, 138, 95, 0.2);
  color: var(--color-text-muted);
  font-size: 0.85rem;
  line-height: 1.5;
  display: flex;
  align-items: center;
  gap: 6px;
}

.donate__bank-instruct i {
  color: var(--color-secondary);
}

/* E-Wallet Box */
.donate__ewallet-box {
  background: #ffffff;
  border: 1.5px solid var(--color-border);
  border-radius: var(--radius-md);
  padding: 20px;
}

.donate__ewallet-grid {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
  margin-bottom: 12px;
}

.ewallet-pill {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 8px 16px;
  background: var(--color-accent);
  border: 1px solid var(--color-border);
  border-radius: var(--radius-full);
  font-size: 0.85rem;
  font-weight: 600;
  color: var(--color-text);
}

.ewallet-pill i {
  color: var(--color-secondary);
}

.donate__ewallet-hint {
  color: var(--color-text-muted);
  font-size: 0.88rem;
  line-height: 1.6;
  margin: 0;
}

.donate__submit {
  width: 100%;
  margin-top: 28px;
  font-size: 1rem;
  padding: 16px;
}

.donate__success {
  margin-top: 16px;
  color: var(--color-secondary-dark);
  background: rgba(15, 138, 95, 0.08);
  padding: 14px 18px;
  border-radius: var(--radius-sm);
  font-size: 0.88rem;
  display: flex;
  align-items: center;
  gap: 8px;
}

.donate__error {
  margin-top: 10px;
  color: #b91c1c;
  background: rgba(185, 28, 28, 0.08);
  padding: 10px 14px;
  border-radius: var(--radius-sm);
  font-size: 0.85rem;
  display: flex;
  align-items: center;
  gap: 8px;
}

/* ===== LIGHTBOX PERBESAR QRIS ===== */
.qris-lightbox {
  position: fixed;
  inset: 0;
  z-index: 1200;
  background: rgba(8, 24, 18, 0.72);
  backdrop-filter: blur(4px);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 20px;
}

.qris-lightbox__dialog {
  width: 100%;
  max-width: 520px;
  max-height: 92vh;
  background: #ffffff;
  border-radius: var(--radius-md);
  box-shadow: 0 24px 60px rgba(0, 0, 0, 0.3);
  display: flex;
  flex-direction: column;
  overflow: hidden;
}

.qris-lightbox__head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 12px;
  padding: 18px 22px;
  border-bottom: 1px solid var(--color-border);
}

.qris-lightbox__head strong {
  display: block;
  font-size: 1rem;
  color: var(--color-text);
}

.qris-lightbox__head span {
  display: block;
  font-size: 0.82rem;
  color: var(--color-text-muted);
  margin-top: 2px;
}

.qris-lightbox__close {
  width: 34px;
  height: 34px;
  border-radius: 50%;
  border: 1px solid var(--color-border);
  background: #ffffff;
  color: var(--color-text);
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  flex-shrink: 0;
  transition: all 0.2s ease;
}

.qris-lightbox__close:hover {
  background: var(--color-accent);
  border-color: var(--color-secondary);
  color: var(--color-secondary);
}

.qris-lightbox__body {
  padding: 24px;
  background: #ffffff;
  display: flex;
  align-items: center;
  justify-content: center;
  overflow: auto;
}

.qris-lightbox__img {
  width: 100%;
  max-width: 420px;
  max-height: 62vh;
  object-fit: contain;
  display: block;
}

.qris-lightbox__foot {
  display: flex;
  justify-content: flex-end;
  gap: 10px;
  padding: 16px 22px;
  border-top: 1px solid var(--color-border);
  background: var(--color-accent);
}

.fade-enter-active,
.fade-leave-active {
  transition: opacity 0.25s ease;
}

.fade-enter-from,
.fade-leave-to {
  opacity: 0;
}

@media (max-width: 960px) {
  .donate-layout {
    grid-template-columns: 1fr;
    max-width: 640px;
  }
}

@media (max-width: 520px) {
  .donate-direct,
  .donate__panel {
    padding: 22px;
  }

  .direct-qris__actions {
    grid-template-columns: 1fr;
  }

  .donate__amounts {
    grid-template-columns: repeat(2, 1fr);
  }

  .donate__methods {
    grid-template-columns: 1fr;
  }

  .donate__bank-top {
    flex-wrap: wrap;
  }
}
</style>
