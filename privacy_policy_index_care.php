<?php
// Canonical 301 redirect if accessed directly with .php
if (strpos($_SERVER['REQUEST_URI'] ?? '', '.php') !== false) {
    header("Location: /privacy-care", true, 301);
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Index Care — Privacy Policy</title>
    <style>
        :root {
            --primary: #FF6B6B;
            --primary-dark: #E05353;
            --primary-light: #FFE5E5;
            --accent: #FF9F43;
            --bg: #FFF9F7;
            --surface: #ffffff;
            --text: #2C1810;
            --text-light: #6B5B53;
            --border: #F4E5E0;
            --warning-bg: #FFF4E6;
            --warning-border: #FFB366;
            --shadow: 0 4px 24px rgba(255,107,107,0.08);
            --shadow-lg: 0 12px 40px rgba(255,107,107,0.15);
            --radius: 14px;
        }
        * { margin:0; padding:0; box-sizing:border-box; }
        html { scroll-behavior:smooth; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: var(--bg);
            color: var(--text);
            line-height:1.7;
            font-size:15px;
        }
        .hero {
            background: linear-gradient(135deg, #FF6B6B 0%, #FF9F43 100%);
            color:#fff;
            padding: 70px 20px 90px;
            text-align:center;
            position:relative;
            overflow:hidden;
        }
        .hero::after {
            content:''; position:absolute; bottom:-1px; left:0; right:0; height:50px;
            background: var(--bg);
            clip-path: polygon(0 100%, 100% 100%, 100% 0, 50% 60%, 0 0);
        }
        .hero-inner { position:relative; z-index:1; max-width:780px; margin:0 auto; }
        .badge {
            display:inline-flex; align-items:center; gap:6px;
            background: rgba(255,255,255,0.18);
            border:1px solid rgba(255,255,255,0.3);
            padding: 7px 18px; border-radius:30px;
            font-size:12px; font-weight:600; letter-spacing:0.5px;
            backdrop-filter: blur(10px);
        }
        h1 { font-size:42px; font-weight:800; margin: 18px 0 10px; letter-spacing:-0.5px; }
        .hero-sub { font-size:16px; opacity:0.95; max-width:560px; margin:0 auto; }
        .meta-bar {
            display:flex; justify-content:center; gap:24px; flex-wrap:wrap;
            margin-top:22px; font-size:13px; opacity:0.9;
        }
        .meta-bar span { display:flex; align-items:center; gap:6px; }

        .wrapper { max-width: 860px; margin: -40px auto 0; padding: 0 20px 80px; position:relative; z-index:2; }
        .card {
            background: var(--surface);
            border-radius: var(--radius);
            box-shadow: var(--shadow-lg);
            padding: 40px 44px;
            margin-bottom: 24px;
        }
        @media (max-width:600px) { .card { padding: 28px 22px; } h1 { font-size: 32px; } }

        h2 {
            font-size:22px; font-weight:700; margin: 28px 0 14px;
            color: var(--text);
            display:flex; align-items:center; gap:10px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--primary-light);
        }
        h2:first-child { margin-top: 0; }
        h2 .num {
            display:inline-flex; align-items:center; justify-content:center;
            width:30px; height:30px; background: var(--primary);
            color:#fff; border-radius:8px; font-size:14px; font-weight:700;
        }
        h3 { font-size:16px; font-weight:700; margin: 18px 0 8px; color: var(--primary-dark); }
        p { margin-bottom: 12px; color: var(--text-light); }
        ul { margin: 8px 0 14px 22px; }
        ul li { margin-bottom: 8px; color: var(--text-light); }
        strong { color: var(--text); font-weight:600; }

        .alert {
            background: var(--warning-bg);
            border-left: 4px solid var(--warning-border);
            padding: 16px 18px;
            border-radius: 8px;
            margin: 14px 0;
            font-size:14px;
        }
        .alert strong { color: #B8530A; }
        .info-box {
            background: var(--primary-light);
            border-radius: 10px;
            padding: 16px 18px;
            margin: 14px 0;
        }
        .info-box p { color: var(--text); margin-bottom: 0; font-size:14px; }

        .data-grid {
            display:grid; grid-template-columns: 1fr 1fr; gap:14px; margin: 16px 0;
        }
        @media (max-width:600px) { .data-grid { grid-template-columns: 1fr; } }
        .data-item {
            background: #FAFAFA; border:1px solid var(--border);
            border-radius: 10px; padding: 14px 16px;
        }
        .data-item h4 { font-size:13px; color: var(--primary-dark); margin-bottom:4px; font-weight:700; }
        .data-item p { font-size:13px; margin:0; }

        .toc {
            background: linear-gradient(135deg, #FFF5F5 0%, #FFFAF0 100%);
            border-radius: 12px; padding: 22px 26px; margin-bottom: 24px;
        }
        .toc h3 { color: var(--primary-dark); margin: 0 0 12px; font-size:14px;
            text-transform: uppercase; letter-spacing:1px; }
        .toc ol { margin-left: 20px; column-count: 2; column-gap: 30px; }
        @media (max-width:600px) { .toc ol { column-count: 1; } }
        .toc a { color: var(--text); text-decoration:none; font-size:14px; }
        .toc a:hover { color: var(--primary-dark); text-decoration: underline; }

        .footer {
            text-align:center; padding: 40px 20px;
            font-size:13px; color: var(--text-light);
        }
        .footer a { color: var(--primary-dark); text-decoration:none; font-weight:500; }
        .home-link {
            display:inline-flex; align-items:center; gap:6px;
            background: var(--surface); color: var(--primary-dark);
            border:1px solid var(--border);
            padding: 10px 18px; border-radius:30px;
            text-decoration:none; font-weight:600; font-size:13px;
            margin-bottom: 16px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
        }
        .home-link:hover { background: var(--primary-light); }
    </style>
</head>
<body>

<header class="hero">
    <div class="hero-inner">
        <div class="badge">🛡️ INDEX CARE PRIVACY POLICY</div>
        <h1>Your Privacy Matters</h1>
        <p class="hero-sub">How Index Care collects, uses, and protects your information — including location data.</p>
        <div class="meta-bar">
            <span>📅 Effective: May 8, 2026</span>
            <span>📱 App: Index Care</span>
            <span>🏢 Index Informatics Systems Pvt. Ltd.</span>
        </div>
    </div>
</header>

<main class="wrapper">

    <a href="/privacy-policy" class="home-link">← All Privacy Policies</a>

    <div class="card toc">
        <h3>On this page</h3>
        <ol>
            <li><a href="#intro">Introduction</a></li>
            <li><a href="#location">Location Data</a></li>
            <li><a href="#info">Information We Collect</a></li>
            <li><a href="#use">How We Use It</a></li>
            <li><a href="#sharing">Sharing &amp; Disclosure</a></li>
            <li><a href="#security">Data Security</a></li>
            <li><a href="#retention">Data Retention</a></li>
            <li><a href="#rights">Your Rights</a></li>
            <li><a href="#children">Children's Privacy</a></li>
            <li><a href="#changes">Changes to Policy</a></li>
            <li><a href="#contact">Contact Us</a></li>
        </ol>
    </div>

    <div class="card">

        <h2 id="intro"><span class="num">1</span>Introduction</h2>
        <p>This Privacy Policy explains how <strong>Index Informatics Systems Pvt. Ltd.</strong> ("we", "us", "our") collects, uses, discloses, and protects personal information when you use the <strong>Index Care</strong> mobile application (the "App").</p>
        <p>Index Care is a service management application used by customers, installers, field personnel, sales personnel, and administrators to track service complaints, warranties, installations, field visits, and team activities for Index Informatics.</p>
        <p>By installing, registering, or using Index Care you agree to this Privacy Policy. If you do not agree, please do not use the App.</p>

        <h2 id="location"><span class="num">2</span>Location Data — Detailed Disclosure</h2>
        <div class="alert">
            <strong>⚠️ Important:</strong> Index Care collects <strong>precise location data</strong>, including in the <strong>background</strong> (when the App is not in the foreground), for users with field-personnel or sales-personnel roles. This is essential to the app's core service-dispatch functionality.
        </div>

        <h3>2.1 What location data we collect</h3>
        <ul>
            <li><strong>Precise GPS location</strong> (latitude, longitude, accuracy, speed, heading) of your device.</li>
            <li><strong>Approximate (network-based) location</strong> as a fallback when GPS is unavailable.</li>
            <li><strong>Address</strong> derived from your coordinates (reverse-geocoded) when you submit a complaint, register a warranty, log a field visit, or record a sales activity.</li>
        </ul>

        <h3>2.2 When we collect location data</h3>
        <ul>
            <li><strong>Foreground collection</strong> — whenever the App is open and you are actively using a feature that needs your location (e.g., raising a service complaint, registering a warranty, logging a field visit, recording a sales lead, or viewing a map).</li>
            <li><strong>Background collection (Field Personnel &amp; Sales Personnel roles only)</strong> — once you log in and your role requires it, the App continues to record your location at periodic intervals (approximately every 30 seconds) <strong>even when the App is in the background or the screen is off</strong>. A persistent notification ("Index Care — Working in background") is shown at all times while this is active, so you always know it is running. You can stop it by logging out of the App or revoking the location permission in your device settings.</li>
            <li><strong>Customer / Installer / Admin roles</strong> — location is only collected in the foreground when needed for a specific action (e.g., raising a complaint, registering a product installation).</li>
        </ul>

        <h3>2.3 Why we collect location data</h3>
        <ul>
            <li>Assign the nearest available technician to a customer complaint based on real-time distance.</li>
            <li>Allow technicians to start journeys and provide live ETA to customers.</li>
            <li>Track total kilometres travelled by field personnel for operational reporting.</li>
            <li>Verify that field visits and sales activities are performed at the stated customer location.</li>
            <li>Log the location at which warranties are registered and installations are completed.</li>
            <li>Improve service routing, dispatch efficiency, and team accountability for the employer organisation.</li>
        </ul>

        <h3>2.4 Who can see your location</h3>
        <ul>
            <li>Authorised administrators and managers <strong>within your employer organisation</strong> (Index Informatics).</li>
            <li>The customer you are visiting may see a high-level ETA (not raw coordinates) when a job is in progress.</li>
            <li>We <strong>do not</strong> sell, rent, or share your location data with third-party advertisers, data brokers, or any party outside your employer organisation, except where required by law.</li>
        </ul>

        <h3>2.5 Your control over location data</h3>
        <ul>
            <li>You may revoke the <strong>Location</strong> or <strong>Background Location</strong> permission at any time via your device's Settings &gt; Apps &gt; Index Care &gt; Permissions. Doing so will disable role features that depend on location.</li>
            <li>Logging out of the App stops background location collection immediately.</li>
            <li>You may delete your account (see Section 8) to permanently remove all stored location history.</li>
        </ul>

        <div class="info-box">
            <p><strong>Permissions we request from Android:</strong> <code>ACCESS_FINE_LOCATION</code>, <code>ACCESS_COARSE_LOCATION</code>, <code>ACCESS_BACKGROUND_LOCATION</code>, <code>FOREGROUND_SERVICE</code>, <code>FOREGROUND_SERVICE_LOCATION</code>.</p>
        </div>

        <h2 id="info"><span class="num">3</span>Other Information We Collect</h2>

        <div class="data-grid">
            <div class="data-item">
                <h4>Account information</h4>
                <p>Name, phone number, email (optional), password (hashed), assigned role.</p>
            </div>
            <div class="data-item">
                <h4>Service data</h4>
                <p>Complaints, descriptions, photos, ticket numbers, assignment history, completion notes.</p>
            </div>
            <div class="data-item">
                <h4>Warranty &amp; product data</h4>
                <p>Serial numbers, product names, invoice images, purchase &amp; manufacturing dates.</p>
            </div>
            <div class="data-item">
                <h4>Field visit / sales data</h4>
                <p>Customer name, phone, visiting-card image, business name, time spent, kilometres travelled, notes, expense receipts.</p>
            </div>
            <div class="data-item">
                <h4>Photos &amp; images</h4>
                <p>Pictures you upload from camera or gallery (complaints, invoices, installations, visiting cards, expense bills).</p>
            </div>
            <div class="data-item">
                <h4>Device &amp; technical</h4>
                <p>Device model, Android version, app version, IP address, crash logs, and OTP verification logs (auto-deleted after expiry).</p>
            </div>
        </div>

        <h2 id="use"><span class="num">4</span>How We Use Your Information</h2>
        <ul>
            <li>Authenticate you and maintain your account.</li>
            <li>Provide the core features of the App: complaint management, warranty registration, technician dispatch, field-visit and sales-activity logging.</li>
            <li>Communicate service-related notifications (job assignments, status updates, OTP verification).</li>
            <li>Improve the App's performance, fix bugs, and analyse usage patterns (aggregated, non-identifying).</li>
            <li>Comply with legal obligations and respond to lawful requests from authorities.</li>
        </ul>

        <h2 id="sharing"><span class="num">5</span>Sharing &amp; Disclosure</h2>
        <p>We share information only as described below:</p>
        <ul>
            <li><strong>Within your organisation</strong> — administrators and managers see relevant operational data (complaints, assignments, location of field staff during work hours).</li>
            <li><strong>Service providers</strong> — secure cloud hosting (databases, image storage), SMS/OTP delivery, push-notification delivery, and crash-reporting providers, all bound by confidentiality.</li>
            <li><strong>Legal compliance</strong> — when required by court order, subpoena, or applicable Indian law (including IT Act 2000 &amp; rules thereunder).</li>
            <li><strong>Business transfer</strong> — if Index Informatics is involved in a merger, acquisition, or asset sale, your information may be transferred under the same protections of this Policy.</li>
        </ul>
        <p>We <strong>do not</strong> sell, rent, or trade your personal information.</p>

        <h2 id="security"><span class="num">6</span>Data Security</h2>
        <ul>
            <li>Passwords are hashed using industry-standard algorithms (bcrypt) — we never store plain-text passwords.</li>
            <li>All network communication uses HTTPS/TLS encryption.</li>
            <li>Access to production databases is restricted to authorised personnel and protected by multi-factor authentication.</li>
            <li>Auth tokens are stored on your device using Android's secure storage / Keychain.</li>
            <li>Despite our best efforts, no electronic transmission is 100% secure — please notify us immediately at <a href="mailto:support@indexinformatics.com">support@indexinformatics.com</a> if you suspect unauthorised access.</li>
        </ul>

        <h2 id="retention"><span class="num">7</span>Data Retention</h2>
        <ul>
            <li><strong>Account data:</strong> retained while your account is active.</li>
            <li><strong>Location history:</strong> retained for up to 12 months for operational reporting, then automatically deleted.</li>
            <li><strong>Service tickets / warranties / invoices:</strong> retained as long as required to fulfil the product warranty and satisfy legal/tax requirements (typically 7 years).</li>
            <li><strong>Deleted accounts:</strong> upon successful deletion (see Section 8), personal data is removed from our active systems within 30 days. Anonymised audit records may be retained for compliance.</li>
        </ul>

        <h2 id="rights"><span class="num">8</span>Your Rights</h2>
        <p>You have the right to:</p>
        <ul>
            <li><strong>Access</strong> the personal data we hold about you.</li>
            <li><strong>Correct</strong> inaccurate information directly in the App or by contacting us.</li>
            <li><strong>Delete your account</strong> — open Index Care &gt; Profile &gt; <em>Delete Account</em>, or visit <a href="/delete-account">indexinformatics.in/delete-account</a>. We will verify by OTP and permanently delete all your personal data within 30 days.</li>
            <li><strong>Withdraw consent</strong> to specific permissions (location, camera, etc.) via your device settings.</li>
            <li><strong>Lodge a complaint</strong> with the relevant data protection authority.</li>
        </ul>

        <h2 id="children"><span class="num">9</span>Children's Privacy</h2>
        <p>Index Care is not directed to children under 18 years of age. We do not knowingly collect personal information from children. If you believe a child has provided us information, please contact us so we can delete it.</p>

        <h2 id="changes"><span class="num">10</span>Changes to This Policy</h2>
        <p>We may update this Policy from time to time. Material changes will be communicated through the App or by email. The "Effective" date at the top of this page indicates the latest revision. Continued use after an update constitutes acceptance.</p>

        <h2 id="contact"><span class="num">11</span>Contact Us</h2>
        <p>For privacy-related questions, requests, or complaints:</p>
        <div class="info-box">
            <p><strong>Index Informatics Systems Pvt. Ltd.</strong><br>
            📧 <a href="mailto:support@indexinformatics.com">support@indexinformatics.com</a><br>
            📞 <a href="tel:+918086688188">+91-8086688188</a><br>
            🌐 <a href="https://indexinformatics.in">indexinformatics.in</a></p>
        </div>
    </div>

</main>

<footer class="footer">
    © <?= date('Y') ?> Index Informatics Systems Pvt. Ltd. · All rights reserved · <a href="terms_and_conditions_index_care.php">Terms &amp; Conditions</a>
</footer>

</body>
</html>
