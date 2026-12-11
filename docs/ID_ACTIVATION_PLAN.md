# ID Activation Income Plan — Research + Recommendation (2026-12-11, OWNER APPROVAL PENDING)

> **1-minute summary (owner ke liye):** Aaj system me 4 alag-alag income definitions chal
> rahi hain jo aapas me takraati hain. Meri recommendation hai **Option C — tapered hybrid**:
> ₹1000 ID Activation par Direct Referral **₹150**, phir level income L1 ₹40 se shuru hokar
> 25 levels tak halka-halka chalta hai component (max total company outgo ₹381 per
> activation, company ke paas ₹619 gross bachta hai). Iske upar **Plot Target Ladder**:
> associate jitne package bechega (team volume), utne sqft ka plot credit milega —
> ₹25,000 sales par 100 sqft se ₹6,00,000 par 2000 sqft tak. Naye joiner ko kit
> (Diary/Pen/File/ID Card/Visiting Cards) + ₹200 wallet credit + QR ID + training milta hai,
> isliye joining attractive banti hai. **Abhi koi DB paisa-rule change nahi kiya gaya hai** —
> ye plan approval ke liye hai. Ek code rukawat bhi mili hai: payout engine abhi sirf
> 6 upline levels tak chalta hai, 25 levels ke liye depth badhani padegi (chhota code change).
> Launch se pehle legal review zaroor karwayein (neeche section 2 dekhein).

## 1. Aaj ki live sthiti (evidence, 2026-12-09 audit + 2026-12-11 re-check)

| System | Live value | Flyer se match? |
|---|---|---|
| `mlm_rank_benefits` — plot-sale commission ladder (Ass 5% … Site Manager 20%, rewards Mobile→Luxury Car) | Live payout engine isi se padhta hai (`MLMCommissionEngine`, `RazorpayService`, `BookingLifecycleService`) | ✅ Hierarchy/percentages/rewards flyer se exact match |
| `mlm_joining_packages.BASIC` — ₹1000, sponsor bonus ₹200, levels {1:100, 2:50, 3:25} | `MlmInvestmentEngine` registration packages (PREMIUM ₹5000 / BUSINESS ₹25000 bhi hain) | ❌ Price match, payouts flyer (₹100 + ₹10×25) se alag |
| `mlm_levels` — direct % 10→22%, joining fee ₹100–400 | `RankEvaluationService` + admin settings only | ❌ Flyer se +2% har rank par — legacy ladder |
| `wallet_activation_packages` — ₹499/₹1499/₹2999, referral 20%/5% | `WalletActivationService` wallet tiers | Alag system hai, ID Activation nahi |
| Payout engine depth | `MlmInvestmentEngine::processJoiningPackage()` upline chain sirf **6 levels** tak leta hai (`getUplineChain($userId, 6)`, :51/:166) — L7+ payouts silently skip | ❌ 25-level income aaj ke code me chal hi nahi sakta |

Existing policy note: `mlm_settings.global_cap_pct = 20` (plot commission par cap).
Activation payout budget isse alag tay karna hoga (neeche Option C max 38.1% hai —
owner ko ye budget explicitly approve karna hoga).

## 2. Compliance guardrail (legal review required — ye legal advice nahi hai)

India me direct-selling/MLM income ke liye sthit practice ye hai ki paisa **product/package
ki bikri** se juda ho, sirf log jodne (recruitment) par nahi — recruitment-only income
money-circulation ke risky zone me aata hai. Isi liye is plan me:

- ₹1000 activation ek **asal product** hai: physical kit (Diary/Pen/File/ID Card/Visiting
  Cards) + QR digital ID + training + poster toolkit. Kit ki delivery ka record hona chahiye.
- Saari joining income **package sale** par hai (package kharidne wala khud associate banta
  hai, kit + wallet credit + business tools ke saath) — hawa me joining fee nahi.
- Plot rewards **sales volume** (packages beche gaye ₹) par hain, sirf headcount par nahi.
- **Launch se pehle owner/legal-desk review zaroori hai** (Direct Selling Rules 2021 aur
  money-circulation provisions ke against is structure ko check karwayein). Ye document
  koi legal conclusion nahi deta.

## 3. Recommended activation product — ₹1000 (joiner ko kya milta hai)

