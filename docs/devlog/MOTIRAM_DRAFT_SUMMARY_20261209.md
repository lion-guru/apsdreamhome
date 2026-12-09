# Motiram Register — Draft Summary (owner review ke liye)

Source: `DOC-20250506-WA0001..pdf` (CamScanner, 7 pages) — Raghunath Nagri land,
Rampur Tappa Rajdhani, Gorakhpur Sadar.
Intake job: **#8** (`/admin/land-intake/8`) · status: draft attached, **apply NAHI hua**.
Draft file: `storage/app/land_intake/drafts/motiram_register_colony6_draft.json`
Transcription: `docs/devlog/motiram_kissan_payment_register_transcription_20261209.md`

## Totals (apply:true wali 26 entries)

| Gata | Rs (draft me) |
|---|---|
| 1206 | 5,90,000 |
| 1207 | 17,000 |
| 1208 | 4,05,000 |
| 1260 | 2,00,000 |
| 1370 | 30,000 |
| 1372 | 1,00,000 |
| 1375 | 8,01,000 |
| **Total** | **18,93,000** |

4 entries bina tareekh ke hain (`apply:false` rakhi hain, apply nahi hongi jab tak
tareekh na mile):
- Ramfal (1206): Tunna Bhaiya Rs50,000 · Awdhesh–Sitaram Rs50,000 · Rs50,000 (doosra)
- AR Homes cheque Rs1,00,000 (date register me nahi likhi)

## Sawal — jawab milte hi apply hoga

1. **Farmer record banau?** Ramfal, Basant, Jawaher, Shankar, Surendra/Vihendra
   Vishwakarma, Girja Devi, Mahendra, Sonu Bharti, Narendra Kumar, Awadhesh ke naam
   DB me nahi hain — naam-only record bana dun?
2. **P1 un-named payments:** APS#1-3 (Rs2,00,000 + Rs1,00,000 + Rs25,000) aur AR#1-2
   me recipient naam nahi likha — Krishna Chand Vishwakarma (1375) hi sahi hai?
3. **Girja Devi (1370):** p1 par 24/3/24 Rs20,000 likha hai, detail par 24/3 Rs10,000
   + 29/3 Rs20,000 — sahi kaunsa hai?
4. **Page 7 Atul Tripathi** (Rs50,000 + Rs50,000 + Rs25,000 + Rs25,000) kis gate ki
   entries hain? "43390955643" kya hai?
5. **APS vs AR HOMES:** dono columns se payment hue the? Payer isi tarah alag note karun?
6. **Ratnesh NEFT Rs2,00,000 (31-Aug-2023)** header wala aur **AR#1 Rs2,00,000
   (30 Aug 2023)** ek hi payment hai ya do alag?
7. **Header ke chhote payments** (Indrashan/Rahul/Indrasen Rs2,000–Rs10,000) bhi entry
   karun? Ye lene wale hain ya dene wale, register se saaf nahi.
8. **Land manager:** Motiram ke liye kaun hai? Rate/commission kitna, kitna liya, kitna baki?
   (Abhay Kumar Singh registry karwa ke sell karenge — yehi land manager hai kya?)
9. **Agreed total per gate:** balance = agreed − paid nikalne ke liye.

**Apply ke baad:** payments `farmer_transactions` me **pending** (draft) jayenge —
totals me abhi nahi ginenge, confirmation alag step se hoga.
