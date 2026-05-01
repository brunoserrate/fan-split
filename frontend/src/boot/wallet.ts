import { boot } from "quasar/wrappers";
import { PhantomWalletAdapter } from "@solana/wallet-adapter-phantom";
import { SolflareWalletAdapter } from "@solana/wallet-adapter-solflare";
import { BackpackWalletAdapter } from "@solana/wallet-adapter-backpack";

export default boot(({ app }) => {
  const wallets = [
    new PhantomWalletAdapter(),
    new SolflareWalletAdapter(),
    new BackpackWalletAdapter(),
  ];

  app.provide("fansplitWallets", wallets);
});

export { PhantomWalletAdapter, SolflareWalletAdapter, BackpackWalletAdapter };
