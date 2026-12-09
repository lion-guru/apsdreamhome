# APS Dream Home — Tester Login Details

**Verified live on 2026-12-09:** har account se real email+password login karke
check kiya gaya hai. Neeche wale **54 accounts hi human password login se
andar jate hain** — yehi list group/tester ko bhejni hai.
Baaki 14 QA seat accounts ke paas portal dispatch nahi hai, isliye unhe
list me **nahi** rakha (detail neeche "Exclude" section me).

**Password (sabhi accounts ka ek hi): `Aps@2026`**

Site URL (testing): `http://localhost/apsdreamhome`

> Captcha note: localhost/ngrok (dev) par captcha field me koi bhi number daalo
> to chal jayega (server dev mode me skip karta hai). Production par sahi
> captcha bharna hoga.

---

## 1. Admin Panel — `http://localhost/apsdreamhome/admin/login`

| Role | Email (User ID) | Login ke baad kahan khulta hai |
|---|---|---|
| Admin | `admin@apsdreamhome.com` | `/admin/erp` |
| Super Admin | `super.admin@apsdreamhome.com` | `/admin/erp` |
| Test Admin (extra) | `apdreamhomes44@gmail.com` | `/admin/erp` |
| Admin (extra) | `admin@apsdreamhomes.com` | `/admin/erp` |
| Admin (company) | `company@apsdreamhome.com` | `/admin/erp` |
| Manager | `manager1@apsdreamhome.com` | `/admin/dashboard` |
| Manager | `john@apsdreamhome.com` | `/admin/dashboard` |
| CEO | `ceo@apsdreamhome.com` | `/admin/ceo-dashboard` |
| CFO | `cfo@apsdreamhome.com` | `/admin/cfo-dashboard` |
| CTO | `cto@apsdreamhome.com` | `/admin/dashboard/cto` |
| COO | `coo@apsdreamhome.com` | `/admin/dashboard/coo` |
| Director | `director@apsdreamhome.com` | `/admin/dashboard` |
| Department Manager | `department.manager@apsdreamhome.com` | `/admin/erp` |
| CMO | `cmo@apsdreamhome.com` | `/admin/dashboard/cmo` |
| CHRO | `chro@apsdreamhome.com` | `/admin/dashboard/chro` |
| Sales Director | `sales.director@apsdreamhome.com` | `/admin/sales-dashboard` |
| Marketing Director | `marketing.director@apsdreamhome.com` | `/admin/erp` |
| Construction Director | `construction.director@apsdreamhome.com` | `/admin/erp` |
| Finance Director | `finance.director@apsdreamhome.com` | `/admin/finance` |
| HR Director | `hr.director@apsdreamhome.com` | `/admin/dashboard/hr` |
| Operations Director | `operations.director@apsdreamhome.com` | `/admin/dashboard` |
| Legal Head | `legal.head@apsdreamhome.com` | `/admin/dashboard` |
| Finance Head | `finance.head@apsdreamhome.com` | `/admin/dashboard` |
| HR Head | `hr.head@apsdreamhome.com` | `/admin/dashboard` |
| Operations Head | `operations.head@apsdreamhome.com` | `/admin/dashboard` |
| Project Manager | `project.manager@apsdreamhome.com` | `/admin/erp` |
| Sales Manager | `sales.manager@apsdreamhome.com` | `/admin/sales-dashboard` |
| HR Manager | `hr.manager@apsdreamhome.com` | `/admin/dashboard/hr` |
| Marketing Manager | `marketing.manager@apsdreamhome.com` | `/admin/erp` |
| Finance Manager | `finance.manager@apsdreamhome.com` | `/admin/finance` |
| Property Manager | `property.manager@apsdreamhome.com` | `/admin/erp` |
| IT Manager | `it.manager@apsdreamhome.com` | `/admin/erp` |
| Operations Manager | `operations.manager@apsdreamhome.com` | `/admin/erp` |
| Legal Advisor | `legal.advisor@apsdreamhome.com` | `/admin/dashboard` |
| Chartered Accountant | `chartered.accountant@apsdreamhome.com` | `/admin/dashboard` |
| Senior Developer | `senior.developer@apsdreamhome.com` | `/admin/dashboard` |
| Land Manager | `land.manager@apsdreamhome.com` | `/admin/dashboard` |
| Employee (admin login se bhi) | `employee@apsdreamhome.com` | `/employee/dashboard` |
| Employee QA (admin login se bhi) | `test_1771178655@example.com` | `/employee/dashboard` |
| Telecaller (admin login se bhi) | `telecaller@apsdreamhome.com` | `/telecaller/dashboard` |

