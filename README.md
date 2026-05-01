<p align="center">
  <h1 align="center">FanSplit</h1>
  <p align="center">
    <strong>Subscription platform for creator collectives on Solana.</strong><br>
    Automatic revenue splitting via smart contract.
  </p>
</p>

---

## The Problem

Creator collectives — podcasts, newsletters, dev teams, content crews — have no easy way to split subscription revenue among members. Current platforms either charge high fees, require bank accounts, or don't support group payouts at all.

## The Solution

FanSplit lets creator collectives launch subscription communities on Solana with automatic, trustless revenue splitting.

A fan pays a monthly subscription in USDC → the smart contract deposits funds into a shared vault → each member withdraws their share on demand. No bank account, no intermediaries, no trust required.

---

## How It Works

```
┌──────────────────────────────────────────────────────────┐
│                    FanPay Flow                           │
│                                                          │
│  Fan ──USDC──▶ Smart Contract ──▶ Shared Vault           │
│                                    │                     │
│                    ┌───────────────┼───────────────┐     │
│                    ▼               ▼               ▼     │
│               Creator 1      Creator 2      Creator N   │
│               (pull)         (pull)         (pull)       │
└──────────────────────────────────────────────────────────┘
```

1. **Creator** creates a collective and adds members with split percentages
2. **Fan** subscribes by paying USDC (via Phantom, Solflare, or Backpack wallet)
3. **Smart contract** holds funds in a vault and tracks each member's share
4. **Members** withdraw their share whenever they want (pull model)
5. **Fan** receives a Membership NFT as proof of access

---

## Key Features

- **Collective-first design** — built for teams, not solo creators
- **Automatic revenue split** — no manual accounting, no "I'll send you your share"
- **Pull model** — members claim their share on demand, keeping transactions simple and gas-efficient
- **Membership NFTs** — automatically minted on subscription, burned/expired when it ends
- **Multiple tiers** — up to 3 subscription tiers per collective
- **No bank account needed** — creators receive USDC directly to their wallet

---

## Target Users

| Profile | Description |
|---------|-------------|
| **Lead Creator** | Leads a collective (podcast, channel, newsletter, dev team). Wants to monetize without banking bureaucracy. |
| **Collective Member** | Contributes to the collective and wants their fair share automatically. Doesn't want to depend on the leader for payments. |
| **Fan / Subscriber** | Wants to support the collective. Pays with a Solana wallet (Phantom/Solflare). Gets access via Membership NFT. |

---

## Why FanSplit?

| Alternative | Limitation | FanSplit Advantage |
|-------------|-----------|-------------------|
| Patreon | High fees, banking bureaucracy, poor group support | On-chain auto-split, no bank account |
| Tributary (Solana) | Focused on single creators | Designed for teams/collectives from day one |
| Generic Split tools | Focused on NFT sales, not recurring revenue | Recurring subscriptions with integrated split |

**Core differentiator:** No-code for creators + trustless automatic splitting for collectives.

---

## Tech Stack

| Layer | Technology |
|-------|-----------|
| Smart Contract | Rust + Anchor |
| Backend / API | Laravel (PHP) |
| Frontend | Quasar / Vue 3 |
| Blockchain | Solana |
| Payments | USDC (SPL Token) |
| Wallet | Wallet Adapter (Phantom, Solflare, Backpack) |

---

## Architecture

```
┌─────────────────┐
│   Quasar/Vue    │  Creator & Fan Interface
│   (Frontend)    │
└────────┬────────┘
         │ HTTP / Wallet Adapter
         ▼
┌─────────────────┐     ┌──────────────────┐
│ Laravel (API)   │────▶│ Anchor.js        │
│ - Profiles      │     │ - Smart Contract │
│ - Metadata      │     │ - Split USDC     │
│ - Off-chain     │     │ - Member NFT     │
└─────────────────┘     └──────────────────┘
                               │
                               ▼
                        ┌──────────────┐
                        │   Solana     │
                        │   (mainnet)  │
                        └──────────────┘
```

### Design Decisions

**Pull Model (not Push)**

Members withdraw their share from the vault on demand. This avoids hitting Solana's Computation Unit limit by not forcing multiple transfers in a single transaction.

**Dual Authentication**

- Creators authenticate via Google OAuth / Email (Laravel)
- Fans authenticate via wallet connection (Solana Wallet Adapter)

**USDC Payments**

USDC (SPL Token) is used for subscriptions — stable value, familiar even for non-crypto users. Subscriptions use a simple `expires_at` (30-day) model rather than complex time oracles.

**Membership NFT**

An NFT is automatically minted on first subscription as proof of membership. When the subscription expires, the NFT is burned or updated — keeping the access model clean and verifiable on-chain.

---

## MVP Scope

### Must Have
- Create collective (max 10 members)
- Configure subscription tiers (3 tiers)
- Subscribe with USDC (manual monthly payment)
- Automatic revenue splitting (vault + pull)
- Membership NFT as access proof
- Basic creator dashboard

### Nice to Have
- Integrated community/chat
- Real-time revenue metrics
- Collective invite links
- Custom collective landing page

### Out of Scope
- Content hosting (video/files)
- Automatic recurring payments
- Multi-chain support

---

## Getting Started

> Prerequisites and setup instructions will be added as the project is scaffolded.

```bash
# Clone the repository
git clone https://github.com/brunoserrate/fan-split.git
cd fan-split

# Setup instructions per component coming soon
```

---

## Project Structure

```
fan-split/
├── programs/          # Anchor smart contracts (Rust)
├── backend/           # Laravel API (PHP)
├── frontend/          # Quasar / Vue 3 app
└── docs/              # Project documentation
```

---

## Links

- [Anchor Framework](https://www.anchor-lang.com/)
- [Solana Wallet Adapter](https://github.com/solana-labs/wallet-adapter)
- [Solana Documentation](https://docs.solana.com/)

---

## License

This project is built for the Solana Frontier Hackathon.

---

*FanSplit — Split revenue, not trust.*
