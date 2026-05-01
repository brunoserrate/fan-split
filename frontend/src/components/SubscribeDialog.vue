<template>
  <q-dialog v-model="modelValue" persistent>
    <q-card style="min-width: 420px">
      <q-card-section>
        <div class="text-h6">Subscribe to {{ tier.name }}</div>
      </q-card-section>

      <q-card-section class="q-pt-none">
        <div class="row items-center q-mb-md">
          <div class="text-subtitle1">{{ formatPrice(tier.price_usdc) }} USDC/month</div>
        </div>

        <q-separator class="q-mb-md" />

        <div v-if="step === 'check'" class="text-center q-pa-md">
          <q-spinner size="32px" color="primary" class="q-mb-sm" />
          <div class="text-body2">Checking USDC balance...</div>
        </div>

        <div v-else-if="step === 'insufficient'" class="text-center q-pa-md">
          <q-icon name="error_outline" size="48px" color="negative" />
          <div class="text-body1 q-mt-sm text-negative">Insufficient USDC balance</div>
          <div class="text-caption text-grey-7 q-mt-xs">
            Required: {{ formatPrice(tier.price_usdc) }} USDC
            <br />
            Available: {{ formatPrice(balance) }} USDC
          </div>
        </div>

        <div v-else-if="step === 'confirm'" class="q-pa-sm">
          <div class="text-body2 q-mb-md">
            You are about to pay <strong>{{ formatPrice(tier.price_usdc) }} USDC</strong> for a 30-day subscription to <strong>{{ tier.name }}</strong>.
          </div>
          <div class="text-caption text-grey-7 q-mb-md">
            Your wallet will prompt you to confirm the transaction.
          </div>
          <div class="bg-grey-2 rounded-borders q-pa-sm">
            <div class="text-caption text-grey-7">
              Balance: {{ formatPrice(balance) }} USDC
            </div>
          </div>
        </div>

        <div v-else-if="step === 'sending'" class="text-center q-pa-md">
          <q-spinner size="32px" color="primary" class="q-mb-sm" />
          <div class="text-body2">Waiting for wallet confirmation...</div>
          <div class="text-caption text-grey-7">Approve the transaction in your wallet</div>
        </div>

        <div v-else-if="step === 'recording'" class="text-center q-pa-md">
          <q-spinner size="32px" color="positive" class="q-mb-sm" />
          <div class="text-body2">Recording subscription...</div>
        </div>

        <div v-else-if="step === 'success'" class="text-center q-pa-md">
          <q-icon name="check_circle" size="48px" color="positive" />
          <div class="text-body1 q-mt-sm text-positive">Subscription confirmed!</div>
          <div class="text-caption text-grey-7 q-mt-xs">
            Active for 30 days starting now
          </div>
        </div>

        <div v-else-if="step === 'error'" class="text-center q-pa-md">
          <q-icon name="error" size="48px" color="negative" />
          <div class="text-body1 q-mt-sm text-negative">Transaction failed</div>
          <div class="text-caption text-grey-7 q-mt-xs">{{ errorMsg }}</div>
        </div>
      </q-card-section>

      <q-card-actions align="right">
        <q-btn
          v-if="step === 'success'"
          color="primary"
          label="Done"
          v-close-popup
        />
        <template v-else-if="step === 'confirm'">
          <q-btn flat label="Cancel" v-close-popup />
          <q-btn
            color="primary"
            label="Confirm Payment"
            :loading="false"
            @click="handleConfirm"
          />
        </template>
        <q-btn
          v-else-if="step === 'error' || step === 'insufficient'"
          flat
          label="Close"
          v-close-popup
        />
      </q-card-actions>
    </q-card>
  </q-dialog>
</template>

<script setup lang="ts">
import { ref, watch } from "vue";
import { useWallet } from "@solana/wallet-adapter-vue";
import { Connection, PublicKey, Transaction } from "@solana/web3.js";
import {
  getAssociatedTokenAddress,
  createTransferInstruction,
  TOKEN_PROGRAM_ID,
} from "@solana/spl-token";
import type { Tier } from "src/stores/tier";
import { useSubscriptionStore } from "src/stores/subscription";

const USDC_MINT_DEVNET = new PublicKey(
  "4zMMC9srt5Ri5X14GAgXhaHii3GnPAEERYPJgZJDncDU"
);
const SOLANA_RPC =
  import.meta.env.VITE_SOLANA_RPC || "https://api.devnet.solana.com";

const props = defineProps<{
  modelValue: boolean;
  tier: Tier;
  vaultAddress?: string;
}>();

const emit = defineEmits<{
  "update:modelValue": [value: boolean];
  subscribed: [];
}>();

const { publicKey, sendTransaction } = useWallet();
const subscriptionStore = useSubscriptionStore();

type Step =
  | "check"
  | "insufficient"
  | "confirm"
  | "sending"
  | "recording"
  | "success"
  | "error";
const step = ref<Step>("check");
const balance = ref(0);
const errorMsg = ref("");

watch(
  () => props.modelValue,
  async (open) => {
    if (!open) return;
    step.value = "check";
    errorMsg.value = "";
    try {
      balance.value = await fetchUsdcBalance();
      if (balance.value < props.tier.price_usdc) {
        step.value = "insufficient";
      } else {
        step.value = "confirm";
      }
    } catch (e: any) {
      errorMsg.value = e.message || "Failed to check balance";
      step.value = "error";
    }
  }
);

async function fetchUsdcBalance(): Promise<number> {
  if (!publicKey.value) throw new Error("Wallet not connected");

  const connection = new Connection(SOLANA_RPC, "confirmed");
  const ata = await getAssociatedTokenAddress(USDC_MINT_DEVNET, publicKey.value);

  try {
    const account = await connection.getTokenAccountBalance(ata);
    return Number(account.value.amount);
  } catch {
    return 0;
  }
}

async function handleConfirm() {
  step.value = "sending";
  errorMsg.value = "";

  try {
    if (!publicKey.value) throw new Error("Wallet not connected");

    const connection = new Connection(SOLANA_RPC, "confirmed");
    const fromAta = await getAssociatedTokenAddress(
      USDC_MINT_DEVNET,
      publicKey.value
    );

    let toAta: PublicKey;
    if (props.vaultAddress) {
      toAta = await getAssociatedTokenAddress(
        USDC_MINT_DEVNET,
        new PublicKey(props.vaultAddress)
      );
    } else {
      throw new Error("Vault address not configured for this collective");
    }

    const tx = new Transaction().add(
      createTransferInstruction(
        fromAta,
        toAta,
        publicKey.value,
        props.tier.price_usdc,
        [],
        TOKEN_PROGRAM_ID
      )
    );

    const { blockhash } = await connection.getLatestBlockhash();
    tx.recentBlockhash = blockhash;
    tx.feePayer = publicKey.value;

    const signature = await sendTransaction(tx, connection);
    await connection.confirmTransaction(signature, "confirmed");

    step.value = "recording";
    await subscriptionStore.createSubscription(props.tier.id, signature);

    step.value = "success";
    emit("subscribed");
  } catch (e: any) {
    errorMsg.value =
      e.message || "Transaction was rejected or failed";
    step.value = "error";
  }
}

function formatPrice(lamports: number): string {
  return (lamports / 1_000_000).toFixed(2);
}
</script>
