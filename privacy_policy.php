<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Privacy Policy — Index Informatics</title>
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
        .info-box {
            background: #f0f2ff; border-left: 4px solid var(--cloud);
            padding: 20px 24px; border-radius: var(--radius-sm); margin: 20px 0;
        }
        .care-section .info-box { background: #FFF0F0; border-left-color: var(--care); }
        .info-box p { color: var(--text); margin:0; }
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
            <h1>Privacy Policy</h1>
            <p>Your data, your control. Select an app below to view its privacy policy.</p>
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
                <p>This section explains how <strong>Index Informatics Systems Pvt. Ltd.</strong> collects, uses, shares, and protects personal information when you use the <strong>Index Cloud</strong> mobile apps (Android/iOS) and web app. This applies to users in India only.</p>

                <h2>1) Who We Are</h2>
                <p><strong>Entity:</strong> Index Informatics Systems Pvt. Ltd.</p>
                <p><strong>Registered address:</strong> HIG-25, Panampilly Nagar, Ernakulam, Kerala, India, 682036</p>
                <p><strong>Support / Privacy email:</strong> <a href="mailto:support@indexinformatics.com">support@indexinformatics.com</a></p>
                <p><strong>Phone:</strong> +91-8086688188</p>
                <p><strong>Data Protection Officer (DPO):</strong> Abraham Benny — <a href="mailto:abrahambennyy@gmail.com">abrahambennyy@gmail.com</a></p>

                <h2>2) What We Do</h2>
                <p>Index Cloud lets residential owners, installers/partners, and enterprises view solar system production remotely by connecting the system to Wi-Fi.</p>

                <h2>3) The Data We Collect</h2>
                <h3>3.1 Account & Profile</h3>
                <ul>
                    <li><strong>Mandatory:</strong> phone number, email (for registration, authentication, and problem notifications)</li>
                    <li><strong>Optional:</strong> installer/dealer code (to manage multiple sites), address & country/region, language</li>
                    <li><strong>Identifiers created by us:</strong> app account ID</li>
                </ul>
                <h3>3.2 Device, App, and Network</h3>
                <ul>
                    <li><strong>Collected:</strong> IP address (deleted after session), time zone, OS version, device model, browser/app info</li>
                    <li><strong>Wi-Fi context:</strong> SSID/BSSID/MAC (where available), Wi-Fi status and signal strength, to confirm the system is online and transmitting data accurately</li>
                    <li><strong>Crash & performance logs:</strong> collected to improve stability (optional in settings)</li>
                    <li><strong>Not collected:</strong> hardware advertising IDs (OAID/IDFA), other virtual IDs unless we introduce them later (we currently do not use them)</li>
                </ul>
                <h3>3.3 Location & Maps</h3>
                <ul>
                    <li><strong>Precise location:</strong> only if you opt in (e.g., for plant creation or navigation)</li>
                    <li><strong>Map providers:</strong> Google Maps and Apple Maps</li>
                </ul>
                <h3>3.4 Energy / Plant Data</h3>
                <p>When the system is online via Wi-Fi:</p>
                <ul>
                    <li>Plant name/type/location, installed capacity</li>
                    <li>Inverter/meter telemetry: real-time power, generation/consumption, battery charge/discharge, import/export kWh</li>
                    <li>Fault codes, events, timestamps</li>
                    <li>Device serial numbers and model details</li>
                </ul>
                <h3>3.5 Clipboard & OTP</h3>
                <p><strong>Clipboard/OTP read:</strong> only for one-time passwords during registration/login; handled on-device and not stored.</p>
                <h3>3.6 Children</h3>
                <p><strong>Minimum age:</strong> 14+. If we become aware that a child under 14 used the Services without required consent, we'll delete associated data.</p>

                <h2>4) Why We Use Your Data</h2>
                <ul>
                    <li>Provide and operate the Services (account creation, telemetry display, remote viewing) — contract necessity</li>
                    <li>Keep services secure (login records, fraud/abuse prevention) — legitimate interests; legal obligations</li>
                    <li>Troubleshoot and improve (crash/performance logs) — consent/legitimate interests</li>
                    <li>Send service notifications (device offline, faults) — contract necessity/legitimate interests; you can opt out of notifications</li>
                    <li>Show maps/navigation — consent (location; you can opt out)</li>
                    <li>Customer support & communications — contract necessity/legitimate interests</li>
                </ul>
                <div class="info-box">
                    <p><strong>We do not run ads and do not sell personal data.</strong></p>
                </div>

                <h2>5) Permissions We Request (Mobile)</h2>
                <ul>
                    <li><strong>Location:</strong> create plant, navigation — optional, can be disabled</li>
                    <li><strong>Camera:</strong> scan QR codes / add photos — optional (you can enter serial numbers manually)</li>
                    <li><strong>Photos/Media/Storage:</strong> firmware/log downloads, avatar upload — basic app necessity</li>
                    <li><strong>WLAN / Nearby devices:</strong> connect system to Wi-Fi for remote view — required for that feature</li>
                    <li><strong>Notifications:</strong> alerts for offline devices/faults/parameter changes — optional</li>
                    <li><strong>Bluetooth / Phone/Call / Auto-start/background:</strong> not required (app does not run in background)</li>
                </ul>
                <p>You can grant/revoke any optional permission in your device settings. Some features may not function without related permissions.</p>

                <h2>6) Cookies (Web App / Website)</h2>
                <p>We use essential cookies to operate the site. Any analytics or preference cookies are opt-in only via a consent banner. See the Cookies Policy below.</p>

                <h2>7) Sharing Your Information</h2>
                <ul>
                    <li>With your consent (e.g., if you choose to show plant location)</li>
                    <li>For legal reasons (lawful requests, emergencies)</li>
                    <li>With service recipients you designate (e.g., your installer/dealer if you invite them)</li>
                </ul>
                <p>We do not use third-party SDKs for analytics, ads, push, or DNS at this time. If that changes, we'll update this Policy and list each SDK, purpose, and data types.</p>

                <h2>8) Plant Sharing</h2>
                <p>If you share a plant, only the data you choose (e.g., telemetry; optionally location) is shown to the invited user(s). You can stop sharing at any time in the app.</p>

                <h2>9) International Data Transfers</h2>
                <p><strong>Servers:</strong> India</p>
                <p>We do not routinely transfer personal data outside India. If that changes, we will implement appropriate transfer safeguards and update this Policy.</p>

                <h2>10) Security</h2>
                <p>We use industry-standard safeguards, including encryption in transit/at rest, access controls, and internal audits. If a data incident occurs, we will notify affected users by email and comply with applicable law.</p>

                <h2>11) Retention</h2>
                <ul>
                    <li><strong>Default retention (account/telemetry/logs):</strong> up to 2 years or as required by law.</li>
                    <li><strong>After deletion request/account closure:</strong> we complete deletion within 30 days, retaining only what we must for legal/compliance purposes.</li>
                    <li><strong>IP addresses:</strong> deleted after the session ends.</li>
                </ul>

                <h2>12) Your Rights</h2>
                <p>Within India, you can:</p>
                <ul>
                    <li>Access the data we hold about you</li>
                    <li>Correct inaccurate data</li>
                    <li>Delete your data/account</li>
                    <li>Restrict or object to certain processing</li>
                    <li>Port your data (export)</li>
                </ul>
                <p><strong>How to exercise:</strong> in-app My → Account Info / Account & Security → Cancel Account (where available) or email <a href="mailto:support@indexinformatics.com">support@indexinformatics.com</a>. We aim to respond promptly and within applicable statutory timelines.</p>

                <h2>13) Children's Data</h2>
                <p>The Services are for users 14+. If a minor uses the Services, we rely on parental/guardian authorization where required.</p>
                <p>If you believe a child under 14 has used the Services without proper consent, contact us and we will remove the data.</p>

                <h2>14) Changes to This Policy</h2>
                <p>We may update this Policy from time to time. When we do, we'll notify you in-app, by email, or via a website banner and update the "Last updated" and "Effective" dates above. Continued use after the effective date means you accept the updated Policy.</p>

                <h2>Cookies Policy</h2>
                <p><strong>Last updated:</strong> October 28, 2025</p>
                <p>Cookies are small text files placed on your device by websites you visit. They help sites function and remember preferences. We also use local storage with similar purposes.</p>
                <h3>How We Use Cookies</h3>
                <ul>
                    <li><strong>Strictly necessary (always on):</strong> to sign you in, keep your session, and route traffic securely.</li>
                    <li><strong>Preferences (opt-in):</strong> remember language or display settings.</li>
                    <li><strong>Analytics (opt-in):</strong> understand basic usage to improve reliability—only if you consent.</li>
                </ul>
                <p>We do not use advertising cookies.</p>
                <h3>Managing Cookies</h3>
                <p>On first visit, you'll see a consent banner allowing you to Accept all, Reject non-essential, or Manage preferences. You can also clear or block cookies in your browser settings; essential features may not work without strictly necessary cookies.</p>
            </div>

            <!-- INDEX CARE -->
            <div id="care" class="tab-content care-section">
                <p>This section applies specifically to the <strong>Index Care</strong> mobile application developed by <strong>Index Informatics Systems Pvt. Ltd.</strong></p>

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