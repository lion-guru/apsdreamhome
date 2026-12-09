# Land Document Intake System — Design (2026-12-09)

Owner vision: documents add karo (mobile se photo/PDF) → system details nikaal kar
fill kare → Bhulekh/BhuNaksha se compare kare → jo kami hai khud poochhe (land manager
kaun, kitna lega, kitna liya, kitna advance kissan/land manager ko gaya) → manual
correction bhi ho → approval/check process ke baad hi data sahi maana jaye.

Pilot cases already done manually in this exact flow:
- Prempur Gata 508 khatauni (Bhulekh live fetch, record 70 `parsed`, PDF evidence).
- Motiram kissan payment register (7-page CamScanner PDF → transcription
  `docs/devlog/motiram_kissan_payment_register_transcription_20261209.md`).

## Existing pieces (honest status, probed 2026-12-09)

| Piece | Status |
|---|---|
| `document_extraction_jobs` table + admin review UI (`/admin/tools/document-extraction`) | Dhacha taiyaar (status/confidence/review fields), **0 rows — engine khaali hai**: `DocumentService::processJob()` sirf record lauta deta hai, asal OCR/vision padhta nahi |
| `ocr_documents` + OCR upload/template pages | Upload/stub flow hai, live extraction proven nahi |
| Bhulekh desk (`/admin/bhulekh`) + fetcher | **Live kaam karta hai** (2026-12-08 Gata 508 fetched; keypad→खोजें→radio→उद्धरण fix ke baad). Candidate→parsed→verified flow sahi hai |
| BhuNaksha | Automation **nahi** (portal context/login chahiye, phase-2). Abhi **manual screenshot/PDF evidence** hi rasta hai (Bhulekh desk par upload hota hai) |
| `farmer_transactions` | Table hai, **0 rows**. `FarmerService` totals sirf `status='completed'` ginata hai → draft = `pending`, approve = `completed` seedha fit hota hai, **migration ki zaroorat nahi** |
| `land_documents` | Table hai (verified_by/at fields), 0 rows |
| `land_parcels` + `bhulekh_records` | Gata-centric hisaab already isi par chalta hai (Prempur 508 + Raghunath 14 gatas live) |

## Pipeline (proposed)

1. **Upload** — owner mobile/PC se document add karta hai: type chunta hai
   (payment register / khatauni / bainama-sale deed / receipt / agreement), gata +
   colony select karta hai. File `land_documents` me evidence ke roop me save.
2. **Extract** — system document padh kar draft fields banata hai, **har field ke
   saath page-number source** (e.g. "p1, APS col #12"). Abhi ye kaam agent
   (vision) owner ke bheje documents par karta hai; baad me OCR/vision engine
   `document_extraction_jobs` me wire hoga (ek hi draft format dono ke liye).
3. **Draft entries** — payments → `farmer_transactions` me `status=pending`,
   description me gata + payer (APS/AR Homes/land manager) + source page.
   Khatauni → `bhulekh_records` me `parsed` (existing flow).
4. **Cross-check (auto)** — har draft par rules chalte hain:
   - Gata DB me hai? (parcel/bhulekh candidate se match) — nahi to naya candidate banao, poochho
   - Naam spelling Bhulekh khatedar se milta hai? (e.g. Praveen Singh vs Praveen Kumar Prabhat)
   - Rakba document vs Bhulekh rakba farq?
   - **Duplicate guard**: same gata + rakam + date pehle se hai to warning
     (isi register me p1 summary aur gata-detail duplicate hain)
   - Hisaab: agreed rate − advance − paid = balance; totals page-total se match?
5. **Auto-questions** — kami ho to system list banata hai, owner/admin bharta hai:
   land manager kaun hai, uski commission/rate, kitna liya, kitna baki;
   kissan ko kitna advance gaya, becha kitna hissa; registry kab/kis ke naam (Motiram ke
   liye: Abhay Kumar Singh registry karwa ke sell karenge — per gata registry date,
   bainama number, buyer, amount).