Joining attractive banane ke liye naya joiner sirf "ID" nahi, ye sab paata hai:

1. **Physical kit:** Diary, Pen, File/Folder, printed ID Card (QR ke saath), Visiting Cards.
   (Planning assumption: print/kit cost lagbhag ₹200 — vendor quote se confirm karna hai.)
2. **₹200 wallet credit** activation credit ke roop me — booking amount / EMI me use hota hai.
   Company ke liye: cash pehle aata hai, credit booking par kharch hota hai (float benefit).
3. **Digital identity:** QR ID card (app me pehle se hai), Visiting Card design, poster toolkit.
4. **Training access** (basic onboarding modules, system me maujood).
5. **Plot Target Ladder eligibility day-1 se** (section 5) — joiner ko turant ek goal milta hai.

Company math per activation (planning assumptions upar marked hain):

| Item | ₹ |
|---|---|
| Cash in (activation price) | 1000 |
| Payouts max (Option C, neeche) | −381 |
| Kit cost (assumption, vendor quote pending) | −200 |
| Payment/admin allocation (assumption) | −50 |
| **Company net (wallet credit redemption se pehle)** | **≈ 369** |

## 4. Payout options — comparison (max per activation, computed)

| Option | Direct | Level income | Max total outgo | Company gross keep (₹1000 − outgo) | Kami |
|---|---|---|---|---|---|
| **A. Flyer as-is** | ₹100 | ₹10 × 25 = ₹250 | **₹350** | ₹650 | L1 ko sirf ₹10 milta hai — sponsor/upline ko team banane ka hook kamzor |
| **B. Current BASIC** | ₹200 | ₹100+₹50+₹25 (3 levels) = ₹175 | **₹375** | ₹625 | 3 levels ke aage team income zero — gehri team banane ka fayda nahi |
| **C. Recommended (tapered hybrid)** | ₹150 | L1 ₹40, L2 ₹30, L3 ₹25, L4 ₹20, L5 ₹15, L6 ₹12, L7 ₹10, L8 ₹8, L9 ₹6, L10 ₹5, L11–25 ₹4×15 — yog ₹231 | **₹381** | ₹619 | Max outgo sabse zyada, lekin asal average payout gehraai par depend karega (zyada depth chain par hi max banta hai) |

Option C kyun: sponsor hook mazboot (₹150 direct, BASIC ke ₹200 se kam lekin flyer ke
₹100 se zyada), pehle 5 levels me asal kamai (₹115 tak sirf upar ke 5 se), aur 25 levels
tak har upline ko kuch na kuch — team jitni gehri, har purane member ki income badhti hai.
Plot-sale commission (rank ladder 5–20%) iske **upar** waise hi chalti rahegi — jo bande
plot bechte hain unki asal kamai wahi se aayegi; joining income unke liye "neeche ki floor
income" hai jab plot sale nahi hoti.

## 5. Plot Target Ladder (team package-sales volume → plot credit)

Associate ki **cumulative team package-sales** (uski apni sales + team ki sales, ₹ volume)
par plot sqft credit milta hai. Perceived value C-block rate ₹999/sqft par:

| Team package sales | Activations | Plot credit | Perceived value @ ₹999/sqft |
|---|---|---|---|
| ₹25,000 | 25 | 100 sqft | ₹99,900 |
| ₹75,000 | 75 | 300 sqft | ₹2,99,700 |
| ₹1,50,000 | 150 | 600 sqft | ₹5,99,400 (Block-C 3L wali sqft) |
| ₹3,00,000 | 300 | 1000 sqft | ₹9,99,000 (Block-C 5L wali sqft) |
| ₹6,00,000 | 600 | 2000 sqft | ₹19,98,000 |

> **CORRIGENDUM 2026-12-11 (owner rates):** neeche di gayi land-cost assumption
> (~₹5,000/decimal ≈ ₹11.5/sqft) Motiram blocks ke liye superseded hai. Owner ke
> hisaab se block land **₹1,50,000–2,00,000/katha (1308 sqft) = ₹115–153/gross
> sqft** hai, aur **12 ft mitti bharai** ek bahut bada development kharcha hai
> (₹10–30/cft scenarios par ₹171–514 per sellable sqft). Land+fill subtotal
> akele hi planning mid-case me ~₹534/sellable sqft baithta hai (roads/drains/
> light/dammer/commission alag). Isiliye plot-ladder thresholds upar diye gaye
> hisaab ke mutaabiq badhane padenge (1000 sqft reward ≈ ₹5.34L cash cost,
> threshold ~₹18L sales). Poora hisaab: `docs/devlog/motiram_development_cost_hisab_20261211.md`.
> Ladder final karne se pehle mitti/road contractor rates owner se confirm honge.

