<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import { programService } from '@/services/api/client'

const route = useRoute()
const program = ref(null)
const loading = ref(true)
const error = ref('')
const copied = ref(false)

const fallbackImage = 'https://images.unsplash.com/photo-1488521787991-ed7bbaae773c?q=80&w=900&auto=format&fit=crop'

const beneficiariesLabel = computed(() => {
  const count = Number(program.value?.beneficiaries_count || 0)
  return count > 0 ? `${count.toLocaleString('id-ID')} Penerima Manfaat` : null
})

async function shareProgram() {
  const shareUrl = window.location.href
  const shareTitle = program.value?.title || 'Program Yayasan Gerakan Sedekah Umat'
  const shareText = program.value?.short_description || 'Pelajari program kegiatan Yayasan Gerakan Sedekah Umat.'

  if (navigator.share) {
    try {
      await navigator.share({ title: shareTitle, text: shareText, url: shareUrl })
      return
    } catch {
      // Pengguna membatalkan dialog share atau browser tidak mendukung penuh
    }
  }

  try {
    await navigator.clipboard.writeText(shareUrl)
    copied.value = true
    setTimeout(() => { copied.value = false }, 2200)
  } catch {
    copied.value = false
  }
}

onMounted(async () => {
  try {
    const response = await programService.get(route.params.slug)
    program.value = response.data
  } catch {
    error.value = 'Program tidak ditemukan atau sedang tidak aktif.'
  } finally {
    loading.value = false
  }
})
</script>

<template>
  <div>
    <section class="page-header">
      <div class="container">
        <router-link to="/program" class="detail__breadcrumb">
          <i class="fa-solid fa-arrow-left"></i> Kembali ke Daftar Program
        </router-link>
        <div class="detail__header-badges">
          <span class="eyebrow">
            <i class="fa-solid fa-layer-group"></i> {{ program?.category || 'Program Yayasan' }}
          </span>
          <span v-if="program" class="detail__status-pill">
            <i class="fa-solid fa-circle-check"></i> Program Aktif
          </span>
        </div>
        <h1>{{ program?.title || 'Detail Program' }}</h1>
        <p v-if="program?.short_description || !program">
          {{ program?.short_description || 'Memuat informasi lengkap program yayasan...' }}
        </p>
      </div>
    </section>

    <section class="section">
      <div class="container detail">
        <p v-if="loading" class="detail__state">
          <i class="fa-solid fa-spinner fa-spin"></i> Memuat informasi program...
        </p>
        <div v-else-if="error" class="detail__state detail__state--error">
          <p><i class="fa-solid fa-exclamation-triangle"></i> {{ error }}</p>
          <router-link to="/program" class="btn btn-outline">
            <i class="fa-solid fa-arrow-left"></i> Kembali ke Daftar Program
          </router-link>
        </div>

        <article v-else class="detail__layout">
          <div class="detail__main">
            <div class="detail__image-wrapper">
              <img
                class="detail__image"
                :src="program.image || fallbackImage"
                :alt="program.title"
                @error="(e) => e.target.src = fallbackImage"
              />
            </div>

            <div class="detail__article">
              <h2>Tentang Program Ini</h2>
              <p class="detail__description">{{ program.description }}</p>
            </div>
          </div>

          <aside class="detail__sidebar">
            <div class="detail__info-card card">
              <h3>Ringkasan Program</h3>
              <ul class="detail__meta-list">
                <li>
                  <span class="detail__meta-label"><i class="fa-solid fa-tag"></i> Kategori</span>
                  <strong>{{ program.category || 'Umum' }}</strong>
                </li>
                <li>
                  <span class="detail__meta-label"><i class="fa-solid fa-circle-check"></i> Status</span>
                  <strong class="detail__meta-active">Aktif Berjalan</strong>
                </li>
                <li v-if="beneficiariesLabel">
                  <span class="detail__meta-label"><i class="fa-solid fa-users"></i> Jangkauan</span>
                  <strong>{{ beneficiariesLabel }}</strong>
                </li>
              </ul>

              <div class="detail__actions">
                <button type="button" class="btn btn-primary" @click="shareProgram">
                  <i :class="copied ? 'fa-solid fa-check' : 'fa-solid fa-share-nodes'"></i>
                  {{ copied ? 'Tautan Disalin!' : 'Bagikan Program' }}
                </button>
                <router-link to="/program" class="btn btn-outline">
                  <i class="fa-solid fa-arrow-left"></i> Lihat Program Lainnya
                </router-link>
              </div>
            </div>
          </aside>
        </article>
      </div>
    </section>
  </div>
