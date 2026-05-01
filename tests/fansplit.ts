import * as anchor from "@anchor-lang/core";
import { Program } from "@anchor-lang/core";
import { Fansplit } from "../target/types/fansplit";
import { assert } from "chai";

describe("fansplit", () => {
  const provider = anchor.AnchorProvider.env();
  anchor.setProvider(provider);

  const program = anchor.workspace.Fansplit as Program<Fansplit>;

  it("Is initialized!", async () => {
    const tx = await program.methods.createCollective("Test Collective").rpc();
    console.log("Your transaction signature", tx);
  });
});