**Cost honesty (dono nazariye):**
- *Cash-cost nazariya:* company ki land-bank cost lagbhag ₹5,000/decimal hai
  (Motiram range ₹3,000–5,000/decimal, ≈ ₹11.5/sqft) — 1000 sqft reward ki land cost
  sirf ~₹11,500 hai. Is hisaab se rewards company par bohot halke padte hain.
- *Opportunity-cost nazariya:* agar wo plot bina reward diye ₹999/sqft par bik sakta tha,
  to asal economic cost perceived value hai. Isiliye rewards **earmarked inventory**
  (early-phase / slow-moving plots) se dene honge aur har colony ka % cap rakhna hoga.
- **Launch gate:** ladder live karne se pehle har colony ki `colony_land_costing` se
  landing+development cost/sqft verify karke tiers ko costing ke hisaab se final karein.
  Upar ke tiers tabhi sahi hain jab developed cost/sqft kam ho; costing check ke baad
  inhe adjust karna pad sakta hai. Plot credit ka ledger (kisne kitna earn kiya, kahan
  adjust hua) ke liye future me ek chhoti table lagegi — wo migration owner-gated hai,
  is plan me shamil nahi.

## 6. System mapping — kya hai, kya badlega (approval ke baad)

| Hissa | Aaj ki sthiti | Approval ke baad |
|---|---|---|
| BASIC package price | ₹1000 ✅ | Waisa hi rakhein |
| `direct_sponsor_bonus` | ₹200 | ₹150 (Option C) |
| `level_payout_json` | {1:100, 2:50, 3:25} | 25-level tapered map (JSON hai, schema change nahi) |
| Engine upline depth | 6 (`MlmInvestmentEngine:51`) | **25 karna hoga** — warna L7+ payout silently skip hoga (chhota code change, is plan ka sabse zaroori technical point) |
| Plot-sale rank % (`mlm_rank_benefits`) | Flyer-matching, live engine | **Koi change nahi** |
| `mlm_levels` legacy ladder (+2%) | Sirf legacy rank-evaluation/admin me | Owner decision: align/deactivate (alag decision) |
| Wallet tiers (₹499/1499/2999) | Alag system | Koi change nahi; naam-confusion ke liye UI par "Wallet Plan" saaf label rakhein |
| Plot-credit ledger + kit-issue register | Maujood nahi | Future migration (owner-gated), is round me nahi |

## 7. Owner decisions checklist (in par haan/na chahiye launch se pehle)

1. **Payout option:** A (flyer ₹350 max) / B (current ₹375, 3-level) / **C (recommended ₹381, tapered 25-level)**?
2. **Activation payout budget:** total outgo max ~38% approve hai, ya cap kam rakhein (jaise 35%)?
3. **Kit cost:** vendor se Diary/Pen/File/ID Card/Visiting Cards ka actual print quote lein
   (planning assumption ₹200 hai) — iske baad Option C ke numbers final honge.
4. **Wallet credit:** ₹200 activation credit joiner ko milega ya nahi?
5. **Plot ladder:** tiers (sales ₹ → sqft) upar wale sahi hain? Kaunsi colony/inventory
   earmark hogi, aur har colony me reward plots ka % cap kitna?
6. **Legal review:** structure ko legal desk se Direct Selling Rules / money-circulation
   angle par check karwayein ge?
7. **`mlm_levels` legacy ladder:** rank_benefits ke hisaab se align karein ya deactivate?

## 8. Revised final recommendation (owner inputs 2026-12-11 later) — ONE clear plan