6. **Manual correction** — review screen par har field edit ho sakta hai; correction
   history `review_notes` me rehti hai. Galat padha hua (handwriting) yahin theek hoga.
7. **Approval** — do kadam: pehle **check** (data dekha, cross-check pass), phir
   **approve** (admin/owner). Approve hote hi: payments `completed`, khatauni
   `verified`, parcel acquired hissa update (sirf owner-confirmed sankhya se).
   Bina approve ke koi paisa-hisaab totals me nahi ginata.

## Document types aur fields

- **Kissan payment register** (isi PDF jaisa): gata, kissan naam, rakam, date,
  payment mode (NEFT/online/cheque/RTGS/cash), payer (APS/AR Homes/land manager/by whom),
  kni se advance hai ya full?
- **Khatauni (Bhulekh)**: khata no, gata, rakba (hectare), khatedar + pita, hissa, lagan,
  mutation orders (becha hua hissa isise pakda jata hai).
- **Bainama / sale deed**: date, doc number, seller (kissan), buyer, gata(s), rakba,
  amount, registry office.
- **Receipt/voucher**: kisko, kitna, kab, kis gate ke against.

## Mere suggestions (agent ki taraf se)

1. **Gata-centric file rakho**: har document gata se attach ho, taaki ek gate ki
   poori history (khatauni + payments + bainama + naksha photo) ek click par dikhe.
2. **Har rakam ke saath page-source likho**: "p1 APS#12" — baad me koi shaq ho to
   asal page khol kar verify ho jayega, andaza nahi chalega.
3. **Duplicate guard pehle din se**: summary+detail dono wale registers (jaise ye wala)
   me ek hi payment do baar entry nahi hoga — system pehle warning dega.
4. **Paisa hisaab per gata ek line me dikhao**: agreed − paid = balance, kissan-wise
   aur total. Land manager ka hissa isse alag column me (company vs manager paisa alag rahe).
5. **Land manager ko alag role do**: naam, rate/commission, kitna liya, kitna baki —
   kissan ke paiso me mix mat karo, warna hisaab bigdega.
6. **Mobile-first upload**: phone se photo/PDF seedha gata select karke upload;
   baaki extraction baad me ho jayega. Owner ko PC ki tension nahi.
7. **BhuNaksha abhi manual evidence rakho** (screenshot upload), automation baad me —
   aadha-adhoora auto-fetch galat data bhar dega, wo sabse badi galti hogi.
8. **Approval do kadam rakho**: check karne wala alag, approve karne wala alag (aap).
   Tabhi "jo data hoga wo sahi hoga" wali baat pakki hogi.

## Phases

- **Phase 1 (abhi, agent-assisted)**: Tum document bhejho (mobile se), mai padh kar
  draft + cross-check + sawal-list dunga, tum confirm/approve karoge, tabhi entry.
  Motiram register transcription iska pilot hai — tumhare 5 sawalo ke jawab aate hi
  draft entries ban jayengi.
- **Phase 2**: Upload screen + `document_extraction_jobs` me asal extraction engine
  (OCR/vision) wire karna, taaki bade batches khud padhe jayein.
- **Phase 3**: Bhulekh compare alerts (rakba/naam farq par auto-flag) + naksha
  automation jab portal context milega.

## Pilot (Motiram register) — open sawal, jawab aate hi draft banega

1. `farmer_transactions` me entry kar dun? Jinke farmer record nahi, unke naam-se
   sirf record bana dun?
2. Page 1 summary aur gata-detail **ek hi payments** hain (ek baar entry) — sahi?
3. Girja Devi Gata 1370: ₹20,000 (24/3, p1) ya ₹10,000+₹20,000 (detail)?
4. Page 7 Atul Tripathi — kis gate ki entries? "43390955643" reference hai?
5. APS vs AR HOMES columns = dono se payment? Payer alag note karun?
6. Motiram ke liye land manager ki detail: Abhay Kumar Singh hi registry/sell
   sambhalenge — unka rate/commission kitna hai, kitna pehle liya?