</template>

<style scoped>
.page-header {
  position: relative;
  padding: 56px 0 44px;
  background: var(--color-accent);
  border-bottom: 1px solid var(--color-border);
}

.page-header .container { position: relative; z-index: 1; }

.detail__breadcrumb {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  font-size: 0.88rem;
  font-weight: 600;
  color: var(--color-secondary-dark);
  text-decoration: none;
  margin-bottom: 18px;
  transition: transform 0.2s ease, color 0.2s ease;
}

.detail__breadcrumb:hover {
  color: var(--color-secondary);
  transform: translateX(-2px);
}

.detail__header-badges {
  display: flex;
  align-items: center;
  gap: 10px;
  flex-wrap: wrap;
}

.detail__status-pill {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  font-size: 0.76rem;
  font-weight: 700;
  color: #15803D;
  background: #DCFCE7;
  padding: 5px 12px;
  border-radius: var(--radius-full);
}

.page-header h1 {
  font-size: clamp(2rem, 4vw, 2.85rem);
  margin-top: 14px;
  font-weight: 650;
  max-width: 820px;
}

.page-header p {
  margin-top: 14px;
  max-width: 680px;
  color: var(--color-text-muted);
  font-size: 1.05rem;
  line-height: 1.7;
}

.detail__layout {
  display: grid;
  grid-template-columns: minmax(0, 1.55fr) minmax(280px, 0.85fr);
  gap: 44px;
  align-items: start;
}

.detail__main {
  display: flex;
  flex-direction: column;
  gap: 28px;
}

.detail__image-wrapper {
  border-radius: var(--radius-lg);
  overflow: hidden;
  box-shadow: var(--shadow-md);
  border: 1px solid var(--color-border);
  background: var(--color-accent);
}

.detail__image {
  width: 100%;
  aspect-ratio: 16/10;
  object-fit: cover;
  display: block;
}

.detail__article h2 {
  font-size: clamp(1.4rem, 2.6vw, 1.8rem);
  margin-bottom: 14px;
}

.detail__description {
  color: var(--color-text-muted);
  line-height: 1.85;
  font-size: 1rem;
  white-space: pre-line;
}

.detail__info-card {
  padding: 26px 24px;
  display: flex;
  flex-direction: column;
  gap: 20px;
  position: sticky;
  top: 96px;
}

.detail__info-card h3 {
  font-size: 1.15rem;
  margin: 0;
  padding-bottom: 12px;
  border-bottom: 1px solid var(--color-border);
}

.detail__meta-list {
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.detail__meta-list li {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
  font-size: 0.9rem;
}

.detail__meta-label {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  color: var(--color-text-muted);
}

.detail__meta-label i {
  color: var(--color-secondary);
  width: 16px;
  text-align: center;
}

.detail__meta-active {
  color: var(--color-secondary-dark);
}

.detail__actions {
  display: flex;
  flex-direction: column;
  gap: 10px;
  padding-top: 8px;
  border-top: 1px solid var(--color-border);
}

.detail__actions .btn {
  width: 100%;
  justify-content: center;
}

.detail__state {
  text-align: center;
  color: var(--color-text-muted);
  padding: 60px 0;
  font-size: 1.05rem;
}

.detail__state--error {
  color: var(--color-error);
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 18px;
}

@media (max-width: 900px) {
  .detail__layout {
    grid-template-columns: 1fr;
    gap: 32px;
  }

  .detail__info-card {
    position: static;
  }
}
</style>
