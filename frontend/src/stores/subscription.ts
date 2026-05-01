import { defineStore } from "pinia";
import { ref } from "vue";
import { api } from "src/boot/api";
import type { Tier } from "./tier";

export interface SubscriptionTierCollective {
  id: number;
  name: string;
  creator_id: number;
}

export interface SubscriptionTierNested {
  id: number;
  name: string;
  price_usdc: number;
  collective: SubscriptionTierCollective;
}

export interface Subscription {
  id: number;
  fan_id: number;
  tier_id: number;
  status: string;
  started_at: string;
  expires_at: string;
  sc_subscription_id: string | null;
  nft_mint_address: string | null;
  tier: SubscriptionTierNested;
  created_at: string;
  updated_at: string;
}

export const useSubscriptionStore = defineStore("subscription", () => {
  const subscriptions = ref<Subscription[]>([]);
  const loading = ref(false);

  async function fetchSubscriptions() {
    loading.value = true;
    try {
      const { data } = await api.get("/subscriptions");
      subscriptions.value = data.data;
    } finally {
      loading.value = false;
    }
  }

  async function createSubscription(
    tierId: number,
    transactionSignature: string
  ) {
    const { data } = await api.post("/subscriptions", {
      tier_id: tierId,
      transaction_signature: transactionSignature,
    });
    subscriptions.value.unshift(data.data);
    return data.data as Subscription;
  }

  return {
    subscriptions,
    loading,
    fetchSubscriptions,
    createSubscription,
  };
});
