use anchor_lang::prelude::*;

declare_id!("J6eAVfH4KFe2YdVAPHpndgH9rVu4ERMCDhVoyLXnXos1");

const _MAX_MEMBERS: usize = 10;
const MAX_TIERS: usize = 3;

#[program]
pub mod fansplit {
    use super::*;

    pub fn create_collective(
        ctx: Context<CreateCollective>,
        name: String,
        bump: u8,
    ) -> Result<()> {
        let collective = &mut ctx.accounts.collective;
        collective.authority = ctx.accounts.authority.key();
        collective.name = name;
        collective.member_count = 1;
        collective.tier_count = 0;
        collective.bump = bump;
        collective.members[0] = MemberEntry {
            wallet: ctx.accounts.authority.key(),
            split_basis_points: 10000,
        };
        for entry in collective.members.iter_mut().skip(1) {
            *entry = MemberEntry {
                wallet: Pubkey::default(),
                split_basis_points: 0,
            };
        }
        Ok(())
    }

    pub fn create_tier(
        ctx: Context<CreateTier>,
        price: u64,
        duration: i64,
        metadata_uri: String,
    ) -> Result<()> {
        let collective = &mut ctx.accounts.collective;
        require!(
            collective.tier_count < MAX_TIERS as u8,
            FanSplitError::MaxTiersReached
        );
        require!(
            metadata_uri.len() <= 256,
            FanSplitError::MetadataUriTooLong
        );

        let tier = &mut ctx.accounts.tier;
        tier.collective = collective.key();
        tier.price = price;
        tier.duration = duration;
        tier.metadata_uri = metadata_uri;
        tier.index = collective.tier_count;

        collective.tier_count += 1;
        Ok(())
    }

    pub fn subscribe(ctx: Context<Subscribe>, _tier_index: u8) -> Result<()> {
        let subscription = &mut ctx.accounts.subscription;
        subscription.fan = ctx.accounts.fan.key();
        subscription.collective = ctx.accounts.collective.key();
        subscription.tier = ctx.accounts.tier.key();
        subscription.expires_at = Clock::get()?.unix_timestamp + ctx.accounts.tier.duration;
        subscription.nft_mint = ctx.accounts.nft_mint.key();
        Ok(())
    }

    pub fn withdraw(_ctx: Context<Withdraw>, _amount: u64) -> Result<()> {
        Ok(())
    }
}

#[derive(Accounts)]
#[instruction(name: String, bump: u8)]
pub struct CreateCollective<'info> {
    #[account(
        init,
        payer = authority,
        space = Collective::INIT_SPACE,
        seeds = [b"collective", authority.key().as_ref()],
        bump,
    )]
    pub collective: Account<'info, Collective>,
    #[account(mut)]
    pub authority: Signer<'info>,
    pub system_program: Program<'info, System>,
}

#[derive(Accounts)]
#[instruction(price: u64, duration: i64, metadata_uri: String)]
pub struct CreateTier<'info> {
    #[account(
        init,
        payer = authority,
        space = SubscriptionTier::INIT_SPACE,
        seeds = [b"tier", collective.key().as_ref(), &[collective.tier_count]],
        bump,
    )]
    pub tier: Account<'info, SubscriptionTier>,
    #[account(
        mut,
        constraint = collective.authority == authority.key() @ FanSplitError::NotAuthority,
    )]
    pub collective: Account<'info, Collective>,
    #[account(mut)]
    pub authority: Signer<'info>,
    pub system_program: Program<'info, System>,
}

#[derive(Accounts)]
#[instruction(_tier_index: u8)]
pub struct Subscribe<'info> {
    #[account(
        init,
        payer = fan,
        space = Subscription::INIT_SPACE,
        seeds = [b"subscription", fan.key().as_ref(), collective.key().as_ref()],
        bump,
    )]
    pub subscription: Account<'info, Subscription>,
    #[account(mut)]
    pub fan: Signer<'info>,
    pub collective: Account<'info, Collective>,
    pub tier: Account<'info, SubscriptionTier>,
    /// CHECK: Membership NFT mint, validated off-chain
    pub nft_mint: UncheckedAccount<'info>,
    pub system_program: Program<'info, System>,
}

#[derive(Accounts)]
#[instruction(_amount: u64)]
pub struct Withdraw<'info> {
    #[account(
        mut,
        constraint = vault.authority == member.key() @ FanSplitError::NotMember,
    )]
    pub vault: Account<'info, Vault>,
    #[account(mut)]
    pub member: Signer<'info>,
}

#[account]
#[derive(InitSpace)]
pub struct Collective {
    pub authority: Pubkey,
    #[max_len(64)]
    pub name: String,
    pub members: [MemberEntry; 10],
    pub member_count: u8,
    pub tier_count: u8,
    pub bump: u8,
}

#[derive(AnchorSerialize, AnchorDeserialize, Clone, PartialEq, Eq, Debug, InitSpace)]
pub struct MemberEntry {
    pub wallet: Pubkey,
    pub split_basis_points: u16,
}

#[account]
#[derive(InitSpace)]
pub struct SubscriptionTier {
    pub collective: Pubkey,
    pub price: u64,
    pub duration: i64,
    #[max_len(256)]
    pub metadata_uri: String,
    pub index: u8,
}

#[account]
#[derive(InitSpace)]
pub struct Subscription {
    pub fan: Pubkey,
    pub collective: Pubkey,
    pub tier: Pubkey,
    pub expires_at: i64,
    pub nft_mint: Pubkey,
}

#[account]
#[derive(InitSpace)]
pub struct Vault {
    pub authority: Pubkey,
    pub collective: Pubkey,
    pub member_balances: [BalanceEntry; 10],
    pub total_deposited: u64,
    pub total_withdrawn: u64,
    pub bump: u8,
}

#[derive(AnchorSerialize, AnchorDeserialize, Clone, PartialEq, Eq, Debug, InitSpace)]
pub struct BalanceEntry {
    pub wallet: Pubkey,
    pub lamports: u64,
}

#[error_code]
pub enum FanSplitError {
    #[msg("Maximum number of subscription tiers reached")]
    MaxTiersReached,
    #[msg("Metadata URI is too long")]
    MetadataUriTooLong,
    #[msg("Signer is not the collective authority")]
    NotAuthority,
    #[msg("Signer is not a member of the collective")]
    NotMember,
}