Owner confused tha teen options me, aur plot-reward ke liye apne inputs diye:
reward plots **Motiram/Raghunath Block C** me (landing cost kam, price ₹999
rakha hai isliye associate ko ₹999/sqft wala plot milne ka ehsaas hoga),
reward par **koi commission nahi** (sidha ~20% bachat, kyunki ye sale nahi
target reward hai), sizes **500/600/700 sqft**, aur top-up extension —
600 sqft achieve karne wala chahe to extra area ka price dekar plot badha
sakta hai (company ko bhi fayda, use bhi lagega paisa kam laga).

**Final ek-plan (recommended):**
1. **Joining income (Option C):** ₹1000 activation (kit product + QR ID +
   training + ₹200 wallet credit joiner ko). Direct ₹150; level taper
   L1 ₹40 … L10 ₹5, L11–25 ₹4 (max total ₹381, company gross keep ₹619,
   kit ~₹200 ke baad ~₹419 net before gateway/admin). Kam se kam
   100 activation personally karwane par direct se hi ₹15,000 — bina
   plot beche bhi floor income.
2. **Plot reward (Raghunath Block C, no commission):** team package-sales
   volume par 500/600/700 sqft credit. Cash cost @ Gen-tier mid
   (₹521/sellable sqft incl. 12 ft fill @₹17.33/cft): 500→₹2.61L,
   600→₹3.13L, 700→₹3.65L. Perceived value @₹999: ₹4.995L/₹5.99L/₹6.99L.
   Suggested thresholds (reward cost ≈35% of sales): **500 sqft @ ₹7.5L,
   600 @ ₹9L, 700 @ ₹10.5L** package sales. Dumper capacity 200/400 cft
   par cost ₹447–670/sqft range me rahega — thresholds usi range me
   ±20% adjust honge, final contractor rate par lock honge.
3. **Top-up extension:** 600 sqft reward wala 1500 sqft standard plot tak
   badhana chahe to extra 900 sqft × ₹999 = **₹8,99,100** dekar badha
   sakta hai. Company ko extra plot par 48% margin (cost ₹4.69L vs
   ₹8.99L), associate ko 1500 sqft effective ₹599/sqft me — dono ko fayda
   dikhta hai, aur reward plot asal sale me convert hota hai.
4. **Plot-sale income alag se chalti rahegi** (rank ladder 5–20%, koi
   change nahi) — jo bande plot bechte hain unki asal kamai wahi hai;
   joining+reward unke liye floor + goal hai.

Implementation (approval ke baad, is order me): (a) engine depth 6→25,
(b) BASIC package JSON Option-C map par, (c) kit vendor quote + issue
register, (d) reward-credit ledger (future migration, owner-gated) +
Block-C reward inventory earmark + PlotCutter se 500/600/700 cuts,
(e) legal review. **Abhi koi DB paisa-rule change nahi kiya gaya hai.**

## 9. Multi-tier joining revision (owner input 2026-12-11 later)

Owner feedback: single ₹1000 joining fee "kam lag rahi hai", aur joining
price kai tarah ka ho jismein har tier ka fayda saaf dikhe — ye fee dene se
yeh fayda milega. Plot-sale commission system waise hi badhiya hai, change
nahi hoga. Isi liye ek-entry ki jagah **3 tiers** ka final suggestion:

| Tier | Price | Joiner ko dikhne wala fayda | Direct | Level taper (max total) |
|---|---|---|---|---|
| **Basic** | ₹1,000 | ID Card + Visiting Cards (25), Diary/Pen, File, Wallet Basic features, **₹200 wallet credit**, online training, poster toolkit, ladder eligibility | ₹150 | L1 ₹40 … L10 ₹5, L11–25 ₹4×15 (max ₹381 = 38.1%) |
| **Pro** | ₹4,999 | Premium kit (hardcover diary, metal pen, file case, premium ID, 100 visiting cards), **Pro Wallet features included**, **₹500 wallet credit**, poster+video toolkit, priority visit booking | ₹750 | L1 ₹200 … L10 ₹25, L11–25 ₹15×15 (max ₹1,830 = 36.6%) |
| **Premium** | ₹9,999 | Sab Pro + **Premium Wallet features**, **₹1,000 wallet credit**, personal mentor onboarding, pehli bookings par sales launch support | ₹1,500 | L1 ₹400 … L10 ₹50, L11–25 ₹30×15 (max ₹3,660 = 36.6%) |

Company economics per sale (computed; kit costs are planning assumptions —
Basic ₹200 / Pro ₹350 / Premium ₹500 until vendor quote):

