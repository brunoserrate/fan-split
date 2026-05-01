import { defineStore } from "pinia";
import { ref, computed } from "vue";
import { api } from "src/boot/api";

interface AuthUser {
  id: number;
  name: string | null;
  email: string | null;
  role: "creator" | "fan";
  auth_type: "google" | "wallet";
  wallet_address: string | null;
  avatar_url: string | null;
  profile: Record<string, unknown> | null;
}

export const useAuthStore = defineStore("auth", () => {
  const token = ref<string | null>(localStorage.getItem("auth_token"));
  const user = ref<AuthUser | null>(
    localStorage.getItem("auth_user")
      ? JSON.parse(localStorage.getItem("auth_user")!)
      : null
  );

  const isAuthenticated = computed(() => !!token.value);
  const isCreator = computed(() => user.value?.role === "creator");
  const isFan = computed(() => user.value?.role === "fan");

  function setAuth(newToken: string, newUser: AuthUser) {
    token.value = newToken;
    user.value = newUser;
    localStorage.setItem("auth_token", newToken);
    localStorage.setItem("auth_user", JSON.stringify(newUser));
  }

  function clearAuth() {
    token.value = null;
    user.value = null;
    localStorage.removeItem("auth_token");
    localStorage.removeItem("auth_user");
  }

  async function fetchUser() {
    try {
      const { data } = await api.get("/auth/me");
      user.value = data.data;
      localStorage.setItem("auth_user", JSON.stringify(data.data));
    } catch {
      clearAuth();
    }
  }

  async function logout() {
    try {
      await api.post("/auth/logout");
    } catch {
      // Token may already be invalid
    }
    clearAuth();
  }

  return {
    token,
    user,
    isAuthenticated,
    isCreator,
    isFan,
    setAuth,
    clearAuth,
    fetchUser,
    logout,
  };
});
