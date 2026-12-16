# Owner Decisions Package — 2026-12-16 (REALITY CHECKED)

**All four items code-searched. Here's what actually exists vs what needs building.**

---

## 1. Employee Create Screen — Owner Properties Resale ❌ NOT EXISTING

| Component | Status |
|---|---|
| `Employee\ResaleController` | ❌ Missing |
| `employee/resale/create.php` view | ❌ Missing |
| Routes `/employee/resale/create` | ❌ Missing |
| Employee can moderate? | ⚠️ `EmployeeController.php:1948-1966` has approve/reject/verify actions on `user_properties` but **no create** |
| Associate create? | ✅ Exists (`Associate\PropertyController@add`) |

**Verdict**: Greenfield build (30 min). Mirrors associate flow exactly.

---

## 2. SMS Gateway — Real Provider Integration ⚠️ **MOSTLY EXISTS**

### What's Already Built (production-ready)
| Component | File | Status |
|---|---|---|
| `TwilioService::sendSms()` | `app/Services/Gateway/TwilioService.php:165` | ✅ Full implementation |
| `SmsService` multi-provider | `app/Services/Communication/SmsService.php` | ✅ Twilio + MSG91 + Log fallback |
| `sms_queue` table | Used everywhere | ✅ Exists, async processing |
| `processQueue($limit)` | `SmsService.php:160` | ✅ Batch processor with retries |
| `sendFromQueue()` | `SmsService.php:184` | ✅ Single-item processor |
| OTP management | `SmsService.php:221` | ✅ Generate/store/verify |
| Controllers using queue | `QuickCallController`, `ManualCallingDeskController`, `OtpAuthController`, `AutoDialerController`, `AgreementController`, `CRMBulkController` | ✅ All write to `sms_queue` |

### What's Missing
| Gap | Effort |
|---|---|
| Cron job calling `SmsService::processQueue()` | 5 min (add to `run_all_crons.php`) |
| Other providers (Exotel, Kaleyra, Knowlarity, Plivo) | 30 min each if needed |
| Dry-run / `--execute` flag (currently tries Twilio if configured, else logs) | 10 min |
| `CommunicationGateway` already wraps Twilio | ✅ Exists |

**Verdict**: **SMS is 80% done**. You likely just need the cron + decide if you want more providers beyond Twilio/MSG91.

---

## 3. Customer Edit/Resubmit — Web Portal ❌ NOT EXISTING

| Component | Status |
|---|---|
| `Front\MyListingsController` | ❌ Missing |
| `customer/my_listings/index.php` | ❌ Missing |
| `customer/my_listings/edit.php` | ❌ Missing |
| Routes `/my-listings/*` | ❌ Missing |
| Mobile API `getMyListings()` | ✅ Exists (`MobilePropertyApiController.php:2065`) |
| Mobile edit/resubmit endpoints | ❌ Missing |

**Verdict**: Greenfield web build (45 min). Mobile read exists; write needs adding both sides.

---

## 4. Expiry Enum Migration — Proper `expired` Status ❌ NOT EXISTING

| Item | Current State |
|---|---|
| `user_properties.status` enum | `pending','verified','approved','rejected','sold'` (**no `expired`**) |
| Expiry cron | ❌ Not in `scripts/` or `run_all_crons.php` |
| Workaround (`rejected` + `admin_notes`) | Referenced in AGENTS.md but **no code found** |
| Public gates (marketplace/search) | ✅ `WHERE status IN ('verified','approved')` — excludes expired by design |

**Verdict**: Migration + cron needed (15 min). **Requires your explicit "run migration" order**.

---

## Updated Decision Matrix

| Item | Impact | Effort | Risk | Needs Credentials | Needs Migration | Reality |
|---|---|---|---|---|---|---|
| **1. Employee Create** | High | 30 min | Low | No | No | **Greenfield** |
| **2. SMS Gateway** | High | 15 min (cron) | Low | **Twilio keys if live** | No | **80% done** |
| **3. Customer Edit/Resubmit** | Medium | 45 min | Low | No | No | **Greenfield** |
| **4. Expiry Enum** | Low | 15 min | Medium (DB) | No | **Yes** | **Greenfield** |

---

## My Recommendation

**Do #2 (SMS cron) + #1 (Employee Create) first** — highest impact, lowest risk:
- SMS: Add cron to `run_all_crons.php` → queue processes automatically. Twilio already works if keys set.
- Employee Create: Unlocks a role that currently can only moderate.

**#3 and #4** can wait or be batched.

---

## Reply With

`1` — Employee Create Screen  
`2` — SMS Gateway (add cron + verify Twilio keys)  
`3` — Customer Edit/Resubmit  
`4` — Expiry Enum Migration  
`1,2` — Both Employee + SMS (my recommendation)  
`all` — All four  
`none` — Keep waiting