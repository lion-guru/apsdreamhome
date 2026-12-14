# Bhulekh Overnight Collection — Raghunath Nagri (colony_id=6) — 2026-12-11

Village: Rampur Tappa Rajdhani, Tehsil Sadar, District Gorakhpur.
Target gatas (land_parcels ids 1–14): 1206, 1207, 1208, 1260, 1266, 1267, 1268, 1211, 1293, 1357, 1372, 1373, 1374, 1375.
Method: existing `scripts/bhulekh_worker.php` only. No manual SQL INSERT/UPDATE, no code edits, no commits by this agent. SELECT-only queries for snapshots. CAPTCHA is operator-solved in the headed browser; this agent never types/solves a captcha.

## Queue snapshot (pre-seed, SELECT-only, 2026-12-11)

All 14 target gatas already have a `bhulekh_records` row for colony_id=6. None has a khata number, rakba, or owners yet.

| Gata | bhulekh_record_id | land_parcel_id | land_parcel area (sqft / acres) | fetch_status | khata_number | total_area_sqft / acres (record) | owners_json | fetched_at / evidence |
|---|---|---|---|---|---|---|---|---|
| 1206 | 1 | 1 | 20987.62 / 0.48 | candidate | NULL | NULL / NULL | empty | NULL / NULL |
| 1207 | 3 | 2 | 16038.21 / 0.37 | candidate | NULL | NULL / NULL | empty | NULL / NULL |
| 1208 | 5 | 3 | 12932.00 / 0.30 | failed | NULL | NULL / NULL | empty | NULL / NULL — last_error: Hierarchy pick fail: district=Gorakhpur (गोरखपुर) tehsil=null village=null gataFilled=false (wanted Gorakhpur/Sadar/Rampur Tappa Rajdhani/Gata 1208) |
| 1211 | 9 | 13 | 8718.77 / 0.20 | candidate | NULL | NULL / NULL | empty | NULL / NULL |
| 1260 | 13 | 14 | 19490.32 / 0.45 | candidate | NULL | NULL / NULL | empty | NULL / NULL |
| 1266 | 20 | 10 | 24967.89 / 0.58 | candidate | NULL | NULL / NULL | empty | NULL / NULL |
| 1267 | 22 | 11 | 5704.87 / 0.13 | candidate | NULL | NULL / NULL | empty | NULL / NULL |
| 1268 | 24 | 12 | 5166.68 / 0.12 | candidate | NULL | NULL / NULL | empty | NULL / NULL |
| 1293 | 28 | 9 | 23676.24 / 0.55 | candidate | NULL | NULL / NULL | empty | NULL / NULL |
| 1357 | 35 | 8 | 95348.09 / 2.19 | candidate | NULL | NULL / NULL | empty | NULL / NULL |
| 1372 | 42 | 5 | 5274.31 / 0.12 | candidate | NULL | NULL / NULL | empty | NULL / NULL |
| 1373 | 44 | 6 | 40364.66 / 0.93 | candidate | NULL | NULL / NULL | empty | NULL / NULL |
| 1374 | 46 | 7 | 13454.89 / 0.31 | candidate | NULL | NULL / NULL | empty | NULL / NULL |
| 1375 | 48 | 4 | 16145.86 / 0.37 | candidate | NULL | NULL / NULL | empty | NULL / NULL |

Colony 6 totals pre-seed: 69 records = 68 `candidate` + 1 `failed` (record 5 / Gata 1208). 0 parsed, 0 verified, 0 fetched, 0 queued, 0 awaiting_captcha pre-seed.

Existing jobs for colony 6 pre-seed:
- Job #1 — record 5, Gata 1208, status `failed`, mode `auto`, created 2026-12-05 16:23:38, finished 2026-12-05 12:28:48 (timestamps as stored). Error: Hierarchy pick fail (same as record above).
- Job #2 — record 5, Gata 1208, status `failed`, mode `auto`, created 2026-12-05 19:56:25, finished 2026-12-05 15:32:31. Same hierarchy-pick error.

Note: user brief said jobs #7/#8 were radio-step failures and job #6 Gata 508 succeeded — those belong to a different colony (Prempur), not colony 6; colony-6 job query above returns only #1/#2.

