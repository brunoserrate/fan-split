import { defineStore } from "pinia";
import { ref } from "vue";
import { api } from "src/boot/api";

export interface Tier {
  id: number;
  collective_id: number;
  name: string;
  price_usdc: number;
  sc_tier_id: string | null;
  created_at: string;
  updated_at: string;
}

export const useTierStore = defineStore("tier", () => {
  const tiers = ref<Tier[]>([]);
  const loading = ref(false);

  async function fetchTiers(collectiveId: number) {
    loading.value = true;
    try {
      const { data } = await api.get(`/collectives/${collectiveId}/tiers`);
      tiers.value = data.data;
    } finally {
      loading.value = false;
    }
  }

  async function createTier(
    collectiveId: number,
    payload: { name: string; price_usdc: number }
  ) {
    const { data } = await api.post(
      `/collectives/${collectiveId}/tiers`,
      payload
    );
    tiers.value.push(data.data);
    return data.data as Tier;
  }

  async function updateTier(
    collectiveId: number,
    tierId: number,
    payload: { name?: string; price_usdc?: number }
  ) {
    const { data } = await api.put(
      `/collectives/${collectiveId}/tiers/${tierId}`,
      payload
    );
    const idx = tiers.value.findIndex((t) => t.id === tierId);
    if (idx !== -1) tiers.value[idx] = data.data;
    return data.data as Tier;
  }

  async function deleteTier(collectiveId: number, tierId: number) {
    await api.delete(`/collectives/${collectiveId}/tiers/${tierId}`);
    tiers.value = tiers.value.filter((t) => t.id !== tierId);
  }

  return {
    tiers,
    loading,
    fetchTiers,
    createTier,
    updateTier,
    deleteTier,
  };
});
