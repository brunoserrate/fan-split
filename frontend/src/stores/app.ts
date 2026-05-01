import { defineStore } from "pinia";

export const useAppStore = defineStore("app", {
  state: () => ({
    cluster: "devnet" as string,
  }),

  getters: {
    isDevnet: (state) => state.cluster === "devnet",
  },

  actions: {
    setCluster(cluster: string) {
      this.cluster = cluster;
    },
  },
});
