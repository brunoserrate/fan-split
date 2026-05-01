import { route } from "quasar/wrappers";
import {
  createRouter,
  createMemoryHistory,
  createWebHistory,
  createWebHashHistory,
} from "vue-router";
import routes from "./routes";

export default route(function () {
  const createHistory = process.env.SERVER
    ? createMemoryHistory
    : process.env.VUE_ROUTER_MODE === "history"
      ? createWebHistory
      : createWebHashHistory;

  const router = createRouter({
    scrollBehavior: () => ({ left: 0, top: 0 }),
    routes,
    history: createHistory(process.env.VUE_ROUTER_BASE),
  });

  router.beforeEach((to, _from, next) => {
    const token = localStorage.getItem("auth_token");

    if (to.meta.auth && !token) {
      return next({ name: "login", query: { redirect: to.fullPath } });
    }

    if (to.meta.guest && token) {
      return next({ name: "dashboard" });
    }

    next();
  });

  return router;
});