| Tier | Max payout | Gross keep | Net after kit (before credit redemption) |
|---|---|---|---|
| Basic ₹1,000 | ₹381 | ₹619 | ~₹419 |
| Pro ₹4,999 | ₹1,830 | ₹3,169 | ~₹2,819 |
| Premium ₹9,999 | ₹3,660 | ₹6,339 | ~₹5,839 |

Volume/points: har tier ki **poori price hi sales volume** me gin ti hai
(plot-ladder thresholds ₹ volume par hain, section 8) — isliye
500 sqft reward (₹7.5L volume) = 750 Basic **ya** 150 Pro **ya** sirf
75 Premium sales. 100 personal sales par direct income: Basic ₹15,000 /
Pro ₹75,000 / Premium ₹1,50,000. Upline ko har sale par taper milta hai,
isliye bade tier bechne par upar walo ko bhi zyada milta hai — team growth
ka incentive har level par kaam karta hai.

Existing system mapping: DB me pehle se BASIC ₹1000 / PREMIUM ₹5000 /
BUSINESS ₹25000 packages hain (~37% load) — Pro ₹4,999 unhi ka repriced
roop hai, Premium ₹9,999 naya beech wala tier hai, BUSINESS ₹25,000 ko
approval par Premium+ (corporate) ya retire karne ka faisla hoga. Wallet
tiers (₹499/₹1,499/₹2,999) alag products reh sakte hain — Pro/Premium
joining par corresponding wallet tier included dikhana sirf ek benefit
bundle hai, wallet system change nahi hota. Compliance: bade tier matlab
zyada asal product value (kit + credit + features), isliye structure
product-linked rehta hai; legal review gate phir bhi launch se pehle
zaroori hai. **Abhi koi DB change nahi kiya gaya hai.**

## 10. Research-backed additions (web research 2026-12-11)

Sources: Wikipedia "Multi-level marketing" fetched live (business model,
income-level studies, legality incl. FTC guidance quoted there);
web search was quota-blocked (HTTP 402), FTC direct page 404 — archetype
mechanics below are standard industry compensation-plan knowledge, labelled
as general knowledge, not fetched citations. FTC principle (via fetched
page): commissions must be primarily supported by purchases of real
goods/services by end users, not merely by recruitment — plans paying
mainly for recruiting are treated as pyramid schemes. Hamara design isi
test par khada hai: asli revenue plot sales + package product bundles se
aata hai, joining payouts package price ke andar capped (~37%) hain.

### Compensation archetypes — hamare system se fit compare

| Plan type | Kaise chalta hai | Team growth par asar | Hamare system me fit |
|---|---|---|---|
| **Unilevel** | Ek sponsor line, har level par % (hamara taper jaisa) | Seedha, samajhne me asan; depth par paisa halka | ✅ Aaj ka structure yahi hai (sponsor-chain tree) |
| **Binary** | Do legs (left/right), kamzor leg par matching % | Tez growth, lekin ek leg khaali ho to frustration; placement tree chahiye | ❌ Hamari tree sponsor-chain hai, binary placement nahi — bada change, abhi nahi |
| **Matrix** | Fixed width × depth (jaise 3×10), khaali jagah spillover se bharti | Upar walo ko neeche walo ki madad ka incentive | ⚠️ Spillover placement chahiye hoga — baad ka vichar |
| **Stair-step breakaway** | Rank badhne par level break, override % | Rank target saaf, badi team par asal kamai | ✅ Hamari rank ladder (5–20%) yahi hai, change nahi |
| **Hybrid (hamara current)** | Rank % + generation bonus + infinity override + royalty pool + joining packages | Sab hisso ka mixture | ✅ Yahi chal raha hai — isi par additions judenge |

### Graft karne layak additions (ranked, owner pick ke liye)

1. **Fast-start sprint (30 din):** naya joiner pehle 30 din me 5 sales
   par extra ₹500, 10 sales par ₹1,500 ya kit upgrade free. Chhota kharcha,
   naya banda turant daudta hai — team shuruaat me hi banti hai.
2. **Buyer-to-associate conversion:** plot khareedne wale ko ID free/
   upgrade (uska paisa pehle se company ke paas hai, cost sirf kit ki).
   Kharidar hi sabse garam seller banta hai — growth ka sabse sasta levers.
