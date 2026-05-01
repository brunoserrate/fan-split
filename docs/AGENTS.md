# FanSplit — Agent Context

This document provides project context for AI agents working on FanSplit. It is **not** part of the public documentation.

---

## Project Overview

FanSplit is a subscription platform for creator collectives on Solana with automatic revenue splitting via smart contract.

- **Public README**: `/README.md` (audience: hackathon judges, developers)
- **Agent docs**: `/docs/` (audience: AI agents on the team)

---

## Tech Stack

| Layer | Technology | Directory |
|-------|-----------|-----------|
| Smart Contract | Rust + Anchor | `programs/` |
| Backend / API | Laravel (PHP) | `backend/` |
| Frontend | Quasar / Vue 3 | `frontend/` |

- **Blockchain**: Solana
- **Payments**: USDC (SPL Token)
- **Wallet**: Solana Wallet Adapter (Phantom, Solflare, Backpack)

---

## Architecture Summary

```
Quasar/Vue (Frontend)
    │
    ├── HTTP ──────────▶ Laravel API (Backend)
    │                        │
    │                        └── Anchor.js ──▶ Smart Contract (on-chain)
    │
    └── Wallet Adapter ──▶ Direct on-chain interaction
```

The frontend communicates with the Laravel backend for off-chain data (profiles, metadata) and with the Solana blockchain directly via Wallet Adapter for on-chain operations (subscriptions, splits, NFT minting).

---

## Key Design Decisions

### 1. Pull Model for Revenue Splitting

Members **withdraw** (pull) their share from the vault on demand. This is critical because:

- Pushing to multiple recipients in a single transaction would hit Solana's Computation Unit (CU) limit
- Pull model keeps each transaction simple and predictable
- Each member controls when they claim their share

### 2. Dual Authentication

- **Creators**: Google OAuth / Email via Laravel (traditional web auth)
- **Fans**: Solana wallet connection (Wallet Adapter)

### 3. USDC (SPL Token) for Payments

- Stable value — fans pay a predictable amount
- Familiar even for non-crypto-native users
- Subscription tracked via `expires_at` timestamp (30 days from payment)

### 4. Membership NFT

- Minted automatically on first subscription
- Serves as on-chain proof of access
- Burned or updated when subscription expires

---

## Data Models (Planned)

### Collective
- Creator wallet (authority)
- Members list with split percentages (max 10 members)
- Subscription tiers (max 3)

### Subscription Tier
- Price (USDC amount)
- Duration (30 days)
- Benefits/metadata

### Subscription
- Fan wallet
- Collective
- Tier
- `expires_at` timestamp
- Membership NFT mint address

### Vault
- PDA (Program Derived Address) per collective
- Tracks accumulated funds and each member's withdrawable share

---

## Smart Contract Accounts (Anchor)

| Account | Purpose |
|---------|---------|
| `Collective` | Stores collective metadata, authority, members, split config |
| `SubscriptionTier` | Price, duration, metadata for a tier |
| `Subscription` | Fan's active subscription, linked to NFT |
| `Vault` | PDA holding USDC, tracking member balances |
| `MemberNFT` | Mint metadata for membership NFT |

---

## API Endpoints (Planned)

The Laravel backend handles off-chain operations:

| Method | Endpoint | Purpose |
|--------|----------|---------|
| POST | `/api/collectives` | Create a collective (saves metadata off-chain) |
| GET | `/api/collectives/{id}` | Get collective details |
| GET | `/api/collectives/{id}/tiers` | List subscription tiers |
| POST | `/api/collectives/{id}/tiers` | Create a subscription tier |
| GET | `/api/profiles/{wallet}` | Get user profile |
| PATCH | `/api/profiles/{wallet}` | Update user profile |
| GET | `/api/subscriptions/{wallet}` | List fan's subscriptions |

On-chain operations (subscribe, withdraw, claim) go directly through Wallet Adapter — no backend involved.

---

## MVP Feature Checklist

### Must Have
- [ ] Create collective (max 10 members)
- [ ] Configure subscription tiers (3 tiers)
- [ ] Subscribe with USDC (manual monthly payment)
- [ ] Automatic revenue splitting (vault + pull)
- [ ] Membership NFT as access proof
- [ ] Basic creator dashboard

### Nice to Have
- [ ] Community/chat integration
- [ ] Real-time revenue metrics
- [ ] Collective invite links
- [ ] Custom collective landing page

### Out of Scope
- Content hosting (video/files)
- Automatic recurring payments
- Multi-chain support

---

## Conventions

- All public-facing documentation in **English**
- No cost information, domain registration details, or sensitive data in public docs
- Smart contract code in Rust (Anchor framework)
- Follow Anchor conventions for account validation and error handling
- API follows REST conventions, JSON responses
- Frontend uses Composition API (Vue 3)

---

## Repository Structure

```
fan-split/
├── README.md              # Public project documentation
├── docs/
│   └── AGENTS.md          # This file — agent context
├── programs/              # Anchor programs (Rust)
│   └── fansplit/
│       └── src/
│           └── lib.rs     # Smart contract entry point
├── backend/               # Laravel API
│   ├── app/
│   ├── routes/
│   └── ...
├── frontend/              # Quasar / Vue 3
│   ├── src/
│   └── ...
└── tests/                 # Integration tests
```

> Note: Directory structure is planned — actual files will be created during scaffolding.

---

## Important Constraints

- **Max 10 members per collective** (smart contract enforced)
- **Max 3 subscription tiers per collective**
- **USDC only** — no SOL or other tokens for subscriptions
- **Manual renewal** — no automatic recurring payments in MVP
- **Solana mainnet** target (devnet for testing)

---

*This document is updated as the project evolves. Last updated: 2026-04-30*
