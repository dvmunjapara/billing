<template>
  <span class="inline-flex items-center gap-1.5 whitespace-nowrap text-xl font-semibold leading-6 tracking-tight text-gray-900">
    <img :src="appLogo" alt="" class="size-7 shrink-0" />
    {{ appName }}
  </span>
</template>

<script setup>
import { appLogo, appName } from '@/scripts/helpers/branding'
</script>
