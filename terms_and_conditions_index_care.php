<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Terms & Conditions — Index Care</title>
    <style>
        :root {
            --primary: #FF6B6B;
            --primary-dark: #E05353;
            --bg: #f8f9fc;
            --surface: #ffffff;
            --text: #1a1d2e;
            --text-light: #5e6278;
            --border: #e8eaf2;
            --shadow-lg: 0 8px 32px rgba(255,107,107,0.10);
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
            background: linear-gradient(135deg, #1a1d2e 0%, #2d2f45 50%, #FF6B6B 100%);
            color:#fff;
            padding: 80px 20px 60px;
            text-align:center;
            position:relative;
            overflow:hidden;
        }
        .hero::before {
            content:''; position:absolute; top:-50%; left:-50%;
            width:200%; height:200%;
            background: radial-gradient(circle, rgba(255,107,107,0.15) 0%, transparent 60%);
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
            <div class="hero-badge">Index Care</div>
            <h1>Terms & Conditions</h1>
            <p>Rules and guidelines for using the Index Care service platform.</p>
            <div class="hero-meta">
                <span>Effective: May 10, 2026</span>
            </div>
        </div>
    </div>

    <div class="wrapper">
        <div class="content-card">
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
            <p>Our <a href="privacy_policy_index_care.php">Privacy Policy</a> explains how we collect and use data and is incorporated into these Terms. By using the App, you agree to the Privacy Policy.</p>
        </div>

        <div class="contact-bar">
            <h3>Contact Us</h3>
            <p>Index Informatics Systems Pvt. Ltd.<br>
            HIG-25, Panampilly Nagar, Ernakulam, Kerala, India — 682036<br>
            Email: <a href="mailto:support@indexinformatics.com">support@indexinformatics.com</a> &nbsp;|&nbsp; Phone: +91-8086688188<br>
            Website: <a href="https://indexinformatics.in">indexinformatics.in</a></p>
            <a href="#" class="top-link" onclick="window.scrollTo({top:0,behavior:'smooth'});return false;">Back to Top</a>
        </div>
    </div>
</body>
</html>
