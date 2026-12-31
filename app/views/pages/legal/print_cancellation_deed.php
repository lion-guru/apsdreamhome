<?php
/**
 * Print-ready Booking Cancellation & Settlement Deed (Hindi).
 * Blank template fields are filled ONLY when $deed_data is passed
 * (admin preview / customer dashboard). Designed for A4 print and for
 * printing onto non-judicial stamp paper (blank lines field form me).
 */
$deed = is_array($deed_data ?? null) ? $deed_data : [];
$v = static fn($k) => htmlspecialchars((string)($deed[$k] ?? ''), ENT_QUOTES, 'UTF-8');
$dateLine = trim(htmlspecialchars((string)($deed['deed_date'] ?? ''), ENT_QUOTES, 'UTF-8'));
$monthLine = trim(htmlspecialchars((string)($deed['deed_month'] ?? ''), ENT_QUOTES, 'UTF-8'));
$gataLine = trim(htmlspecialchars((string)($deed['gata_khata'] ?? ''), ENT_QUOTES, 'UTF-8'));
$plotLine = trim(htmlspecialchars((string)($deed['plot_no'] ?? ''), ENT_QUOTES, 'UTF-8'));
$projectLine = trim(htmlspecialchars((string)($deed['project_name'] ?? ''), ENT_QUOTES, 'UTF-8'));
$plotValue = trim(htmlspecialchars((string)($deed['total_plot_value'] ?? ''), ENT_QUOTES, 'UTF-8'));
$receiptNo = trim(htmlspecialchars((string)($deed['token_receipt_no'] ?? ''), ENT_QUOTES, 'UTF-8'));
$bookingDate = trim(htmlspecialchars((string)($deed['booking_date'] ?? ''), ENT_QUOTES, 'UTF-8'));
$tokenAmt = isset($deed['token_amount']) && trim((string)$deed['token_amount']) !== ''
    ? htmlspecialchars((string)$deed['token_amount'], ENT_QUOTES, 'UTF-8') : '50,000';
$exgratia = isset($deed['ex_gratia_amount']) && trim((string)$deed['ex_gratia_amount']) !== ''
    ? htmlspecialchars((string)$deed['ex_gratia_amount'], ENT_QUOTES, 'UTF-8') : '25,000';
