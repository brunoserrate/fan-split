use anchor_lang::prelude::*;

declare_id!("J6eAVfH4KFe2YdVAPHpndgH9rVu4ERMCDhVoyLXnXos1");

const MAX_MEMBERS: usize = 10;
const MAX_TIERS: usize = 3;
const BPS_TOTAL: u64 = 10000;

#[program]
pub mod fansplit {
    use super::*;

    pub fn create_collective(
        ctx: Context<CreateCollective>,
        name: String,
        bump: u8,
        initial_members: Vec<MemberInput>,
    ) -> Result<()> {
        require!(
            name.len() <= 64,
            FanSplitError::NameTooLong
        );

        let total_input_members = initial_members.len();
        require!(
            total_input_members <= MAX_MEMBERS - 1,
            FanSplitError::MaxMembersReached
        );

        let mut total_bps: u64 = 0;
        for m in &initial_members {
            require!(m.split_basis_points > 0, FanSplitError::InvalidSplit);
            total_bps = total_bps
                .checked_add(m.split_basis_points as u64)
                .ok_or(FanSplitError::InvalidSplit)?;
        }
        require!(
            total_bps <= BPS_TOTAL,
            FanSplitError::SplitsDoNotSumToHundredPercent
        );

        let creator_bps = (BPS_TOTAL - total_bps) as u16;
        require!(creator_bps > 0, FanSplitError::InvalidSplit);

        let collective = &mut ctx.accounts.collective;
        collective.authority = ctx.accounts.authority.key();
        collective.name = name;
        collective.member_count = 0;
        collective.tier_count = 0;
        collective.bump = bump;

        collective.members[0] = MemberEntry {
            wallet: ctx.accounts.authority.key(),
            split_basis_points: creator_bps,
        };
        collective.member_count = 1;

        for (i, m) in initial_members.iter().enumerate() {
            collective.members[i + 1] = MemberEntry {
                wallet: m.wallet,
                split_basis_points: m.split_basis_points,
            };
            collective.member_count += 1;
        }

        for i in collective.member_count as usize..MAX_MEMBERS {
            collective.members[i] = MemberEntry {
                wallet: Pubkey::default(),
                split_basis_points: 0,
            };
        }

        Ok(())
    }

    pub fn add_member(
        ctx: Context<ManageMember>,
        wallet: Pubkey,
        split_basis_points: u16,
    ) -> Result<()> {
        let collective = &mut ctx.accounts.collective;

        require!(
            collective.member_count < MAX_MEMBERS as u8,
            FanSplitError::MaxMembersReached
        );
        require!(split_basis_points > 0, FanSplitError::InvalidSplit);

        for i in 0..collective.member_count as usize {
            if collective.members[i].wallet == wallet {
                return Err(FanSplitError::MemberAlreadyExists.into());
            }
        }

        let idx = collective.member_count as usize;
        collective.members[idx] = MemberEntry {
            wallet,
            split_basis_points,
        };
        collective.member_count += 1;

        Ok(())
    }

    pub fn remove_member(
        ctx: Context<ManageMember>,
        wallet: Pubkey,
    ) -> Result<()> {
        let collective = &mut ctx.accounts.collective;

        require!(
            wallet != collective.authority,
            FanSplitError::CannotRemoveCreator
        );

        let mut found_idx: Option<usize> = None;
        for i in 0..collective.member_count as usize {
            if collective.members[i].wallet == wallet {
                found_idx = Some(i);
                break;
            }
        }

        let idx = found_idx.ok_or(FanSplitError::MemberNotFound)?;
        let last_idx = (collective.member_count - 1) as usize;

        if idx != last_idx {
            collective.members[idx] = collective.members[last_idx].clone();
        }
        collective.members[last_idx] = MemberEntry {
            wallet: Pubkey::default(),
            split_basis_points: 0,
        };
        collective.member_count -= 1;

        Ok(())
    }

    pub fn update_splits(
        ctx: Context<ManageMember>,
        updated_splits: Vec<SplitUpdate>,
    ) -> Result<()> {
        let collective = &mut ctx.accounts.collective;

        for update in &updated_splits {
            let mut found = false;
            for i in 0..collective.member_count as usize {
                if collective.members[i].wallet == update.wallet {
                    collective.members[i].split_basis_points = update.split_basis_points;
                    found = true;
                    break;
                }
            }
            require!(found, FanSplitError::MemberNotFound);
        }

        validate_splits(&collective.members, collective.member_count)?;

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

fn validate_splits(
    members: &[MemberEntry; MAX_MEMBERS],
    member_count: u8,
) -> Result<()> {
    let mut total: u64 = 0;
    for i in 0..member_count as usize {
        total = total
            .checked_add(members[i].split_basis_points as u64)
            .ok_or(FanSplitError::InvalidSplit)?;
    }
    require!(
        total == BPS_TOTAL,
        FanSplitError::SplitsDoNotSumToHundredPercent
    );
    Ok(())
}

#[derive(Accounts)]
#[instruction(name: String, bump: u8, _initial_members: Vec<MemberInput>)]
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
pub struct ManageMember<'info> {
    #[account(
        mut,
        constraint = collective.authority == authority.key() @ FanSplitError::NotAuthority,
    )]
    pub collective: Account<'info, Collective>,
    #[account(mut)]
    pub authority: Signer<'info>,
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

#[derive(AnchorSerialize, AnchorDeserialize, Clone, Debug)]
pub struct MemberInput {
    pub wallet: Pubkey,
    pub split_basis_points: u16,
}

#[derive(AnchorSerialize, AnchorDeserialize, Clone, Debug)]
pub struct SplitUpdate {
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
    #[msg("Maximum number of members (10) reached")]
    MaxMembersReached,
    #[msg("Splits must sum to exactly 10000 basis points")]
    SplitsDoNotSumToHundredPercent,
    #[msg("Invalid split value")]
    InvalidSplit,
    #[msg("Member already exists in the collective")]
    MemberAlreadyExists,
    #[msg("Member not found in the collective")]
    MemberNotFound,
    #[msg("Cannot remove the collective creator")]
    CannotRemoveCreator,
    #[msg("Collective name is too long")]
    NameTooLong,
}
