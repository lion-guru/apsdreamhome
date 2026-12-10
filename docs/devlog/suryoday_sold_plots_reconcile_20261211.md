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

## C1 identification + C-series status (later 2026-12-11)

Owner clarified: "Ekdam aage wala jo A1 ke bagal me hai" — the C1 right in front,
next to A1. Verified on the layout map (`suryoday_colony_map.jpg`, left-strip crop):
in the "PROPOSED COMPANY COMMERCIAL AREA" strip along the 4-lane highway/service
lane, A1–A6 (2400 sqft, 40'×60') run in a column and **C-1 (1500 sqft, 30'×50',
block C purple)** sits directly in front of A1, with C-2, C-3 next. So the
owner's C1 = **block-C C-1 (1500 sqft)**, not CL-1. Front-strip addition:
A1–A6 14,400 + C-1 1,500 = **15,900 sqft**.

Applied (status only, rate held): C-1, C-2, C-3, C-7, C-8, C-15 (block C) →
`sold` (6 rows). CL series untouched (all 15 still available).
Rate for commercial C plots still NOT changed: flyer Commercial Corner
₹1500 + PLC 10% (₹1650 effective, 1500 sqft plots — matches C size) vs owner
spoken highway commercial ₹2500/sqft. Owner to confirm which rate applies
before any price change; DB rate remains ₹999 placeholder for block C.

Owner-stated total sold area (A1–A6 14,400 + A7–A11 5,000 + C-sold 9,000 +
B31–33 3,000 = 31,400 sqft) spans the wider gata cluster (483–533), not Gata
508 alone (27,017.42 sqft; decided mutations 12,880.4 — see
`gata508_kharij_dakhil_extract_20261211.md`). Per-plot buyer mapping pending
owner names/registry papers.

## Violet (Block C) = sab commercial (owner 2026-12-11, later)

Owner: "Ye sab bhi jo violet colour wala hai wo sab commercial hai aur uske
bagal me humne rasta bhi diya hai usme bhi jamin chhode hai" — i.e. ALL violet
(block C) plots are commercial, and beside them a road has been given with
land left in it as well (map shows 30ft/40ft roads and FUTURE EXTENSION strips
adjoining the C pockets; exact leftover-parcel meaning to confirm if owner
wants it plotted separately).

DB verified same day: block C active = 38 plots × 1500 sqft (32 available +
6 sold above), matching the layout legend (C 1500, 30'×50', 38). Legacy
hold C plots (2400/3000 sqft, inactive) untouched. CL (15×1000, cyan) is a
separate pocket near hospital/company-commercial area — owner has not yet
classified CL; held as-is.

Rate for commercial C was held at ₹999 placeholder pending owner choice
(flyer ₹1650 vs spoken highway ₹2500).

**Owner decision (2026-12-11, later):** "jitna bhi violet colour ka hai wo sab
commercial hai, chahe A block me ho ya B ya [C]" — violet plots sit in every
map section (A/B/C areas), all commercial, all 1500 sqft, **rate ₹1500/sqft**.
Verified in DB: every active 1500 sqft plot is already grouped under block C
(38 plots, spread across map sections; none under A/B), so no re-blocking
needed. Applied ₹1500 (total ₹22,50,000) to the **32 available** block-C
plots. The 6 sold C plots keep their recorded ₹999 until bainama amounts are
supplied — sale-price fields are not changed on guesswork. Plain ₹1500 per
owner's latest instruction (no PLC added; flyer PLC line superseded for
these plots). CL (15×1000) remains a separate pocket, rate still pending.
Owner reaffirmed later same day: violet plots in A, B and C sections are all
**corner** commercial plots of 1500 sqft ("usse kam nhi milega" — size won't
be smaller), corner plots carry high demand, so keeping rate/size at 1500 is
the profitable choice. DB already groups every 1500 sqft violet plot under
block C (38), so no re-blocking was needed.

## CL = Corner C confirmed + rate applied (2026-12-11, later)

Owner confirmed CL plots (15×1000 sqft, hospital/company pocket) are the
flyer's **Corner C** plots. Rate applied to all 15 available CL plots:
₹1250 + PLC 10% = **₹1375/sqft** folded (total ₹13,75,000 each) — the same
folded-PLC representation already used for Raghunath CORNER_C @1375.
Note the deliberate distinction: violet Block-C commercial got plain
₹1500 per owner's explicit later instruction, while CL follows the flyer
Corner-C line including PLC, per owner's confirmation today.
Rate-list file itself was not found on disk (Downloads/Pictures/uploads
searched 2026-12-11 — flyer was a chat image, not saved); transcription
above is from the conversation record. Owner may re-send the photo for
word-by-word verification.

## Pending from owner

- Buyer naam per sold plot (A-1..A-6, A-7..A-11, B-31..33, C-sold list)
  + registry/khatauni copies → tabhi booking/money entries banenge; sold-C
  bainama amounts milte hi unka recorded rate bhi sahi hoga.
- Gata 509 registry papers (Praveen) — Downloads me sirf 508 set mila tha.

Resolved 2026-12-11 (owner bari-bari answers): C vs CL series (C = violet
commercial, CL = Corner C), violet rate ₹1500 applied to available,
CL rate ₹1375 applied to all 15, **D rate confirmed ₹999 — no change**
(D plots already ₹999 in DB).

## Note on land purchase (owner statement, no DB entry)

Owner ke anusaar highway-commercial kharidari me kissan ko ₹4,50,000/decimal
diya ja raha hai. Ye commercial pricing context ke liye record hai; is round
me isse koi DB/rate change nahi kiya gaya. (Motiram land-manager range
₹3,000–5,000/decimal se ye highway stretch ka alag, zyada rate lagta hai.)