$esc = static fn($k) => htmlspecialchars((string)($deed[$k] ?? ''), ENT_QUOTES, 'UTF-8');
$allottee = trim($esc('allottee_name'));
$rel = trim($esc('allottee_relation'));
$address = trim($esc('allottee_address'));
$mobile = trim($esc('allottee_mobile'));
$txnNo = trim($esc('refund_txn_no'));
$refundDate = trim($esc('refund_date'));
$paidTotal = trim($esc('paid_total'));
$lastPaid = trim($esc('last_payment_date'));
$instPaid = trim($esc('installments_paid'));
$instTotal = trim($esc('installments_total'));
$hasData = $paidTotal !== '' || $allottee !== '';
?>
<!doctype html>
<html lang="hi">
<head>
<meta charset="utf-8">
<title>Booking Cancellation &amp; Settlement Deed</title>
<style>
  @page { size: A4; margin: 18mm 16mm; }
  body { font-family: "Noto Sans Devanagari", "Mangal", sans-serif; font-size: 12.5pt; line-height: 1.55; color: #111; margin: 24px; }
  .company { text-align: center; font-size: 16pt; font-weight: 700; }
  .cin { text-align: center; font-size: 9.5pt; }
  .reg { text-align: center; font-size: 9.5pt; }
  hr.top { border: 0; border-top: 2px solid #111; margin: 10px 0 14px; }
  h1 { text-align: center; font-size: 15pt; text-decoration: underline; margin: 6px 0 2px; }
  .sub { text-align: center; font-size: 11pt; margin-bottom: 14px; }
  p { margin: 7px 0; text-align: justify; }
  ul { margin: 6px 0 10px 20px; }
  li { margin: 6px 0; text-align: justify; }
  .blank { display: inline-block; min-width: 130px; border-bottom: 1px solid #111; padding: 0 4px; }
  .blank.wide { min-width: 320px; }
  .blank.short { min-width: 64px; }
  .sigrow { margin-top: 42px; }
  .sig { width: 46%; display: inline-block; vertical-align: top; }
  .sigline { border-bottom: 1px solid #111; height: 34px; }
  .wit { border: 1.5px solid #111; margin-top: 18px; }
  .wit table { width: 100%; border-collapse: collapse; }
  .wit td { width: 50%; padding: 8px 10px; vertical-align: top; }
  .wit td:first-child { border-right: 1.5px solid #111; }
  .no-print { background: #fff7e6; border: 1px solid #d97706; padding: 10px 12px; margin-bottom: 16px; font-size: 10pt; }
  @media (max-width: 576px) {
    body { margin: 12px; font-size: 11pt; }
    .blank { min-width: 90px; max-width: 100%; }
    .blank.wide { min-width: 160px; max-width: 100%; }
    .sig { display: block; width: 100%; margin-bottom: 20px; }
    .wit table { table-layout: fixed; }
    .wit td { display: block; width: 100%; padding: 8px 6px; border-right: 0 !important; overflow-wrap: anywhere; }
    .wit td:first-child { border-bottom: 1.5px solid #111; }
  }
  @media print { body { margin: 0; } .no-print { display: none !important; } }
</style>
</head>
<body>
<div class="no-print">PRINT NOTE: Neeche wala deed A4 par print hoga. Stamp paper par print chahiye to blank fields haath se bhar kar stamp paper par waisa hi print nikaalein — pehle sample plain paper par check kar lein.<?php if ($hasData): ?><br><strong>इस बुकिंग का डेटा:</strong> कुल भुगतान ₹<?= $paidTotal ?>, अंतिम भुगतान <?= $lastPaid ?>, किस्तें <?= $instPaid ?>/<?= $instTotal ?>। विलेख का fixed पाठ ("लगभग 3 वर्ष", "कोई किस्त नहीं") legal desk से इस बुकिंग के हिसाब से अंतिम रूप दिलवाएँ।<?php endif; ?></div>

<div class="company">APS DREAM HOMES PVT. LTD.</div>
<div class="cin"><strong>CIN:</strong> U70109UP2022PTC163047 | <strong>Email:</strong> official@apsdreamhomes.com</div>
<div class="reg">पंजीकृत कार्यालय: प्रथम तल, एपीएस बिल्डिंग, गणपति लॉन के पास, सिंघरिया चौराहा, कुनराघाट, गोरखपुर, उत्तर प्रदेश - 273008</div>
<hr class="top">

<h1>बुकिंग रद्दीकरण, रसीद समर्पण एवं पूर्ण समझौता विलेख</h1>
<div class="sub">(नॉन-जुडिशियल स्टाम्प पेपर के साथ संलग्न करने हेतु)</div>

<p>यह रद्दीकरण, रसीद समर्पण और पूर्ण समझौता विलेख (Deed) आज दिनांक
<span class="blank short"><?= $dateLine ?></span> माह <span class="blank"><?= $monthLine ?></span>, 2026 को
गोरखपुर, उत्तर प्रदेश में निम्नलिखित पक्षों के बीच निष्पादित किया जाता है:</p>

<p><strong>1.</strong> APS DREAM HOMES PVT. LTD. (अधिकृत हस्ताक्षरकर्ता के माध्यम से, जिसे इसके बाद "कंपनी / प्रथम पक्ष" कहा जाएगा)।</p>
<p>और</p>
<p><strong>2.</strong> श्री/श्रीमती/सुश्री <span class="blank wide"><?= $allottee ?></span>
(पुत्र/पत्नी/पुत्री: <span class="blank"><?= $rel ?></span>, स्थायी पता:
<span class="blank wide"><?= $address ?></span>, मोबाइल नंबर: <span class="blank"><?= $mobile ?></span>,
जिसे इसके बाद "आबंटिती / द्वितीय पक्ष" कहा जाएगा)।</p>

<p><strong><u>1. प्लॉट और बुकिंग का विवरण:</u></strong></p>
<ul>
  <li>प्रोजेक्ट / टाउनशिप का नाम: <span class="blank wide"><?= $projectLine ?></span></li>
  <li>प्लॉट नंबर: <span class="blank"><?= $plotLine ?></span> | कुल प्लॉट मूल्य: ₹ <span class="blank"><?= $plotValue ?></span>/- (लगभग 3 वर्ष बीत चुके हैं)</li>
  <li>बुकिंग / टोकन रसीद संख्या: <span class="blank"><?= $receiptNo ?></span> | बुकिंग तिथि: <span class="blank short"><?= $bookingDate ?></span>/2026</li>
  <li>जमा कुल टोकन राशि: ₹ <span class="blank short"><?= $tokenAmt ?></span>/- (पचास हजार रुपये मात्र)</li>
  <li>अब तक भुगतान की गई कुल राशि: ₹ <span class="blank"><?= $paidTotal ?></span>/- | अंतिम भुगतान दिनांक: <span class="blank short"><?= $lastPaid ?></span> | किस्तें: <span class="blank short"><?= $instPaid ?></span>/<span class="blank short"><?= $instTotal ?></span></li>
  <?php if ($gataLine !== ''): ?><li>गाटा / खसरा एवं खाता संख्या: <span class="blank wide"><?= $gataLine ?></span></li><?php endif; ?>
</ul>

<p><strong><u>2. रद्दीकरण, नीतिगत शर्तें और मूल दस्तावेजों का समर्पण:</u></strong></p>
<ol>
  <li><strong>स्वैच्छिक रद्दीकरण:</strong> द्वितीय पक्ष (आबंटिती) ने उपर्युक्त प्लॉट को ₹ <?= $tokenAmt ?>/- की टोकन राशि जमा करके बुक किया था। व्यक्तिगत कारणों और लगभग 3 वर्ष का समय बीत जाने के कारण, आबंटिती इस खरीद को आगे जारी रखने में असमर्थ है और स्वेच्छा से इस बुकिंग को पूरी तरह रद्द करने का अनुरोध करता/करती है।</li>
  <li><strong>मूल दस्तावेजों का समर्पण:</strong> आबंटिती द्वारा कंपनी को सभी मूल भुगतान रसीदें (Original Receipts), मूल बुकिंग फॉर्म और कंपनी द्वारा जारी अन्य कागजात भौतिक रूप से सौंपे और समर्पित किए जा रहे हैं। आबंटिती पुष्टि करता/करती है कि इसकी कोई भी डिजिटल या छायाप्रति (Photocopy) अपने पास नहीं रखी गई है।</li>
  <li><strong>नॉन-रिफंडेबल पॉलिसी और भारी बकाये/ब्याज की माफी (पूर्ण छूट):</strong> दोनों पक्ष स्पष्ट रूप से स्वीकार करते हैं कि कंपनी के मास्टर नियमों और आधिकारिक रिफंड नीति के अनुसार, टोकन राशि सख्ती से गैर-वापसी योग्य (Non-Refundable) है। इसके अलावा, आबंटिती स्वीकार करता/करती है कि पिछले 3 वर्षों के दौरान कोई भी अगली किस्त (Installment) या नियमित भुगतान नहीं किया गया है। मानक अनुबंध के नियमों के अनुसार कुल प्लॉट मूल्य (<span class="blank"><?= $plotValue ?></span>) पर भारी ब्याज, देरी से भुगतान का जुर्माना और प्रशासनिक शुल्क का एक बहुत बड़ा वित्तीय दायित्व बनता था। परंतु, लेखांकन पारदर्शिता और मानवीय आधार पर, कंपनी द्वारा ऐसे सभी संचित ब्याज, जुर्माने और डिफ़ॉल्ट भुगतान के बकाए को दस्तावेजों में दिखाते हुए पूरी तरह माफ और क्षमा कर दिया गया है।</li>
</ol>

<p><strong><u>3. विशेष समझौता, एक्स-ग्रेशिया रिफंड और भुगतान प्रक्रिया (Timeline):</u></strong></p>
<ol>
  <li><strong>विशेष एक्स-ग्रेशिया विचार:</strong> आबंटिती के विशेष अनुरोध और विचार पर, कंपनी ने टोकन राशि गैर-वापसी योग्य होने और भारी ब्याज माफ किए जाने के बावजूद, आंशिक समझौते के रूप में अधिकतम ₹ <?= $exgratia ?>/- (पच्चीस हजार रुपये मात्र) की राशि पूर्ण और अंतिम रिफंड के रूप में जारी करने की असाधारण सहमति दी है।</li>
  <li><strong>नकद प्रवाह और प्रसंस्करण समय (बिना दबाव खंड):</strong> आबंटिती अच्छी तरह समझता/समझती है, सहमत है और स्वीकार करता/करती है कि कॉर्पोरेट वित्तीय लेखांकन, आंतरिक ऑडिट और समाशोधन प्रक्रियाओं में समय लगता है। इसलिए, सहमत रिफंड राशि तुरंत देय नहीं होगी। यह भुगतान आधिकारिक कॉर्पोरेट चैनलों के माध्यम से कंपनी के नकदी प्रवाह (Cash-flow) की गति के आधार पर अधिकतम 180 कार्य दिवसों (Working Days) के चक्र में किस्तों में संसाधित और वितरित किया जाएगा। आबंटिती इस प्रसंस्करण अवधि के दौरान कोई भी विवाद, कानूनी नोटिस या अनुचित दबाव नहीं बनाने के लिए सहमत है।</li>
  <li><strong>भुगतान का माध्यम:</strong> समझौता राशि (प्रसंस्करण अवधि की परिपक्वता पर) अकाउंट पेई चेक / ऑनलाइन बैंक ट्रांसफर (Txn No: <span class="blank"><?= $txnNo ?></span> दिनांक: <span class="blank short"><?= $refundDate ?></span>/2026) के माध्यम से दी जाएगी।</li>
  <li><strong>मूल्य वृद्धि (Appreciation) का त्याग:</strong> आबंटिती जमा राशि पर बाजार मूल्य वृद्धि (Appreciation), ब्याज या अतिरिक्त रिफंड के किसी भी दावे को पूरी तरह से त्यागता/त्यागती है।</li>
</ol>

<p><strong><u>4. पूर्ण और अंतिम समाधान (Full &amp; Final Release):</u></strong></p>
<p>उचित प्रक्रिया के माध्यम से उपर्युक्त आंशिक रिफंड राशि प्राप्त होने पर, आबंटिती यह घोषणा करता/करती है कि इस बुकिंग से संबंधित सभी वित्तीय खाते, दावे, अधिकार और विवाद हमेशा के लिए समाप्त हो चुके हैं। भविष्य में आबंटिती या उनके कानूनी उत्तराधिकारियों का कंपनी, उसके निदेशकों या उसके प्रोजेक्ट्स के खिलाफ कोई भी दावा, मांग या अधिकार नहीं रहेगा।</p>

<p>साक्षी के रूप में, दोनों पक्षों ने पूरी तरह से सभी शर्तों को समझकर अपनी स्वेच्छा से इस रद्दीकरण और समझौता विलेख पर हस्ताक्षर किए हैं।</p>

<div class="sigrow">
  <div class="sig">
    <div>प्रथम पक्ष (First Party):</div>
    <div>For APS Dream Homes Pvt. Ltd.</div>
    <div class="sigline"></div>
    <div>अधिकृत हस्ताक्षरकर्ता और सील</div>
  </div>
  <div class="sig" style="float:right; text-align:right;">
    <div>द्वितीय पक्ष (Second Party):</div>
    <div>ग्राहक / आबंटिती (Customer / Allottee)</div>
    <div class="sigline"></div>
    <div>हस्ताक्षर / अंगूठा निशानी</div>
  </div>
  <div style="clear:both"></div>
</div>

<p style="margin-top:22px;"><strong>साक्षी गण (Witnesses):</strong></p>
<div class="wit">
  <table>
    <tr>
      <td>1. नाम: <span class="blank wide"></span><br>मोबाइल: <span class="blank"></span><br>हस्ताक्षर: <span class="blank"></span></td>
      <td>2. नाम: <span class="blank wide"></span><br>मोबाइल: <span class="blank"></span><br>हस्ताक्षर: <span class="blank"></span></td>
    </tr>
  </table>
</div>

</body>
</html>
