<template>
  <q-page padding>
    <q-spinner v-if="collectiveStore.loading" size="40px" color="primary" class="q-mt-lg" />

    <template v-else-if="collectiveStore.currentCollective">
      <div class="row items-center q-mb-lg">
        <q-btn flat icon="arrow_back" :to="'/collectives'" class="q-mr-md" />
        <div>
          <div class="text-h4">{{ collective!.name }}</div>
          <div v-if="collective!.description" class="text-body1 text-grey-7">
            {{ collective!.description }}
          </div>
        </div>
        <q-space />
        <q-btn flat icon="edit" label="Edit" @click="showEditDialog = true" />
      </div>

      <div class="row q-col-gutter-md">
        <div class="col-12 col-md-8">
          <q-card>
            <q-card-section>
              <div class="text-h6 row items-center">
                <q-icon name="people" class="q-mr-sm" />
                Members ({{ collective!.members?.length || 0 }}/10)
              </div>
            </q-card-section>

            <q-separator />

            <q-list>
              <q-item v-for="member in collective!.members" :key="member.id">
                <q-item-section avatar>
                  <q-avatar color="primary" text-color="white" size="32px">
                    {{ member.wallet_address.slice(0, 2) }}
                  </q-avatar>
                </q-item-section>
                <q-item-section>
                  <q-item-label class="mono-text">
                    {{ shortenAddress(member.wallet_address) }}
                  </q-item-label>
                  <q-item-label caption>
                    {{ (member.split_basis_points / 100).toFixed(2) }}% share
                  </q-item-label>
                </q-item-section>
                <q-item-section side>
                  <q-btn
                    v-if="member.wallet_address !== userWallet"
                    flat
                    round
                    dense
                    icon="person_remove"
                    color="negative"
                    @click="handleRemoveMember(member)"
                  >
                    <q-tooltip>Remove member</q-tooltip>
                  </q-btn>
                  <q-chip v-else color="primary" text-color="white" dense size="sm">Creator</q-chip>
                </q-item-section>
              </q-item>
            </q-list>

            <q-card-section>
              <q-btn
                flat
                icon="person_add"
                label="Add Member"
                color="primary"
                :disable="(collective!.members?.length || 0) >= 10"
                @click="showAddMemberDialog = true"
              />
              <q-btn
                flat
                icon="tune"
                label="Edit Splits"
                color="primary"
                class="q-ml-sm"
                @click="openSplitsDialog"
              />
            </q-card-section>
          </q-card>
        </div>

        <div class="col-12 col-md-4">
          <q-card>
            <q-card-section>
              <div class="text-h6">Revenue Split</div>
            </q-card-section>
            <q-card-section class="q-pt-none">
              <div v-for="member in collective!.members" :key="'chart-' + member.id" class="q-mb-sm">
                <div class="row justify-between text-caption">
                  <span class="mono-text">{{ shortenAddress(member.wallet_address) }}</span>
                  <span>{{ (member.split_basis_points / 100).toFixed(1) }}%</span>
                </div>
                <q-linear-progress
                  :value="member.split_basis_points / 10000"
                  color="primary"
                  size="8px"
                  class="q-mt-xs"
                />
              </div>
            </q-card-section>
          </q-card>
        </div>
      </div>

      <q-dialog v-model="showEditDialog" persistent>
        <q-card style="min-width: 400px">
          <q-card-section>
            <div class="text-h6">Edit Collective</div>
          </q-card-section>
          <q-card-section class="q-pt-none">
            <q-input v-model="editForm.name" label="Name" outlined dense class="q-mb-md" />
            <q-input v-model="editForm.description" label="Description" outlined dense type="textarea" rows="2" />
          </q-card-section>
          <q-card-actions align="right">
            <q-btn flat label="Cancel" v-close-popup />
            <q-btn color="primary" label="Save" :loading="saving" @click="handleUpdate" />
          </q-card-actions>
        </q-card>
      </q-dialog>

      <q-dialog v-model="showAddMemberDialog" persistent>
        <q-card style="min-width: 400px">
          <q-card-section>
            <div class="text-h6">Add Member</div>
          </q-card-section>
          <q-card-section class="q-pt-none">
            <q-input
              v-model="newMemberWallet"
              label="Wallet Address"
              outlined
              dense
              class="q-mb-md"
            />
            <q-input
              v-model.number="newMemberSplit"
              label="Initial Split (%)"
              outlined
              dense
              type="number"
              min="1"
              max="100"
            >
              <template #append>
                <span class="text-body2">%</span>
              </template>
            </q-input>
            <div class="text-caption text-grey-7 q-mt-sm">
              Split can be adjusted later via "Edit Splits".
            </div>
          </q-card-section>
          <q-card-actions align="right">
            <q-btn flat label="Cancel" v-close-popup />
            <q-btn
              color="primary"
              label="Add"
              :loading="adding"
              :disable="!newMemberWallet || newMemberSplit <= 0"
              @click="handleAddMember"
            />
          </q-card-actions>
        </q-card>
      </q-dialog>

      <q-dialog v-model="showSplitsDialog" persistent>
        <q-card style="min-width: 500px">
          <q-card-section>
            <div class="text-h6">Edit Revenue Splits</div>
            <div class="text-caption text-grey-7">
              All splits must sum to exactly 100%. Current total:
              <strong :class="splitsTotal === 100 ? 'text-positive' : 'text-negative'">
                {{ splitsTotal.toFixed(2) }}%
              </strong>
            </div>
          </q-card-section>
          <q-card-section class="q-pt-none">
            <div v-for="(split, index) in splitEdits" :key="index" class="row q-gutter-sm q-mb-sm items-center">
              <q-input
                :model-value="shortenAddress(split.wallet_address)"
                outlined
                dense
                disable
                class="col"
              />
              <q-input
                v-model.number="split.split_basis_points"
                outlined
                dense
                type="number"
                min="0"
                max="10000"
                style="width: 120px"
              >
                <template #append>
                  <span class="text-body2">%</span>
                </template>
              </q-input>
            </div>
          </q-card-section>
          <q-card-actions align="right">
            <q-btn flat label="Cancel" v-close-popup />
            <q-btn
              color="primary"
              label="Save Splits"
              :loading="savingSplits"
              :disable="Math.abs(splitsTotal - 100) > 0.01"
              @click="handleUpdateSplits"
            />
          </q-card-actions>
        </q-card>
      </q-dialog>
    </template>

    <div v-else class="text-center q-pa-lg">
      <q-icon name="error_outline" size="64px" color="grey-6" />
      <p class="text-grey-6 q-mt-sm">Collective not found.</p>
    </div>
  </q-page>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from "vue";
