<template>
  <q-page padding>
    <div class="row justify-center">
      <div class="col-12 col-md-8" style="max-width: 600px">
        <div class="text-h4 q-mb-lg">Profile</div>

        <div v-if="!authStore.isAuthenticated" class="text-body1 text-grey-7">
          Please <router-link to="/login">sign in</router-link> to manage your profile.
        </div>

        <template v-else>
          <q-card class="q-mb-md">
            <q-card-section>
              <div class="text-h6">Account</div>
            </q-card-section>
            <q-card-section>
              <div class="row q-col-gutter-md">
                <div class="col-12">
                  <div class="text-caption text-grey">Role</div>
                  <q-badge :color="authStore.isCreator ? 'primary' : 'secondary'">
                    {{ authStore.user?.role }}
                  </q-badge>
                </div>
                <div class="col-12" v-if="authStore.user?.email">
                  <div class="text-caption text-grey">Email</div>
                  <div>{{ authStore.user.email }}</div>
                </div>
                <div class="col-12" v-if="authStore.user?.wallet_address">
                  <div class="text-caption text-grey">Wallet</div>
                  <div class="mono">{{ authStore.user.wallet_address }}</div>
                </div>
              </div>
            </q-card-section>
          </q-card>

          <q-card>
            <q-card-section>
              <div class="text-h6">
                {{ authStore.isCreator ? "Creator" : "Fan" }} Profile
              </div>
            </q-card-section>
            <q-card-section>
              <q-form @submit.prevent="saveProfile">
                <div class="q-gutter-md">
                  <q-input
                    v-model="form.name"
                    label="Name"
                    outlined
                    dense
                  />

                  <q-input
                    v-model="form.display_name"
                    label="Display Name"
                    outlined
                    dense
                  />

                  <q-input
                    v-if="authStore.isCreator"
                    v-model="form.bio"
                    label="Bio"
                    type="textarea"
                    outlined
                    dense
                    autogrow
                  />

                  <q-input
                    v-model="form.avatar_url"
                    label="Avatar URL"
                    outlined
                    dense
                  />

                  <q-btn
                    type="submit"
                    color="primary"
                    label="Save Profile"
                    :loading="saving"
                  />
                </div>
              </q-form>
            </q-card-section>
          </q-card>
        </template>
      </div>
    </div>
  </q-page>
</template>

<script setup lang="ts">
import { ref, onMounted, reactive } from "vue";
import { useAuthStore } from "src/stores/auth";
import { api } from "src/boot/api";

const authStore = useAuthStore();
const saving = ref(false);

const form = reactive({
  name: "",
  display_name: "",
  bio: "",
  avatar_url: "",
});

onMounted(async () => {
  if (authStore.isAuthenticated) {
    await authStore.fetchUser();
    loadFormFromUser();
  }
});

function loadFormFromUser() {
  const u = authStore.user;
  if (!u) return;

  form.name = u.name || "";
  form.avatar_url = u.avatar_url || "";

  const profile = u.profile as Record<string, any> | null;
  if (profile) {
    form.display_name = profile.display_name || "";
    form.bio = profile.bio || "";
  }
}

async function saveProfile() {
  saving.value = true;
  try {
    const payload: Record<string, string> = {
      name: form.name,
      display_name: form.display_name,
    };
    if (authStore.isCreator && form.bio !== undefined) {
      payload.bio = form.bio;
    }
    if (form.avatar_url) {
      payload.avatar_url = form.avatar_url;
    }

    await api.patch("/profile", payload);
    await authStore.fetchUser();
  } catch (e) {
    console.error("Profile save error:", e);
  } finally {
    saving.value = false;
  }
}
</script>

<style scoped>
.mono {
  font-family: monospace;
  word-break: break-all;
}
</style>
