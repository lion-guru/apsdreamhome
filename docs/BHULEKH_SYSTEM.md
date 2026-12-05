# Bhulekh Fetch System (2026-12-05)

Owner order: gata add karte hi system background me UP Bhulekh se khatauni/khata/kisan data laaye,
aas-paas ke gate bhi save ho jayein, partial-gata hissa (kisan pura gata nahi bechta) alag track ho,
sab dashboard se manage ho.

## Dashboard

`/admin/bhulekh?colony_id=N` (menu: **Bhulekh Fetch Desk**, Plot–Gata–Kisan group ke neeche)

- **Candidate save karo** — colony ke known gate ke aas-paas gate cache me daalo:
  Raghunath Nagri (id 6): known 14 gate (1206, 1207, 1208, 1211, 1260, 1266–1268, 1293, 1357, 1372–1375)
  + cluster ranges 1201–1213, 1255–1273, 1288–1298, 1352–1362, 1367–1380 → 69 candidate saved.
  Suryoday Colony (id 2, Prempur): gata 508 ±25 → 483–533, 51 candidate saved.
  Lakeview Residency (id 4): gaon Talkandala (Tal Kandala; Harisahay Law College ke peeche,
  Siktaur/Taramandal Road; location/address DB me owner-confirmed 2026-12-05 set ho gaye).
  Owner note: 5 acre me se **5200 sqft bacha hai** — note karo ki maujuda 8 plots ka kul
  13,504 sqft hai, isliye "bacha hua" hissa ka exact matlab (remaining parcel vs total) confirm
  karke hi `total_area_acres` badlo. Gata number aane par seed hoga.
- **Fetch queue karo** — ek gata ki job banti hai. Asli fetch worker chalata hai (neeche).
- **Record table** — khata/kisan/total rakba/acquired hissa/baki area, status badge.
  Har row me **Edit** (khata, gaon, total rakba, kisan naam `Name | Father | Hissa` lines) aur
  **Parcel se judao** (colony + acquired acre/sqft/share%) forms hain.
- **Verify** — khatauni check karke verified mark karo. Us se pehle data fetched/edited hona chahiye.
- **Manual upload** — Bhulekh se khatauni HTML/JSON download karke daal do; system parse karke
  record par save karega (status parsed, verified nahi). Portal slow/down ho to khatauni/naksha
  ki **PDF/photo bhi chalti hai** — wo evidence-only judti hai (status nahi badalta); naam/area
  desk Edit se bharna hoga. (Live status 2026-12-05: upbhulekh.gov.in homepage 200 lekin tehsil
  API automation par flaky (2026-12-05 ko 4 baar "Failed to fetch Tehsils" — portal side issue
  lagta hai, retries ke baad bhi); ekhasra.up.gov.in 200; sahi BhuNaksha URL **upbhunaksha.gov.in/home**
  hai — homepage 200/0.8s aata hai lekin browser me `ERR_CERT_DATE_INVALID` deta hai (cert date
  problem) aur page seedha map viewer hai jisme sirf "Plot No.*" search box dikhta hai, koi
  district/tehsil dropdown nahi. Live plot-search probe (1208) par popup aaya
  "ROR information not available" aur map blank raha — bina sahi context/login ke adjacent
  number nahi nikalte. Isliye geographic (naksha) neighbours ka automation abhi phase-2 hai:
  pehle plot-search ka district-context/login flow live browser me dekhna hoga; tab tak naksha
  screenshot/PDF manual evidence upload hi rasta hai. Fetcher context me cert-ignore sirf inhi
  govt portal pages ke liye lagaya gaya hai.)

## Imandari rules (system me built-in)

- Candidate = **number-sequence neighbour**, mapped neighbour NAHI. Koi kisan/area data candidate me nahi hota.
- `bhulekh_records` = poore gate ka rakba (khatauni). `land_parcels` = khareeda hua hissa
  (`acquired_area_acres/sqft`, `share_pct`). Dono alag — partial sale se total kabhi overwrite nahi hota.