import { useRoute } from "vue-router";
import { useQuasar } from "quasar";
import { useCollectiveStore } from "src/stores/collective";
import { useAuthStore } from "src/stores/auth";

const route = useRoute();
const $q = useQuasar();
const collectiveStore = useCollectiveStore();
const authStore = useAuthStore();

const collective = computed(() => collectiveStore.currentCollective);
const userWallet = computed(() => authStore.user?.wallet_address || "");

const showEditDialog = ref(false);
const showAddMemberDialog = ref(false);
const showSplitsDialog = ref(false);
const saving = ref(false);
const adding = ref(false);
const savingSplits = ref(false);

const newMemberWallet = ref("");
const newMemberSplit = ref(10);

const editForm = ref({ name: "", description: "" });

interface SplitEdit {
  wallet_address: string;
  split_basis_points: number;
}
const splitEdits = ref<SplitEdit[]>([]);

const splitsTotal = computed(() =>
  splitEdits.value.reduce((sum, s) => sum + s.split_basis_points, 0) / 100
);

function shortenAddress(addr: string): string {
  if (!addr || addr.length < 12) return addr || "";
  return `${addr.slice(0, 6)}...${addr.slice(-4)}`;
}

function openSplitsDialog() {
  splitEdits.value = (collective.value?.members || []).map((m) => ({
    wallet_address: m.wallet_address,
    split_basis_points: m.split_basis_points,
  }));
  showSplitsDialog.value = true;
}

async function handleUpdate() {
  saving.value = true;
  try {
    await collectiveStore.updateCollective(collective.value!.id, {
      name: editForm.value.name,
      description: editForm.value.description,
    });
    showEditDialog.value = false;
    $q.notify({ type: "positive", message: "Collective updated!" });
  } catch (err: any) {
    $q.notify({ type: "negative", message: err.response?.data?.message || "Failed to update" });
  } finally {
    saving.value = false;
  }
}

async function handleAddMember() {
  adding.value = true;
  try {
    await collectiveStore.addMember(
      collective.value!.id,
      newMemberWallet.value,
      newMemberSplit.value * 100
    );
    showAddMemberDialog.value = false;
    newMemberWallet.value = "";
    newMemberSplit.value = 10;
    $q.notify({ type: "positive", message: "Member added!" });
  } catch (err: any) {
    $q.notify({ type: "negative", message: err.response?.data?.message || "Failed to add member" });
  } finally {
    adding.value = false;
  }
}

async function handleRemoveMember(member: { id: number; wallet_address: string }) {
  $q.dialog({
    title: "Remove Member",
    message: `Remove ${shortenAddress(member.wallet_address)} from this collective?`,
    cancel: true,
    persistent: true,
  }).onOk(async () => {
    try {
      await collectiveStore.removeMember(collective.value!.id, member.id);
      $q.notify({ type: "positive", message: "Member removed" });
    } catch (err: any) {
      $q.notify({ type: "negative", message: err.response?.data?.message || "Failed to remove" });
    }
  });
}

async function handleUpdateSplits() {
  savingSplits.value = true;
  try {
    await collectiveStore.updateSplits(
      collective.value!.id,
      splitEdits.value.map((s) => ({
        wallet_address: s.wallet_address,
        split_basis_points: s.split_basis_points,
      }))
    );
    showSplitsDialog.value = false;
    $q.notify({ type: "positive", message: "Splits updated!" });
  } catch (err: any) {
    $q.notify({ type: "negative", message: err.response?.data?.message || "Failed to update splits" });
  } finally {
    savingSplits.value = false;
  }
}

onMounted(async () => {
  const id = Number(route.params.id);
  await collectiveStore.fetchCollective(id);
  if (collective.value) {
    editForm.value = {
      name: collective.value.name,
      description: collective.value.description || "",
    };
  }
});
</script>

<style scoped>
.mono-text {
  font-family: monospace;
  font-size: 0.85em;
}
</style>
