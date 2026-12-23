<?php
if (!function_exists('e')) {
    function e($value): string {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

$subDirs = ['broker', 'broker-panel', 'auth', 'user', 'admin'];
$currentDir = basename(dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$pnBase = in_array($currentDir, $subDirs, true) ? '../' : '';

$showConnectBanner = $showConnectBanner ?? ($pnBase === '');
$partnersList = function_exists('pn_partners_list')
    ? pn_partners_list()
    : (function_exists('pn_partners') ? pn_partners() : [
        ['name' => 'Atul Baghel', 'phone' => '9638350798', 'raw' => '919638350798'],
        ['name' => 'Sumit Sharma', 'phone' => '8140189202', 'raw' => '918140189202'],
        ['name' => 'Kanhaiya Patel', 'phone' => '88662 57719', 'raw' => '918866257719'],
    ]);
$waRaw = preg_replace('/\D+/', '', (string)($partnersList[0]['raw'] ?? $partnersList[0]['phone'] ?? '919638350798'));
?>
<style>
  .pn-connect-banner {
    width: 100%;
    background: #1e2022;
    color: #ffffff;
    text-align: center;
    padding: 30px clamp(16px, 3vw, 44px);
    font-size: 15.5px;
    font-weight: 400;
  }
  .pn-connect-banner h2 {
    font-size: clamp(18px, 1.9vw, 22px);
    font-weight: 400 !important;
    margin-bottom: 6px;
  }
  .pn-connect-banner p {
    color: #cbd5e1;
    font-size: 0.8rem;
    font-weight: 400;
    max-width: 720px;
    margin: 0 auto 12px;
  }
  .pn-connect-btn {
    display: inline-block;
    background: #163a6d;
    color: #ffffff;
    border: 1px solid #3b82f6;
    padding: 7px 15px;
    border-radius: 7px;
    font-weight: 400;
    font-size: 0.78rem;
    text-decoration: none;
  }
  .pn-connect-btn:hover { background: #1d4ed8; }

  .pn-rich-footer {
    width: 100%;
    background: #1a497d;
    color: #e2e8f0;
    padding: 28px clamp(16px, 3vw, 48px) 16px;
    margin-top: auto;
    font-size: 15.5px;
    font-weight: 400;
  }
  .pn-footer-top {
    display: grid;
    grid-template-columns: 1.4fr 1fr;
    gap: 20px;
    padding-bottom: 16px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.16);
  }
  .pn-f-brand { font-size: 17px; font-weight: 400 !important; color: #ffffff; line-height: 1.08; }
  .pn-f-brand span { display: block; font-size: 8.5px; letter-spacing: 1.6px; color: #facc15; font-weight: 400 !important; margin-top: 2px; }
  .pn-f-est { font-size: 0.66rem; color: #cbd5e1; margin: 6px 0 5px; letter-spacing: 1px; font-weight: 400; }
  .pn-f-desc { font-size: 0.78rem; color: #e2e8f0; max-width: 450px; margin-bottom: 6px; font-weight: 400; }
  .pn-f-addr { font-size: 0.76rem; color: #cbd5e1; font-weight: 400; }

  .pn-f-contact h4 { font-size: 0.84rem; font-weight: 400 !important; color: #ffffff; margin-bottom: 7px; letter-spacing: 0.4px; text-transform: uppercase; }
  .pn-f-contact-list { list-style: none; display: flex; flex-direction: column; gap: 4px; font-size: 0.78rem; font-weight: 400; padding: 0; margin: 0; }
  .pn-f-contact-list a { color: #e2e8f0; text-decoration: none; font-weight: 400; }
  .pn-f-contact-list a:hover { color: #facc15; }

  .pn-footer-socials {
    display: flex;
    justify-content: center;
    gap: 18px;
    flex-wrap: wrap;
    padding: 12px 0;
    border-bottom: 1px solid rgba(255, 255, 255, 0.16);
    font-size: 0.76rem;
    font-weight: 400;
  }
  .pn-footer-socials a { color: #e2e8f0; text-decoration: none; font-weight: 400; }
  .pn-footer-socials a:hover { color: #facc15; }

  .pn-footer-cols {
    display: grid;
    grid-template-columns: repeat(3, minmax(150px, 1fr));
    gap: 18px;
    padding: 17px 0 14px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.16);
  }
  .pn-footer-col h4 { font-size: 0.84rem; font-weight: 400 !important; color: #ffffff; margin-bottom: 7px; letter-spacing: 0.4px; text-transform: uppercase; }
  .pn-footer-col ul { list-style: none; display: flex; flex-direction: column; gap: 4px; font-size: 0.76rem; font-weight: 400; color: #dbeafe; padding: 0; margin: 0; }
  .pn-footer-col a { color: #dbeafe; text-decoration: none; font-weight: 400; }
  .pn-footer-col a:hover { color: #facc15; }

  .pn-footer-copy {
    padding-top: 12px;
    display: flex;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 8px;
    font-size: 0.74rem;
    font-weight: 400;
    color: #cbd5e1;
  }

  @media (max-width: 1024px) {
    .pn-footer-top { grid-template-columns: 1fr; }
  }
  @media (max-width: 768px) {
    .pn-footer-cols { grid-template-columns: 1fr; }
  }
</style>

<?php if ($showConnectBanner): ?>
<section class="pn-connect-banner">
  <h2>Connect With Us</h2>
  <p>If you're looking for trusted, high-value, well-managed real estate opportunities or want to collaborate for leasing &amp; property solutions — feel free to connect.</p>
  <a href="<?= e($pnBase) ?>contact.php" class="pn-connect-btn">Get In Touch →</a>
</section>
<?php endif; ?>

<footer class="pn-rich-footer">
  <div class="pn-footer-top">
    <div>
      <div class="pn-f-brand">PrimeNest Realty<span>PROPERTY MANAGEMENT</span></div>
      <div class="pn-f-est">SURAT · GUJARAT</div>
      <p class="pn-f-desc">Premium residential and commercial real estate across Vesu, Adajan, Dindoli, and Piplod — guided by local market expertise.</p>
      <div class="pn-f-addr">📍 Vesu &amp; Dindoli, Surat, Gujarat 395007</div>
    </div>

    <div class="pn-f-contact">
      <h4>Contact</h4>
      <ul class="pn-f-contact-list">
        <?php foreach ($partnersList as $pt): ?>
          <?php $cleanTel = preg_replace('/\D+/', '', (string)($pt['raw'] ?? $pt['phone'] ?? '')); ?>
          <li><a href="tel:<?= e($cleanTel) ?>">📞 <?= e($pt['name'] ?? '') ?>: +91 <?= e($pt['phone'] ?? '') ?></a></li>
        <?php endforeach; ?>
        <li><a href="mailto:contact@primenestrealty.in">✉ contact@primenestrealty.in</a></li>
      </ul>
    </div>
  </div>

  <div class="pn-footer-socials">
    <a href="<?= e($pnBase) ?>contact.php">Facebook</a>
    <a href="<?= e($pnBase) ?>contact.php">Instagram</a>
    <a href="<?= e($pnBase) ?>contact.php">LinkedIn</a>
    <a href="<?= e($pnBase) ?>contact.php">YouTube</a>
    <a href="https://wa.me/<?= e($waRaw) ?>" target="_blank" rel="noopener">WhatsApp</a>
  </div>

  <div class="pn-footer-cols">
    <div class="pn-footer-col">
      <h4>Explore</h4>
      <ul>
        <li><a href="<?= e($pnBase) ?>properties.php">2 BHK &amp; 3 BHK Apartments</a></li>
        <li><a href="<?= e($pnBase) ?>properties.php">Villas &amp; Row Houses</a></li>
        <li><a href="<?= e($pnBase) ?>properties.php">Office &amp; Commercial Spaces</a></li>
        <li><a href="<?= e($pnBase) ?>properties.php">Buy Property in Surat</a></li>
        <li><a href="<?= e($pnBase) ?>properties.php">Rent &amp; Lease in Surat</a></li>
      </ul>
    </div>

    <div class="pn-footer-col">
      <h4>Company</h4>
      <ul>
        <li><a href="<?= e($pnBase) ?>about.php">About Us</a></li>
        <li><a href="<?= e($pnBase) ?>properties.php">Projects</a></li>
        <li><a href="<?= e($pnBase) ?>blogs.php">Blogs &amp; Market Guides</a></li>
        <li><a href="<?= e($pnBase) ?>contact.php">Contact Us</a></li>
      </ul>
    </div>

    <div class="pn-footer-col">
      <h4>Resources</h4>
      <ul>
        <li><a href="<?= e($pnBase) ?>properties.php?location=Vesu">Vesu Properties</a></li>
        <li><a href="<?= e($pnBase) ?>properties.php?location=Adajan">Adajan Properties</a></li>
        <li><a href="<?= e($pnBase) ?>properties.php?location=Dindoli">Dindoli Plots &amp; Homes</a></li>
        <li><a href="<?= e($pnBase) ?>properties.php?location=Piplod">Piplod Commercial</a></li>
        <li><a href="<?= e($pnBase) ?>auth/login.php">Broker / Admin Login</a></li>
      </ul>
    </div>
  </div>

  <div class="pn-footer-copy">
    <div>© <?= e(date('Y')) ?> PrimeNest Realty, Surat. All rights reserved.</div>
    <div>Atul Baghel · Sumit Sharma · Kanhaiya Patel</div>
  </div>
</footer>