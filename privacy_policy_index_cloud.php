<?php
// Canonical 301 redirect if accessed directly with .php
if (strpos($_SERVER['REQUEST_URI'] ?? '', '.php') !== false) {
    header("Location: /privacy_policy_index_cloud", true, 301);
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Index Cloud — Privacy Policy</title>
    <style>
        :root {
            --primary: #6C63FF;
            --primary-dark: #4F46E5;
            --primary-light: #EEF0FF;
            --accent: #22D3EE;
            --bg: #F7F8FC;
            --surface: #ffffff;
            --text: #0F172A;
            --text-light: #475569;
            --border: #E5E7EB;
            --shadow: 0 4px 24px rgba(108,99,255,0.08);
            --shadow-lg: 0 16px 48px rgba(108,99,255,0.18);
            --radius: 16px;
        }
        * { margin:0; padding:0; box-sizing:border-box; }
        html { scroll-behavior:smooth; }
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: var(--bg);
            color: var(--text);
            line-height:1.7;
            font-size:15px;
        }

        /* Header */
        .nav {
            background: rgba(255,255,255,0.85);
            backdrop-filter: blur(20px);
            border-bottom: 1px solid var(--border);
            padding: 14px 24px;
            position: sticky; top:0; z-index:50;
            display:flex; justify-content:space-between; align-items:center;
        }
        .nav-brand { display:flex; align-items:center; gap:10px; font-weight:700; color: var(--primary-dark); }
        .nav-brand-icon {
            width:32px; height:32px; border-radius:8px;
            background: linear-gradient(135deg, var(--primary), var(--accent));
            display:inline-flex; align-items:center; justify-content:center;
            color:#fff; font-size:16px;
        }
        .nav a {
            color: var(--text-light); text-decoration:none; font-size:14px; font-weight:500;
            padding: 6px 12px; border-radius: 8px;
            transition: all 0.2s;
        }
        .nav a:hover { background: var(--primary-light); color: var(--primary-dark); }

        /* Hero */
        .hero {
            padding: 80px 20px 60px;
            text-align:center;
            background:
                radial-gradient(circle at 20% 30%, rgba(108,99,255,0.10), transparent 50%),
                radial-gradient(circle at 80% 70%, rgba(34,211,238,0.10), transparent 50%),
                var(--bg);
        }
        .hero-inner { max-width: 760px; margin:0 auto; }
        .pill {
            display:inline-block;
            background: var(--primary-light); color: var(--primary-dark);
            padding: 6px 14px; border-radius: 20px;
            font-size:12px; font-weight:600; letter-spacing:0.5px;
        }
        h1 {
            font-size: 48px; font-weight: 800; line-height:1.15;
            margin: 16px 0 14px;
            background: linear-gradient(135deg, #1a1d2e 0%, var(--primary) 100%);
            -webkit-background-clip: text; background-clip: text;
            color: transparent;
            letter-spacing: -1px;
        }
        .hero-sub { font-size: 17px; color: var(--text-light); max-width: 600px; margin: 0 auto; }
        .meta {
            display:flex; justify-content:center; gap:24px; flex-wrap:wrap;
            margin-top: 24px; font-size: 13px; color: var(--text-light);
        }
        .meta span { display:flex; align-items:center; gap:6px; }

        /* Layout */
        .container { max-width: 920px; margin: 0 auto; padding: 0 20px 80px; }
        .grid { display:grid; grid-template-columns: 240px 1fr; gap: 32px; }
        @media (max-width: 880px) { .grid { grid-template-columns: 1fr; } .sidebar { display:none; } }

        .sidebar {
            position: sticky; top: 80px; align-self: start;
            max-height: calc(100vh - 100px); overflow-y: auto;
        }
        .sidebar-card {
            background: var(--surface); border:1px solid var(--border);
            border-radius: 12px; padding: 16px;
        }
        .sidebar-card h4 {
            font-size: 11px; font-weight:700; letter-spacing:1.5px;
            color: var(--text-light); margin-bottom: 10px; text-transform: uppercase;
        }
        .sidebar-card a {
            display:block; padding: 7px 10px; border-radius: 6px;
            color: var(--text-light); text-decoration:none; font-size: 13.5px;
            transition: all 0.15s;
        }
        .sidebar-card a:hover { background: var(--primary-light); color: var(--primary-dark); }

        /* Article */
        .article {
            background: var(--surface);
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            padding: 48px 56px;
        }
        @media (max-width:600px) { .article { padding: 28px 24px; } h1 { font-size: 34px; } }

        section { padding: 24px 0; border-bottom: 1px solid var(--border); }
        section:last-child { border-bottom: none; }
        section:first-child { padding-top: 0; }

        h2 {
            font-size: 24px; font-weight: 700; margin-bottom: 14px;
            color: var(--text);
            display:flex; align-items:center; gap:12px;
        }
        h2::before {
            content:''; width:4px; height:24px;
            background: linear-gradient(180deg, var(--primary), var(--accent));
            border-radius: 2px;
        }
        h3 { font-size: 16px; font-weight: 700; margin: 18px 0 8px; color: var(--text); }
        p { margin-bottom: 12px; color: var(--text-light); }
        ul { margin: 8px 0 14px 22px; }
        ul li { margin-bottom: 8px; color: var(--text-light); }
        strong { color: var(--text); font-weight: 600; }
        a { color: var(--primary-dark); }

        .callout {
            background: linear-gradient(135deg, var(--primary-light) 0%, #E0F7FA 100%);
            border-radius: 12px;
            padding: 18px 22px;
            margin: 16px 0;
            border-left: 4px solid var(--primary);
        }
        .callout p { color: var(--text); margin: 0; font-size:14px; }

        .footer {
            text-align:center; padding: 30px 20px 50px;
            font-size: 13px; color: var(--text-light);
        }
        .footer a { color: var(--primary-dark); text-decoration:none; }
    </style>
</head>
<body>

<nav class="nav">
    <div class="nav-brand">
        <span class="nav-brand-icon">☁️</span> Index Cloud
    </div>
    <div>
        <a href="/privacy-policy">All Policies</a>
        <a href="/terms">Terms</a>
    </div>
</nav>

<header class="hero">
    <div class="hero-inner">
        <span class="pill">PRIVACY POLICY · INDEX CLOUD</span>
        <h1>Solar data, transparent privacy.</h1>
        <p class="hero-sub">How Index Cloud — our solar plant monitoring platform — collects and protects the information of customers, dealers, and manufacturers.</p>
        <div class="meta">
            <span>📅 Effective: October 28, 2025</span>
            <span>📱 App &amp; Web: Index Cloud</span>
            <span>🏢 Index Informatics Systems Pvt. Ltd.</span>
        </div>
    </div>
</header>

<div class="container">
    <div class="grid">

        <aside class="sidebar">
            <div class="sidebar-card">
                <h4>On this page</h4>
                <a href="#intro">1. Introduction</a>
                <a href="#scope">2. Scope</a>
                <a href="#info">3. Information We Collect</a>
                <a href="#use">4. How We Use It</a>
                <a href="#sharing">5. Sharing</a>
                <a href="#security">6. Security</a>
                <a href="#retention">7. Retention</a>
                <a href="#rights">8. Your Rights</a>
                <a href="#cookies">9. Cookies</a>
                <a href="#children">10. Children</a>
                <a href="#changes">11. Changes</a>
                <a href="#contact">12. Contact</a>
            </div>
        </aside>

        <article class="article">

            <section id="intro">
                <h2>1. Introduction</h2>
                <p>This Privacy Policy describes how <strong>Index Informatics Systems Pvt. Ltd.</strong> ("we", "us", "our") handles personal information for users of the <strong>Index Cloud</strong> solar monitoring platform, available as a mobile app and at <a href="https://indexinformatics.in">indexinformatics.in</a> (the "Service").</p>
                <p>Index Cloud lets solar plant owners, dealers, installers, and manufacturers monitor inverter performance, energy production, alerts, and historical analytics. Using the Service signifies your acceptance of this Policy.</p>
            </section>

            <section id="scope">
                <h2>2. Scope</h2>
                <p>This Policy covers the Index Cloud mobile application (Android &amp; iOS) and the web dashboard accessed from solar-plant management portals. It <strong>does not</strong> cover the separate Index Care service-management application, which has its <a href="/privacy-care">own privacy policy</a>.</p>
            </section>

            <section id="info">
                <h2>3. Information We Collect</h2>

                <h3>3.1 Account information</h3>
                <ul>
                    <li>Name, phone number, email, role (customer / dealer / manufacturer), dealer code.</li>
                    <li>Hashed password (we never store plain-text passwords).</li>
                </ul>

                <h3>3.2 Plant &amp; inverter data</h3>
                <ul>
                    <li>Inverter serial numbers, model, plant name, installation address (text only).</li>
                    <li>Real-time and historical performance metrics: power output, voltage, current, energy generated (daily / monthly / yearly / total), temperatures, fault codes.</li>
                    <li>Inverter parameters that you configure through the Service.</li>
                </ul>

                <h3>3.3 Optional location (web only)</h3>
                <p>When you create a new plant through the web dashboard, you may optionally enter a plant address. <strong>The Index Cloud mobile app does not collect device GPS location.</strong></p>

                <h3>3.4 Technical &amp; usage data</h3>
                <ul>
                    <li>Device model, OS version, app version, IP address.</li>
                    <li>Login timestamps, dashboard interactions, error/crash logs.</li>
                </ul>
            </section>

            <section id="use">
                <h2>4. How We Use Your Information</h2>
                <ul>
                    <li>Authenticate users and authorise access to the correct plants.</li>
                    <li>Display real-time and historical solar production analytics.</li>
                    <li>Notify you of inverter faults, low-production alerts, or grid issues.</li>
                    <li>Provide dealer/manufacturer dashboards showing customers under their network.</li>
                    <li>Improve product features, fix bugs, and conduct aggregated analysis.</li>
                    <li>Comply with applicable laws and respond to lawful requests.</li>
                </ul>
            </section>

            <section id="sharing">
                <h2>5. Sharing &amp; Disclosure</h2>
                <ul>
                    <li><strong>Within your dealer hierarchy</strong> — the dealer or manufacturer who installed your system can view production data for customer support purposes. They cannot access your password.</li>
                    <li><strong>Service providers</strong> — secure cloud hosting, SMS/OTP delivery, push notifications. All are bound by confidentiality and data-protection terms.</li>
                    <li><strong>Legal compliance</strong> — when required by court order, subpoena, or Indian law.</li>
                    <li><strong>Business transfer</strong> — in case of merger, acquisition, or asset sale, data may transfer under the same Policy protections.</li>
                </ul>
                <p>We <strong>do not</strong> sell, rent, or trade your personal information to advertisers or data brokers.</p>
            </section>

            <section id="security">
                <h2>6. Data Security</h2>
                <div class="callout">
                    <p>All connections use HTTPS/TLS. Passwords are hashed with bcrypt. Production databases are access-controlled and protected by multi-factor authentication. Inverter telemetry is signed at the device level to prevent tampering.</p>
                </div>
                <p>While we apply industry-standard safeguards, no system is 100% secure. Please report suspected breaches to <a href="mailto:support@indexinformatics.com">support@indexinformatics.com</a>.</p>
            </section>

            <section id="retention">
                <h2>7. Data Retention</h2>
                <ul>
                    <li><strong>Account data:</strong> while your account is active.</li>
                    <li><strong>Plant production history:</strong> kept indefinitely to provide year-on-year comparison and warranty support.</li>
                    <li><strong>Login &amp; audit logs:</strong> retained for up to 24 months.</li>
                    <li><strong>Deleted accounts:</strong> personal identifiers removed from active systems within 30 days of confirmed deletion. Aggregated, anonymised plant data may be retained.</li>
                </ul>
            </section>

            <section id="rights">
                <h2>8. Your Rights</h2>
                <ul>
                    <li><strong>Access</strong> the data we hold about you.</li>
                    <li><strong>Correct</strong> inaccurate information through your profile or by contacting support.</li>
                    <li><strong>Delete your account</strong> — visit <a href="/delete-account">indexinformatics.in/delete-account</a>. We verify by OTP and remove your personal data within 30 days.</li>
                    <li><strong>Export</strong> your plant production data on request.</li>
                    <li><strong>Lodge a complaint</strong> with the relevant data-protection authority.</li>
                </ul>
            </section>

            <section id="cookies">
                <h2>9. Cookies &amp; Local Storage</h2>
                <p>The Index Cloud web dashboard uses essential cookies and browser local-storage to keep you signed in and remember your preferences (theme, last-viewed plant). We do not use third-party advertising cookies.</p>
            </section>

            <section id="children">
                <h2>10. Children's Privacy</h2>
                <p>Index Cloud is intended for adults aged 18 and over. We do not knowingly collect data from minors.</p>
            </section>

            <section id="changes">
                <h2>11. Changes to This Policy</h2>
                <p>We may update this Policy. Material changes will be announced in the app or via email. The "Effective" date at the top reflects the latest revision.</p>
            </section>

            <section id="contact">
                <h2>12. Contact Us</h2>
                <div class="callout">
                    <p><strong>Index Informatics Systems Pvt. Ltd.</strong><br>
                    📧 <a href="mailto:support@indexinformatics.com">support@indexinformatics.com</a><br>
                    📞 <a href="tel:+918086688188">+91-8086688188</a><br>
                    🌐 <a href="https://indexinformatics.in">indexinformatics.in</a></p>
                </div>
            </section>

        </article>
    </div>
</div>

<footer class="footer">
    © <?= date('Y') ?> Index Informatics Systems Pvt. Ltd. · <a href="/terms">Terms &amp; Conditions</a> · <a href="/privacy-care">Index Care Privacy</a>
</footer>

</body>
</html>
