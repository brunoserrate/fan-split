import { defineConfig } from "#q-app/wrappers";

export default defineConfig(() => {
  return {
    boot: ["api", "wallet"],

    css: ["app.scss"],

    extras: ["roboto-font", "material-icons"],

    build: {
      vueRouterMode: "history",
      typescript: {
        strict: true,
        vueShim: true,
      },
      extendViteConf(viteConf) {
        if (viteConf.build) {
          viteConf.build.target = "esnext";
        }
      },
    },

    devServer: {
      open: false,
      port: 9000,
    },

    framework: {
      config: {},
      plugins: [],
    },
  };
});
