# Suryoday Sold-Plots Reconciliation — Owner Statement 2026-12-11 (Q2)

Owner answers ( rates question, 2026-12-11) recorded verbatim in essence:
A1–A6 poora bik gaya hai ₹750/sqft par; A block ka current rate ₹1500 hai;
highway se connect hone wale commercial plots company ₹2500/sqft par bech rahi hai;
highway land kharidari me kissan ko ₹4,50,000/decimal diya ja raha hai;
blue wale C1, C2, C3 aadi commercial hain aur unka rate owner ki pehle di hui
rate-list me hai; demand zyada rehti hai. Sold: C1, C2, C3, C7, C8, C15,
A7–A11, B31, B32, B33; booked: A12. Buyer naam owner baad me batayega,
registry/khatauni copies dega (kharij-dakhil ho chuka hai, owner ke anusaar).

## DB verification before correction (2026-12-11 probe)

All 27 named plots existed in `plots` (colony 2) but every one showed
`status='available'` and **zero** had any row in `bookings`/`plot_bookings` —
i.e. sold plots were being offered for sale on website/mobile. Rates in DB:
A-1..A-6 (2400 sqft) ₹999, A-7..A-12 (1000 sqft) ₹1500, B-31..33 ₹1250,
C-1..C-8/C-15 (1500 sqft) ₹999, CL-1..CL-15 (1000 sqft) ₹999.

## Applied corrections (this commit's DB write — inventory truth only)

Owner-stated, unambiguous series only. **No booking rows created** (buyer names
pending), no money entries:

| Plots | Change | Rows |
|---|---|---|
| A-1…A-6 (2400 sqft) | status `available → sold`, rate ₹999 → **₹750** (owner sale rate), total_price ₹18,00,000 each | 6 |
| A-7…A-11 (1000 sqft) | status → `sold` (rate stays ₹1500; sale rate not stated) | 5 |
| A-12 | status → `booked` | 1 |
| B-31, B-32, B-33 | status → `sold` (rate stays ₹1250) | 3 |

Read-back: DB `sold` count 0 → 14, `booked` 3 → 4, `available` 821 → 806,
`bookings` total unchanged at 4.

## HELD — owner clarification needed (no change made)

1. **C vs CL series:** owner ne "C1 C2 C3 … C8, C15 sold" kaha aur "blue wale
   commercial" bola. DB me do series hain: block **C** (C-1…C-15, 1500 sqft,
   ₹999 — ye rate owner ne pehle correction par ₹999 confirm kiya tha) aur block
   **CL** (CL-1…CL-15, 1000 sqft, ₹999 placeholder). Commercial blue plots kaunsi
   series hai — C ya CL? Sold list (C1/C2/C3/C7/C8/C15) kis series par lagegi?
2. **Commercial rate:** flyer me Commercial Corner ₹1500 + PLC 10% (1500 sqft)
   tha; owner ne ab highway commercial ₹2500/sqft bola hai. CL/C commercial
   plots par kaunsa rate lagega — ₹1650 effective (1500+10%) ya ₹2500?
   Highway-connected plots alag pehchan (plot numbers) bhi confirm chahiye.
3. **D block rate:** owner ke jawab me D ka zikr nahi aaya — D (108 plots)
   abhi bhi ₹999 placeholder par hai. Rate abhi pending.

## Pending from owner

- Buyer naam per sold plot (A-1..A-6, A-7..A-11, B-31..33, aur C/CL sold list)
  + registry/khatauni copies → tabhi booking/money entries banenge.
- C vs CL series + commercial rate (₹1650 flyer vs ₹2500 highway) confirmation.
- D block ka ₹/sqft rate.

## Note on land purchase (owner statement, no DB entry)

Owner ke anusaar highway-commercial kharidari me kissan ko ₹4,50,000/decimal
diya ja raha hai. Ye commercial pricing context ke liye record hai; is round
me isse koi DB/rate change nahi kiya gaya. (Motiram land-manager range
₹3,000–5,000/decimal se ye highway stretch ka alag, zyada rate lagta hai.)
