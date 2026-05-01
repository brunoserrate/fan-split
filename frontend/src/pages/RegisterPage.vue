<template>
  <q-page padding>
    <div class="row justify-center">
      <div class="col-12 col-md-6" style="max-width: 400px">
        <q-card>
          <q-card-section>
            <div class="text-h6">Register</div>
          </q-card-section>
          <q-card-section>
            <p class="text-body2">Connect your wallet to create an account.</p>
            <WalletConnectButton />
          </q-card-section>
        </q-card>
      </div>
    </div>
  </q-page>
</template>

<script setup lang="ts">
import WalletConnectButton from "src/components/WalletConnectButton.vue";
</script>
