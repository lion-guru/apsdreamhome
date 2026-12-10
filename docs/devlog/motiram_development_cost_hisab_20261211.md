# Motiram/Raghunath Development Cost Hisab — Owner Inputs 2026-12-11

Owner stated (2026-12-11): block land purchase price minimum **₹1,50,000–2,00,000
per katha (1308 sqft)** for Motiram; then road dena, **mitti dalwana 12 feet**,
uske baad road/nali/light/dammer road etc. ke kharche, phir commission —
"development me bahut paisa lag raha hai". Ye usi hisaab ka computation hai.

**Superseded assumption:** `ID_ACTIVATION_PLAN.md` §5 used Motiram raw-land
~₹5,000/decimal (≈₹11.5/sqft, from the older land-manager range
₹3,000–5,000/decimal). Owner's current block rate is ~12× that
(₹115–153/sqft gross). Plan §5 cost figures are corrected below; generic
agricultural parcels elsewhere can still be cheaper — this hisab is for the
Motiram colony blocks at owner-stated rates.

## Inputs and formulas (all totals computed by execution)

- Land: ₹1,50,000–2,00,000 / 1308 sqft = **₹114.68–152.91 per gross sqft**.
- Sellable share assumption: 70% (roads/parks/drains/common ~30% per layout;
  owner to confirm exact sellable % per colony). Land per **sellable** sqft =
  gross rate ÷ 0.70 = **₹163.83–218.44**.
- Earth filling 12 ft: volume = 12 cft per sqft. Filling rate per cft is a
  **local contractor assumption — owner to confirm** (scenarios ₹10/20/30
  per cft shown). Per gross sqft: ₹120/240/360; per sellable sqft (whole
  site filled, cost spread): ₹171/343/514.
- Roads (dammer), drains (nali), street light, water, boundary: **local
  rates pending owner/contractor figures** — not added in subtotals below;
  shown as a separate line to be filled.
- Commission: plot-sale rank commission 5–20% by rank (live ladder) plus
  overrides within the 20% global-cap policy — margin lines below are
  **before** commission unless stated.

## Subtotal: land + 12ft filling only (per sellable sqft)

| Scenario | Land/katha | Fill ₹/cft | Per sellable sqft | 1000 sqft plot | 1500 sqft plot |
|---|---|---|---|---|---|
| Best | ₹1,50,000 | 10 | ₹335 | ₹3,35,256 | ₹5,02,883 |
| Mid-low | ₹1,50,000 | 20 | ₹507 | ₹5,06,684 | ₹7,60,026 |
| Mid-high | ₹2,00,000 | 20 | ₹561 | ₹5,61,293 | ₹8,41,940 |
| Worst | ₹2,00,000 | 30 | ₹733 | ₹7,32,722 | ₹10,99,083 |

Mid planning case (land ₹1.75L, fill ₹20/cft): **₹534 per sellable sqft**
before roads/drains/lights/dammer/commission/admin.

## Sale price vs subtotal cost (before infra + commission)

| Plot | Sale price | Subtotal cost (mid ₹534/sqft) | Gross left for infra+commission+profit |
|---|---|---|---|
| 1000 sqft @ ₹999 (D) | ₹9,99,000 | ₹5,34,000 | ₹4,65,000 (46%) |
| 1000 sqft @ ₹1250 (B) | ₹12,50,000 | ₹5,34,000 | ₹7,16,000 (57%) |
| 1000 sqft @ ₹1375 (CL) | ₹13,75,000 | ₹5,34,000 | ₹8,41,000 (61%) |
| 1500 sqft @ ₹1500 (violet C) | ₹22,50,000 | ₹8,01,000 | ₹14,49,000 (64%) |
| 1500 sqft @ ₹2500 (highway spoken) | ₹37,50,000 | ₹8,01,000 | ₹29,49,000 (79%) |

Reading: at ₹999 the land+fill alone eats ~53% of sale price in the mid case;
roads/drains/lights/dammer + commission (realistically another ₹150–250/sqft
combined if contractor rates confirm) can squeeze residential ₹999 plots
thin, while commercial ₹1500–2500 keeps healthy room. Worst-case land+fill
(₹733/sqft) leaves a ₹999 plot only ₹266/sqft for all infra+commission+profit.

## Correction to ID Activation plot ladder (plan §5)

Reward-plot cash cost is no longer ~₹11.5k per 1000 sqft. At mid case
(₹534/sellable sqft, before infra):
100 sqft ≈ ₹53,400 · 300 ≈ ₹1,60,200 · 600 ≈ ₹3,20,400 · 1000 ≈ ₹5,34,000 ·
2000 ≈ ₹10,68,000. To keep reward cost near ~30% of the sales volume that
earns it, thresholds must rise roughly to (proposal, owner to approve):
100 sqft @ ₹2,00,000 sales · 300 @ ₹5,50,000 · 600 @ ₹11,00,000 ·
1000 @ ₹18,00,000 · 2000 @ ₹36,00,000. Final tiers only after (a) fill rate
per cft, (b) road/drain/light/dammer contractor rates, and (c) per-colony
sellable % are confirmed — the colony_land_costing table has **zero rows**
today, so no system costing exists yet to validate against.

## Owner confirmations needed for a final hisab

1. Mitti bharai ka local rate (₹ per cft, transport sahit)?
2. Dammer road + nali + light + pani ka per-sqft contractor rate?
3. Sellable % assumption (70%?) per colony, aur 12 ft filling poori site par
   hai ya sirf plot/road area par?
