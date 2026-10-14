<?php
// Canonical 301 redirect if accessed directly with .php
if (strpos($_SERVER['REQUEST_URI'] ?? '', '.php') !== false) {
    header("Location: /privacy-policy", true, 301);
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Privacy Policies — Index Informatics</title>
    <meta name="description" content="Choose the privacy policy for the Index Informatics product you use — Index Cloud (solar monitoring) or Index Care (service management).">
    <style>
        :root {
            --bg: #0B0F1A;
            --bg-2: #131826;
            --surface: rgba(255,255,255,0.04);
            --border: rgba(255,255,255,0.10);
            --text: #F1F5F9;
            --text-light: #94A3B8;
            --cloud: #6C63FF;
            --cloud-2: #22D3EE;
            --care: #FF6B6B;
            --care-2: #FF9F43;
        }
        * { margin:0; padding:0; box-sizing:border-box; }
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background:
                radial-gradient(circle at 15% 20%, rgba(108,99,255,0.20), transparent 45%),
                radial-gradient(circle at 85% 80%, rgba(255,107,107,0.18), transparent 45%),
                var(--bg);
            color: var(--text);
            min-height: 100vh;
            line-height: 1.6;
            overflow-x: hidden;
        }
        .container {
            max-width: 1100px; margin: 0 auto;
            padding: 60px 24px;
        }
        .header { text-align:center; margin-bottom: 60px; }
        .badge {
            display:inline-block;
            background: rgba(255,255,255,0.06);
            border:1px solid var(--border);
            padding: 6px 16px; border-radius:30px;
            font-size:12px; letter-spacing:1px; font-weight:600;
            color: var(--text-light);
            text-transform: uppercase;
        }
        h1 {
            font-size: 56px; font-weight: 800;
            margin: 20px 0 14px; letter-spacing: -1.5px;
            line-height:1.1;
        }
        h1 .grad {
            background: linear-gradient(135deg, var(--cloud) 0%, var(--care) 100%);
            -webkit-background-clip: text; background-clip: text;
            color: transparent;
        }
        .sub {
            font-size: 17px; color: var(--text-light);
            max-width: 620px; margin: 0 auto;
        }
        @media (max-width:600px) { h1 { font-size: 38px; } }

        .cards {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 28px;
            margin-bottom: 60px;
        }
        @media (max-width: 800px) { .cards { grid-template-columns: 1fr; } }

        .card {
            position: relative;
            background: var(--surface);
            backdrop-filter: blur(20px);
            border: 1px solid var(--border);
            border-radius: 24px;
            padding: 36px 34px;
            text-decoration: none;
            color: inherit;
            transition: all 0.35s cubic-bezier(0.4, 0, 0.2, 1);
            overflow: hidden;
            display: block;
        }
        .card::before {
            content: '';
            position: absolute; inset: 0;
            border-radius: 24px;
            padding: 1px;
            background: linear-gradient(135deg, transparent, transparent);
            -webkit-mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
            -webkit-mask-composite: xor;
            mask-composite: exclude;
            opacity: 0;
            transition: opacity 0.35s;
        }
        .card:hover { transform: translateY(-6px); }
        .card-cloud:hover { box-shadow: 0 30px 60px rgba(108,99,255,0.30); border-color: rgba(108,99,255,0.40); }
        .card-care:hover  { box-shadow: 0 30px 60px rgba(255,107,107,0.30); border-color: rgba(255,107,107,0.40); }

        .card-icon {
            width: 64px; height: 64px;
            border-radius: 18px;
            display: inline-flex; align-items:center; justify-content:center;
            font-size: 32px;
            margin-bottom: 22px;
        }
        .card-cloud .card-icon {
            background: linear-gradient(135deg, var(--cloud), var(--cloud-2));
            box-shadow: 0 12px 30px rgba(108,99,255,0.35);
        }
        .card-care .card-icon {
            background: linear-gradient(135deg, var(--care), var(--care-2));
            box-shadow: 0 12px 30px rgba(255,107,107,0.35);
        }

        .card h2 {
            font-size: 26px; font-weight: 700;
            margin-bottom: 8px;
        }
        .card-tag {
            display:inline-block;
            font-size: 11px; font-weight:700;
            letter-spacing: 1.5px; text-transform: uppercase;
            padding: 3px 10px; border-radius: 6px;
            margin-bottom: 16px;
        }
        .card-cloud .card-tag { background: rgba(108,99,255,0.15); color: var(--cloud-2); }
        .card-care .card-tag  { background: rgba(255,107,107,0.15); color: var(--care-2); }

        .card p { color: var(--text-light); font-size:14.5px; margin-bottom: 20px; }

        .features {
            list-style: none; margin: 0 0 24px;
        }
        .features li {
            display: flex; align-items: flex-start; gap: 10px;
            font-size: 13.5px; color: var(--text-light);
            padding: 6px 0;
        }
        .check {
            flex-shrink: 0;
            width:18px; height:18px; border-radius: 50%;
            display:inline-flex; align-items:center; justify-content:center;
            font-size:11px; color:#fff; font-weight:700;
        }
        .card-cloud .check { background: var(--cloud); }
        .card-care .check  { background: var(--care); }

        .cta {
            display: inline-flex; align-items: center; gap: 8px;
            padding: 11px 22px; border-radius: 30px;
            font-weight: 600; font-size: 14px;
            transition: all 0.2s;
        }
        .card-cloud .cta {
            background: linear-gradient(135deg, var(--cloud), var(--cloud-2));
            color: #fff;
        }
        .card-care .cta {
            background: linear-gradient(135deg, var(--care), var(--care-2));
            color: #fff;
        }
        .card:hover .cta { transform: translateX(4px); }

        .footer-section {
            text-align: center;
            padding: 40px 20px 0;
            border-top: 1px solid var(--border);
        }
        .footer-section h3 {
            font-size: 15px; color: var(--text);
            font-weight: 600; margin-bottom: 12px;
        }
        .footer-section p { color: var(--text-light); font-size: 14px; margin-bottom: 12px; }
        .footer-section a { color: var(--cloud-2); text-decoration: none; }
        .footer-section a:hover { text-decoration: underline; }
        .links {
            display:flex; justify-content:center; gap: 24px; flex-wrap: wrap;
            margin-top: 16px; font-size: 13px;
        }
        .footer-meta {
            text-align:center; padding: 30px 20px 50px;
            font-size: 12px; color: var(--text-light);
        }
    </style>
