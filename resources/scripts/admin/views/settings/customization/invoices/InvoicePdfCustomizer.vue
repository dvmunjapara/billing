<template>
  <div class="flex flex-col gap-5">
    <header>
      <h2 class="text-lg font-semibold text-gray-900">{{ t('title') }}</h2>
      <p class="mt-1 max-w-2xl text-sm text-gray-500">
        {{ t('description') }}
      </p>
    </header>

    <p v-if="loading" role="status" class="text-sm text-gray-500">
      {{ t('loading') }}
    </p>
    <div v-else-if="!draft" class="flex items-center gap-3" role="alert">
      <p class="text-sm text-red-400">{{ t('load_error') }}</p>
      <BaseButton type="button" size="sm" variant="white" @click="load">
        {{ t('retry') }}
      </BaseButton>
    </div>

    <div
      v-else
      class="grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_minmax(0,1.1fr)]"
    >
      <form
        ref="form"
        class="flex min-w-0 flex-col gap-6"
        @submit.prevent="save"
      >
        <fieldset class="flex flex-col gap-3" :disabled="saving">
          <legend class="mb-2 text-sm font-semibold text-gray-900">
            {{ t('layout') }}
          </legend>
          <label class="flex items-center gap-2 text-sm text-gray-900">
            <input
              v-model="draft.layout"
              type="radio"
              name="invoice-pdf-layout"
              :value="null"
            />
            {{ t('keep_layout') }}
          </label>
          <div class="grid grid-cols-3 gap-2">
            <label
              v-for="layout in options.layouts"
              :key="layout"
              class="relative cursor-pointer"
            >
              <input
                v-model="draft.layout"
                class="peer sr-only"
                type="radio"
                name="invoice-pdf-layout"
                :value="layout"
              />
              <span
                class="flex h-full flex-col gap-2 rounded-md border border-gray-200 p-2 text-center text-xs font-medium text-gray-900 peer-checked:border-primary-500 peer-checked:bg-primary-500/10 peer-focus-visible:ring-2 peer-focus-visible:ring-primary-500"
              >
                <img
                  :src="layoutImages[layout]"
                  alt=""
                  class="aspect-[3/4] w-full rounded-sm bg-white object-cover object-top"
                />
                {{ t(layout) }}
              </span>
            </label>
          </div>
          <p class="text-xs text-gray-500">{{ t('layout_help') }}</p>
        </fieldset>

        <fieldset
          class="grid gap-4 border-t border-gray-200 pt-4 sm:grid-cols-2"
          :disabled="saving"
        >
          <label
            class="flex flex-col gap-1.5 text-sm font-medium text-gray-900"
          >
            {{ t('accent_color') }}
            <span class="flex min-h-9 items-center gap-2">
              <input
                type="color"
                :aria-label="t('accent_color')"
                :value="draft.accent_color ?? '#7675ff'"
                class="h-9 w-12 cursor-pointer rounded-md border border-gray-200 bg-card p-1"
                @input="draft.accent_color = $event.target.value"
              />
              <span class="text-xs tabular-nums text-gray-500">
                {{ draft.accent_color ?? t('layout_default') }}
              </span>
              <button
                v-if="draft.accent_color"
                type="button"
                class="text-xs text-primary-500 underline"
                @click="draft.accent_color = null"
              >
                {{ t('clear_color') }}
              </button>
            </span>
          </label>

          <label
            class="flex flex-col gap-1.5 text-sm font-medium text-gray-900"
          >
            {{ t('font') }}
            <select v-model="draft.font" :class="inputClass">
              <option :value="null">{{ t('layout_default') }}</option>
              <option v-for="font in options.fonts" :key="font" :value="font">
                {{ font }}
              </option>
            </select>
          </label>

          <label
            class="flex flex-col gap-1.5 text-sm font-medium text-gray-900"
          >
            {{ t('paper_size') }}
            <select v-model="draft.paper_size" :class="inputClass">
              <option :value="null">{{ t('system_default') }}</option>
              <option
                v-for="size in options.paper_sizes"
                :key="size"
                :value="size"
              >
                {{ t(size) }}
              </option>
            </select>
          </label>

          <label
            class="flex flex-col gap-1.5 text-sm font-medium text-gray-900"
          >
            {{ t('logo_height') }}
            <input
              v-model.number="draft.logo_height"
              type="number"
              min="20"
              max="60"
              required
              :class="inputClass"
            />
          </label>
        </fieldset>

        <fieldset class="border-t border-gray-200 pt-4" :disabled="saving">
          <h3 class="mb-3 text-sm font-semibold text-gray-900">
            {{ t('content') }}
          </h3>
          <div class="grid gap-3 sm:grid-cols-2">
            <label
              v-for="field in visibilityFields"
              :key="field"
              class="flex items-center gap-2 text-sm text-gray-900"
            >
              <input
                v-model="draft[field]"
                type="checkbox"
                class="rounded-sm border-gray-200 text-primary-500"
              />
              {{ t(field) }}
            </label>
          </div>
          <label
            class="mt-4 flex flex-col gap-1.5 text-sm font-medium text-gray-900"
          >
            {{ t('footer') }}
            <textarea
              v-model="draft.footer"
              :class="inputClass"
              rows="3"
              maxlength="350"
              :placeholder="t('footer_placeholder')"
            />
          </label>
        </fieldset>

        <footer
          class="flex flex-wrap items-center gap-3 border-t border-gray-200 pt-4"
        >
          <BaseButton
            type="submit"
            :loading="saving"
            :disabled="saving || !dirty"
          >
            {{ $t('general.save') }}
          </BaseButton>
          <BaseButton
            type="button"
            variant="white"
            :disabled="saving || !dirty"
            @click="replaceDraft(saved)"
          >
            {{ t('discard') }}
          </BaseButton>
          <button
            type="button"
            class="text-sm text-gray-500 underline disabled:opacity-50"
            :disabled="saving || same(draft, options.defaults)"
            @click="replaceDraft(options.defaults)"
          >
            {{ t('restore_defaults') }}
          </button>
          <p v-if="saveError" role="alert" class="w-full text-sm text-red-400">
            {{ saveError }}
          </p>
          <p
            v-else-if="savedNotice && !dirty"
            role="status"
            class="w-full text-sm text-gray-500"
          >
            {{ t('saved') }}
          </p>
        </footer>
      </form>

      <section
        class="min-w-0 overflow-hidden rounded-lg border border-gray-200 bg-card xl:sticky xl:top-20"
      >
        <header
          class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-200 px-4 py-3"
        >
          <div>
            <h3 class="text-sm font-semibold text-gray-900">
              {{ t('preview') }}
            </h3>
            <p class="text-xs text-gray-500" aria-live="polite">
              {{
                t(
                  previewLoading
                    ? 'rendering'
                    : previewUrl && !same(draft, previewed)
                      ? 'outdated'
                      : 'sample',
                )
              }}
            </p>
          </div>
          <BaseButton
            size="sm"
            type="button"
            variant="white"
            :loading="previewLoading"
            :disabled="previewLoading"
            @click="refreshPreview"
          >
            {{ t('refresh_preview') }}
          </BaseButton>
        </header>
        <div
          v-if="previewError"
          role="alert"
          class="border-b border-gray-200 px-4 py-3 text-sm text-red-400"
        >
          {{ previewError }}
        </div>
        <iframe
          v-if="previewUrl"
          :src="previewUrl + '#view=FitH&toolbar=0'"
          :title="t('preview')"
          class="h-[32rem] w-full bg-gray-100 lg:h-[42rem]"
        />
        <div
          v-else
          class="flex min-h-64 items-center justify-center bg-gray-100 p-6 text-center text-sm text-gray-500"
        >
          {{ t(previewLoading ? 'rendering' : 'preview_empty') }}
        </div>
        <a
          v-if="previewUrl"
          :href="previewUrl"
          download="sample-invoice.pdf"
          class="block px-4 py-3 text-sm font-medium text-primary-500"
        >
          {{ t('download_sample') }}
        </a>
      </section>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import http from '@/scripts/http'
