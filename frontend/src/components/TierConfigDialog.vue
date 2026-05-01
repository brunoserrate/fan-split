<template>
  <q-dialog v-model="modelValue" persistent @hide="resetForm">
    <q-card style="min-width: 450px">
      <q-card-section>
        <div class="text-h6">{{ isEditing ? "Edit Tier" : "Create Tier" }}</div>
        <div class="text-caption text-grey-7">
          {{ maxTiers - existingCount }} slot(s) remaining
        </div>
      </q-card-section>

      <q-card-section class="q-pt-none">
        <q-input
          v-model="form.name"
          label="Tier Name"
          outlined
          dense
          :rules="[(v: string) => !!v || 'Name is required', (v: string) => v.length <= 64 || 'Max 64 characters']"
          class="q-mb-md"
        />
        <q-input
          v-model.number="form.priceUsdc"
          label="Price (USDC)"
          outlined
          dense
          type="number"
          min="0.01"
          step="0.01"
          :rules="[(v: number) => v > 0 || 'Price must be greater than 0']"
        >
          <template #append>
            <span class="text-body2">USDC</span>
          </template>
        </q-input>
      </q-card-section>

      <q-separator />

      <q-card-section>
        <div class="text-subtitle2 q-mb-sm">Preview</div>
        <TierCard
          :tier="previewTier"
          :show-subscribe="false"
          style="pointer-events: none"
        />
      </q-card-section>

      <q-card-actions align="right">
        <q-btn flat label="Cancel" v-close-popup />
        <q-btn
          color="primary"
          :label="isEditing ? 'Save' : 'Create'"
          :loading="saving"
          :disable="!canSave"
          @click="handleSave"
        />
      </q-card-actions>
    </q-card>
  </q-dialog>
</template>

<script setup lang="ts">
import { ref, computed, watch } from "vue";
import TierCard from "./TierCard.vue";
import type { Tier } from "src/stores/tier";

const props = defineProps<{
  modelValue: boolean;
  editingTier: Tier | null;
  existingCount: number;
  maxTiers?: number;
  saving?: boolean;
}>();

const emit = defineEmits<{
  "update:modelValue": [value: boolean];
  save: [payload: { name: string; price_usdc: number }];
}>();

const maxTiers = computed(() => props.maxTiers ?? 3);
const isEditing = computed(() => !!props.editingTier);

const form = ref({ name: "", priceUsdc: 1 });
const saving = computed(() => props.saving ?? false);

const canSave = computed(
  () => form.value.name.length > 0 && form.value.priceUsdc > 0
);

const previewTier = computed(
  (): Tier => ({
    id: props.editingTier?.id ?? 0,
    collective_id: props.editingTier?.collective_id ?? 0,
    name: form.value.name || "Tier Name",
    price_usdc: Math.round((form.value.priceUsdc || 0) * 1_000_000),
    sc_tier_id: null,
    created_at: "",
    updated_at: "",
  })
);

watch(
  () => props.modelValue,
  (open) => {
    if (open && props.editingTier) {
      form.value.name = props.editingTier.name;
      form.value.priceUsdc = props.editingTier.price_usdc / 1_000_000;
    }
  }
);

function resetForm() {
  form.value = { name: "", priceUsdc: 1 };
}

function handleSave() {
  emit("save", {
    name: form.value.name,
    price_usdc: Math.round(form.value.priceUsdc * 1_000_000),
  });
}
</script>
