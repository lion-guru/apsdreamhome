# Flyer Audit 2026-12-09 — Raghunath photo/topo, Block-C Investment, Associate/ID, Suryoday rates

Owner documents verified against live DB/code this round. Money/rank percentages were
**not** changed where flyer conflicts with a live payout configuration — those are listed
as owner decisions below. No invented rates, photos, or areas.

## 1. Raghunath Nagri — site photo + topo plan (FIXED)

- Owner confirmed the brick-boundary field photo is **Raghunath Nagri's**, not Braj/Suryoday.
  The same file (`braj-radha-nagri.jpg` ≡ `suryoday.jpg`, MD5 `E12E77E3…82`) was serving
  multiple colonies, and `raghunath-nagri-motiram.jpg` is a stock villa/pool photo.
- New copy `raghunath-nagri-site-photo.jpg` (byte-identical, MD5 verified).
- `colonies.id=6` (was image/layout/brochure/gallery all NULL) now:
  `image_path=…/raghunath-nagri-site-photo.jpg`,
  `layout_image=…/raghunath-nagri-topo-plan.jpg`,
  `brochure_path=…/raghunath-nagri-topo-plan.pdf`,
  `gallery_images=[site-photo, topo-plan.jpg]`.
- Hardcoded stock-photo uses replaced (`raghunath-nagri-motiram.jpg` → site photo, 9 refs):
  `pages/home.php` (4), `pages/projects.php`, `pages/projects_by_location.php`,
  `pages/vastu.php`, `pages/astrology.php`, `locations/gorakhpur-raghunath-nagri.php`.
  The stock file itself was not deleted (other/archive references may exist).
- Braj (`colonies.id=3`): hero/gallery no longer use the Raghunath field photo; hero now
  falls back to its real layout map (`braj-radha-nagri-map.jpg`) until the owner drops a
  real Braj site photo. **Owner action: drop real Braj site photo.**
- Topo plan linked as **draft layout id=12** (`colony_layouts`, `is_current=0`, status `draft`):
  PDF + JPG render in `public/assets/images/projects/gorakhpur/raghunath-nagri-topo-plan.{pdf,jpg}`
  (PDF MD5 matches owner original). Existing approved layout id=7 untouched.
  **Area mismatch flagged, NOT overwritten:** topo plan 47,369.7132 sqm = 509,883.35 sqft
  (11.705 acre) vs `colonies` 352,836 sqft (8.10 acre) vs layout id=7 120,000 sqft.
  Plot count is not on the topo plan → `total_plots=0`. Owner/legal must reconcile area
  before this draft is made current.

## 2. Block-C Investment Plans (FIXED — root cause was a dead seeder)

- Flyer: ₹5,00,000 → 1,000 sqft plot worth ₹9,99,000 (company balance ₹4,99,000);
  ₹3,00,000 → 600 sqft worth ₹5,99,400 (balance ₹2,99,400); 3 years; Block-C only.
- Live `investment_plans` had only ids 9–12 (SIP/Lumpsum/RE_Fund/Gold_SIP) — Block-C absent.
- **Root cause:** seeder inserted `plan_category='plot_investment'`, but the column ENUM is
  `('sip','lumpsum','recurring_deposit','gold','real_estate_fund','crypto')` — the insert
  can never land. Seeder fixed to `real_estate_fund` + explicit `features`/`risk_level='medium'`
  (`database/seeder/seed_block_c_investment_plans.php`), then run twice (idempotent):
  - id=13 `BLOCK-C-5L`: 500000 → 1000 sqft / 999000, 36 mo, lock 365 d, charge 10%
  - id=14 `BLOCK-C-3L`: 300000 → 600 sqft / 599400, 36 mo, lock 365 d, charge 10%
- Public page `app/views/pages/investment_plans.php` now shows, for plot-promised plans,
  plot sqft/value, company balance, lock-in and cancellation charge instead of "0% return".
  Probe also exposed a pre-existing 500 on `/investment-plans`: `InvestmentService::listPlans()`
  returns `features` as an array, the view called `json_decode(array)` (TypeError, first card).
  View now accepts array|string; page renders 84,751 B with all plans (was 6,556 B + 500 page).
