/// <reference types="@quasar/app-vite" />

declare module "*.vue" {
  import type { DefineComponent } from "vue";
  const component: DefineComponent<object, object, unknown>;
  export default component;
}

interface ImportMetaEnv {
  readonly DEV: boolean;
  readonly VITE_SOLANA_RPC?: string;
}

interface ImportMeta {
  readonly env: ImportMetaEnv;
}

declare module "@solana/wallet-adapter-vue" {
  export function useWallet(): {
    wallet: import("vue").Ref<any>;
    wallets: import("vue").Ref<any[]>;
    publicKey: import("vue").Ref<import("@solana/web3.js").PublicKey | null>;
    connected: import("vue").Ref<boolean>;
    connecting: import("vue").Ref<boolean>;
    select(walletName: string): void;
    connect(): Promise<void>;
    disconnect(): Promise<void>;
    sendTransaction(
      transaction: import("@solana/web3.js").Transaction,
      connection: import("@solana/web3.js").Connection,
      options?: any
    ): Promise<string>;
    signMessage: import("vue").Ref<
      ((message: Uint8Array) => Promise<Uint8Array>) | undefined
    >;
  };
  export const WalletProvider: import("vue").DefineComponent<any, any, any>;
}