- Phone khatauni me nahi hota; system invent nahi karta.
- Captcha **operator** deta hai (headed browser). Agent captcha solve/type nahi karta.
- Fetch/upload se pehle koi row "verified" nahi banti. Money paths (`land_deals` etc.) untouched.

**Both systems stay active together:** auto-fetch agent jab portal respond kare, manual upload
jab portal slow/down ho. Desk ke upar **System Suggestions** panel (stored rows se derived,
koi invented fact nahi) batata hai: pehle kaun se known gate fetch karne hain, kaun se parsed
records verify baki hain, kaun se fetch fail hue (manual upload karo), kitne jobs queue me
hain, aur kin fetched records ka hissa parcel se judna baki hai.

## Worker

```
php scripts/bhulekh_worker.php --dry-run                  # plan + queued jobs (no writes)
php scripts/bhulekh_worker.php --seed [--colony=6]        # candidates dobara seed (idempotent)
php scripts/bhulekh_worker.php --inspect                  # portal headful inspect -> storage/app/bhulekh/inspect/
php scripts/bhulekh_worker.php --job=<id> --live          # ek job fetch (captcha operator dega)
php scripts/bhulekh_worker.php --ingest=path.json         # manually saved JSON ingest
php scripts/bhulekh_worker.php --watch [--max=10] [--sleep=20]  # agent mode: queued jobs ek-ek karke fetch (captcha par ruk jata hai)
```

Node fetcher: `scripts/bhulekh_fetch.mjs` (Playwright, system Chrome channel; selectors config
`scripts/bhulekh_selectors.json`). Exit codes: 0 success/parsed, 2 awaiting_captcha, 1 failed.

Live inspect findings (2026-12-05): portal Angular SPA hai — Home → "खतौनी की नक़ल देखें" →
`#/selection` stage cards (Search District/Tehsil boxes + clickable cards, `<select>` nahi).
District Gorakhpur pick live-verify hua. Tehsil dropdown me naam "Sadar" nahi milta
(worker aliases try karta hai: Sadar → Gorakhpur Sadar → Gorakhpur). Portal ka tehsil API
us samay "Failed to fetch Tehsils" de raha tha — worker 3x retry + SweetAlert dismiss karta hai;
tab tak manual HTML upload wala rasta pakka kaam karta hai.

## Files

| File | Kaam |
|---|---|
| `database/migrations/create_bhulekh_system_20261205.php` | `bhulekh_records`, `bhulekh_fetch_jobs`, `land_parcels` partial columns (idempotent) |
| `database/migrations/seed_bhulekh_menu_20261205.php` | Sidebar menu item (id auto) |
| `app/Services/Land/BhulekhFetchService.php` | Cache/jobs/seed/ingest/link/verify logic |
| `FarmerAcquisitionController@bhulekh*` + `routes/land.php` | Desk actions (requireAdmin + CSRF) |
| `app/views/admin/land_acquisition/bhulekh_desk.php` | Dashboard |
| `scripts/bhulekh_worker.php` / `bhulekh_fetch.mjs` | CLI orchestrator + browser fetcher |
| `scripts/fix_bhulekh_hierarchy.php` | Raghunath parcels gaon/tehsil correction — **dry-run default, owner confirm ke baad hi `--execute`** |
| `testing/bhulekh_parser_probe.php` | Parser asserts (9 PASS) |

## Production deploy notes

1. Migrations run karo: `create_bhulekh_system_20261205`, `add_bhulekh_parcel_index_20261205`, `seed_bhulekh_menu_20261205`, phir
   `php scripts/bhulekh_worker.php --seed` (candidates; bina iske desk khaali dikhega).
2. Auto-fetch ke liye machine par Node ≥18 + Playwright + headed display (ya VNC) chahiye.
   Bina Node ke bhi manual-upload path production par chalega.
3. `storage/app/bhulekh/` web-accessible nahi hona chahiye (evidence files wahi jate hain).
4. Hierarchy fix locally **executed 2026-12-05** (14 Raghunath parcels → Rampur Tappa Rajdhani /
   Sadar / Gorakhpur) after owner reconfirmed "raghunath nagri rampur tappa rajdhani me".
   Production par bhi wahi script `--execute` chalana hai (pehle dry-run list dekho).