## Seed + dry-run + watch run (2026-12-11)

- `php scripts/bhulekh_worker.php --seed --colony=6` → `colony 6: created=0 existing=75 centres=1206,1207,1208,1211,1260,1266,1267,1268,1293,1357,1372,1373,1374,1375 radius=3 village=Rampur Tappa Rajdhani (Gorakhpur/Sadar) — candidates UNVERIFIED`. Idempotent: 0 created. (DB colony-6 record count stayed 69 before and after — 68 candidate + 1 failed; the service-side `existing=75` figure does not match the `bhulekh_records WHERE colony_id=6` count, noted here without adjustment.)
- `php scripts/bhulekh_worker.php --dry-run` → 0 queued jobs. Listed jobs #1–#8: #6 Gata 508 Prempur succeeded; #1/#2 Gata 1208 Rampur failed; #3/#4/#5/#7/#8 Gata 508 Prempur failed. `--seed` creates candidate *records*, not fetch *jobs* — no queued jobs existed for `--watch` to process.
- `php scripts/bhulekh_worker.php --watch --max=20` (run ONCE) → `Watch: koi queued job nahi hai — ruk raha hoon. (Manual upload desk se kabhi bhi ho sakta hai.)` Exit immediately, no browser opened, no captcha encountered, no retry loop. Per worker source (lines 226–261), `--watch` only iterates jobs with status `queued` and stops on exit code 2 (awaiting_captcha); with none queued it does nothing.

## Results (post-watch re-query, SELECT-only)

