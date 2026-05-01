<template>
  <q-layout view="hHh lpR fFf">
    <q-header elevated>
      <q-toolbar>
        <q-toolbar-title> FanSplit </q-toolbar-title>

        <WalletConnectButton />
      </q-toolbar>
    </q-header>

    <q-page-container>
      <router-view />
    </q-page-container>
  </q-layout>
</template>

<script setup lang="ts">
import WalletConnectButton from "src/components/WalletConnectButton.vue";
</script>
