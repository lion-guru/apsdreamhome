<?php
$stages = $stages ?? [];
$docTemplate = $doc_template ?? [];
?>
<div class="container-fluid py-4">
    <a href="<?= BASE_URL ?>/admin/rera-registrations" class="text-decoration-none text-muted small"><i class="fas fa-arrow-left me-1"></i>Desk par wapas</a>
    <h4 class="mt-2 mb-3"><i class="fas fa-book-open me-2"></i>RERA Registration — Poora Process (Guide)</h4>
    <div class="alert alert-info">
        <strong>Ye desk tracking system hai, legal advice nahi.</strong>
        Asal filing UP-RERA (Uttar Pradesh Real Estate Regulatory Authority) ke portal par legal desk / CA / CS hi karega.
        Ye system sirf isliye hai taaki *kaunsi colony kis stage par hai, kaunse documents bache hain, authority ki queries ka reply kab due hai, fees kitni lagi, renewal kab hai* — ye sab ek jagah website par dikhe aur koi deadline miss na ho.
    </div>

    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <h6 class="fw-bold">Process ke stages (is desk me yahi stages use hote hain)</h6>
        <?php $i = 1; foreach ($stages as $label): ?>
            <div class="d-flex gap-3 py-2 border-bottom">
                <span class="badge bg-primary align-self-start"><?= $i++ ?></span>
                <div><strong><?= htmlspecialchars((string)$label) ?></strong>
                <?php if ($label === 'Taiyari (Preparation)'): ?><div class="small text-muted">Colony ki basic taiyari — land papers, layout, approvals ki sthiti dekhi jati hai; desk par application ban jati hai aur checklist taiyaar ho jati hai.</div><?php endif; ?>
                <?php if ($label === 'Documents jama ho rahe hain'): ?><div class="small text-muted">Neeche wali checklist ke documents ek-ek karke jama hote hain. Har document par zimmedar (Legal / CA / CS) aur due date lagayein, file yahi upload karein.</div><?php endif; ?>
                <?php if ($label === 'Authority me filed'): ?><div class="small text-muted">Documents complete hone par UP-RERA portal par application filed hoti hai. Application/acknowledgement number aur filed date desk par note karein.</div><?php endif; ?>
                <?php if ($label === 'Scrutiny / Parmparik janch'): ?><div class="small text-muted">Authority documents aur disclosures ki janch karti hai. Is dauraan aapko kuch nahi karna — bas desk par nazar rakhein.</div><?php endif; ?>
                <?php if ($label === 'Query / Aapatti aayi hai'): ?><div class="small text-muted">Agar authority koi sawaal/aapatti uthaye to use turant desk par "Query jodo" se record karein aur reply due date daalein. Desk un queries ko laal rang me dikhata hai jinka reply 7 din me due hai.</div><?php endif; ?>
                <?php if ($label === 'Registered'): ?><div class="small text-muted">Registration certificate/number milne par "Registered mark karein" form se asal number daalein — number apne aap colonies par public dikhega aur registry me jud jayega. Validity date se 90 din pehle renewal reminder filing ban jati hai.</div><?php endif; ?>
                <?php if ($label === 'Rejected / Wapas'): ?><div class="small text-muted">Agar authority application wapas kare to wajah notes me likhein aur sahi karke dobara filed stage par le jayein.</div><?php endif; ?>
                <?php if ($label === 'On hold'): ?><div class="small text-muted">Kisi wajah se process ruka ho (land dispute, approval pending) to on_hold lagayein aur notes me wajah likhein.</div><?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div></div>

    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <h6 class="fw-bold">Kaun kya karta hai</h6>
        <div class="table-responsive"><table class="table table-sm align-middle mb-0">
            <thead><tr><th scope="col">Role</th><th scope="col">Zimmedari</th><th scope="col">Desk par kahan</th></tr></thead>
            <tbody>
                <tr><td><strong>Legal desk</strong></td><td>Land/title papers, NOCs, layout & approvals, affidavit, authority correspondence, query reply draft</td><td>Documents checklist + Queries</td></tr>
                <tr><td><strong>CA (Chartered Accountant)</strong></td><td>Estimated project cost certificate, fee calculation, quarterly/annual financial disclosures</td><td>CA/CS naam, professional fee, Filings</td></tr>
                <tr><td><strong>CS (Company Secretary)</strong></td><td>Promoter company compliances, declarations, annual filings ki taiyari</td><td>Filings calendar + documents</td></tr>
                <tr><td><strong>Finance</strong></td><td>Government fee + professional fee ki recording, challan file karna</td><td>Fees fields + govt fee document</td></tr>
                <tr><td><strong>Owner / Director</strong></td><td>Final approval, stage overview, deadline alerts dekhna</td><td>Desk dashboard (upar wale cards)</td></tr>
            </tbody>
        </table></div>
    </div></div>

    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <h6 class="fw-bold">Standard document template (application banate hi checklist taiyaar hoti hai)</h6>
        <p class="text-muted small">Ye ek kaam ki template hai — legal desk filing se pehle current UP-RERA checklist se match karke rows adjust kare (naam badalna, jodna, hataana sab process page par ho sakta hai).</p>
        <ol class="mb-0">
            <?php foreach ($docTemplate as $d): ?>
                <li><?= htmlspecialchars((string)$d['title']) ?></li>
            <?php endforeach; ?>
        </ol>
    </div></div>

    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <h6 class="fw-bold">Registration ke baad ki filings (Filings Calendar)</h6>
        <ul class="mb-0">
            <li><strong>Quarterly updates:</strong> project progress ki reporting authority ko jati hai — har quarter ki filing yahan due date ke saath jodein, filed mark karne par reference number likhein.</li>
            <li><strong>Annual filings:</strong> saalana disclosures/audit se judi filings yahan track karein.</li>
            <li><strong>Renewal:</strong> certificate ki validity khatm hone se pehle renewal application jata hai. Registered mark karte hi system validity se 90 din pehle ki reminder filing bana deta hai — asal deadline current rule se legal desk confirm kare.</li>
        </ul>
    </div></div>

    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <h6 class="fw-bold">Fees kaise record karein</h6>
        <p class="mb-0 text-muted small">Desk par sirf <strong>recording</strong> hoti hai — paiso ka payment bank/portal se hi hoga, system se koi paisa nahi kat-ta. Govt fee ka challan "govt fee" document row me file upload karein; paid checkbox tabhi lagayein jab payment asal me ho gaya ho. CSV export se CA/CS ko poori list bhej sakte hain.</p>
    </div></div>

    <div class="alert alert-warning">
        <strong><i class="fas fa-exclamation-triangle me-1"></i>Legacy unverified numbers:</strong>
        purani <code>rera_projects</code> registry me 4 numbers (UPRERAPRJ12345 jaise) ek purane seed batch se aaye lagte hain. Desk unhe asal registration nahi manta.
        Legal desk inhe <strong>up-rera.in</strong> par project search karke asal sthiti verify karein — asal number mile to isi desk se nayi application bana kar registered mark karein.
    </div>
</div>
