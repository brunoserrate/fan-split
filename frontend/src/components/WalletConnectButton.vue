<template>
  <q-btn
    v-if="!connected"
    color="primary"
    label="Connect Wallet"
    @click="handleConnect"
    :loading="connecting"
    flat
  />
  <q-btn-dropdown v-else flat color="primary" :label="shortenedAddress">
    <q-list>
      <q-item clickable v-close-popup @click="handleDisconnect">
        <q-item-section>
          <q-item-label>Disconnect</q-item-label>
        </q-item-section>
      </q-item>
    </q-list>
  </q-btn-dropdown>
</template>

<script setup lang="ts">
import { computed } from "vue";
import { useWallet } from "@solana/wallet-adapter-vue";

const { connected, connecting, publicKey, connect, disconnect, select, wallets } =
  useWallet();

const shortenedAddress = computed(() => {
  if (!publicKey.value) return "";
  const addr = publicKey.value.toBase58();
  return `${addr.slice(0, 4)}...${addr.slice(-4)}`;
});

async function handleConnect() {
  if (wallets.value.length > 0) {
    select(wallets.value[0].adapter.name);
  }
  try {
    await connect();
  } catch (e) {
    console.error("Wallet connect error:", e);
  }
}

async function handleDisconnect() {
  try {
    await disconnect();
  } catch (e) {
    console.error("Wallet disconnect error:", e);
  }
}
</script>
