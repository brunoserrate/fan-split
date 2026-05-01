<template>
  <q-page padding>
    <div class="text-h4 q-mb-lg">My Subscriptions</div>

    <q-spinner v-if="subscriptionStore.loading" size="40px" color="primary" class="q-mt-lg" />

    <div v-else-if="subscriptionStore.subscriptions.length === 0" class="text-center q-pa-lg">
      <q-icon name="subscriptions" size="64px" color="grey-6" />
      <p class="text-grey-6 q-mt-sm">No active subscriptions.</p>
      <q-btn color="primary" label="Browse Collectives" to="/collectives" class="q-mt-md" />
    </div>

    <div v-else class="row q-col-gutter-md">
      <div
        v-for="sub in subscriptionStore.subscriptions"
        :key="sub.id"
        class="col-12 col-sm-6 col-md-4"
      >
        <q-card flat bordered>
          <q-card-section>
            <div class="row items-center no-wrap">
              <div class="text-h6">{{ sub.tier.name }}</div>
              <q-space />
              <q-badge
                :color="sub.status === 'active' ? 'positive' : 'grey'"
                :label="sub.status"
              />
            </div>
            <div class="text-caption text-grey-7">
              {{ sub.tier.collective.name }}
            </div>
          </q-card-section>

          <q-separator />

          <q-card-section>
            <div class="row justify-between text-caption">
              <span>Price</span>
              <span class="text-weight-medium">{{ formatPrice(sub.tier.price_usdc) }} USDC/mo</span>
            </div>
            <div class="row justify-between text-caption q-mt-xs">
              <span>Started</span>
              <span>{{ formatDate(sub.started_at) }}</span>
            </div>
            <div class="row justify-between text-caption q-mt-xs">
              <span>Expires</span>
              <span>{{ formatDate(sub.expires_at) }}</span>
            </div>
            <div v-if="sub.expires_at" class="q-mt-sm">
              <q-linear-progress
                :value="progressPercent(sub)"
                color="primary"
                size="6px"
              />
              <div class="text-caption text-grey-7 q-mt-xs text-right">
                {{ daysRemaining(sub) }} days remaining
              </div>
            </div>
          </q-card-section>
        </q-card>
      </div>
    </div>
  </q-page>
</template>

<script setup lang="ts">
import { onMounted } from "vue";
import { useSubscriptionStore } from "src/stores/subscription";
import type { Subscription } from "src/stores/subscription";

const subscriptionStore = useSubscriptionStore();

function formatPrice(lamports: number): string {
  return (lamports / 1_000_000).toFixed(2);
}

function formatDate(dateStr: string): string {
  if (!dateStr) return "—";
  return new Date(dateStr).toLocaleDateString();
}

function daysRemaining(sub: Subscription): number {
  if (!sub.expires_at) return 0;
  const expires = new Date(sub.expires_at).getTime();
  const now = Date.now();
  return Math.max(0, Math.ceil((expires - now) / (1000 * 60 * 60 * 24)));
}

function progressPercent(sub: Subscription): number {
  if (!sub.started_at || !sub.expires_at) return 0;
  const start = new Date(sub.started_at).getTime();
  const end = new Date(sub.expires_at).getTime();
  const now = Date.now();
  const total = end - start;
  if (total <= 0) return 1;
  return Math.min(1, Math.max(0, (now - start) / total));
}

onMounted(() => {
  subscriptionStore.fetchSubscriptions();
});
</script>
