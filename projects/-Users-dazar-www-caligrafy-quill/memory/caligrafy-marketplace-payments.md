---
name: caligrafy-marketplace-payments
description: "Business behind Caligrafy (Postcart LLC, US) and how marketplace money flows through Stripe (Managed Payments in, Global Payouts out)"
metadata:
  node_type: memory
  type: project
  originSessionId: 90bdfc87-44de-4204-b5c2-03be19e35cf5
  modified: 2026-11-02T02:56:31.843Z
---

Caligrafy is a product of **Postcart LLC**, a US-registered business. As of 2026-11-01 its Stripe account has Treasury and Global Payouts enabled (bank account verification pending at that date).

Marketplace money: buyers pay through Stripe Managed Payments (Stripe is merchant of record; also used for Cloud credits). Makers' 25% is paid as a royalty with Global Payouts (Stripe balance -> Treasury financial account -> payout), never Stripe Connect.

**Why:** Managed Payments does not support Connect, and a Connect platform account is ineligible for Managed Payments. Paying royalties from Caligrafy's own revenue avoids holding customer funds.

Live setup as of 2026-11-01: Cloud's settings have MARKET_PAYOUTS_KEY (a restricted rk_live_ key, copy in ~/www/droplet-backups/stripe-payouts-key.txt) and MARKET_WIRE_FEE=45; the live secret key was rolled (both sites' PAY_PRIVATE_KEY_PRODUCTION, copy in stripe-live-sk.txt); the live webhook also sends charge.refunded and charge.dispute.created. The local sandbox needs Stripe's "local" bank capability for US recipients.

**How to apply:** for maker payouts use Global Payouts; manual admin wires only for countries Global Payouts does not reach. Payout rules the user set: explicit "Get paid", $50 minimum, at most once a month, 14-day hold after each sale, fees deducted from the maker. Related: [[caligrafy-cloud-hosting]].
