<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Terms & Conditions — Index Cloud</title>
    <style>
        :root {
            --primary: #6C63FF;
            --primary-dark: #5a52e0;
            --bg: #f8f9fc;
            --surface: #ffffff;
            --text: #1a1d2e;
            --text-light: #5e6278;
            --border: #e8eaf2;
            --shadow-lg: 0 8px 32px rgba(31,38,135,0.10);
            --radius: 16px;
            --radius-sm: 10px;
        }
        * { margin:0; padding:0; box-sizing:border-box; }
        html { scroll-behavior:smooth; }
        body {
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            background: var(--bg);
            color: var(--text);
            line-height:1.7;
            font-size:15px;
        }
        .hero {
            background: linear-gradient(135deg, #1a1d2e 0%, #2d2f45 50%, #6C63FF 100%);
            color:#fff;
            padding: 80px 20px 60px;
            text-align:center;
            position:relative;
            overflow:hidden;
        }
        .hero::before {
            content:''; position:absolute; top:-50%; left:-50%;
            width:200%; height:200%;
            background: radial-gradient(circle, rgba(108,99,255,0.15) 0%, transparent 60%);
            animation: pulse 6s ease-in-out infinite;
        }
        @keyframes pulse { 0%,100%{transform:scale(1)} 50%{transform:scale(1.1)} }
        .hero-inner { position:relative; z-index:1; max-width:800px; margin:0 auto; }
        .hero-badge {
            display:inline-block; background: rgba(255,255,255,0.12);
            border:1px solid rgba(255,255,255,0.2); padding: 6px 16px;
            border-radius: 30px; font-size:12px; font-weight:600;
            text-transform:uppercase; letter-spacing:1px; margin-bottom:20px;
        }
        .hero h1 { font-size:42px; font-weight:800; margin-bottom:12px; letter-spacing:-0.5px; }
        .hero p { font-size:16px; opacity:0.85; max-width:500px; margin:0 auto; }
        .hero-meta { display:flex; justify-content:center; gap:24px; margin-top:28px; font-size:13px; opacity:0.7; flex-wrap:wrap; }
        .wrapper { max-width:900px; margin:0 auto; padding:40px 20px; }
        .content-card {
            background: var(--surface); border-radius: var(--radius);
            box-shadow: var(--shadow-lg); padding: 48px; margin-bottom: 24px;
        }
        h2 { font-size:22px; font-weight:700; color: var(--text); margin: 40px 0 16px; padding-bottom:12px; border-bottom: 2px solid var(--primary); display:inline-block; }
        h3 { font-size:17px; font-weight:700; color: var(--primary); margin: 32px 0 12px; }
        p { margin-bottom:12px; color: var(--text-light); }
        strong { color: var(--text); }
        ul { padding-left:20px; margin:12px 0; }
        li { margin-bottom:8px; color: var(--text-light); }
        a { color: var(--primary); text-decoration:none; font-weight:500; }
        a:hover { text-decoration:underline; }
        .warning-box {
            background: #FFF5F5; border-left: 4px solid #E53E3E;
            padding: 20px 24px; border-radius: var(--radius-sm); margin: 20px 0;
        }
        .warning-box p { color: var(--text); margin:0; }
        .contact-bar {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color:#fff; border-radius: var(--radius); padding: 40px;
            text-align:center; margin-top: 20px;
        }
        .contact-bar h3 { color:#fff; margin-top:0; }
        .contact-bar p { color:rgba(255,255,255,0.9); }
        .contact-bar a { color:#fff; text-decoration:underline; }
        .top-link {
            display:inline-block; margin-top:30px; padding: 10px 20px;
            background: var(--surface); border: 1px solid var(--border);
            border-radius: var(--radius-sm); font-size:13px; font-weight:600; color: var(--primary);
        }
        @media (max-width: 640px) {
            .hero { padding: 50px 20px 40px; }
            .hero h1 { font-size: 28px; }
            .content-card { padding: 28px; }
        }
    </style>
</head>
<body>
    <div class="hero">
        <div class="hero-inner">
            <div class="hero-badge">Index Cloud</div>
            <h1>Terms & Conditions</h1>
            <p>Rules and guidelines for using the Index Cloud platform.</p>
            <div class="hero-meta">
                <span>Last updated: October 28, 2025</span>
                <span>Effective: October 28, 2025</span>
            </div>
        </div>
    </div>

    <div class="wrapper">
        <div class="content-card">
            <p>These Terms of Service ("Terms") govern your use of the Index Cloud mobile and web applications ("Services") provided by <strong>Index Informatics Systems Pvt. Ltd.</strong> ("Index", "we", "us"). By creating an account or using the Services, you agree to these Terms.</p>

            <h2>1) Who May Use the Services</h2>
            <ul>
                <li>You must be <strong>14 years or older</strong>. If you are 14–17, you represent you have parental/guardian consent as required by law.</li>
                <li>You must <strong>reside in India</strong>. The Services are currently offered for India only.</li>
            </ul>

            <h2>2) Your Account</h2>
            <ul>
                <li>Provide accurate information and keep it updated.</li>
                <li>Keep your credentials confidential; you are responsible for activity under your account.</li>
                <li>We may refuse, suspend, or terminate accounts that violate these Terms or law.</li>
            </ul>

            <h2>3) The Services</h2>
            <p>Index Cloud displays solar system telemetry by connecting your system to your Wi-Fi and our servers.</p>
            <ul>
                <li>Features may include plant creation, device onboarding, telemetry visualization, alerts (offline, faults), and optional location mapping.</li>
                <li>We may modify or discontinue features, or perform maintenance, at any time.</li>
            </ul>

            <h2>4) Permissions & Devices</h2>
            <ul>
                <li>Some features need optional permissions (location, camera, storage, notifications). The app functions without optional permissions, but related features may not work.</li>
                <li>You are responsible for the safety and configuration of your on-premise devices and Wi-Fi. Index does not control your inverter or electrical installation.</li>
            </ul>

            <h2>5) Plant Sharing</h2>
            <p>You can invite others (e.g., installers) to view plant data. You are responsible for whom you share with and what you share (including optional location). You can revoke access at any time.</p>

            <h2>6) Acceptable Use</h2>
            <p>You agree not to:</p>
            <ul>
                <li>Access or use the Services in a way that harms, interferes, or overloads our infrastructure;</li>
                <li>Bypass security, probe or scan systems, or attempt unauthorized access;</li>
                <li>Misuse the Services to violate law, infringe IP rights, or invade privacy;</li>
                <li>Upload malware, harmful code, or content you lack rights to;</li>
                <li>Use the Services to provide competing services without permission.</li>
            </ul>
            <p>We may investigate violations and cooperate with law enforcement.</p>

            <h2>7) Content & IP</h2>
            <p><strong>Your Content.</strong> You retain rights to content you upload (e.g., photos, plant names). You grant Index a non-exclusive, royalty-free license to use, host, store, reproduce, and display Your Content solely to operate and improve the Services.</p>
            <p><strong>Index IP.</strong> The Services, software, and documentation are owned by Index and licensed to you. All rights not expressly granted are reserved.</p>

            <h2>8) Third-Party Services</h2>
            <p>Maps are provided by Google and Apple (per their terms). We are not responsible for third-party content, availability, or accuracy.</p>

            <h2>9) Privacy</h2>
            <p>Our <a href="privacy_policy.php">Privacy Policy</a> explains how we collect and use data and is incorporated into these Terms. By using the Services, you agree to the Privacy Policy.</p>

            <h2>10) Service Availability & Changes</h2>
            <p>The Services are provided on a best-effort basis. We do not guarantee uninterrupted or error-free operation or data accuracy.</p>
            <p>We may change or discontinue features; where changes are material, we will provide notice.</p>

            <h2>11) Disclaimers</h2>
            <div class="warning-box">
                <p>THE SERVICES ARE PROVIDED "AS IS" AND "AS AVAILABLE". TO THE MAXIMUM EXTENT PERMITTED BY APPLICABLE LAW, WE DISCLAIM ALL WARRANTIES, EXPRESS OR IMPLIED, INCLUDING MERCHANTABILITY, FITNESS FOR A PARTICULAR PURPOSE, AND NON-INFRINGEMENT.</p>
            </div>
            <p>Telemetry and status data may be delayed or unavailable due to device connectivity, third-party networks, or maintenance.</p>

            <h2>12) Problems & Support</h2>
            <p>If you experience any issue with the Services, please contact us so we can help resolve it:</p>
            <ul>
                <li>Email: <a href="mailto:support@indexinformatics.com">support@indexinformatics.com</a></li>
                <li>Phone: +91-8086688188</li>
                <li>In-app: Support / Feedback</li>
                <li>Address: HIG-25, Panampilly Nagar, Ernakulam, Kerala, India — 682036</li>
            </ul>
            <p>We will work with you in good faith to address and resolve concerns. This section replaces any compensation, indemnity, or court/jurisdiction provisions.</p>

            <h2>13) Termination</h2>
            <ul>
                <li>You may stop using the Services at any time and may delete your account in-app (where available) or via support.</li>
                <li>We may suspend or terminate your access for violations of these Terms, legal requirements, security risks, or extended inactivity.</li>
                <li>Upon termination, your license ends and your access stops. Our data deletion timelines are described in the Privacy Policy.</li>
            </ul>

            <h2>14) Changes to These Terms</h2>
            <p>We may update these Terms from time to time. We will notify you in-app, by email, or via website banner. Continued use after the effective date constitutes acceptance of the updated Terms.</p>
        </div>

        <div class="contact-bar">
            <h3>Contact Us</h3>
            <p>Index Informatics Systems Pvt. Ltd.<br>
            HIG-25, Panampilly Nagar, Ernakulam, Kerala, India — 682036<br>
            Email: <a href="mailto:support@indexinformatics.com">support@indexinformatics.com</a> &nbsp;|&nbsp; Phone: +91-8086688188<br>
            In-app: Support / Feedback</p>
            <a href="#" class="top-link" onclick="window.scrollTo({top:0,behavior:'smooth'});return false;">Back to Top</a>
        </div>
    </div>
</body>
</html>