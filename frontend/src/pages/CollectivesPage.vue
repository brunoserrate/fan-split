<template>
  <q-page padding>
    <div class="row items-center justify-between q-mb-lg">
      <div class="text-h4">Collectives</div>
      <q-btn
        color="primary"
        icon="add"
        label="Create Collective"
        @click="showCreateDialog = true"
      />
    </div>

    <q-spinner v-if="collectiveStore.loading" size="40px" color="primary" />

    <div v-else-if="collectiveStore.collectives.length === 0" class="text-center q-pa-lg">
      <q-icon name="groups" size="64px" color="grey-6" />
      <p class="text-grey-6 q-mt-sm">No collectives yet. Create one to get started.</p>
    </div>

    <div v-else class="row q-col-gutter-md">
      <div v-for="c in collectiveStore.collectives" :key="c.id" class="col-12 col-sm-6 col-md-4">
        <q-card clickable @click="$router.push(`/collective/${c.id}`)">
          <q-card-section>
            <div class="text-h6">{{ c.name }}</div>
            <div v-if="c.description" class="text-body2 text-grey-7 q-mt-xs">
              {{ c.description }}
            </div>
          </q-card-section>
          <q-card-section class="row items-center q-pt-none">
            <q-chip icon="people" dense>{{ c.members?.length || 0 }} members</q-chip>
            <q-space />
            <q-icon name="chevron_right" color="grey-5" />
          </q-card-section>
        </q-card>
      </div>
    </div>

    <q-dialog v-model="showCreateDialog" persistent>
      <q-card style="min-width: 500px">
        <q-card-section>
          <div class="text-h6">Create Collective</div>
        </q-card-section>

        <q-card-section class="q-pt-none">
          <q-input
            v-model="form.name"
            label="Collective Name"
            outlined
            dense
            :rules="[(v: string) => !!v || 'Name is required']"
            class="q-mb-md"
          />
          <q-input
            v-model="form.description"
            label="Description (optional)"
            outlined
            dense
            type="textarea"
            rows="2"
            class="q-mb-md"
          />

          <div class="text-subtitle2 q-mb-sm">Members & Splits</div>
          <div class="text-caption text-grey-7 q-mb-md">
            Your split: <strong>{{ creatorSplitDisplay }}%</strong> —
            Total assigned: <strong>{{ totalAssignedDisplay }}%</strong>
            <span v-if="totalAssigned > 10000" class="text-red"> (exceeds 100%)</span>
          </div>

          <div v-for="(member, index) in form.members" :key="index" class="row q-gutter-sm q-mb-sm items-center">
            <q-input
              v-model="member.wallet_address"
              label="Wallet Address"
              outlined
              dense
              class="col"
              :rules="[(v: string) => !!v || 'Required']"
            />
            <q-input
              v-model.number="member.split_basis_points"
              label="Split (%)"
              outlined
              dense
              type="number"
              min="0"
              max="100"
              style="width: 120px"
              :rules="[(v: number) => v > 0 || 'Must be > 0']"
            >
              <template #append>
                <span class="text-body2">%</span>
              </template>
            </q-input>
            <q-btn flat round dense icon="delete" color="negative" @click="removeMember(index)" />
          </div>

          <q-btn
            flat
            icon="person_add"
            label="Add Member"
            color="primary"
            :disable="form.members.length >= 9"
            @click="addMember"
          />
        </q-card-section>

        <q-card-actions align="right">
          <q-btn flat label="Cancel" v-close-popup />
          <q-btn
            color="primary"
            label="Create"
            :loading="creating"
            :disable="!canCreate"
            @click="handleCreate"
          />
        </q-card-actions>
      </q-card>
    </q-dialog>
  </q-page>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from "vue";
import { useRouter } from "vue-router";
import { useQuasar } from "quasar";
import { useCollectiveStore } from "src/stores/collective";

const router = useRouter();
const $q = useQuasar();
const collectiveStore = useCollectiveStore();

const showCreateDialog = ref(false);
const creating = ref(false);

interface MemberForm {
  wallet_address: string;
  split_basis_points: number;
}

const form = ref({
  name: "",
  description: "",
  members: [] as MemberForm[],
});

const totalAssigned = computed(() =>
  form.value.members.reduce((sum, m) => sum + (m.split_basis_points || 0) * 100, 0)
);
const totalAssignedDisplay = computed(() => (totalAssigned.value / 10000).toFixed(2));
const creatorSplitDisplay = computed(() =>
  Math.max(0, (10000 - totalAssigned.value) / 100).toFixed(2)
);

const canCreate = computed(
  () =>
    form.value.name.length > 0 &&
    form.value.members.every((m) => m.wallet_address && m.split_basis_points > 0) &&
    totalAssigned.value <= 10000
);

function addMember() {
  form.value.members.push({ wallet_address: "", split_basis_points: 0 });
}

function removeMember(index: number) {
  form.value.members.splice(index, 1);
}

async function handleCreate() {
  creating.value = true;
  try {
    const payload: {
      name: string;
      description?: string;
      members?: { wallet_address: string; split_basis_points: number }[];
    } = {
      name: form.value.name,
      description: form.value.description || undefined,
    };

    if (form.value.members.length > 0) {
      payload.members = form.value.members.map((m) => ({
        wallet_address: m.wallet_address,
        split_basis_points: m.split_basis_points * 100,
      }));
    }

    const collective = await collectiveStore.createCollective(payload);
    showCreateDialog.value = false;
    form.value = { name: "", description: "", members: [] };
    $q.notify({ type: "positive", message: "Collective created!" });
    router.push(`/collective/${collective.id}`);
  } catch (err: any) {
    const msg = err.response?.data?.message || "Failed to create collective";
    $q.notify({ type: "negative", message: msg });
  } finally {
    creating.value = false;
  }
}

onMounted(() => {
  collectiveStore.fetchCollectives();
});
</script>
