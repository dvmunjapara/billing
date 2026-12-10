<template>
  <main class="min-h-screen bg-gray-50 px-5 py-12 flex items-center justify-center">
    <NotificationRoot />
    <div class="w-full max-w-md">
      <section class="rounded-lg border border-gray-200 bg-white px-7 py-9 shadow-sm sm:p-10">
        <MainLogo v-if="!loginPageLogo" class="w-44 mb-8" />
        <img v-else :src="loginPageLogo" alt="Company logo" class="max-w-44 max-h-16 mb-8" />
        <h1 v-if="pageHeading" class="mb-3 text-2xl font-semibold text-gray-900">{{ pageHeading }}</h1>
        <p v-if="pageDescription" class="mb-5 text-sm text-gray-600">{{ pageDescription }}</p>
        <router-view />
      </section>
      <p class="mt-6 text-center text-xs text-gray-600">{{ copyrightText }} {{ new Date().getFullYear() }}</p>
    </div>
  </main>
</template>

<script setup>
import NotificationRoot from '@/scripts/components/notifications/NotificationRoot.vue'
import MainLogo from '@/scripts/components/icons/MainLogo.vue'
import { computed } from 'vue'

const pageHeading = computed(() => {
  if (window.login_page_heading) {
    return window.login_page_heading
  }

  return ''
})

const pageDescription = computed(() => {
  if (window.login_page_description) {
    return window.login_page_description
  }

  return ''
})

const copyrightText = computed(() => {
  if (window.copyright_text) {
    return window.copyright_text
  }
  return 'Copyright @ IDEOLOGIX MEDIA DOOEL.'
})

const loginPageLogo = computed(() => {
  if (window.login_page_logo) {
    return window.login_page_logo
  }

  return false
})
</script>

<style scoped>
</style>
