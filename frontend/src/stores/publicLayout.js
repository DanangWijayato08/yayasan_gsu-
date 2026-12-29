import { defineStore } from 'pinia'
import { publicService } from '@/services/publicService'
import { readPublicCache, writePublicCache } from '@/utils/publicCache'

const cachedLayout = readPublicCache('layout')

export const usePublicLayoutStore = defineStore('publicLayout', {
  state: () => ({
    loaded: Boolean(cachedLayout),
    revalidated: false,
    loading: false,
    loadError: false,
    site: cachedLayout?.site_settings || null,
    contact: cachedLayout?.contact_settings || null,
    footer: cachedLayout?.footer_settings || null,
  }),
  actions: {
    async load(force = false) {
      if (!force && (this.revalidated || this.loading)) return
      this.loading = true
      this.loadError = false
      try {
        const { data } = await publicService.layout()
        this.site = data?.site_settings || null
        this.contact = data?.contact_settings || null
        this.footer = data?.footer_settings || null
        this.loaded = true
        this.revalidated = true
        writePublicCache('layout', data)
      } catch {
        if (!this.loaded) {
          this.loadError = true
        }
        return false
      } finally {
        this.loading = false
      }
    },
  },
})
