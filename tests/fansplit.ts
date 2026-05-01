import * as anchor from "@anchor-lang/core";
import { Program } from "@anchor-lang/core";
import { Fansplit } from "../target/types/fansplit";
import { assert } from "chai";
import { Keypair, PublicKey } from "@solana/web3.js";

describe("fansplit", () => {
  const provider = anchor.AnchorProvider.env();
  anchor.setProvider(provider);

  const program = anchor.workspace.Fansplit as Program<Fansplit>;
  const authority = provider.wallet.payer;

  function collectivePda(authorityPk: PublicKey) {
    return PublicKey.findProgramAddressSync(
      [Buffer.from("collective"), authorityPk.toBuffer()],
      program.programId
    );
  }

  it("creates a collective with no extra members (creator gets 100%)", async () => {
    const kp = Keypair.generate();
    const [collectiveAddr, bump] = collectivePda(kp.publicKey);

    const sig = await provider.connection.requestAirdrop(
      kp.publicKey,
      2 * anchor.web3.LAMPORTS_PER_SOL
    );
    await provider.connection.confirmTransaction(sig);

    await program.methods
      .createCollective("Solo Collective", bump, [])
      .accounts({
        collective: collectiveAddr,
        authority: kp.publicKey,
        systemProgram: anchor.web3.SystemProgram.programId,
      })
      .signers([kp])
      .rpc();

    const collective = await program.account.collective.fetch(collectiveAddr);
    assert.equal(collective.name, "Solo Collective");
    assert.equal(collective.memberCount, 1);
    assert.equal(
      collective.members[0].wallet.toBase58(),
      kp.publicKey.toBase58()
    );
    assert.equal(collective.members[0].splitBasisPoints, 10000);
    assert.ok(collective.members[0].splitBasisPoints > 0);
  });

  it("creates a collective with initial members", async () => {
    const kp = Keypair.generate();
    const member1 = Keypair.generate().publicKey;
    const member2 = Keypair.generate().publicKey;
    const [collectiveAddr, bump] = collectivePda(kp.publicKey);

    const sig = await provider.connection.requestAirdrop(
      kp.publicKey,
      2 * anchor.web3.LAMPORTS_PER_SOL
    );
    await provider.connection.confirmTransaction(sig);

    const initialMembers = [
      { wallet: member1, splitBasisPoints: 3000 },
      { wallet: member2, splitBasisPoints: 2000 },
    ];

    await program.methods
      .createCollective("Band Collective", bump, initialMembers)
      .accounts({
        collective: collectiveAddr,
        authority: kp.publicKey,
        systemProgram: anchor.web3.SystemProgram.programId,
      })
      .signers([kp])
      .rpc();

    const collective = await program.account.collective.fetch(collectiveAddr);
    assert.equal(collective.memberCount, 3);
    assert.equal(collective.members[0].splitBasisPoints, 5000);
    assert.equal(collective.members[1].wallet.toBase58(), member1.toBase58());
    assert.equal(collective.members[1].splitBasisPoints, 3000);
    assert.equal(collective.members[2].wallet.toBase58(), member2.toBase58());
    assert.equal(collective.members[2].splitBasisPoints, 2000);
  });

  it("rejects creating a collective when splits exceed 100%", async () => {
    const kp = Keypair.generate();
    const [collectiveAddr, bump] = collectivePda(kp.publicKey);

    const sig = await provider.connection.requestAirdrop(
      kp.publicKey,
      2 * anchor.web3.LAMPORTS_PER_SOL
    );
    await provider.connection.confirmTransaction(sig);

    const initialMembers = [
      { wallet: Keypair.generate().publicKey, splitBasisPoints: 6000 },
      { wallet: Keypair.generate().publicKey, splitBasisPoints: 5000 },
    ];

    try {
      await program.methods
        .createCollective("Bad Splits", bump, initialMembers)
        .accounts({
          collective: collectiveAddr,
          authority: kp.publicKey,
          systemProgram: anchor.web3.SystemProgram.programId,
        })
        .signers([kp])
        .rpc();
      assert.fail("Should have thrown");
    } catch (err: any) {
      assert.include(err.toString(), "SplitsDoNotSumToHundredPercent");
    }
  });

  it("adds a member to an existing collective", async () => {
    const kp = Keypair.generate();
    const newMember = Keypair.generate().publicKey;
    const [collectiveAddr, bump] = collectivePda(kp.publicKey);

    const sig = await provider.connection.requestAirdrop(
      kp.publicKey,
      2 * anchor.web3.LAMPORTS_PER_SOL
    );
    await provider.connection.confirmTransaction(sig);

    await program.methods
      .createCollective("Add Member Test", bump, [])
      .accounts({
        collective: collectiveAddr,
        authority: kp.publicKey,
        systemProgram: anchor.web3.SystemProgram.programId,
      })
      .signers([kp])
      .rpc();

    await program.methods
      .addMember(newMember, 5000)
      .accounts({
        collective: collectiveAddr,
        authority: kp.publicKey,
      })
      .signers([kp])
      .rpc();

    // Rebalance splits: creator 5000, new member 5000
    await program.methods
      .updateSplits([
        { wallet: kp.publicKey, splitBasisPoints: 5000 },
        { wallet: newMember, splitBasisPoints: 5000 },
      ])
      .accounts({
        collective: collectiveAddr,
        authority: kp.publicKey,
      })
      .signers([kp])
      .rpc();

    const collective = await program.account.collective.fetch(collectiveAddr);
    assert.equal(collective.memberCount, 2);
    assert.equal(collective.members[0].splitBasisPoints, 5000);
    assert.equal(collective.members[1].splitBasisPoints, 5000);
    assert.equal(
      collective.members[1].wallet.toBase58(),
      newMember.toBase58()
    );
  });

  it("rejects add_member from non-authority", async () => {
    const kp = Keypair.generate();
    const imposter = Keypair.generate();
    const newMember = Keypair.generate().publicKey;
    const [collectiveAddr, bump] = collectivePda(kp.publicKey);

    let sig = await provider.connection.requestAirdrop(
      kp.publicKey,
      2 * anchor.web3.LAMPORTS_PER_SOL
    );
    await provider.connection.confirmTransaction(sig);
    sig = await provider.connection.requestAirdrop(
      imposter.publicKey,
      2 * anchor.web3.LAMPORTS_PER_SOL
    );
    await provider.connection.confirmTransaction(sig);

    await program.methods
      .createCollective("Auth Test", bump, [])
      .accounts({
        collective: collectiveAddr,
        authority: kp.publicKey,
        systemProgram: anchor.web3.SystemProgram.programId,
      })
      .signers([kp])
      .rpc();

    try {
      await program.methods
        .addMember(newMember, 5000)
        .accounts({
          collective: collectiveAddr,
          authority: imposter.publicKey,
        })
        .signers([imposter])
        .rpc();
      assert.fail("Should have thrown");
    } catch (err: any) {
      assert.include(err.toString(), "NotAuthority");
    }
  });

  it("removes a member from a collective", async () => {
    const kp = Keypair.generate();
    const member1 = Keypair.generate().publicKey;
    const [collectiveAddr, bump] = collectivePda(kp.publicKey);

    const sig = await provider.connection.requestAirdrop(
      kp.publicKey,
      2 * anchor.web3.LAMPORTS_PER_SOL
    );
    await provider.connection.confirmTransaction(sig);

    await program.methods
      .createCollective(
        "Remove Member Test",
        bump,
        [{ wallet: member1, splitBasisPoints: 4000 }]
      )
      .accounts({
        collective: collectiveAddr,
        authority: kp.publicKey,
        systemProgram: anchor.web3.SystemProgram.programId,
      })
      .signers([kp])
      .rpc();

    await program.methods
      .removeMember(member1)
      .accounts({
        collective: collectiveAddr,
        authority: kp.publicKey,
      })
      .signers([kp])
      .rpc();

    // After removal, update creator split back to 10000
    await program.methods
      .updateSplits([
        { wallet: kp.publicKey, splitBasisPoints: 10000 },
      ])
      .accounts({
        collective: collectiveAddr,
        authority: kp.publicKey,
      })
      .signers([kp])
      .rpc();

    const collective = await program.account.collective.fetch(collectiveAddr);
    assert.equal(collective.memberCount, 1);
    assert.equal(collective.members[0].splitBasisPoints, 10000);
  });

  it("rejects removing the creator", async () => {
    const kp = Keypair.generate();
    const [collectiveAddr, bump] = collectivePda(kp.publicKey);

    const sig = await provider.connection.requestAirdrop(
      kp.publicKey,
      2 * anchor.web3.LAMPORTS_PER_SOL
    );
    await provider.connection.confirmTransaction(sig);

    await program.methods
      .createCollective("Remove Creator Test", bump, [])
      .accounts({
        collective: collectiveAddr,
        authority: kp.publicKey,
        systemProgram: anchor.web3.SystemProgram.programId,
      })
      .signers([kp])
      .rpc();

    try {
      await program.methods
        .removeMember(kp.publicKey)
        .accounts({
          collective: collectiveAddr,
          authority: kp.publicKey,
        })
        .signers([kp])
        .rpc();
      assert.fail("Should have thrown");
    } catch (err: any) {
      assert.include(err.toString(), "CannotRemoveCreator");
    }
  });

  it("updates splits for all members", async () => {
    const kp = Keypair.generate();
    const member1 = Keypair.generate().publicKey;
    const [collectiveAddr, bump] = collectivePda(kp.publicKey);

    const sig = await provider.connection.requestAirdrop(
      kp.publicKey,
      2 * anchor.web3.LAMPORTS_PER_SOL
    );
    await provider.connection.confirmTransaction(sig);

    await program.methods
      .createCollective(
        "Update Splits Test",
        bump,
        [{ wallet: member1, splitBasisPoints: 5000 }]
      )
      .accounts({
        collective: collectiveAddr,
        authority: kp.publicKey,
        systemProgram: anchor.web3.SystemProgram.programId,
      })
      .signers([kp])
      .rpc();

    const updatedSplits = [
      { wallet: kp.publicKey, splitBasisPoints: 6000 },
      { wallet: member1, splitBasisPoints: 4000 },
    ];

    await program.methods
      .updateSplits(updatedSplits)
      .accounts({
        collective: collectiveAddr,
        authority: kp.publicKey,
      })
      .signers([kp])
      .rpc();

    const collective = await program.account.collective.fetch(collectiveAddr);
    assert.equal(collective.members[0].splitBasisPoints, 6000);
    assert.equal(collective.members[1].splitBasisPoints, 4000);
  });

  it("rejects update_splits that do not sum to 100%", async () => {
    const kp = Keypair.generate();
    const member1 = Keypair.generate().publicKey;
    const [collectiveAddr, bump] = collectivePda(kp.publicKey);

    const sig = await provider.connection.requestAirdrop(
      kp.publicKey,
      2 * anchor.web3.LAMPORTS_PER_SOL
    );
    await provider.connection.confirmTransaction(sig);

    await program.methods
      .createCollective(
        "Bad Update Splits",
        bump,
        [{ wallet: member1, splitBasisPoints: 5000 }]
      )
      .accounts({
        collective: collectiveAddr,
        authority: kp.publicKey,
        systemProgram: anchor.web3.SystemProgram.programId,
      })
      .signers([kp])
      .rpc();

    const badSplits = [
      { wallet: kp.publicKey, splitBasisPoints: 3000 },
      { wallet: member1, splitBasisPoints: 2000 },
    ];

    try {
      await program.methods
        .updateSplits(badSplits)
        .accounts({
          collective: collectiveAddr,
          authority: kp.publicKey,
        })
        .signers([kp])
        .rpc();
      assert.fail("Should have thrown");
    } catch (err: any) {
      assert.include(err.toString(), "SplitsDoNotSumToHundredPercent");
    }
  });
});
