import { defineStore } from "pinia";
import { ref } from "vue";
import { api } from "src/boot/api";

export interface CollectiveMember {
  id: number;
  wallet_address: string;
  split_basis_points: number;
  created_at: string;
  updated_at: string;
}

export interface TierSummary {
  id: number;
  collective_id: number;
  name: string;
  price_usdc: number;
  sc_tier_id: string | null;
  created_at: string;
  updated_at: string;
}

export interface Collective {
  id: number;
  creator_id: number;
  name: string;
  description: string | null;
  sc_address: string | null;
  members: CollectiveMember[];
  tiers: TierSummary[];
  created_at: string;
  updated_at: string;
}

export const useCollectiveStore = defineStore("collective", () => {
  const collectives = ref<Collective[]>([]);
  const currentCollective = ref<Collective | null>(null);
  const loading = ref(false);

  async function fetchCollectives() {
    loading.value = true;
    try {
      const { data } = await api.get("/collectives");
      collectives.value = data.data;
    } finally {
      loading.value = false;
    }
  }

  async function fetchCollective(id: number) {
    loading.value = true;
    try {
      const { data } = await api.get(`/collectives/${id}`);
      currentCollective.value = data.data;
    } finally {
      loading.value = false;
    }
  }

  async function createCollective(payload: {
    name: string;
    description?: string;
    members?: { wallet_address: string; split_basis_points: number }[];
  }) {
    const { data } = await api.post("/collectives", payload);
    return data.data as Collective;
  }

  async function updateCollective(
    id: number,
    payload: { name?: string; description?: string }
  ) {
    const { data } = await api.put(`/collectives/${id}`, payload);
    currentCollective.value = data.data;
  }

  async function addMember(
    collectiveId: number,
    walletAddress: string,
    splitBasisPoints: number
  ) {
    const { data } = await api.post(
      `/collectives/${collectiveId}/members`,
      { wallet_address: walletAddress, split_basis_points: splitBasisPoints }
    );
    currentCollective.value = data.data;
  }

  async function removeMember(collectiveId: number, memberId: number) {
    const { data } = await api.delete(
      `/collectives/${collectiveId}/members/${memberId}`
    );
    currentCollective.value = data.data;
  }

  async function updateSplits(
    collectiveId: number,
    splits: { wallet_address: string; split_basis_points: number }[]
  ) {
    const { data } = await api.put(`/collectives/${collectiveId}/splits`, {
      splits,
    });
    currentCollective.value = data.data;
  }

  return {
    collectives,
    currentCollective,
    loading,
    fetchCollectives,
    fetchCollective,
    createCollective,
    updateCollective,
    addMember,
    removeMember,
    updateSplits,
  };
});
