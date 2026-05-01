<template>
  <q-layout view="hHh lpR fFf">
    <q-header elevated>
      <q-toolbar>
        <q-btn flat dense round icon="menu" @click="leftDrawerOpen = !leftDrawerOpen" />
        <q-toolbar-title>
          <router-link to="/" class="text-white" style="text-decoration: none">
            FanSplit
          </router-link>
        </q-toolbar-title>

        <template v-if="authStore.isAuthenticated">
          <q-btn flat dense icon="person" :label="authStore.user?.name || 'User'" />
          <q-btn flat dense icon="logout" @click="handleLogout" />
        </template>
        <template v-else>
          <q-btn flat dense icon="login" label="Login" to="/login" />
        </template>
      </q-toolbar>
    </q-header>

    <q-drawer v-model="leftDrawerOpen" show-if-above bordered>
      <q-list>
        <q-item-label header>Navigation</q-item-label>

        <q-item v-if="authStore.isAuthenticated" clickable v-ripple to="/dashboard">
          <q-item-section avatar>
            <q-icon name="dashboard" />
          </q-item-section>
          <q-item-section>Dashboard</q-item-section>
        </q-item>

        <q-item v-if="authStore.isAuthenticated" clickable v-ripple to="/collectives">
          <q-item-section avatar>
            <q-icon name="groups" />
          </q-item-section>
          <q-item-section>Collectives</q-item-section>
        </q-item>

        <q-item v-if="authStore.isFan" clickable v-ripple to="/fan/subscriptions">
          <q-item-section avatar>
            <q-icon name="subscriptions" />
          </q-item-section>
          <q-item-section>My Subscriptions</q-item-section>
        </q-item>

        <q-item v-if="authStore.isAuthenticated" clickable v-ripple to="/profile">
          <q-item-section avatar>
            <q-icon name="person" />
          </q-item-section>
          <q-item-section>Profile</q-item-section>
        </q-item>

        <q-separator v-if="authStore.isAuthenticated" />

        <q-item v-if="authStore.isAuthenticated" clickable v-ripple @click="handleLogout">
          <q-item-section avatar>
            <q-icon name="logout" />
          </q-item-section>
          <q-item-section>Logout</q-item-section>
        </q-item>
      </q-list>
    </q-drawer>

    <q-page-container>
      <router-view />
    </q-page-container>
  </q-layout>
</template>

<script setup lang="ts">
import { ref } from "vue";
import { useRouter } from "vue-router";
import { useAuthStore } from "src/stores/auth";

const router = useRouter();
const authStore = useAuthStore();
const leftDrawerOpen = ref(false);

async function handleLogout() {
  await authStore.logout();
  router.push("/login");
}
</script>
