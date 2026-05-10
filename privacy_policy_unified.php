<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Privacy Policy & Terms - Index Informatics</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 40px 20px;
            color: #333;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
        }

        .header {
            text-align: center;
            margin-bottom: 60px;
            color: white;
        }

        .header h1 {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 10px;
            letter-spacing: -0.5px;
        }

        .header p {
            font-size: 1.1rem;
            opacity: 0.9;
            font-weight: 300;
        }

        .apps-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 40px;
            margin-bottom: 60px;
        }

        .app-card {
            background: white;
            border-radius: 24px;
            padding: 40px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.15);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            cursor: pointer;
        }

        .app-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 30px 80px rgba(0, 0, 0, 0.2);
        }

        .app-icon {
            width: 80px;
            height: 80px;
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 24px;
            font-size: 2rem;
            font-weight: 700;
            color: white;
        }

        .index-cloud-icon {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }

        .index-care-icon {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }

        .app-name {
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 8px;
            color: #1a1a2e;
        }

        .app-description {
            font-size: 0.95rem;
            color: #666;
            line-height: 1.6;
            margin-bottom: 24px;
        }

        .policy-links {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }

        .policy-link {
            padding: 10px 20px;
            border-radius: 12px;
            font-size: 0.9rem;
            font-weight: 500;
            text-decoration: none;
            transition: all 0.2s ease;
        }

        .privacy-link {
            background: #f0f0ff;
            color: #667eea;
        }

        .privacy-link:hover {
            background: #e0e0ff;
        }

        .terms-link {
            background: #fff0f0;
            color: #f5576c;
        }

        .terms-link:hover {
            background: #ffe0e0;
        }

        .modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.7);
            backdrop-filter: blur(8px);
            z-index: 1000;
            overflow-y: auto;
            padding: 40px 20px;
        }

        .modal-overlay.active {
            display: block;
        }

        .modal-content {
            max-width: 900px;
            margin: 0 auto;
            background: white;
            border-radius: 24px;
            padding: 50px;
            box-shadow: 0 30px 100px rgba(0, 0, 0, 0.3);
            position: relative;
        }

        .modal-close {
            position: absolute;
            top: 20px;
            right: 20px;
            width: 44px;
            height: 44px;
            border-radius: 50%;
            background: #f0f0f0;
            border: none;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: #666;
            transition: all 0.2s ease;
        }

        .modal-close:hover {
            background: #e0e0e0;
            color: #333;
        }

        .modal-header {
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid #f0f0f0;
        }

        .modal-header h2 {
            font-size: 2rem;
            font-weight: 700;
            color: #1a1a2e;
            margin-bottom: 8px;
        }

        .modal-header .app-badge {
            display: inline-block;
            padding: 6px 16px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            color: white;
        }

        .cloud-badge {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }

        .care-badge {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }

        .modal-body h3 {
            font-size: 1.3rem;
            font-weight: 600;
            color: #1a1a2e;
            margin-top: 30px;
            margin-bottom: 12px;
        }

        .modal-body h3:first-child {
            margin-top: 0;
        }

        .modal-body h4 {
            font-size: 1.1rem;
            font-weight: 600;
            color: #2d2d44;
            margin-top: 24px;
            margin-bottom: 10px;
        }

        .modal-body p {
            font-size: 1rem;
            line-height: 1.8;
            color: #444;
            margin-bottom: 16px;
        }

        .modal-body ul {
            margin-left: 24px;
            margin-bottom: 16px;
        }

        .modal-body li {
            font-size: 1rem;
            line-height: 1.8;
            color: #444;
            margin-bottom: 8px;
        }

        .modal-body a {
            color: #667eea;
            text-decoration: underline;
        }

        .modal-body a:hover {
            color: #764ba2;
        }

        .footer {
            text-align: center;
            color: white;
            margin-top: 60px;
            padding-top: 40px;
            border-top: 1px solid rgba(255, 255, 255, 0.2);
        }

        .footer p {
            font-size: 0.9rem;
            opacity: 0.8;
            margin-bottom: 8px;
        }

        .footer a {
            color: white;
            text-decoration: underline;
        }

        @media (max-width: 768px) {
            .header h1 {
                font-size: 2rem;
            }

            .apps-container {
                grid-template-columns: 1fr;
                gap: 24px;
            }

            .app-card {
                padding: 30px;
            }

            .modal-content {
                padding: 30px;
                margin: 20px;
            }

            .modal-header h2 {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Privacy Policy & Terms</h1>
            <p>Index Informatics Systems Pvt. Ltd.</p>
        </div>

        <div class="apps-container">
            <div class="app-card" onclick="openModal('cloud-privacy')">
                <div class="app-icon index-cloud-icon">☁️</div>
                <h2 class="app-name">Index Cloud</h2>
                <p class="app-description">Solar system monitoring, management, analytics, and energy operations platform</p>
                <div class="policy-links">
                    <a href="#" class="policy-link privacy-link" onclick="event.stopPropagation(); openModal('cloud-privacy')">Privacy Policy</a>
                    <a href="#" class="policy-link terms-link" onclick="event.stopPropagation(); openModal('cloud-terms')">Terms & Conditions</a>
                </div>
            </div>

            <div class="app-card" onclick="openModal('care-privacy')">
                <div class="app-icon index-care-icon">🔧</div>
                <h2 class="app-name">Index Care</h2>
                <p class="app-description">Warranty management, service requests, technician tracking, and customer support application</p>
                <div class="policy-links">
                    <a href="#" class="policy-link privacy-link" onclick="event.stopPropagation(); openModal('care-privacy')">Privacy Policy</a>
                    <a href="#" class="policy-link terms-link" onclick="event.stopPropagation(); openModal('care-terms')">Terms & Conditions</a>
                </div>
            </div>
        </div>

        <div class="footer">
            <p><strong>Index Informatics Systems Pvt. Ltd.</strong></p>
            <p>HIG-25, Panampilly Nagar, Ernakulam, Kerala, India — 682036</p>
            <p>Email: <a href="mailto:support@indexinformatics.com">support@indexinformatics.com</a> | Phone: <a href="tel:+918086688188">+91-8086688188</a> | Website: <a href="https://indexinformatics.in">indexinformatics.in</a></p>
        </div>
    </div>

    <!-- Modal for Privacy Policy - Index Cloud -->
    <div class="modal-overlay" id="cloud-privacy-modal">
        <div class="modal-content">
            <button class="modal-close" onclick="closeModal('cloud-privacy')">&times;</button>
            <div class="modal-header">
                <h2>Privacy Policy</h2>
                <span class="app-badge cloud-badge">Index Cloud</span>
            </div>
            <div class="modal-body">
                <p><strong>Effective Date:</strong> May 8, 2026</p>
                <p><strong>Company:</strong> Index Informatics Systems Pvt. Ltd.</p>
                <p><strong>Website:</strong> <a href="https://indexinformatics.in">https://indexinformatics.in</a></p>

                <h3>1. Introduction</h3>
                <p>Index Cloud ("App", "Platform", "we", "our", or "us") is developed and operated by Index Informatics Systems Pvt. Ltd.</p>
                <p>This application is designed for solar system monitoring, management, analytics, service coordination, and related energy system operations.</p>
                <p>By using the application, users agree to this Privacy Policy.</p>

                <h3>2. Information We Collect</h3>
                <p>We may collect:</p>
                <h4>a) User Information</h4>
                <ul>
                    <li>Name</li>
                    <li>Phone number</li>
                    <li>Email address</li>
                    <li>Company information</li>
                    <li>Address details</li>
                </ul>

                <h4>b) Solar System Information</h4>
                <ul>
                    <li>Inverter details</li>
                    <li>Battery information</li>
                    <li>Solar generation data</li>
                    <li>Energy consumption data</li>
                    <li>Grid usage data</li>
                    <li>Plant performance metrics</li>
                    <li>Device serial numbers</li>
                </ul>

                <h4>c) Technical Information</h4>
                <ul>
                    <li>IP address</li>
                    <li>Device information</li>
                    <li>Browser information</li>
                    <li>Operating system</li>
                    <li>App version</li>
                    <li>Network information</li>
                </ul>

                <h4>d) Usage Data</h4>
                <ul>
                    <li>Login history</li>
                    <li>Monitoring activity</li>
                    <li>User interactions</li>
                    <li>System access logs</li>
                </ul>

                <h4>e) Location Data</h4>
                <ul>
                    <li>Approximate location</li>
                    <li>GPS location (if enabled)</li>
                    <li>Site location for solar installations</li>
                </ul>

                <h3>3. Purpose of Data Collection</h3>
                <p>We use collected information to:</p>
                <ul>
                    <li>Monitor solar systems</li>
                    <li>Provide analytics and reporting</li>
                    <li>Manage service operations</li>
                    <li>Improve application performance</li>
                    <li>Enable remote diagnostics</li>
                    <li>Maintain system security</li>
                    <li>Prevent fraud and misuse</li>
                    <li>Comply with legal requirements</li>
                </ul>

                <h3>4. Cloud Storage and Processing</h3>
                <p>Data may be stored on secure cloud servers and processed for:</p>
                <ul>
                    <li>Historical analytics</li>
                    <li>Performance monitoring</li>
                    <li>Backup and recovery</li>
                    <li>Technical support</li>
                    <li>System optimization</li>
                </ul>

                <h3>5. Data Sharing</h3>
                <p>We may share information with:</p>
                <ul>
                    <li>Authorized employees</li>
                    <li>Technical service teams</li>
                    <li>OEM partners</li>
                    <li>Cloud infrastructure providers</li>
                    <li>Government authorities where legally required</li>
                </ul>
                <p>We do not sell personal user information.</p>

                <h3>6. Data Security</h3>
                <p>We implement commercially reasonable security measures to protect stored information.</p>
                <p>Despite our efforts, no online platform is fully secure.</p>

                <h3>7. User Rights</h3>
                <p>Users may request:</p>
                <ul>
                    <li>Data access</li>
                    <li>Correction of information</li>
                    <li>Deletion requests</li>
                    <li>Permission withdrawal</li>
                </ul>
                <p>Some data may be retained where legally required.</p>

                <h3>8. Third-Party Integrations</h3>
                <p>The application may integrate with:</p>
                <ul>
                    <li>Inverter monitoring platforms</li>
                    <li>Analytics systems</li>
                    <li>Cloud services</li>
                    <li>Mapping services</li>
                    <li>Notification systems</li>
                </ul>
                <p>These services may operate under separate privacy policies.</p>

                <h3>9. Changes to This Policy</h3>
                <p>This Privacy Policy may be updated periodically.</p>
                <p>Updated versions will be published on official company platforms.</p>

                <h3>10. Contact Information</h3>
                <p><strong>Index Informatics Systems Pvt. Ltd.</strong></p>
                <p>HIG-25, Panampilly Nagar, Ernakulam, Kerala, India — 682036</p>
                <p>Email: <a href="mailto:support@indexinformatics.com">support@indexinformatics.com</a></p>
                <p>Phone: <a href="tel:+918086688188">+91-8086688188</a></p>
            </div>
        </div>
    </div>

    <!-- Modal for Terms & Conditions - Index Cloud -->
    <div class="modal-overlay" id="cloud-terms-modal">
        <div class="modal-content">
            <button class="modal-close" onclick="closeModal('cloud-terms')">&times;</button>
            <div class="modal-header">
                <h2>Terms and Conditions</h2>
                <span class="app-badge cloud-badge">Index Cloud</span>
            </div>
            <div class="modal-body">
                <h3>1. Acceptance of Terms</h3>
                <p>By using Index Cloud, you agree to comply with these Terms and Conditions.</p>

                <h3>2. Platform Usage</h3>
                <p>Index Cloud provides:</p>
                <ul>
                    <li>Solar monitoring</li>
                    <li>Energy analytics</li>
                    <li>Device management</li>
                    <li>Service coordination</li>
                    <li>Reporting and historical analytics</li>
                </ul>
                <p>Features may be modified without prior notice.</p>

                <h3>3. User Responsibilities</h3>
                <p>Users are responsible for:</p>
                <ul>
                    <li>Maintaining account confidentiality</li>
                    <li>Providing accurate data</li>
                    <li>Securing connected devices</li>
                    <li>Proper use of monitoring systems</li>
                </ul>

                <h3>4. System Accuracy</h3>
                <p>Monitoring values and analytics are dependent on:</p>
                <ul>
                    <li>Internet connectivity</li>
                    <li>Third-party devices</li>
                    <li>Inverter communication</li>
                    <li>Sensor accuracy</li>
                </ul>
                <p>We do not guarantee uninterrupted real-time accuracy.</p>

                <h3>5. Prohibited Activities</h3>
                <p>Users shall not:</p>
                <ul>
                    <li>Attempt unauthorized system access</li>
                    <li>Reverse engineer the application</li>
                    <li>Misuse monitoring systems</li>
                    <li>Interfere with cloud infrastructure</li>
                    <li>Upload harmful software or malware</li>
                </ul>

                <h3>6. Intellectual Property</h3>
                <p>All software, logos, designs, analytics systems, and content belong to Index Informatics Systems Pvt. Ltd.</p>
                <p>Unauthorized use is prohibited.</p>

                <h3>7. Limitation of Liability</h3>
                <p>Index Informatics Systems Pvt. Ltd. shall not be responsible for:</p>
                <ul>
                    <li>Data inaccuracies</li>
                    <li>Connectivity interruptions</li>
                    <li>Energy losses</li>
                    <li>Third-party hardware failures</li>
                    <li>Downtime or service interruptions</li>
                    <li>Indirect or consequential damages</li>
                </ul>

                <h3>8. Account Suspension</h3>
                <p>We reserve the right to suspend accounts involved in:</p>
                <ul>
                    <li>Unauthorized access</li>
                    <li>Fraudulent activities</li>
                    <li>Violation of these terms</li>
                    <li>Misuse of services</li>
                </ul>

                <h3>9. Governing Law</h3>
                <p>These Terms are governed by the laws of India.</p>
                <p>Any disputes shall fall under the jurisdiction of courts located in Kerala, India.</p>

                <h3>10. Contact Information</h3>
                <p><strong>Index Informatics Systems Pvt. Ltd.</strong></p>
                <p>HIG-25, Panampilly Nagar, Ernakulam, Kerala, India — 682036</p>
                <p>Email: <a href="mailto:support@indexinformatics.com">support@indexinformatics.com</a></p>
                <p>Phone: <a href="tel:+918086688188">+91-8086688188</a></p>
            </div>
        </div>
    </div>

    <!-- Modal for Privacy Policy - Index Care -->
    <div class="modal-overlay" id="care-privacy-modal">
        <div class="modal-content">
            <button class="modal-close" onclick="closeModal('care-privacy')">&times;</button>
            <div class="modal-header">
                <h2>Privacy Policy</h2>
                <span class="app-badge care-badge">Index Care</span>
            </div>
            <div class="modal-body">
                <p><strong>Effective Date:</strong> May 8, 2026</p>
                <p><strong>Company:</strong> Index Informatics Systems Pvt. Ltd.</p>
                <p><strong>Website:</strong> <a href="https://indexinformatics.in">https://indexinformatics.in</a></p>

                <h3>1. Introduction</h3>
                <p>Index Care ("App", "Service", "we", "our", or "us") is developed and operated by Index Informatics Systems Pvt. Ltd. This Privacy Policy explains how we collect, use, store, and protect user information when using the Index Care mobile application.</p>
                <p>By using the application, you agree to the collection and use of information in accordance with this policy.</p>

                <h3>2. Information We Collect</h3>
                <p>We may collect the following information:</p>
                <h4>a) Personal Information</h4>
                <ul>
                    <li>Phone number</li>
                    <li>User name</li>
                    <li>Email address (if provided)</li>
                    <li>Address details</li>
                    <li>Service and warranty information</li>
                </ul>

                <h4>b) Login Information</h4>
                <ul>
                    <li>Phone number</li>
                    <li>Password credentials</li>
                </ul>

                <h4>c) Device & Technical Information</h4>
                <ul>
                    <li>Device model</li>
                    <li>Operating system</li>
                    <li>App version</li>
                    <li>IP address</li>
                    <li>Mobile network information</li>
                    <li>Device identifiers</li>
                </ul>

                <h4>d) Location Information</h4>
                <ul>
                    <li>Approximate location</li>
                    <li>Precise GPS location</li>
                    <li>Background location tracking (if enabled)</li>
                </ul>

                <h4>e) Service Tracking Data</h4>
                <ul>
                    <li>Technician live location</li>
                    <li>Route tracking</li>
                    <li>Work assignment location</li>
                    <li>Service completion logs</li>
                </ul>

                <h3>3. How We Use Your Information</h3>
                <p>We use collected information for:</p>
                <ul>
                    <li>User authentication and login</li>
                    <li>Managing warranty and service requests</li>
                    <li>Technician assignment and route management</li>
                    <li>Live service tracking</li>
                    <li>Improving app performance and security</li>
                    <li>Customer support</li>
                    <li>Fraud prevention and misuse detection</li>
                    <li>Legal and regulatory compliance</li>
                </ul>

                <h3>4. Location Tracking</h3>
                <p>Index Care may collect real-time precise location data for:</p>
                <ul>
                    <li>Technician tracking</li>
                    <li>Service route optimization</li>
                    <li>Work status monitoring</li>
                    <li>Customer support operations</li>
                </ul>
                <p>Location access may continue while the app is running in the background if permission is granted by the user.</p>

                <h3>5. Data Sharing</h3>
                <p>We do not sell personal information. However, information may be shared with:</p>
                <ul>
                    <li>Authorized employees and technicians</li>
                    <li>Service partners and subcontractors</li>
                    <li>Government authorities when legally required</li>
                    <li>Cloud hosting and infrastructure providers</li>
                </ul>

                <h3>6. Data Security</h3>
                <p>We implement reasonable administrative, technical, and organizational security measures to protect user information from unauthorized access, misuse, disclosure, or alteration.</p>
                <p>However, no digital platform can guarantee complete security.</p>

                <h3>7. Data Retention</h3>
                <p>We retain user data only for as long as necessary to:</p>
                <ul>
                    <li>Provide services</li>
                    <li>Maintain service history and warranty records</li>
                    <li>Comply with legal obligations</li>
                    <li>Resolve disputes and enforce agreements</li>
                </ul>

                <h3>8. User Rights</h3>
                <p>Users may request:</p>
                <ul>
                    <li>Access to their information</li>
                    <li>Correction of inaccurate information</li>
                    <li>Deletion of account data</li>
                    <li>Withdrawal of permissions</li>
                </ul>
                <p>Requests can be submitted through official company contact channels.</p>

                <h3>9. Third-Party Services</h3>
                <p>The app may use third-party services such as:</p>
                <ul>
                    <li>Google Maps</li>
                    <li>Firebase</li>
                    <li>Analytics tools</li>
                    <li>Cloud database services</li>
                </ul>
                <p>These services may collect information according to their own privacy policies.</p>

                <h3>10. Children's Privacy</h3>
                <p>Index Care is not intended for users under the age of 18. We do not knowingly collect information from children.</p>

                <h3>11. Changes to This Policy</h3>
                <p>We may update this Privacy Policy at any time. Updated versions will be posted within the application or official website.</p>

                <h3>12. Contact Information</h3>
                <p><strong>Index Informatics Systems Pvt. Ltd.</strong></p>
                <p>HIG-25, Panampilly Nagar, Ernakulam, Kerala, India — 682036</p>
                <p>Email: <a href="mailto:support@indexinformatics.com">support@indexinformatics.com</a></p>
                <p>Phone: <a href="tel:+918086688188">+91-8086688188</a></p>
            </div>
        </div>
    </div>

    <!-- Modal for Terms & Conditions - Index Care -->
    <div class="modal-overlay" id="care-terms-modal">
        <div class="modal-content">
            <button class="modal-close" onclick="closeModal('care-terms')">&times;</button>
            <div class="modal-header">
                <h2>Terms and Conditions</h2>
                <span class="app-badge care-badge">Index Care</span>
            </div>
            <div class="modal-body">
                <h3>1. Acceptance of Terms</h3>
                <p>By downloading, accessing, or using Index Care, you agree to comply with these Terms and Conditions.</p>
                <p>If you do not agree with any part of these terms, you must discontinue use of the application.</p>

                <h3>2. Services Provided</h3>
                <p>Index Care provides:</p>
                <ul>
                    <li>Warranty management</li>
                    <li>Service request management</li>
                    <li>Technician assignment</li>
                    <li>Live tracking and service monitoring</li>
                    <li>Customer support tools</li>
                </ul>
                <p>Services may change or be updated without prior notice.</p>

                <h3>3. User Accounts</h3>
                <p>Users are responsible for:</p>
                <ul>
                    <li>Maintaining confidentiality of login credentials</li>
                    <li>All activities under their account</li>
                    <li>Providing accurate information</li>
                </ul>
                <p>We reserve the right to suspend or terminate accounts involved in suspicious or unauthorized activities.</p>

                <h3>4. Location Permissions</h3>
                <p>The application may require precise and background location access for proper functionality.</p>
                <p>Disabling location permissions may affect service tracking and technician-related features.</p>

                <h3>5. Acceptable Use</h3>
                <p>Users shall not:</p>
                <ul>
                    <li>Use the app for unlawful activities</li>
                    <li>Attempt unauthorized access</li>
                    <li>Interfere with servers or systems</li>
                    <li>Upload malicious software or harmful content</li>
                    <li>Misuse tracking or service systems</li>
                </ul>

                <h3>6. Intellectual Property</h3>
                <p>All content, logos, trademarks, software, and materials associated with Index Care are the property of Index Informatics Systems Pvt. Ltd.</p>
                <p>Unauthorized copying or reproduction is prohibited.</p>

                <h3>7. Service Availability</h3>
                <p>We do not guarantee uninterrupted or error-free operation of the application.</p>
                <p>Temporary downtime may occur due to maintenance, updates, or technical issues.</p>

                <h3>8. Limitation of Liability</h3>
                <p>Index Informatics Systems Pvt. Ltd. shall not be liable for:</p>
                <ul>
                    <li>Service interruptions</li>
                    <li>Data loss</li>
                    <li>Unauthorized access</li>
                    <li>Indirect or consequential damages</li>
                    <li>GPS inaccuracies or tracking delays</li>
                </ul>
                <p>Use of the application is at the user's own risk.</p>

                <h3>9. Termination</h3>
                <p>We reserve the right to suspend or terminate access to the application without notice if these terms are violated.</p>

                <h3>10. Governing Law</h3>
                <p>These Terms shall be governed by the laws of India.</p>
                <p>Any disputes shall fall under the jurisdiction of courts located in Kerala, India.</p>

                <h3>11. Contact Information</h3>
                <p><strong>Index Informatics Systems Pvt. Ltd.</strong></p>
                <p>HIG-25, Panampilly Nagar, Ernakulam, Kerala, India — 682036</p>
                <p>Email: <a href="mailto:support@indexinformatics.com">support@indexinformatics.com</a></p>
                <p>Phone: <a href="tel:+918086688188">+91-8086688188</a></p>
            </div>
        </div>
    </div>

    <script>
        function openModal(modalId) {
            document.getElementById(modalId + '-modal').classList.add('active');
            document.body.style.overflow = 'hidden';
        }

        function closeModal(modalId) {
            document.getElementById(modalId + '-modal').classList.remove('active');
            document.body.style.overflow = 'auto';
        }

        // Close modal when clicking outside
        document.querySelectorAll('.modal-overlay').forEach(modal => {
            modal.addEventListener('click', function(e) {
                if (e.target === this) {
                    this.classList.remove('active');
                    document.body.style.overflow = 'auto';
                }
            });
        });

        // Close modal with Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                document.querySelectorAll('.modal-overlay.active').forEach(modal => {
                    modal.classList.remove('active');
                });
                document.body.style.overflow = 'auto';
            }
        });
    </script>
</body>
</html>
