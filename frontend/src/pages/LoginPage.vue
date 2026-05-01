<template>
  <q-page padding>
    <div class="row justify-center">
      <div class="col-12 col-md-6" style="max-width: 420px">
        <q-card>
          <q-card-section>
            <div class="text-h5 text-center q-mb-sm">Welcome to FanSplit</div>
            <p class="text-body2 text-center text-grey-7">
              Choose how you want to sign in
            </p>
          </q-card-section>

          <q-separator />

          <q-card-section>
            <div class="text-subtitle1 q-mb-sm">Creators</div>
            <q-btn
              color="primary"
              icon="login"
              label="Sign in with Google"
              class="full-width q-mb-md"
              @click="loginWithGoogle"
              :loading="googleLoading"
            />

            <q-separator class="q-mb-md" />

            <div class="text-subtitle1 q-mb-sm">Fans</div>
            <p class="text-caption text-grey-7 q-mb-sm">
              Connect your Solana wallet and sign a message to authenticate
            </p>

            <q-btn
              v-if="!walletConnected"
              color="secondary"
              icon="account_balance_wallet"
              label="Connect Wallet"
              class="full-width q-mb-sm"
              @click="connectWallet"
              :loading="walletConnecting"
            />

            <div v-else>
              <div class="row items-center q-mb-md">
                <q-chip color="positive" text-color="white" icon="check_circle">
                  {{ walletShortAddress }}
                </q-chip>
                <q-space />
                <q-btn flat dense label="Sign In" color="primary" @click="loginWithWallet" :loading="siwsLoading" />
              </div>
            </div>
          </q-card-section>
        </q-card>
      </div>
    </div>
  </q-page>
</template>

<script setup lang="ts">
import { ref, onMounted } from "vue";
import { useRouter } from "vue-router";
import { useWallet } from "@solana/wallet-adapter-vue";
import { useAuthStore } from "src/stores/auth";
import { api } from "src/boot/api";

const router = useRouter();
const authStore = useAuthStore();
const { connected: walletConnected, connecting: walletConnecting, publicKey, connect, disconnect, select, wallets, signMessage } = useWallet();

const googleLoading = ref(false);
const siwsLoading = ref(false);

const walletShortAddress = ref("");

onMounted(() => {
  const urlParams = new URLSearchParams(window.location.search);
  const urlToken = urlParams.get("token");
  const urlRole = urlParams.get("role");

  if (urlToken) {
    window.history.replaceState({}, "", "/login");
    handleGoogleCallback(urlToken, urlRole);
  }
});

function loginWithGoogle() {
  googleLoading.value = true;
  window.location.href = import.meta.env.DEV
    ? "http://localhost:8000/api/auth/google"
    : "/api/auth/google";
}

async function handleGoogleCallback(token: string, _role: string | null) {
  googleLoading.value = true;
  try {
    authStore.setAuth(token, { role: "creator", auth_type: "google" } as any);
    await authStore.fetchUser();
    router.push("/dashboard");
  } catch (e) {
    console.error("Google auth callback error:", e);
  } finally {
    googleLoading.value = false;
  }
}

async function connectWallet() {
  if (wallets.value.length > 0) {
    select(wallets.value[0].adapter.name);
  }
  try {
    await connect();
    if (publicKey.value) {
      walletShortAddress.value = `${publicKey.value.toBase58().slice(0, 4)}...${publicKey.value.toBase58().slice(-4)}`;
    }
  } catch (e) {
    console.error("Wallet connect error:", e);
  }
}

async function loginWithWallet() {
  if (!publicKey.value) return;
  siwsLoading.value = true;

  try {
    const walletAddress = publicKey.value.toBase58();

    const { data: nonceRes } = await api.post("/auth/nonce", {
      wallet_address: walletAddress,
    });

    const nonce = nonceRes.data.nonce;
    const message = [
      "FanSplit Authentication",
      "",
      "Wallet: " + walletAddress,
      "Nonce: " + nonce,
      "",
      "Sign this message to verify your wallet ownership.",
    ].join("\n");

    const messageBytes = new TextEncoder().encode(message);
    const signature = await signMessage!.value!(messageBytes);
    const signatureBase64 = btoa(String.fromCharCode(...signature));

    const { data: verifyRes } = await api.post("/auth/verify", {
      wallet_address: walletAddress,
      signature: signatureBase64,
    });

    authStore.setAuth(verifyRes.data.token, verifyRes.data.user);
    router.push("/dashboard");
  } catch (e: any) {
    console.error("SIWS auth error:", e);
  } finally {
    siwsLoading.value = false;
  }
}
</script>