- No investors exist yet on these plans (`investments` liability query empty), so no
  company-liability booking was created — plans are catalogue-only until someone invests.

## 3. Associate Structure + ID Activation flyer (AUDIT ONLY — owner decision needed)

Flyer: hierarchy Site Manager → President → VP → Sr. BDM → BDM → Sr. Associate → Associate;
direct % 20/18/15/12/10/7/5; rewards Luxury Car/Bullet/Pulsar/Tour/Laptop/Tablet/Mobile;
ID Activation ₹1,000 (kit: Diary/Pen/File/ID Card/Visiting Card), Direct Referral ₹100,
Level Income ₹10 up to 25 levels.

| Live source | Usage | vs flyer |
|---|---|---|
| `mlm_rank_benefits` (Ass 5% Mobile, Sr.Ass 7% Tablet 10L/5 legs, BDM 10% Laptop 35L/3, Sr.BDM 12% Tour 70L/3, VP 15% Pulsar 1.5Cr/3, President 18% Bullet 3Cr/3, Site Mgr 20% Luxury Car 5Cr/3) | **Live payout engine** (`MLMCommissionEngine`, `RazorpayService`, `BookingLifecycleService::getCanonicalRates`); associate `mlm_plan` view reads this | **Matches flyer. Keep.** |
| `mlm_plan_levels` direct % 5/7/10/12/15/18/20 | Admin commission-plan slabs | Direct % matches, but plans UI itself warns slab-sync is **not wired** — editing a plan does not change payouts until owner signs off slab-sync |
| `mlm_levels` direct % 10/12/14/16/18/20/22, joining fee ₹100–400 | `RankEvaluationService`, `MLMSettingsController` (admin only) | **Conflicts (+2% everywhere)** — legacy ladder. Owner confirm: align/deactivate vs `mlm_rank_benefits`. Not changed this round |
| `mlm_joining_packages.BASIC` ₹1,000, sponsor bonus ₹200, levels {1:100, 2:50, 3:25} | `MlmInvestmentEngine` registration packages (also PREMIUM ₹5,000 / BUSINESS ₹25,000) | Price ₹1,000 matches flyer charge, payouts **do not** (₹200 + 3 levels vs flyer ₹100 + ₹10×25). Physical kit (Diary/Pen/File) has no stock/issue record in `app/`; Visiting Card exists only as digital toolkit item |
| `wallet_activation_packages` ₹499/₹1,499/₹2,999, referral 20%/5% | `WalletActivationService` wallet tiers | Separate wallet-tier system, **not** ID Activation — naming-confusion risk only |

**Owner decisions pending (no money config changed):**
1. ID Activation payouts: flyer (₹100 direct + ₹10×25 levels) or live BASIC package
   (₹200 + ₹100/₹50/₹25)? Confirm before any `mlm_joining_packages` edit.
2. `mlm_levels` legacy ladder: align to `mlm_rank_benefits` or retire?
3. Are PREMIUM/BUSINESS joining packages and wallet tiers meant to coexist with ID Activation?

## 4. Suryoday rate flyer (VERIFIED — CL/A2400/D held pending owner rate-lists)

Live active plots (colony 2): A 36×₹1500 (+ A2400 A-1…A-6 ×₹999, 2400 sqft),
B 64×₹1250, C 38×₹999, CL 15×₹999 (1000 sqft), D 108×₹999.
Flyer A ₹1500 / B ₹1250 / C ₹999 already match. The 6 "A at ₹999" plots are the
**A2400** plots — owner rate still pending, so **no rate was changed** this round.
Inactive legacy A plots (@999/₹1148.85, `is_active=0`) were left untouched.
Commercial Corner ₹1500+PLC 10% / Corner-C ₹1250+PLC 10% arithmetic already exists in
Raghunath colony 6 (`COMMERCIAL_CORNER` 10×1500 sqft @₹1650, `CORNER_C` 10×1000 sqft @₹1375).

**Owner answers needed:** D-block rate? CL rate (and is CL = Commercial — CL plots are
1000 sqft, flyer Commercial Corner is 1500 sqft)? A2400 rate?