3. **Monthly Pro/Premium subscription (optional):** leads + training +
   support ₹499/₹999 mahina. Company ko recurring income, associate ko
   har mahine dikhta fayda. Dhyaan: subscription **optional value service**
   hona chahiye, zabardasti autoship nahi (compliance).
4. **Rolling volume window (design choice):** plot-ladder ke liye lifetime
   volume ki jagah pichhle 90 din ka rolling volume — purana volume
   hamesha ke liye claim nahi deta, team hamesha active rehti hai.
   (Owner faisla: lifetime rakhein ya rolling — dono chal sakte hain.)

Binary/matrix wholesale switch **nahi** suggest karte hain: hamari
sponsor-chain tree aur ledger unilevel/stair-step par built hai, placement
tree badalna poora network hila dega bina proportional fayde ke. Upar wale
1–2 additions maujooda hybrid par hi judte hain.

## 11. FINAL composition (owner selections 2026-12-11: all three additions)

Owner ne teeno additions chune hain. Final plan = §9 three-tier joining +
§8 plot rewards (Block-C 500/600/700, no commission, top-up) **plus**:

1. **Fast-start sprint (first 30 days):** 5 package sales → ₹500 bonus;
   10 sales → ₹1,500 bonus (cumulative max extra ₹2,000 per sprint
   achiever, sirf pehli 10 sales par — baad me normal taper hi chalega).
   Naya banda pehle mahine me hi daudta hai, team shuruaat se banti hai.
   Cost sirf achievers par padti hai; non-achievers par zero.
2. **Buyer-to-associate upgrade:** plot buyer ko ID free/upgrade —
   booking ≥ ₹1L par Basic ID free, ≥ ₹5L par Pro ID free (company cost
   sirf kit ~₹200/₹350). Free ID par **koi joining payout nahi** (paisa
   liya hi nahi gaya, to commission ka sawal hi nahi — compliance saaf).
   Uske aage ki sales par normal direct/level income aur ladder volume
   milega. Kharidar hi sabse garam seller banta hai.
3. **Monthly subscription (optional):** Pro ₹499/mahina, Premium
   ₹999/mahina — leads priority, live training, support, monthly toolkit
   refresh. **Upar commission nahi** (flat company revenue, wallet
   auto-debit se). 500 subs ≈ ₹3.7L/mahina, 1000 ≈ ₹7.5L, 2000 ≈ ₹15L
   gross (mix assumption avg ₹749). Zabardasti autoship nahi — opt-in
   value service hi rahega.

Implementation order (approval ke baad): (a) engine upline depth 6→25
(safe, zero behavior change jab tak package JSON me 25 levels na aayein),
(b) kit vendor quote, (c) legal review, (d) tier payout maps DB me,
(e) sprint + buyer-upgrade rules config, (f) subscription product +
reward ledger (future migration). **Abhi tak DB me koi paisa-rule change
nahi kiya gaya hai** — ye section final composition ka record hai.

## 12. Implementation tracker (owner approval 2026-12-11: "Haan, shuru karo")

| Step | Kaam | Status |
|---|---|---|
| (a) | Engine upline depth 6→25 (`MlmInvestmentEngine::getUplineChain` call + default) | ✅ **DONE** (behavior-neutral until package JSON carries >6 levels) |
| (b) | Kit vendor quote — Basic/Pro/Premium kit print rates (Diary/Pen/File/ID/Visiting Cards) | ⏳ Pending vendor quote (planning assumptions ₹200/₹350/₹500 until then) |
| (c) | Legal review — full structure (tiers + sprint + buyer upgrade + subscription + plot rewards) vs Direct Selling Rules / money-circulation | ⏳ Pending legal desk |
| (d) | DB tier payout maps (`mlm_joining_packages` direct_sponsor_bonus + level_payout_json per §9) | ⏳ **Blocked on (b)+(c)** — paisa-rule change inke baad hi |
| (e) | Fast-start sprint + buyer-upgrade rules (config/code) | ⏳ Blocked on (c) |
| (f) | Subscription product (₹499/₹999 opt-in, wallet auto-debit, no upline commission) | ⏳ Blocked on (c) |
| (g) | Reward-credit ledger table + Block-C inventory earmark + PlotCutter 500/600/700 cuts | ⏳ Owner-gated migration, blocked on (c) |
| (h) | `mlm_levels` legacy ladder align/deactivate | ⏳ Owner decision pending |

