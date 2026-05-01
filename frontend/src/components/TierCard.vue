<template>
  <q-card flat bordered class="tier-card full-height">
    <q-card-section class="bg-primary text-white">
      <div class="text-h6">{{ tier.name }}</div>
      <div class="text-subtitle2">
        {{ formatPrice(tier.price_usdc) }} USDC
        <span class="text-caption">/month</span>
      </div>
    </q-card-section>

    <q-card-section>
      <slot name="actions" />
    </q-card-section>

    <q-card-actions v-if="showSubscribe" class="q-px-md q-pb-md">
      <q-btn
        color="primary"
        label="Subscribe"
        class="full-width"
        :loading="subscribing"
        :disable="disabled"
        @click="$emit('subscribe', tier)"
      />
    </q-card-actions>
  </q-card>
</template>

<script setup lang="ts">
import type { Tier } from "src/stores/tier";

defineProps<{
  tier: Tier;
  showSubscribe?: boolean;
  subscribing?: boolean;
  disabled?: boolean;
}>();

defineEmits<{
  subscribe: [tier: Tier];
}>();

function formatPrice(lamports: number): string {
  return (lamports / 1_000_000).toFixed(2);
}
</script>

<style scoped>
.tier-card {
  min-width: 200px;
  max-width: 320px;
}
</style>
