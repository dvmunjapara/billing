<template>
  <span
    :class="[
      sucess ? 'bg-green-500/20 text-green-200 ' : 'bg-red-500/20 text-red-200',
      'px-2 py-1 text-sm font-normal text-center uppercase',
    ]"
  >
    <slot />
  </span>
</template>

<script setup>
const props = defineProps({
  sucess: {
    type: Boolean,
    default: false,
  },
})
</script>