</head>
<body>

<div class="container">

    <div class="header">
        <span class="badge">Privacy Policies</span>
        <h1>Choose your <span class="grad">product</span>.</h1>
        <p class="sub">Index Informatics offers two distinct products with separate privacy policies. Pick the one that matches the app you're using.</p>
    </div>

    <div class="cards">

        <a href="/privacy_policy_index_cloud" class="card card-cloud">
            <div class="card-icon">☁️</div>
            <span class="card-tag">Solar Monitoring</span>
            <h2>Index Cloud</h2>
            <p>Real-time solar plant monitoring for customers, dealers, and manufacturers.</p>
            <ul class="features">
                <li><span class="check">✓</span> Account &amp; plant configuration</li>
                <li><span class="check">✓</span> Inverter telemetry &amp; analytics</li>
                <li><span class="check">✓</span> Dealer / manufacturer dashboards</li>
                <li><span class="check">✗</span> No GPS location collected (app)</li>
            </ul>
            <span class="cta">Read Index Cloud Policy →</span>
        </a>

        <a href="/privacy-care" class="card card-care">
            <div class="card-icon">🛡️</div>
            <span class="card-tag">Service Management</span>
            <h2>Index Care</h2>
            <p>Complaint tracking, warranty, field-visit, and sales-activity management for service teams.</p>
            <ul class="features">
                <li><span class="check">✓</span> Service complaints &amp; warranties</li>
                <li><span class="check">✓</span> Foreground &amp; background <strong>location</strong></li>
                <li><span class="check">✓</span> Field-visit &amp; sales-activity logs</li>
                <li><span class="check">✓</span> Photos / invoices / receipts</li>
            </ul>
            <span class="cta">Read Index Care Policy →</span>
        </a>

    </div>

    <div class="footer-section">
        <h3>Not sure which one applies to you?</h3>
        <p>If your app icon is the solar-panel logo and you monitor plant production, choose <strong>Index Cloud</strong>.<br>If your app icon is the service-care logo and you log complaints or field visits, choose <strong>Index Care</strong>.</p>
        <div class="links">
            <a href="/terms">Terms &amp; Conditions</a>
            <a href="/delete-account">Delete Account</a>
            <a href="mailto:support@indexinformatics.com">Contact Support</a>
        </div>
    </div>

</div>

<div class="footer-meta">
    © <?= date('Y') ?> Index Informatics Systems Pvt. Ltd. · support@indexinformatics.com · +91-8086688188
</div>

</body>
</html>
