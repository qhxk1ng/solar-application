<?php
// Canonical 301 redirect if accessed directly with .php
if (strpos($_SERVER['REQUEST_URI'] ?? '', '.php') !== false) {
    header("Location: /terms", true, 301);
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Terms & Conditions — Index Informatics</title>
    <style>
        :root {
            --cloud: #6C63FF;
            --cloud-dark: #5a52e0;
            --care: #FF6B6B;
            --care-dark: #E05353;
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

        /* Tabs */
        .tab-bar {
            display:flex; justify-content:center; gap:12px;
            padding: 30px 20px 0; max-width:900px; margin:0 auto;
        }
        .tab-btn {
            padding: 12px 28px; border-radius: 30px; border: 2px solid var(--border);
            background: var(--surface); font-size:14px; font-weight:600;
            cursor:pointer; transition: all 0.2s; color: var(--text-light);
        }
        .tab-btn.active.cloud { background: var(--cloud); color:#fff; border-color: var(--cloud); }
        .tab-btn.active.care { background: var(--care); color:#fff; border-color: var(--care); }
        .tab-btn:hover:not(.active) { border-color: var(--cloud); color: var(--cloud); }

        .wrapper { max-width:900px; margin:0 auto; padding:30px 20px 40px; }
        .content-card {
            background: var(--surface); border-radius: var(--radius);
            box-shadow: var(--shadow-lg); padding: 48px; margin-bottom: 24px;
        }
        .tab-content { display:none; }
        .tab-content.active { display:block; animation: fadeIn 0.3s ease; }
        @keyframes fadeIn { from{opacity:0;transform:translateY(8px)} to{opacity:1;transform:translateY(0)} }

        h2 { font-size:22px; font-weight:700; color: var(--text); margin: 40px 0 16px; padding-bottom:12px; border-bottom: 2px solid var(--cloud); display:inline-block; }
        .care-section h2 { border-bottom-color: var(--care); }
        h3 { font-size:17px; font-weight:700; color: var(--cloud); margin: 32px 0 12px; }
        .care-section h3 { color: var(--care); }
        p { margin-bottom:12px; color: var(--text-light); }
        strong { color: var(--text); }
        ul { padding-left:20px; margin:12px 0; }
        li { margin-bottom:8px; color: var(--text-light); }
        a { color: var(--cloud); text-decoration:none; font-weight:500; }
        a:hover { text-decoration:underline; }
        .warning-box {
            background: #FFF5F5; border-left: 4px solid #E53E3E;
            padding: 20px 24px; border-radius: var(--radius-sm); margin: 20px 0;
        }
        .warning-box p { color: var(--text); margin:0; }
        .contact-bar {
            background: linear-gradient(135deg, var(--cloud), var(--cloud-dark));
            color:#fff; border-radius: var(--radius); padding: 40px;
            text-align:center; margin-top: 20px;
        }
        .contact-bar h3 { color:#fff; margin-top:0; }
        .contact-bar p { color:rgba(255,255,255,0.9); }
        .contact-bar a { color:#fff; text-decoration:underline; }
        .top-link {
            display:inline-block; margin-top:30px; padding: 10px 20px;
            background: var(--surface); border: 1px solid var(--border);
            border-radius: var(--radius-sm); font-size:13px; font-weight:600; color: var(--cloud);
        }
        @media (max-width: 640px) {
            .hero { padding: 50px 20px 40px; }
            .hero h1 { font-size: 28px; }
            .content-card { padding: 28px; }
            .tab-bar { flex-direction:column; align-items:center; }
        }
    </style>
</head>
<body>
    <div class="hero">
        <div class="hero-inner">
            <div class="hero-badge">Index Informatics</div>
            <h1>Terms & Conditions</h1>
            <p>Rules and guidelines for using our platforms. Select an app below.</p>
            <div class="hero-meta">
                <span>Last updated: October 28, 2025</span>
                <span>Effective: October 28, 2025</span>
            </div>
        </div>
    </div>

    <div class="tab-bar">
        <button class="tab-btn cloud active" onclick="switchTab('cloud')">Index Cloud</button>
        <button class="tab-btn care" onclick="switchTab('care')">Index Care</button>
    </div>

    <div class="wrapper">
        <div class="content-card">
            <!-- INDEX CLOUD -->
            <div id="cloud" class="tab-content active">
                <p>These Terms of Service ("Terms") govern your use of the <strong>Index Cloud</strong> mobile and web applications ("Services") provided by <strong>Index Informatics Systems Pvt. Ltd.</strong> ("Index", "we", "us"). By creating an account or using the Services, you agree to these Terms.</p>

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
                <p>Our <a href="/privacy">Privacy Policy</a> explains how we collect and use data and is incorporated into these Terms. By using the Services, you agree to the Privacy Policy.</p>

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

            <!-- INDEX CARE -->
            <div id="care" class="tab-content care-section">
                <p>These Terms and Conditions apply specifically to the use of the <strong>Index Care</strong> mobile application provided by <strong>Index Informatics Systems Pvt. Ltd.</strong></p>

                <h2>1) Acceptance of Terms</h2>
                <p>By using the Index Care app, you agree to comply with these terms and all applicable laws and regulations.</p>

                <h2>2) Service Nature</h2>
                <p>Index Care is a platform for:</p>
                <ul>
                    <li>Managing service requests</li>
                    <li>Assigning technicians</li>
                    <li>Tracking service progress</li>
                    <li>Managing warranty and support</li>
                </ul>
                <div class="warning-box">
                    <p><strong>The company does not guarantee uninterrupted or error-free service.</strong></p>
                </div>

                <h2>3) User Responsibilities</h2>
                <p>Users agree to:</p>
                <ul>
                    <li>Provide accurate and complete information</li>
                    <li>Not misuse the app for fraudulent or illegal activities</li>
                    <li>Maintain confidentiality of login credentials</li>
                </ul>

                <h2>4) Technician Assignment</h2>
                <ul>
                    <li>Service personnel are assigned based on availability and proximity</li>
                    <li>Displayed distances may be based on dynamic location tracking rather than registered address</li>
                    <li>Routes are calculated based on road mapping systems</li>
                </ul>

                <h2>5) Limitation of Liability</h2>
                <p>Index Informatics Systems Pvt. Ltd. is not liable for:</p>
                <ul>
                    <li>Delays in service due to external factors</li>
                    <li>Incorrect data entered by users</li>
                    <li>Any indirect or consequential damages</li>
                </ul>

                <h2>6) Warranty and Service</h2>
                <ul>
                    <li>Warranty claims are subject to verification</li>
                    <li>Final decisions on service eligibility rest with the company</li>
                    <li>Third-party components (if any) follow their respective OEM policies</li>
                </ul>

                <h2>7) App Usage Restrictions</h2>
                <p>Users must not:</p>
                <ul>
                    <li>Reverse engineer or modify the app</li>
                    <li>Attempt unauthorized access</li>
                    <li>Use the app for unintended purposes</li>
                </ul>

                <h2>8) Termination</h2>
                <p>We reserve the right to suspend or terminate access to the app in case of:</p>
                <ul>
                    <li>Violation of terms</li>
                    <li>Suspicious or fraudulent activity</li>
                </ul>

                <h2>9) Modifications</h2>
                <p>We may modify these terms at any time. Continued use of the app constitutes acceptance of updated terms.</p>

                <h2>10) Governing Law</h2>
                <p>These terms are governed by the laws of India, and jurisdiction shall lie within applicable courts.</p>

                <h2>11) Privacy</h2>
                <p>Our <a href="/privacy">Privacy Policy</a> explains how we collect and use data and is incorporated into these Terms. By using the App, you agree to the Privacy Policy.</p>
            </div>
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

    <script>
        function switchTab(app) {
            document.querySelectorAll('.tab-content').forEach(el => el.classList.remove('active'));
            document.querySelectorAll('.tab-btn').forEach(el => el.classList.remove('active','cloud','care'));
            document.getElementById(app).classList.add('active');
            const btn = document.querySelector('.tab-btn.' + app);
            btn.classList.add('active', app);
            window.scrollTo({top:0,behavior:'smooth'});
        }
    </script>
</body>
</html>