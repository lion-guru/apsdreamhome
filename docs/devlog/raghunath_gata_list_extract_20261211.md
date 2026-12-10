# Raghunath Nagri (Motiram) — Gata List + Layouts Extract (2026-12-11)

Owner shared (chat images, Rampur Tappa Rajdhani, Gorakhpur Sadar): handwritten
gata-area list, Phase-1 CAD layout (A1–A51), full master CAD layout (A1–A72 +
School/Temple/Park/Complex), APS logo. **The image files are not on disk**
(checked Downloads + chat-uploads: chat images not persisted) — owner asked to
drop them in Downloads (like the 508 papers) so they can be saved into the
project and linked to layouts. Existing project PDF `motiram map raghunath
nagri.pdf` is an older simple location map (A/B 25×40, sold-out blocks) —
different from today's detailed CAD layouts.

## Handwritten gata list — transcription (cross-verified vs DB)

Columns: Gata | area (ha) | area (decimal, as written). Uncertain digits in the
handwriting are resolved by the DB parcels for colony 6 (all 14 already
recorded with matching areas — no new seeding needed):

| Gata | ha (written) | Decimal (written) | DB parcel area_sqft | Match |
|---|---|---|---|---|
| 1206 | 0.1950 | 48.14 | 20,987.62 (0.1950 ha) | ✅ |
| 1207 | 0.1490 | 36.79 | 16,038.21 (0.1490 ha) | ✅ |
| 1208 | 0.1220 | 30.12 | 12,932.00 (0.1201 ha) | ✅ (~rounding) |
| 1375 | 0.1508 | 37.03 | 16,145.86 (0.1500 ha) | ✅ (handwriting read as "1275") |
| 1372 | 0.0496 | 12.09 | 5,274.31 (0.0490 ha) | ✅ (read as "1272") |
| 1373 | 0.3750 | 92.59 | 40,364.66 (0.3750 ha) | ✅ (read as "1375") |
| 1374 | 0.1250 | 30.86 | 13,454.89 (0.1250 ha) | ✅ |
| 1357 | 0.8860 | 218.76 | 95,348.09 (0.8860 ha) | ✅ |
| 1293 | 0.2210 | 54.56 | 23,676.24 (0.2200 ha) | ✅ (~rounding) |
| 1266 | 0.2330 | 57.53 | 24,967.89 (0.2320 ha) | ✅ (~rounding) |
| 1267 | 0.0530 | 13.08 | 5,704.87 (0.0530 ha) | ✅ |
| 1268 | 0.0480 | 11.85 | 5,166.68 (0.0480 ha) | ✅ |
| 1211 | 0.0810 | 20.00 | 8,718.77 (0.0810 ha) | ✅ (read as "1215") |
| 1260 | 0.1820 | 44.94 | 19,490.32 (0.1811 ha) | ✅ (~rounding) |

Handwritten totals (from readings, verified by execution): **2.8704 ha =
308,967 sqft = 7.09 acre** (written decimal total ≈708.3).
DB parcels (14 gatas, colony 6) sum: **308,270.41 sqft = 7.10 acre**.
Difference 697 sqft (0.2%) is handwriting rounding in the ha figures —
the two sources corroborate each other. All 14 gatas already exist as
`land_parcels` for colony 6 (Rampur Tappa Rajdhani, Sadar) with
`mutation_status='completed'` from prior intake work.

## Layouts observed in today's images (files pending drop)

- **Phase-1 CAD:** Motiram–Jhangha Road on top; 40'/30' roads; pink A-plots
  numbered A1–A51 (A1–A6, A7–A10/A17–A20, A21–A25, A26–A29, A30–A34,
  A35–A38, A39–A43, A44–A47, A48–A51); two blue COMPLEX pockets; PARK at
  bottom; large yellow (unnumbered) blocks on the right.
- **Full master CAD:** same frontage expanded — A1–A72 pink numbered at top,
  School, 3× COMPLEX, 4× PARK, 2× Temple (red "Tampal"), yellow mid blocks,
  light-green bottom blocks, river boundary at bottom.
- Current DB: layout 7 "Master Phase 1" (approved, 120 plots, 120,000 sqft,
  no image/file) and layout 12 topo draft (509,883.35 sqft). Today's CADs are
  newer/detail-richer than both; link them once files are dropped.

## Area question (Q4) — four numbers, owner to pick the official colony total

| Source | Area |
|---|---|
| 14 gatas (handwritten list = DB parcels sum) | 308,270–308,967 sqft (7.09–7.10 acre) |
| DB active plots sellable sum | 290,800 sqft |
| `colonies.total_area_sqft` currently | 352,836 sqft (8.10 acre) |
| Topo survey plan (09-05-2024) | 509,883.35 sqft (11.705 acre) |

No colony-area overwrite until owner picks which figure is official.

**Owner decision (2026-12-11, Q4): DB wala number hi final — colony total
area 352,836 sqft (8.10 acre) hi rakho, koi change nahi.** The other figures
stay as their own records: 14-gata parcels sum 308,270.41 sqft (gata-wise
land record), topo survey 509,883.35 sqft (survey boundary on the 09-05-2024
plan, layout 12 draft notes already flag the mismatch).
