import type { RouteRecordRaw } from "vue-router";

const routes: RouteRecordRaw[] = [
  {
    path: "/",
    component: () => import("src/layouts/MainLayout.vue"),
    children: [
      {
        path: "",
        name: "home",
        component: () => import("src/pages/IndexPage.vue"),
      },
      {
        path: "login",
        name: "login",
        component: () => import("src/pages/LoginPage.vue"),
        meta: { guest: true },
      },
      {
        path: "register",
        name: "register",
        component: () => import("src/pages/RegisterPage.vue"),
        meta: { guest: true },
      },
      {
        path: "dashboard",
        name: "dashboard",
        component: () => import("src/pages/DashboardPage.vue"),
        meta: { auth: true },
      },
      {
        path: "collectives",
        name: "collectives",
        component: () => import("src/pages/CollectivesPage.vue"),
        meta: { auth: true },
      },
      {
        path: "collective/:id",
        name: "collective-detail",
        component: () => import("src/pages/CollectiveDetailPage.vue"),
        meta: { auth: true },
      },
      {
        path: "profile",
        name: "profile",
        component: () => import("src/pages/ProfilePage.vue"),
        meta: { auth: true },
      },
      {
        path: "fan/subscriptions",
        name: "fan-subscriptions",
        component: () => import("src/pages/FanSubscriptionsPage.vue"),
        meta: { auth: true },
      },
    ],
  },
  {
    path: "/:catchAll(.*)*",
    component: () => import("src/pages/ErrorNotFound.vue"),
  },
];

export default routes;
