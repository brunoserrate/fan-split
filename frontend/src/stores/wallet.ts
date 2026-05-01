import { defineStore } from "pinia";
import { ref, computed } from "vue";
import type { Wallet, WalletAdapter } from "@solana/wallet-adapter-base";
import { PublicKey } from "@solana/web3.js";

export const useWalletStore = defineStore("wallet", () => {
  const connected = ref(false);
  const connecting = ref(false);
  const publicKey = ref<PublicKey | null>(null);
  const walletName = ref<string | null>(null);

  const shortenedAddress = computed(() => {
    if (!publicKey.value) return "";
    const addr = publicKey.value.toBase58();
    return `${addr.slice(0, 4)}...${addr.slice(-4)}`;
  });

  function setConnected(value: boolean) {
    connected.value = value;
  }

  function setConnecting(value: boolean) {
    connecting.value = value;
  }

  function setPublicKey(key: PublicKey | null) {
    publicKey.value = key;
  }

  function setWalletName(name: string | null) {
    walletName.value = name;
  }

  return {
    connected,
    connecting,
    publicKey,
    walletName,
    shortenedAddress,
    setConnected,
    setConnecting,
    setPublicKey,
    setWalletName,
  };
});