## 2. Sabhi Portals (ek hi login page) — `http://localhost/apsdreamhome/login`

| Role | Email (User ID) | Login ke baad kahan khulta hai |
|---|---|---|
| Customer | `customer1@apsdreamhome.com` | `/user/dashboard` |
| Customer (manual wala) | `testuser@example.com` | `/user/dashboard` |
| Premium Customer | `premium.customer@apsdreamhome.com` | `/user/dashboard` |
| Verified Customer | `verified.customer@apsdreamhome.com` | `/user/dashboard` |
| Guest Customer | `guest.customer@apsdreamhome.com` | `/user/dashboard` |
| Associate | `agent1@apsdreamhome.com` | `/associate/dashboard` |
| Associate (manual wala) | `testassociate@example.com` | `/associate/dashboard` |
| Senior Associate | `senior.associate@apsdreamhome.com` | `/associate/dashboard` |
| Associate Team Lead | `associate.team.lead@apsdreamhome.com` | `/associate/dashboard` |
| Agent | `agent@apsdreamhome.com` | `/agent/dashboard` |
| Senior Agent | `senior.agent@apsdreamhome.com` | `/agent/dashboard` |
| Telecalling Executive | `telecalling.executive@apsdreamhome.com` | `/employee/dashboard` |
| Support Executive | `support.executive@apsdreamhome.com` | `/employee/dashboard` |
| Farmer | `farmer@apsdreamhome.com` | `/farmer/dashboard` |

## 3. Portal-specific login pages (browser se verified)

| Portal | URL | Email |
|---|---|---|
| Associate portal | `http://localhost/apsdreamhome/associate/login` | `agent1@apsdreamhome.com` |
| Agent portal | `http://localhost/apsdreamhome/agent/login` | `agent@apsdreamhome.com` |
| Employee portal | `http://localhost/apsdreamhome/employee/login` | `employee@apsdreamhome.com` |
| Farmer portal (phone login) | `http://localhost/apsdreamhome/farmer/login` — phone `9876543220` | `farmer@apsdreamhome.com` ka password |

## 4. Bina password testing bypass (sirf dev/localhost par)

Password type kiye bina seedha andar jane ke liye (production par band hai):

```
http://localhost/apsdreamhome/admin/login?test_login=2   → Admin / Super Admin (best for testing)
http://localhost/apsdreamhome/admin/login?test_login=1   → Admin / Manager
http://localhost/apsdreamhome/admin/login?test_login=3   → Telecaller
http://localhost/apsdreamhome/admin/login?test_login=4   → Employee (QA Employee)
http://localhost/apsdreamhome/admin/login?test_login=5   → Associate
http://localhost/apsdreamhome/admin/login?test_login=6   → Agent
http://localhost/apsdreamhome/admin/login?test_login=7   → Customer
http://localhost/apsdreamhome/admin/login?test_login=8   → CEO (9=CFO, 10=CTO, 11=COO, 12=CMO, 13=CHRO)
```

## 5. Mobile App login

App me bhi yehi email + password chalega (Login page par Customer / Associate /
Admin / Employee quick-fill buttons bane hue hain, password `Aps@2026`).

## 6. Exclude — ye accounts group me mat bhejna

Password sahi hai, lekin in roles ka koi portal dispatch wired nahi hai —
human login andar nahi jata (login page par wapas bounce/loop):

`franchise.owner@`, `team.lead@`, `telecalling.lead@`, `sales.team.lead@`,
`support.lead@`, `senior.accountant@`, `accountant@`, `developer@`,
`content.writer@`, `graphic.designer@`, `data.entry.operator@`,
`backoffice.staff@`, `builder@`, `investor@` (`@apsdreamhome.com`)

---

*Internal registry: `docs/ai-team/QA_ACCOUNTS.md` (never-delete list, production
checklist). Ye sab dev/testing credentials hain — production deploy se pehle
passwords rotate/deactivate karna zaroori hai.*
