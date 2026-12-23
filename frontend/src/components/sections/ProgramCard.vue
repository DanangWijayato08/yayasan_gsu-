<script setup>
import { computed } from 'vue'

const props = defineProps({
  program: { type: Object, required: true },
  eager: { type: Boolean, default: false },
})

const fallbackImage = 'https://images.unsplash.com/photo-1488521787991-ed7bbaae773c?q=80&w=800&auto=format&fit=crop'

const catColors = {
  Pendidikan: { bg: '#EBF5FF', text: '#1E6BB8', dot: '#1E6BB8' },
  Sosial: { bg: '#FFF1F0', text: '#C0392B', dot: '#C0392B' },
  'Sedekah Pangan': { bg: '#FEF3E2', text: '#B45309', dot: '#D97706' },
  Wakaf: { bg: '#ECFDF5', text: '#047857', dot: '#0F8A5F' },
  Ekonomi: { bg: '#F0FFF4', text: '#1B7A3D', dot: '#1B7A3D' },
  Kesehatan: { bg: '#FDF2F8', text: '#BE185D', dot: '#DB2777' },
  Kemanusiaan: { bg: '#FFF7ED', text: '#C2410C', dot: '#EA580C' },
  'Dakwah & Religi': { bg: '#F5F3FF', text: '#6D28D9', dot: '#7C3AED' },
}

const catStyle = computed(
  () => catColors[props.program.category] || { bg: '#F6F1E8', text: '#10221A', dot: '#0F8A5F' }
)
</script>

<template>
  <article class="pcard card">
    <div class="pcard__media">
      <img
        :src="program.image || fallbackImage"
        :alt="program.title"
        width="400"
        height="300"
        :loading="eager ? 'eager' : 'lazy'"
        :fetchpriority="eager ? 'high' : 'auto'"
        decoding="async"
        @error="$event.target.src = fallbackImage"
      />
      <div class="pcard__media-overlay"></div>
      <span
        v-if="program.category"
        class="pcard__category"
        :style="{ background: catStyle.bg, color: catStyle.text }"
      >
        <span class="pcard__cat-dot" :style="{ background: catStyle.dot }"></span>
        {{ program.category }}
      </span>
    </div>

    <div class="pcard__body">
      <h3>{{ program.title }}</h3>
      <p>{{ program.short_description || program.description }}</p>

      <router-link
        :to="program.slug ? `/program/${program.slug}` : '/program'"
        class="btn btn-outline pcard__btn"
        :aria-label="'Lihat detail program ' + program.title"
      >
        Lihat Detail <i class="fa-solid fa-arrow-right"></i>
      </router-link>
    </div>
  </article>
</template>

<style scoped>
.pcard {
  overflow: hidden;
  display: flex;
  flex-direction: column;
  height: 100%;
}

.pcard__media {
  position: relative;
  aspect-ratio: 4/3;
  overflow: hidden;
  background: var(--color-accent);
}

.pcard__media img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  display: block;
  transition: transform 0.5s ease;
}

.pcard__media-overlay {
  position: absolute;
  inset: 0;
  background: linear-gradient(0deg, rgba(0, 0, 0, 0.15) 0%, transparent 50%);
  z-index: 1;
  opacity: 0;
  transition: opacity 0.4s ease;
}

.pcard:hover .pcard__media img { transform: scale(1.06); }
.pcard:hover .pcard__media-overlay { opacity: 1; }

.pcard__category {
  position: absolute;
  top: 14px;
  left: 14px;
  z-index: 2;
  font-size: 0.72rem;
  font-weight: 700;
  padding: 5px 10px;
  border-radius: var(--radius-xs);
  text-transform: uppercase;
  letter-spacing: 0.05em;
  display: flex;
  align-items: center;
  gap: 6px;
  box-shadow: var(--shadow-xs);
}

.pcard__cat-dot {
  width: 6px;
  height: 6px;
  border-radius: 50%;
}

.pcard__body {
  padding: 24px 22px 22px;
  display: flex;
  flex-direction: column;
  gap: 12px;
  flex: 1;
}

.pcard__body h3 {
  font-family: var(--font-heading);
  font-size: 1.25rem;
  font-weight: 650;
  line-height: 1.3;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}

.pcard__body p {
  color: var(--color-text-muted);
  font-size: 0.92rem;
  display: -webkit-box;
  -webkit-line-clamp: 3;
  -webkit-box-orient: vertical;
  overflow: hidden;
  line-height: 1.65;
  margin-bottom: 6px;
}

.pcard__btn {
  margin-top: auto;
  width: 100%;
}
</style>