Fetched this run: **0 of 14**. No new jobs created, succeeded, or failed this run (colony-6 jobs still only #1/#2, both pre-existing `failed`). No record changed: all khata_number / rakba / owners_json / fetched_at / evidence_path remain NULL/empty.

| Gata | record id | khata number | rakba sqft / acres (record) | khatedar names+shares (owners_json) | fetch_status | evidence path | status reason |
|---|---|---|---|---|---|---|---|
| 1206 | 1 | — | — / — | — (empty) | candidate | — | No queued job exists; `--watch` found 0 queued jobs |
| 1207 | 3 | — | — / — | — (empty) | candidate | — | No queued job exists; `--watch` found 0 queued jobs |
| 1208 | 5 | — | — / — | — (empty) | failed | — | Pre-existing failure (jobs #1/#2): hierarchy pick fail, tehsil/village never selected; not re-queued this run |
| 1211 | 9 | — | — / — | — (empty) | candidate | — | No queued job exists; `--watch` found 0 queued jobs |
| 1260 | 13 | — | — / — | — (empty) | candidate | — | No queued job exists; `--watch` found 0 queued jobs |
| 1266 | 20 | — | — / — | — (empty) | candidate | — | No queued job exists; `--watch` found 0 queued jobs |
| 1267 | 22 | — | — / — | — (empty) | candidate | — | No queued job exists; `--watch` found 0 queued jobs |
| 1268 | 24 | — | — / — | — (empty) | candidate | — | No queued job exists; `--watch` found 0 queued jobs |
| 1293 | 28 | — | — / — | — (empty) | candidate | — | No queued job exists; `--watch` found 0 queued jobs |
| 1357 | 35 | — | — / — | — (empty) | candidate | — | No queued job exists; `--watch` found 0 queued jobs |
| 1372 | 42 | — | — / — | — (empty) | candidate | — | No queued job exists; `--watch` found 0 queued jobs |
| 1373 | 44 | — | — / — | — (empty) | candidate | — | No queued job exists; `--watch` found 0 queued jobs |
| 1374 | 46 | — | — / — | — (empty) | candidate | — | No queued job exists; `--watch` found 0 queued jobs |
| 1375 | 48 | — | — / — | — (empty) | candidate | — | No queued job exists; `--watch` found 0 queued jobs |

### Still pending and why

- **13 gatas pending (1206, 1207, 1211, 1260, 1266, 1267, 1268, 1293, 1357, 1372, 1373, 1374, 1375):** records exist as `candidate` but no `bhulekh_fetch_jobs` row with status `queued` exists for them. `--seed` does not create jobs (verified in worker/service flow and by dry-run output). To fetch them an operator/desk step must queue jobs (admin desk) — this agent was barred from manual SQL and from code edits, so no jobs were fabricated. Captcha was never reached (no browser opened), so 0 are blocked *on* captcha specifically; all 14 still require the operator-captcha headed flow once queued.
- **1 gata failed (1208, record 5):** jobs #1/#2 failed 2026-12-05 with hierarchy-pick failure (district picked, tehsil/village null, gata not filled) — predates the proven Gata 508 flow. Needs a fresh queued job via the desk to retry with the current flow; not retried here because no queued job existed and `--job --live` on a failed job requires `--force` (out of instructed steps).

### Honest limits

- Headed browser was never opened this run (nothing queued), so browser/Playwright availability in this environment is **untested**, not proven broken.
- This agent performed zero DB writes itself; the only worker write path invoked (`--seed`) reported created=0. Land parcels / plots / bookings untouched (SELECT-only verification).
- No captcha was typed, solved, or attempted at any point.
- Next step for the desk/main agent: queue fetch jobs for records 1, 3, 5, 9, 13, 20, 22, 24, 28, 35, 42, 44, 46, 48 from the admin Bhulekh desk, then re-run `--watch` with an operator present to solve each captcha in the visible browser.

## Queueing done (main agent, same day later)

Owner ordered the overnight collection ("kisi agent ko raat bhar issi kaam par
laga dena"). The missing piece was job queueing: `--seed` makes records, not
jobs. Added `--queue` mode to `scripts/bhulekh_worker.php` (extends the
existing worker; parcel-linked candidate/failed records only, matched in PHP
to avoid a collation clash on the SQL JOIN) and ran it for colony 6:

- **14 jobs queued: #9–#22** for records 1 (1206), 3 (1207), 5 (1208),
  9 (1211), 13 (1260), 20 (1266), 22 (1267), 24 (1268), 28 (1293),
  35 (1357), 42 (1372), 44 (1373), 46 (1374), 48 (1375).
- `--dry-run` now reports **14 queued jobs**. First `--queue` attempt hit a
  collation-mix SQL error (1267) on the JOIN and was rewritten PHP-side;
  second run queued all 14 cleanly.
- Fetch itself still needs the operator-captcha headed flow:
  `php scripts/bhulekh_worker.php --watch --max=20` with owner present to
  solve each captcha in the visible browser (agent never solves). Jobs stay
  queued safely until then - this is the overnight-ready state.

## Owner-session checklist (prepared 2026-12-14, read-only verification)

Re-verified live against `bhulekh_fetch_jobs` (note: the queue table is
`bhulekh_fetch_jobs`, not `document_extraction_jobs` — that one holds a
single completed Dec-09 job and is a different system):

- **14 queued jobs #9-#22, all Rampur Tappa Rajdhani, queued
  2026-12-11 23:32:55, zero duplicates/gaps:** #9→record 1 (1206),
  #10→3 (1207), #11→5 (1208), #12→9 (1211), #13→13 (1260), #14→20
  (1266), #15→22 (1267), #16→24 (1268), #17→28 (1293), #18→35 (1357),
  #19→42 (1372), #20→44 (1373), #21→46 (1374), #22→48 (1375). Record
  5 (1208) rides as fresh job #11; its old failed jobs #1/#2 stay as
  history. Queue totals: queued 14 · succeeded 1 (Gata 508) · failed 7.
- **Session steps:** run `php scripts/bhulekh_worker.php --watch
  --max=20` with owner present. Per job the worker does the keypad
  gata entry and खोजें → radio → उद्धरण देखें flow itself; the
  **operator types each captcha** in the visible browser (14 captchas,
  agent never solves). Success → record `fetch_status=parsed` +
  evidence PDF saved (never `verified` — desk verification is a
  separate step). "Koi record nahi" is treated as failure, never as
  success. If Bhulekh throttles/blocks, stop and resume later — jobs
  stay queued safely.
- **After the session:** read back succeeded/failed/queued counts and
  per-record `fetch_status`; khatauni details (khata number, khatedar
  naam+hissa, rakba) go to the records as parsed evidence; parcels/
  plots are not touched by fetching.

