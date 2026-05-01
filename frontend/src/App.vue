<template>
  <WalletProvider :wallets="wallets" :auto-connect="true">
    <router-view />
  </WalletProvider>
</template>

<script setup lang="ts">
import { WalletProvider } from "@solana/wallet-adapter-vue";
import { PhantomWalletAdapter } from "@solana/wallet-adapter-phantom";
import { SolflareWalletAdapter } from "@solana/wallet-adapter-solflare";
import { BackpackWalletAdapter } from "@solana/wallet-adapter-backpack";

const wallets = [
  new PhantomWalletAdapter(),
  new SolflareWalletAdapter(),
  new BackpackWalletAdapter(),
];
</script>