import invoice1 from '$images/PDF/invoice1.png'
import invoice2 from '$images/PDF/invoice2.png'
import invoice3 from '$images/PDF/invoice3.png'

const { t: translate } = useI18n()
const props = defineProps({
  companyId: { type: Number, required: true },
})

const t = (key) => translate('settings.customization.invoice_pdf.' + key)
const endpoint = `/api/v1/companies/${props.companyId}/invoice-pdf`
const layoutImages = { invoice1, invoice2, invoice3 }
const visibilityFields = [
  'show_logo',
  'show_shipping_address',
  'show_item_numbers',
  'show_item_descriptions',
  'show_notes',
]
const inputClass =
  'min-h-9 w-full rounded-md border border-gray-200 bg-input px-2.5 py-1.5 text-sm text-gray-900 focus:border-primary-500 focus:outline-hidden focus:ring-1 focus:ring-primary-500 disabled:opacity-50'

const form = ref(null)
const options = ref(null)
const draft = ref(null)
const saved = ref(null)
const loading = ref(false)
const saving = ref(false)
const savedNotice = ref(false)
const saveError = ref('')
const previewLoading = ref(false)
const previewError = ref('')
const previewUrl = ref('')
const previewed = ref(null)
const requests = new AbortController()

function same(left, right) {
  return (
    right !== null &&
    Object.keys(right).every((key) => left[key] === right[key])
  )
}

const dirty = computed(() => !!draft.value && !same(draft.value, saved.value))

function replaceDraft(appearance) {
  draft.value = { ...appearance }
  saveError.value = ''
  savedNotice.value = false
}

async function load() {
  loading.value = true
  try {
    const { data } = await http.get(endpoint, { signal: requests.signal })
    options.value = data
    saved.value = data.appearance
    draft.value = { ...data.appearance }
    refreshPreview()
  } catch {
    draft.value = null
  } finally {
    loading.value = false
  }
}

async function save() {
  if (saving.value || !dirty.value) return

  saving.value = true
  savedNotice.value = false
  saveError.value = ''
  try {
    const { data } = await http.put(
      endpoint,
      { appearance: draft.value },
      { signal: requests.signal },
    )
    saved.value = data.appearance
    draft.value = { ...data.appearance }
    savedNotice.value = true
  } catch (error) {
    saveError.value = error.response?.data?.message ?? t('save_error')
  } finally {
    saving.value = false
  }
}

async function refreshPreview() {
  if (previewLoading.value || (form.value && !form.value.reportValidity()))
    return

  const appearance = { ...draft.value }
  previewLoading.value = true
  previewError.value = ''
  try {
    const { data } = await http.post(
      endpoint + '/preview',
      { appearance },
      {
        responseType: 'blob',
        signal: requests.signal,
      },
    )
    if (requests.signal.aborted) return
    if (previewUrl.value) URL.revokeObjectURL(previewUrl.value)
    previewUrl.value = URL.createObjectURL(data)
    previewed.value = appearance
  } catch {
    previewError.value = t('preview_error')
  } finally {
    previewLoading.value = false
  }
}

onMounted(load)
onUnmounted(() => {
  requests.abort()
  if (previewUrl.value) URL.revokeObjectURL(previewUrl.value)
})
</script>
