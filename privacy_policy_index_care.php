<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Privacy Policy — Index Care</title>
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
        .info-box {
            background: #FFF0F0; border-left: 4px solid var(--primary);
            padding: 20px 24px; border-radius: var(--radius-sm); margin: 20px 0;
        }
        .info-box p { color: var(--text); margin:0; }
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
            <h1>Privacy Policy</h1>
            <p>How we collect, use, and protect your information in the Index Care service app.</p>
            <div class="hero-meta">
                <span>Effective: May 10, 2026</span>
            </div>
        </div>
    </div>

    <div class="wrapper">
        <div class="content-card">
            <p>This Privacy Policy applies specifically to the <strong>Index Care</strong> mobile application developed by <strong>Index Informatics Systems Pvt. Ltd.</strong></p>

            <h2>1) Information We Collect</h2>
            <p>Index Care is a service and warranty management application. We may collect the following information:</p>
            <ul>
                <li><strong>User details:</strong> name, phone number, email address</li>
                <li><strong>Device information:</strong> device ID, OS version, app version</li>
                <li><strong>Location data:</strong> only when required for service tracking or technician allocation</li>
                <li><strong>Service-related data:</strong> complaints, service requests, warranty details</li>
                <li><strong>Uploaded images or documents:</strong> for service verification purposes</li>
            </ul>

            <h2>2) How We Use Information</h2>
            <p>The collected data is used for:</p>
            <ul>
                <li>Assigning service personnel and managing service requests</li>
                <li>Tracking technician routes and optimizing service delivery</li>
                <li>Verifying warranty claims and service history</li>
                <li>Sending OTPs for login and authentication</li>
                <li>Improving app performance and user experience</li>
            </ul>

            <h2>3) Location Usage</h2>
            <p>Location data may be used to:</p>
            <ul>
                <li>Identify nearby service personnel</li>
                <li>Optimize route tracking through roads (not straight-line mapping)</li>
                <li>Improve assignment efficiency</li>
            </ul>
            <div class="info-box">
                <p><strong>Location access is only used when necessary and with explicit user permission.</strong></p>
            </div>

            <h2>4) Data Sharing</h2>
            <p>We do not sell or rent user data. Data may be shared only with:</p>
            <ul>
                <li>Authorized service personnel and contractors</li>
                <li>Internal teams for service management</li>
                <li>Government authorities if required by law</li>
            </ul>

            <h2>5) Data Security</h2>
            <p>We implement appropriate technical and organizational measures to protect user data. However, no system is completely secure, and we cannot guarantee absolute security.</p>

            <h2>6) Data Retention</h2>
            <p>User data is retained only as long as necessary for service operations, legal compliance, and warranty tracking.</p>

            <h2>7) User Rights</h2>
            <p>Users may:</p>
            <ul>
                <li>Request access to their data</li>
                <li>Request correction or deletion of data</li>
                <li>Withdraw consent where applicable</li>
            </ul>
            <p>Requests can be made through official company contact channels.</p>

            <h2>8) Third-Party Services</h2>
            <p>The app may use third-party services such as:</p>
            <ul>
                <li>Authentication services (OTP providers)</li>
                <li>Mapping services (for route tracking)</li>
            </ul>
            <p>These services may collect data as per their own privacy policies.</p>

            <h2>9) Changes to This Policy</h2>
            <p>We may update this section from time to time. Users are advised to review it periodically.</p>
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