## 13. Team retention & growth mechanics (owner direction 2026-12-11 later)

Owner principle: **jitna bada team, utna bada business** — team ki growth hi
company ki growth hai. Team tabhi humesha juda rehti hai jab (a) har banda
kuch na kuch kamaye, (b) use khud dikhe ki "ye karne se ye milega", aur
(c) zameen na bech paye tab bhi kamane ke dusre raaste hon. Research base:
Wikipedia MLM page live-fetched 2026-12-11 (business model, income-disclosure
studies, FTC guidance: commissions must rest on real product/service sales
to end users, not merely recruitment); plan-mechanics below are standard
direct-selling practice (general knowledge, labelled as such).

### Har bande ke kamane ke 5 raaste (koi ek bhi chale to banda juda rehta hai)

| Banda type | Kamai ka raasta | Plan me kahan hai |
|---|---|---|
| Plot bechne wala | Rank commission 5–20% (purana system, change nahi) | §1 live ladder |
| Log jodne wala | Joining direct + level taper | §9 tiers |
| Target pura karne wala | Plot reward 500/600/700 sqft (bina commission) | §8 |
| Kharidar-banya-seller | Buyer upgrade free ID → uski aage ki sales | §11.2 |
| Thaka-hua/sustainer | Monthly subscription benefits + company leads (§13 neeche) | §11.3 |

### Retention mechanics (implementation order me judenge)

1. **Growth Meter (sabse bada retention lever):** associate app/dashboard
   me khud dikhe — plot-reward ladder par kitna aage badha hu, agla reward
   kitna door hai (₹ volume bacha), sprint ke kitne din bache, aur is
   mahine har stream (joining/plot/reward) se kitna aaya. "Ye karunga to
   ye milega" khud dikhega to banda rukta hai.
2. **Pehla payout jaldi:** fast-start ke saath pehli kamai 7 din ke andar
   dikhane ka target (kit delivery + pehli sale ka celebration) — chhoti
   pehli jeet hi aadat banati hai.
3. **Recognition ladder (zero cost):** team 10/50/100/500 par badge,
   stage samman, certificate — paisa nahi, pehchan. (Pehle fabricated
   bonanza races isiliye hataye the kyunki wo jhoothe the; ye asal
   milestones par asal samman hoga.)
4. **Training academy levels:** Basic → Certified Consultant → Senior
   Consultant (training modules + chhoti assessment). Level badhne par
   company-lead priority badhti hai — seekhna hi kamai badhata hai.
5. **Company lead-sharing by activity:** company ke leads un associates
   ko milte hain jin ki activity (follow-up/training) sabse zyada hai.
   Bina network wale bande ko bhi bechne ka mauka milta hai — zameen na
   bech paye tab bhi raasta khulta hai.
6. **Monthly REAL sprint:** har mahine ek asal prize-pool sprint
   (budget commission envelope ke andar pehle se rakha hua), leaderboard
   asal DB numbers se — fabricated race kabhi nahi.
7. **Earnings simulator (honesty ke saath):** app me calculator — "agar
   team har mahine N join kare to ganit ye kehta hai" — sirf ganit dikhega,
   **koi income guarantee nahi** likha hoga saaf. (Income-disclosure
   studies yahi dikhati hain ki zyadatar log kam kamate hain — isliye
   simulator hamesha "ye sirf ganit hai, kamai ki guarantee nahi" ke
   saath hi chalega.)

Ceiling dhyaan: ye saare mechanics enrolment+payout envelope ke andar hi
judenge (joining ≤~38%, plot commission global cap ~20%, reward cost
thresholds ~35% sales) — team badhegi, company ka ghata nahi hoga aur
paisa zyada distribute bhi nahi hoga. Legal review (step c) in sab par bhi
laagu hai, display-only wale hisse (Growth Meter, badges, simulator)
pehle aa sakte hain.

Gate rule har step par: `php -l` → isolated PHPStan → master → commit.
DB paisa-rule (d) se pehle (b) aur (c) dono bandh hona zaroori hai.
