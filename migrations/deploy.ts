import * as anchor from "@anchor-lang/core";

async function main() {
  const provider = anchor.AnchorProvider.env();
  anchor.setProvider(provider);

  console.log("Deploying fansplit program...");
  console.log("Provider:", provider.connection.rpcEndpoint);
}

main();
