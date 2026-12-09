# Owner Legal Documents — Receipt Note (2026-12-09)

Owner ne 2026-12-09 ko 3 PDF bheje. Teeno `storage/app/land_intake/uploads/` me
evidence ke roop me save hain (gitignored, web-denied). **Koi booking cancel, refund
ya entry is note se nahi hui hai** — ye sirf receipt + system-mapping note hai.

## 1. Booking Cancellation & Settlement Deed (Hindi)
File: `booking_cancellation_settlement_deed_hindi.pdf` (126,845 bytes, text-layer PDF)

Ye ek **blank template deed** hai (saare fields khaali: naam, plot, rakam nahi bhara):
- Token jama: **₹50,000** (non-refundable policy)
- ~3 saal purani booking, koi installment nahi — saara byaaj/jurmana/admin charge **poori chhoot**
- Company ki khaas **ex-gratia refund: adhiktam ₹25,000** (aadha token wapas, poora nahi)
- Refund turant nahi — corporate cash-flow ke hisaab se **adhiktam 180 kaarya-divas** me kishton me
- Allottee saare original receipts/booking form surrender karega, koi photcopy nahi rakhega
- Refund milte hi **full & final release** — baad me koi dava nahi

System mapping (`BookingLifecycleService::cancelBooking` line 978):
- Maujud code ka hisaab is deed se **alag** hai: code cancellation charge = booking_amount
  ka 10% (token_paid par) ya 100%, refund = paid − charge. Deed ke hisaab se charge =
  Rs50,000 token − Rs25,000 ex-gratia = **Rs25,000 forfeit**, refund **Rs25,000**.
- Code refund record `status='pending'`, mode `neft` banata hai — deed ki 180-day
  staggered payment usme track nahi hoti.
- **Decision needed:** kya special settlement (Rs25,000 ex-gratia) isi cancelBooking se
  chalega (charge manual Rs25,000 dekar), ya alag settlement flow chahiye? Owner confirm
  kare bina koi live booking cancel nahi hogi.

## 2. Tripartite Master Allotment Deed (English + Hindi) — "Ultimate Final V8"
Files: `tripartite_master_deed_english_blank.pdf` (192,210 B),
`tripartite_master_deed_hindi_blank.pdf` (253,954 B)

Blank legal templates (parties/plot/amounts sab khaali). Ek hi deed ke do bhasha version.
Key terms jo system rules se match karte hain:
- **25% booking amount 15 din me** must (BookingComplianceService: token_pct=25, token_due_days=15 ✓)
- Flat token default Rs51,000 is system me — deed me token rakam blank hai (form se bhara jayega)
- **36 mahine 0% EMI**; 3 mahine lagatar default par 0% khatm, uske baad **18%/yr penal
  interest + Rs500/mah late fee**
- Cheque bounce charge **Rs1,000/transaction** + NI Act Sec 138 right
- Bank loan reject par refund claim nahi; registry GPA holder / mool-bhoomi-swaami se
- **Ise deed me shuru me hi saaf likha hai ki plot abhi GDA/RERA approval ke bina
  riyaayati dar par diya ja raha hai** — bhavishya me GDA/RERA/Sec 80-143/EDC-IDC charges
  allottee pro-rata dega; pehle se shamil hone ka dava nahi karega
- Cancellation deductions: 1 saal ke andar 25%, 1–3 saal 10%, 3–5 saal 5%, 5+ saal 0%
  (+ 18% interest/late adjustment), refund **180 din** me kishton me
- Associate: personal cash/UPI **mana hai**; cancellation par commission **15 din me
  clawback**, warna future payout se auto set-off, 18% interest par recovery suit
- Anti-defamation clause: Rs10,00,000 liquidated damages
- Arbitration: Gorakhpur seat, jurisdiction Gorakhpur courts
- EMI schedule khaali table (36 rows) — booking par bharna hoga

## 3. System me gap jo mile (fix ke liye note)

1. **Cancellation hisaab** deed se match nahi karta (upar dekho) — owner decision par nirbhar.
2. **180-day staggered refund** ka koi field/track nahi hai abhi (booking_refunds me sirf
   ek pending row banta hai).
3. **Associate clawback** (15 din me wapsi / auto set-off) — commission engine me is
   deed ke hisaab se check karna baki hai (Phase 2 kaam).
4. Deed texts abhi tak system templates/folders me nahi the — ab evidence copy save hai;
   document templates folder me rakhna ho to owner bole (public download yogya? ye legal
   draft hai, public par nahi lagana chahiye jab tak owner na bole).

## Owner decisions needed
- Cancellation settlement: Rs25,000 ex-gratia wala deed isi cancelBooking se chalega
  (manual charge Rs25,000) ya alag flow?
- Tripartite deed ko booking ke saath attach karne ka process chalu karun
  (generated_documents template me add karna)?
- 180-day staggered refund tracking banau (booking_refunds me schedule fields)?
