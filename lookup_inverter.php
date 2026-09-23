<?php
/**
 * lookup_inverter.php — Inverter Serial & Linked Phone Number Lookup Tool
 * Index Solar Application
 */

require_once __DIR__ . '/db_config.php';
applyCorsHeaders();

$searchSerial = trim((string)($_GET['serial'] ?? $_POST['serial'] ?? ''));
$isAjax = (isset($_GET['ajax']) && $_GET['ajax'] === '1') || 
          (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false);

$resultData = null;
$errorMessage = '';

if (!empty($searchSerial)) {
    try {
        $conn = getDbConnection();
        $cleanSerial = strip_tags($searchSerial);

        // 1. Fetch from customer_data (master registry)
        $stmt1 = $conn->prepare("SELECT * FROM customer_data WHERE Serial = ? OR Serial LIKE ? LIMIT 1");
        $likeSerial = "%$cleanSerial%";
        $stmt1->bind_param("ss", $cleanSerial, $likeSerial);
        $stmt1->execute();
        $res1 = $stmt1->get_result();
        $customerData = $res1 ? $res1->fetch_assoc() : null;
        $stmt1->close();

        // 2. Fetch live telemetry from inverter_data_now
        $stmt2 = $conn->prepare("SELECT * FROM inverter_data_now WHERE serial = ? OR serial LIKE ? LIMIT 1");
        $stmt2->bind_param("ss", $cleanSerial, $likeSerial);
        $stmt2->execute();
        $res2 = $stmt2->get_result();
        $telemetryData = $res2 ? $res2->fetch_assoc() : null;
        $stmt2->close();

        // 3. If neither found directly, check users table for serial
        $userData = null;
        $stmt3 = $conn->prepare("SELECT id, username, email, phone, role, dealer_id, is_verified, created_at FROM users WHERE serial = ? OR serial LIKE ? LIMIT 1");
        $stmt3->bind_param("ss", $cleanSerial, $likeSerial);
        $stmt3->execute();
        $res3 = $stmt3->get_result();
        if ($res3 && $res3->num_rows > 0) {
            $userData = $res3->fetch_assoc();
        }
        $stmt3->close();

        if (!$customerData && !$telemetryData && !$userData) {
            $errorMessage = "No registered inverter found with serial number: " . htmlspecialchars($cleanSerial);
        } else {
            // Resolve unified properties
            $actualSerial = $customerData['Serial'] ?? $telemetryData['serial'] ?? $cleanSerial;
            $rawPhone = $customerData['Phone'] ?? $telemetryData['phone'] ?? $userData['phone'] ?? '';
            $digits = preg_replace('/\D/', '', $rawPhone);
            $rawPhone10 = (strlen($digits) >= 10) ? substr($digits, -10) : $digits;

            // If user data not found yet, lookup users by phone
            if (!$userData && !empty($rawPhone10)) {
                $stmtU = $conn->prepare("SELECT id, username, email, phone, role, dealer_id, is_verified, created_at FROM users WHERE phone LIKE ? OR username LIKE ? LIMIT 1");
                $phonePattern = "%$rawPhone10%";
                $stmtU->bind_param("ss", $phonePattern, $phonePattern);
                $stmtU->execute();
                $resU = $stmtU->get_result();
                if ($resU && $resU->num_rows > 0) {
                    $userData = $resU->fetch_assoc();
                }
                $stmtU->close();
            }

            // Lookup Dealer information
            $dealerCode = $customerData['Appuser'] ?? $telemetryData['dealercode'] ?? $userData['dealer_id'] ?? '';
            $dealerData = null;
            if (!empty($dealerCode)) {
                $stmtD = $conn->prepare("SELECT dealer_code, name, company_name, phone, support_phone, email FROM dealer_data WHERE dealer_code = ? LIMIT 1");
                $stmtD->bind_param("s", $dealerCode);
                $stmtD->execute();
                $resD = $stmtD->get_result();
                if ($resD && $resD->num_rows > 0) {
                    $dealerData = $resD->fetch_assoc();
                }
                $stmtD->close();
            }

            // Determine Online/Offline status
            $lastDate = $telemetryData['date'] ?? $customerData['Date'] ?? '';
            $lastTime = $telemetryData['time'] ?? $customerData['Time'] ?? '';
            $lastUpdate = $telemetryData['last_update'] ?? '';
            $isOnline = false;
            $statusLabel = 'Offline';
            $statusBadge = 'status-offline';

            if (!empty($lastUpdate) && $lastUpdate !== '0000-00-00 00:00:00') {
                $diffSec = time() - strtotime($lastUpdate);
                if ($diffSec < 600) {
                    $isOnline = true;
                    $statusLabel = 'Online (Live)';
                    $statusBadge = 'status-online';
                }
            } elseif (!empty($lastDate)) {
                $todayStr = date('Y-m-d');
                if (strpos($lastDate, date('Y')) !== false || strpos($lastDate, date('y')) !== false) {
                    $statusLabel = 'Active Today';
                    $statusBadge = 'status-online';
                }
            }

            $resultData = [
                'serial'        => $actualSerial,
                'phone'         => $rawPhone10,
                'phone_full'    => (!empty($rawPhone10)) ? '+91 ' . substr($rawPhone10, 0, 5) . ' ' . substr($rawPhone10, 5) : 'Not Linked',
                'customer_name' => $customerData['Customer'] ?? $telemetryData['customer'] ?? $userData['username'] ?? 'Not Specified',
                'given_name'    => $customerData['given_name'] ?? '',
                'plant_name'    => $customerData['Addrl2'] ?? 'My Solar Plant',
                'capacity'      => $customerData['model'] ?? $telemetryData['model'] ?? '3.3',
                'email'         => $customerData['Email'] ?? $telemetryData['email'] ?? $userData['email'] ?? 'Not Linked',
                'dealer_code'   => $dealerCode ?: 'None',
                'dealer'        => $dealerData,
                'user_account'  => $userData,
                'address'       => [
                    'line1'    => $customerData['Addrl1'] ?? $telemetryData['addrl1'] ?? '',
                    'city'     => $customerData['City'] ?? $telemetryData['city'] ?? '',
                    'district' => $customerData['District'] ?? $telemetryData['district'] ?? '',
                    'state'    => $customerData['State'] ?? $telemetryData['state'] ?? '',
                    'pin'      => $customerData['PIN'] ?? $telemetryData['pincode'] ?? '',
                ],
                'telemetry'     => [
                    'today_kwh'   => (float)($telemetryData['today'] ?? $customerData['Today'] ?? 0),
                    'month_kwh'   => (float)($telemetryData['month'] ?? $customerData['Month'] ?? 0),
                    'year_kwh'    => (float)($telemetryData['year'] ?? $customerData['Year'] ?? 0),
                    'total_kwh'   => (float)($telemetryData['total'] ?? $customerData['Total'] ?? 0),
                    'power_w'     => (float)($telemetryData['p'] ?? $customerData['P'] ?? 0),
                    'voltage_ac'  => (float)($telemetryData['va'] ?? $customerData['Va'] ?? 0),
                    'current_ac'  => (float)($telemetryData['ia'] ?? $customerData['Ia'] ?? 0),
                    'voltage_dc'  => (float)($telemetryData['vp'] ?? $customerData['Vp'] ?? 0),
                    'current_dc'  => (float)($telemetryData['ip'] ?? $customerData['Ip'] ?? 0),
                    'frequency'   => (float)($telemetryData['f'] ?? $customerData['f'] ?? 0),
                    'temperature' => (float)($telemetryData['t'] ?? $customerData['T'] ?? 0),
                    'last_date'   => $lastDate,
                    'last_time'   => $lastTime,
                    'last_update' => $lastUpdate,
                    'status'      => $statusLabel,
                    'status_class'=> $statusBadge,
                ],
                'settings'      => [
                    'mainslowcut'  => $customerData['mainslowcut'] ?? '',
                    'mainshighcut' => $customerData['mainshighcut'] ?? '',
                    'flowcut'      => $customerData['flowcut'] ?? '',
                    'fhighcut'     => $customerData['fhighcut'] ?? '',
                    'restartdelay' => $customerData['restartdelay'] ?? '',
                    'islanddelay'  => $customerData['islanddelay'] ?? '',
                ]
            ];
        }
    } catch (Exception $e) {
        $errorMessage = "Lookup query error: " . $e->getMessage();
    }
}

// Return JSON if requested via AJAX
if ($isAjax) {
    header('Content-Type: application/json');
    if ($resultData) {
        echo json_encode(['success' => true, 'data' => $resultData]);
    } else {
        echo json_encode(['success' => false, 'message' => $errorMessage ?: 'Serial number is required']);
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Inverter Serial & Phone Lookup — Index Solar</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">
  <style>
    :root {
      --bg-dark: #070D18;
      --bg-card: rgba(16, 26, 47, 0.7);
      --bg-card-hover: rgba(22, 36, 65, 0.85);
      --border-color: rgba(56, 189, 248, 0.15);
      --border-glow: rgba(0, 194, 255, 0.4);
      --accent-cyan: #00C2FF;
      --accent-emerald: #10B981;
      --accent-amber: #F59E0B;
      --accent-rose: #F43F5E;
      --accent-indigo: #6366F1;
      --text-main: #F8FAFC;
      --text-muted: #94A3B8;
      --text-dim: #64748B;
    }

    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
      font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
    }

    body {
      background: radial-gradient(circle at 50% 0%, #112240 0%, #070D18 70%);
      color: var(--text-main);
      min-height: 100vh;
      padding: 24px 16px 60px;
      display: flex;
      flex-direction: column;
      align-items: center;
    }

    .container {
      width: 100%;
      max-width: 1080px;
    }

    /* Top Navigation / Brand Header */
    .header-nav {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 32px;
      padding: 12px 20px;
      background: rgba(15, 23, 42, 0.6);
      backdrop-filter: blur(16px);
      border: 1px solid var(--border-color);
      border-radius: 14px;
    }

    .brand {
      display: flex;
      align-items: center;
      gap: 12px;
      text-decoration: none;
      color: var(--text-main);
    }

    .brand-icon {
      width: 36px;
      height: 36px;
      background: linear-gradient(135deg, #00C2FF, #0284C7);
      border-radius: 10px;
      display: flex;
      align-items: center;
      justify-content: center;
      box-shadow: 0 0 16px rgba(0, 194, 255, 0.4);
    }

    .brand-text h2 {
      font-size: 16px;
      font-weight: 700;
      letter-spacing: -0.3px;
    }

    .brand-text p {
      font-size: 11px;
      color: var(--accent-cyan);
      font-weight: 600;
    }

    .nav-links {
      display: flex;
      gap: 10px;
    }

    .nav-btn {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 8px 14px;
      background: rgba(255, 255, 255, 0.05);
      border: 1px solid rgba(255, 255, 255, 0.1);
      border-radius: 8px;
      color: var(--text-muted);
      text-decoration: none;
      font-size: 13px;
      font-weight: 500;
      transition: all 0.2s ease;
    }

    .nav-btn:hover {
      background: rgba(0, 194, 255, 0.15);
      border-color: var(--accent-cyan);
      color: var(--text-main);
    }

    /* Hero Search Box */
    .hero-search-card {
      background: linear-gradient(145deg, rgba(20, 35, 60, 0.8) 0%, rgba(10, 20, 38, 0.9) 100%);
      backdrop-filter: blur(20px);
      border: 1px solid rgba(0, 194, 255, 0.25);
      border-radius: 20px;
      padding: 36px 28px;
      text-align: center;
      margin-bottom: 28px;
      box-shadow: 0 20px 40px rgba(0, 0, 0, 0.4), 0 0 40px rgba(0, 194, 255, 0.08);
    }

    .hero-title {
      font-size: 26px;
      font-weight: 800;
      margin-bottom: 8px;
      background: linear-gradient(90deg, #FFFFFF 30%, #00C2FF 100%);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
    }

    .hero-subtitle {
      color: var(--text-muted);
      font-size: 14px;
      margin-bottom: 24px;
    }

    .search-form {
      display: flex;
      max-width: 680px;
      margin: 0 auto;
      position: relative;
      gap: 10px;
    }

    .search-input-wrap {
      flex: 1;
      position: relative;
    }

    .search-input {
      width: 100%;
      height: 54px;
      background: #091322;
      border: 1.5px solid rgba(56, 189, 248, 0.3);
      border-radius: 12px;
      padding: 0 48px 0 18px;
      color: #FFFFFF;
      font-size: 16px;
      font-weight: 600;
      letter-spacing: 0.5px;
      outline: none;
      transition: all 0.25s ease;
      font-family: 'JetBrains Mono', monospace;
    }

    .search-input:focus {
      border-color: var(--accent-cyan);
      box-shadow: 0 0 20px rgba(0, 194, 255, 0.25);
      background: #0D1A30;
    }

    .search-input::placeholder {
      color: var(--text-dim);
      font-family: 'Plus Jakarta Sans', sans-serif;
      font-weight: 400;
    }

    .clear-btn {
      position: absolute;
      right: 14px;
      top: 50%;
      transform: translateY(-50%);
      background: none;
      border: none;
      color: var(--text-dim);
      cursor: pointer;
      display: none;
      font-size: 18px;
      padding: 4px;
    }

    .search-btn {
      height: 54px;
      padding: 0 26px;
      background: linear-gradient(135deg, #00C2FF 0%, #0284C7 100%);
      border: none;
      border-radius: 12px;
      color: #FFFFFF;
      font-weight: 700;
      font-size: 15px;
      cursor: pointer;
      display: flex;
      align-items: center;
      gap: 8px;
      box-shadow: 0 4px 16px rgba(0, 194, 255, 0.3);
      transition: all 0.25s ease;
    }

    .search-btn:hover {
      transform: translateY(-2px);
      box-shadow: 0 8px 24px rgba(0, 194, 255, 0.45);
    }

    .recent-chips {
      display: flex;
      flex-wrap: wrap;
      justify-content: center;
      gap: 8px;
      margin-top: 18px;
      font-size: 12px;
    }

    .recent-chips span {
      color: var(--text-dim);
      margin-right: 4px;
    }

    .chip-btn {
      background: rgba(255, 255, 255, 0.05);
      border: 1px solid rgba(255, 255, 255, 0.12);
      border-radius: 20px;
      padding: 4px 12px;
      color: var(--text-muted);
      cursor: pointer;
      font-family: 'JetBrains Mono', monospace;
      font-size: 11px;
      transition: all 0.2s ease;
    }

    .chip-btn:hover {
      border-color: var(--accent-cyan);
      color: var(--accent-cyan);
      background: rgba(0, 194, 255, 0.1);
    }

    /* Error Message Banner */
    .error-banner {
      background: rgba(244, 63, 94, 0.15);
      border: 1px solid rgba(244, 63, 94, 0.4);
      border-radius: 14px;
      padding: 16px 20px;
      margin-bottom: 24px;
      display: flex;
      align-items: center;
      gap: 12px;
      color: #FECDD3;
      font-size: 14px;
    }

    /* Main Result Grid */
    .result-section {
      display: flex;
      flex-direction: column;
      gap: 20px;
      animation: fadeInUp 0.4s ease;
    }

    @keyframes fadeInUp {
      from { opacity: 0; transform: translateY(14px); }
      to { opacity: 1; transform: translateY(0); }
    }

    /* Primary Phone Highlight Card */
    .phone-highlight-card {
      background: linear-gradient(135deg, rgba(6, 95, 70, 0.4) 0%, rgba(15, 23, 42, 0.8) 100%);
      border: 1.5px solid var(--accent-emerald);
      border-radius: 18px;
      padding: 24px 28px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
      gap: 20px;
      box-shadow: 0 10px 30px rgba(16, 185, 129, 0.12);
    }

    .phone-info-left {
      display: flex;
      align-items: center;
      gap: 18px;
    }

    .phone-icon-box {
      width: 54px;
      height: 54px;
      background: rgba(16, 185, 129, 0.2);
      border: 1px solid var(--accent-emerald);
      border-radius: 14px;
      display: flex;
      align-items: center;
      justify-content: center;
      color: var(--accent-emerald);
      font-size: 24px;
    }

    .phone-label {
      font-size: 12px;
      color: var(--accent-emerald);
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 1px;
      margin-bottom: 4px;
    }

    .phone-number-display {
      font-size: 26px;
      font-weight: 800;
      color: #FFFFFF;
      font-family: 'JetBrains Mono', monospace;
      letter-spacing: 0.5px;
    }

    .phone-actions {
      display: flex;
      gap: 10px;
    }

    .action-btn {
      padding: 10px 18px;
      border-radius: 10px;
      font-size: 13px;
      font-weight: 600;
      cursor: pointer;
      display: inline-flex;
      align-items: center;
      gap: 6px;
      text-decoration: none;
      transition: all 0.2s ease;
      border: none;
    }

    .action-btn-primary {
      background: var(--accent-emerald);
      color: #070D18;
    }

    .action-btn-primary:hover {
      background: #34D399;
      transform: translateY(-2px);
    }

    .action-btn-outline {
      background: rgba(255, 255, 255, 0.08);
      border: 1px solid rgba(255, 255, 255, 0.2);
      color: #FFFFFF;
    }

    .action-btn-danger {
      background: rgba(244, 63, 94, 0.15);
      border: 1px solid rgba(244, 63, 94, 0.4);
      color: #FDA4AF;
    }

    .action-btn-danger:hover {
      background: rgba(244, 63, 94, 0.3);
      border-color: #F43F5E;
      color: #FFFFFF;
      transform: translateY(-2px);
    }

    /* Modal Dialog Styles */
    .modal-backdrop {
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: rgba(7, 13, 24, 0.75);
      backdrop-filter: blur(8px);
      display: none;
      align-items: center;
      justify-content: center;
      z-index: 999;
      padding: 16px;
    }

    .modal-box {
      background: #0F172A;
      border: 1px solid rgba(56, 189, 248, 0.3);
      border-radius: 18px;
      width: 100%;
      max-width: 520px;
      padding: 24px;
      box-shadow: 0 20px 50px rgba(0, 0, 0, 0.6);
      animation: modalIn 0.25s ease;
    }

    @keyframes modalIn {
      from { opacity: 0; transform: scale(0.95) translateY(10px); }
      to { opacity: 1; transform: scale(1) translateY(0); }
    }

    .modal-header {
      display: flex;
      align-items: center;
      gap: 12px;
      margin-bottom: 16px;
    }

    .modal-icon-danger {
      width: 40px;
      height: 40px;
      background: rgba(244, 63, 94, 0.2);
      border: 1px solid #F43F5E;
      border-radius: 10px;
      display: flex;
      align-items: center;
      justify-content: center;
      color: #F43F5E;
      font-size: 20px;
    }

    .modal-title {
      font-size: 17px;
      font-weight: 700;
      color: #FFFFFF;
    }

    .modal-body {
      color: var(--text-muted);
      font-size: 13.5px;
      line-height: 1.5;
      margin-bottom: 22px;
    }

    .modal-option-card {
      background: rgba(15, 23, 42, 0.8);
      border: 1px solid rgba(255, 255, 255, 0.1);
      border-radius: 12px;
      padding: 14px 16px;
      margin-bottom: 12px;
      cursor: pointer;
      transition: all 0.2s ease;
    }

    .modal-option-card:hover {
      border-color: var(--accent-cyan);
      background: rgba(0, 194, 255, 0.08);
    }

    .modal-option-title {
      font-size: 14px;
      font-weight: 700;
      color: #FFFFFF;
      margin-bottom: 4px;
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .modal-option-desc {
      font-size: 12px;
      color: var(--text-muted);
      line-height: 1.4;
    }

    .modal-actions {
      display: flex;
      justify-content: flex-end;
      gap: 10px;
      margin-top: 18px;
    }

    /* 2-Column Info Grid */
    .info-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
      gap: 20px;
    }

    .card {
      background: var(--bg-card);
      backdrop-filter: blur(16px);
      border: 1px solid var(--border-color);
      border-radius: 16px;
      padding: 22px;
      transition: border-color 0.2s ease;
    }

    .card:hover {
      border-color: rgba(56, 189, 248, 0.35);
    }

    .card-title {
      font-size: 15px;
      font-weight: 700;
      margin-bottom: 18px;
      display: flex;
      align-items: center;
      gap: 8px;
      color: var(--accent-cyan);
      border-bottom: 1px solid rgba(255, 255, 255, 0.08);
      padding-bottom: 10px;
    }

    .data-row {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 9px 0;
      border-bottom: 1px solid rgba(255, 255, 255, 0.04);
      font-size: 13px;
    }

    .data-row:last-child {
      border-bottom: none;
    }

    .data-key {
      color: var(--text-muted);
      font-weight: 500;
    }

    .data-value {
      color: var(--text-main);
      font-weight: 600;
      text-align: right;
    }

    .mono-val {
      font-family: 'JetBrains Mono', monospace;
      font-weight: 600;
    }

    /* Metric Badges */
    .metric-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(130px, 1fr));
      gap: 12px;
      margin-top: 14px;
    }

    .metric-box {
      background: rgba(15, 23, 42, 0.6);
      border: 1px solid rgba(255, 255, 255, 0.06);
      border-radius: 12px;
      padding: 12px;
      text-align: center;
    }

    .metric-box .label {
      font-size: 11px;
      color: var(--text-muted);
      margin-bottom: 4px;
    }

    .metric-box .val {
      font-size: 18px;
      font-weight: 700;
      color: #FFFFFF;
      font-family: 'JetBrains Mono', monospace;
    }

    .metric-box.accent-blue .val { color: var(--accent-cyan); }
    .metric-box.accent-green .val { color: var(--accent-emerald); }
    .metric-box.accent-amber .val { color: var(--accent-amber); }

    /* Status Pill */
    .status-pill {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 4px 10px;
      border-radius: 20px;
      font-size: 12px;
      font-weight: 700;
    }

    .status-online {
      background: rgba(16, 185, 129, 0.2);
      color: #34D399;
      border: 1px solid rgba(16, 185, 129, 0.4);
    }

    .status-offline {
      background: rgba(148, 163, 184, 0.15);
      color: #94A3B8;
      border: 1px solid rgba(148, 163, 184, 0.3);
    }

    /* Toast Notification */
    .toast {
      position: fixed;
      bottom: 24px;
      right: 24px;
      background: #0F172A;
      border: 1px solid var(--accent-emerald);
      color: #FFFFFF;
      padding: 12px 20px;
      border-radius: 10px;
      font-size: 13px;
      font-weight: 600;
      box-shadow: 0 10px 25px rgba(0, 0, 0, 0.5);
      display: none;
      align-items: center;
      gap: 8px;
      z-index: 1000;
      animation: fadeIn 0.3s ease;
    }

    @media (max-width: 640px) {
      .hero-title { font-size: 20px; }
      .search-form { flex-direction: column; }
      .search-btn { justify-content: center; width: 100%; }
      .phone-highlight-card { flex-direction: column; align-items: flex-start; }
      .phone-actions { width: 100%; }
      .phone-actions .action-btn { flex: 1; justify-content: center; }
      .header-nav { flex-direction: column; gap: 12px; align-items: flex-start; }
      .nav-links { width: 100%; justify-content: space-between; }
    }
  </style>
</head>
<body>

<div class="container">
  <!-- Top Navigation -->
  <header class="header-nav">
    <a href="lookup_inverter.php" class="brand">
      <div class="brand-icon">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
          <circle cx="12" cy="12" r="4"></circle>
          <path d="M12 2v2"></path>
          <path d="M12 20v2"></path>
          <path d="m4.93 4.93 1.41 1.41"></path>
          <path d="m17.66 17.66 1.41 1.41"></path>
          <path d="M2 12h2"></path>
          <path d="M20 12h2"></path>
          <path d="m6.34 17.66-1.41 1.41"></path>
          <path d="m19.07 4.93-1.41 1.41"></path>
        </svg>
      </div>
      <div class="brand-text">
        <h2>Index Solar Registry</h2>
        <p>Inverter & Account Lookup System</p>
      </div>
    </a>
    <div class="nav-links">
      <a href="dashboard.php" class="nav-btn">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="7" height="9" x="3" y="3" rx="1"/><rect width="7" height="5" x="14" y="3" rx="1"/><rect width="7" height="9" x="14" y="12" rx="1"/><rect width="7" height="5" x="3" y="16" rx="1"/></svg>
        Live Dashboard
      </a>
      <a href="dealer.php" class="nav-btn">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
        Dealer Portal
      </a>
    </div>
  </header>

  <!-- Hero Search Section -->
  <section class="hero-search-card">
    <h1 class="hero-title">Find Registered Inverter & Linked Mobile Number</h1>
    <p class="hero-subtitle">Input any Inverter Serial Number to instantly view owner phone, linked accounts, plant metadata, and live parameters.</p>

    <form method="GET" action="lookup_inverter.php" class="search-form" id="searchForm">
      <div class="search-input-wrap">
        <input 
          type="text" 
          name="serial" 
          id="serialInput"
          class="search-input" 
          placeholder="e.g. 202409001 or SN123456" 
          value="<?= htmlspecialchars($searchSerial) ?>" 
          autocomplete="off" 
          autofocus
          required
        />
        <button type="button" class="clear-btn" id="clearBtn" title="Clear input">&times;</button>
      </div>
      <button type="submit" class="search-btn">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
        Search Inverter
      </button>
    </form>

    <div class="recent-chips" id="recentSearches">
      <span>Recent:</span>
      <!-- Populated via JS from localStorage -->
    </div>
  </section>

  <!-- Error Banner -->
  <?php if (!empty($errorMessage)): ?>
    <div class="error-banner">
      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
      <div><?= htmlspecialchars($errorMessage) ?></div>
    </div>
  <?php endif; ?>

  <!-- Result Display -->
  <?php if ($resultData): ?>
    <div class="result-section">
      <!-- 1. Highlighted Primary Phone Card -->
      <div class="phone-highlight-card">
        <div class="phone-info-left">
          <div class="phone-icon-box">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path>
            </svg>
          </div>
          <div>
            <div class="phone-label">Primary Linked Mobile Number</div>
            <div class="phone-number-display"><?= htmlspecialchars($resultData['phone_full']) ?></div>
          </div>
        </div>

        <div class="phone-actions">
          <?php if (!empty($resultData['phone'])): ?>
            <button type="button" class="action-btn action-btn-primary" onclick="copyToClipboard('<?= htmlspecialchars($resultData['phone']) ?>', 'Phone number copied!')">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="14" height="14" x="8" y="8" rx="2" ry="2"/><path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2"/></svg>
              Copy Number
            </button>
            <a href="tel:<?= htmlspecialchars($resultData['phone']) ?>" class="action-btn action-btn-outline">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg>
              Call Owner
            </a>
            <a href="phone.php?phone=<?= urlencode($resultData['phone']) ?>" class="action-btn action-btn-outline" target="_blank">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
              View All Plants
            </a>
          <?php endif; ?>
        </div>
      </div>

      <!-- 2. Detailed Metadata Grid -->
      <div class="info-grid">
        <!-- Inverter & Plant Details -->
        <div class="card">
          <div class="card-title">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="7" width="20" height="14" rx="2" ry="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/></svg>
            Inverter & Plant Details
          </div>
          <div class="data-row">
            <span class="data-key">Serial Number</span>
            <span class="data-value mono-val" style="color:var(--accent-cyan)"><?= htmlspecialchars($resultData['serial']) ?></span>
          </div>
          <div class="data-row">
            <span class="data-key">Plant / Site Name</span>
            <span class="data-value"><?= htmlspecialchars($resultData['plant_name']) ?></span>
          </div>
          <div class="data-row">
            <span class="data-key">Device Customer</span>
            <span class="data-value"><?= htmlspecialchars($resultData['customer_name']) ?></span>
          </div>
          <?php if (!empty($resultData['given_name'])): ?>
            <div class="data-row">
              <span class="data-key">Installer Device Name</span>
              <span class="data-value"><?= htmlspecialchars($resultData['given_name']) ?></span>
            </div>
          <?php endif; ?>
          <div class="data-row">
            <span class="data-key">Capacity & Model</span>
            <span class="data-value mono-val"><?= htmlspecialchars($resultData['capacity']) ?> kW</span>
          </div>
          <div class="data-row">
            <span class="data-key">Status</span>
            <span class="data-value">
              <span class="status-pill <?= $resultData['telemetry']['status_class'] ?>">
                <?= htmlspecialchars($resultData['telemetry']['status']) ?>
              </span>
            </span>
          </div>
          <div style="margin-top: 14px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;">
            <button type="button" class="action-btn action-btn-danger" onclick="openDeleteModal('<?= htmlspecialchars($resultData['serial']) ?>', '<?= htmlspecialchars($resultData['phone']) ?>')">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path><line x1="10" y1="11" x2="10" y2="17"></line><line x1="14" y1="11" x2="14" y2="17"></line></svg>
              Unlink / Delete Inverter
            </button>
            <a href="dashboard.php?serial=<?= urlencode($resultData['serial']) ?>" target="_blank" class="nav-btn" style="color:var(--accent-cyan); border-color:rgba(0,194,255,0.4)">
              Open Inverter Dashboard &rarr;
            </a>
          </div>
        </div>

        <!-- Account & Dealer Association -->
        <div class="card">
          <div class="card-title">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
            Registered Account & Dealer
          </div>
          <div class="data-row">
            <span class="data-key">Linked Email</span>
            <span class="data-value"><?= htmlspecialchars($resultData['email']) ?></span>
          </div>
          <div class="data-row">
            <span class="data-key">Account Username</span>
            <span class="data-value"><?= htmlspecialchars($resultData['user_account']['username'] ?? 'None') ?></span>
          </div>
          <div class="data-row">
            <span class="data-key">User Role</span>
            <span class="data-value" style="text-transform: capitalize;"><?= htmlspecialchars($resultData['user_account']['role'] ?? 'Customer') ?></span>
          </div>
          <div class="data-row">
            <span class="data-key">Dealer / Installer Code</span>
            <span class="data-value mono-val" style="color:var(--accent-amber);"><?= htmlspecialchars($resultData['dealer_code']) ?></span>
          </div>
          <?php if (!empty($resultData['dealer'])): ?>
            <div class="data-row">
              <span class="data-key">Dealer Company</span>
              <span class="data-value"><?= htmlspecialchars($resultData['dealer']['company_name'] ?? $resultData['dealer']['name'] ?? '') ?></span>
            </div>
            <div class="data-row">
              <span class="data-key">Dealer Support Phone</span>
              <span class="data-value mono-val"><?= htmlspecialchars($resultData['dealer']['support_phone'] ?? $resultData['dealer']['phone'] ?? '') ?></span>
            </div>
          <?php endif; ?>
        </div>

        <!-- Site Location & Address -->
        <div class="card">
          <div class="card-title">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
            Installation Site Location
          </div>
          <div class="data-row">
            <span class="data-key">Address</span>
            <span class="data-value"><?= htmlspecialchars($resultData['address']['line1'] ?: 'Not Specified') ?></span>
          </div>
          <div class="data-row">
            <span class="data-key">City / Town</span>
            <span class="data-value"><?= htmlspecialchars($resultData['address']['city'] ?: 'Not Specified') ?></span>
          </div>
          <div class="data-row">
            <span class="data-key">District</span>
            <span class="data-value"><?= htmlspecialchars($resultData['address']['district'] ?: 'Not Specified') ?></span>
          </div>
          <div class="data-row">
            <span class="data-key">State</span>
            <span class="data-value"><?= htmlspecialchars($resultData['address']['state'] ?: 'Not Specified') ?></span>
          </div>
          <div class="data-row">
            <span class="data-key">Postal PIN</span>
            <span class="data-value mono-val"><?= htmlspecialchars($resultData['address']['pin'] ?: 'Not Specified') ?></span>
          </div>
        </div>

        <!-- Live Telemetry Summary -->
        <div class="card">
          <div class="card-title">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M13 2 3 14h9l-1 8 10-12h-9l1-8z"/></svg>
            Live Generation & Telemetry
          </div>
          <div class="metric-grid">
            <div class="metric-box accent-green">
              <div class="label">Today Energy</div>
              <div class="val"><?= number_format($resultData['telemetry']['today_kwh'], 2) ?> <span style="font-size:11px">kWh</span></div>
            </div>
            <div class="metric-box accent-blue">
              <div class="label">Current Power</div>
              <div class="val"><?= number_format($resultData['telemetry']['power_w'], 0) ?> <span style="font-size:11px">W</span></div>
            </div>
            <div class="metric-box">
              <div class="label">Total Lifetime</div>
              <div class="val"><?= number_format($resultData['telemetry']['total_kwh'], 1) ?> <span style="font-size:11px">kWh</span></div>
            </div>
            <div class="metric-box">
              <div class="label">AC Voltage</div>
              <div class="val"><?= number_format($resultData['telemetry']['voltage_ac'], 1) ?> <span style="font-size:11px">V</span></div>
            </div>
          </div>
          <div class="data-row" style="margin-top:12px;">
            <span class="data-key">Grid Frequency</span>
            <span class="data-value mono-val"><?= $resultData['telemetry']['frequency'] ?> Hz</span>
          </div>
          <div class="data-row">
            <span class="data-key">Temperature</span>
            <span class="data-value mono-val"><?= $resultData['telemetry']['temperature'] ?> °C</span>
          </div>
          <?php if (!empty($resultData['telemetry']['last_update'])): ?>
            <div class="data-row">
              <span class="data-key">Last Sync Timestamp</span>
              <span class="data-value mono-val" style="font-size:11px;"><?= htmlspecialchars($resultData['telemetry']['last_update']) ?></span>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  <?php endif; ?>
</div>

<!-- Toast Box -->
<div class="toast" id="toastBox">
  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#34D399" stroke-width="2.5"><polyline points="20 6 9 17 4 12"></polyline></svg>
  <span id="toastMsg">Copied to clipboard</span>
</div>

<!-- Unlink / Delete Modal -->
<div class="modal-backdrop" id="deleteModal">
  <div class="modal-box">
    <div class="modal-header">
      <div class="modal-icon-danger">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path><line x1="10" y1="11" x2="10" y2="17"></line><line x1="14" y1="11" x2="14" y2="17"></line></svg>
      </div>
      <div>
        <div class="modal-title">Unlink or Delete Inverter</div>
        <div style="font-size:12px; color:var(--accent-cyan); font-family:'JetBrains Mono',monospace;" id="modalSerialDisplay">Serial: —</div>
      </div>
    </div>

    <div id="modalOptionView">
      <div class="modal-body">
        Select the deletion mode for this inverter:
      </div>

      <!-- Option 1: Unlink from Account (Safe with OTP) -->
      <div class="modal-option-card" onclick="startUnlinkOtpFlow('unlink')">
        <div class="modal-option-title" style="color:#38BDF8;">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"></path><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"></path><line x1="2" y1="2" x2="22" y2="22"></line></svg>
          Unlink from Account & Phone (SMS OTP Verified)
        </div>
        <div class="modal-option-desc">
          Sends an SMS verification OTP to the registered owner mobile. Once verified, releases the inverter so it can be bound to any new account or Gmail without duplicate conflicts.
        </div>
      </div>

      <!-- Option 2: Full Delete (Permanent with OTP) -->
      <div class="modal-option-card" onclick="startUnlinkOtpFlow('delete')" style="border-color:rgba(244,63,94,0.3);">
        <div class="modal-option-title" style="color:#FB7185;">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
          Permanently Delete Inverter Record
        </div>
        <div class="modal-option-desc">
          Completely deletes the inverter and its live telemetry records from the database. Requires owner OTP verification.
        </div>
      </div>
    </div>

    <!-- OTP Input View (Appears after OTP is sent) -->
    <div id="modalOtpView" style="display:none;">
      <div class="modal-body" id="modalOtpInstructions" style="margin-bottom:14px;">
        A 6-digit verification code has been sent to the registered mobile number.
      </div>
      <div style="margin-bottom:16px;">
        <input 
          type="text" 
          id="unlinkOtpInput" 
          maxlength="6" 
          placeholder="• • • • • •" 
          style="width:100%; height:50px; background:#091322; border:1.5px solid var(--accent-cyan); border-radius:12px; color:#FFFFFF; font-size:22px; text-align:center; font-family:'JetBrains Mono',monospace; letter-spacing:6px; outline:none;"
        />
      </div>
      <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
        <button type="button" class="chip-btn" onclick="resendUnlinkOtp()" id="resendOtpBtn">Resend OTP</button>
        <span id="otpCountdown" style="font-size:12px; color:var(--text-dim);"></span>
      </div>
    </div>

    <div id="modalStatusMsg" style="display:none; font-size:13px; padding:10px; border-radius:8px; margin-top:10px;"></div>

    <div class="modal-actions">
      <button type="button" class="action-btn action-btn-outline" onclick="closeDeleteModal()">Cancel</button>
      <button type="button" class="action-btn action-btn-danger" id="confirmOtpBtn" style="display:none;" onclick="submitUnlinkWithOtp()">
        Verify & Authorize
      </button>
    </div>
  </div>
</div>

<script>
  const inputEl = document.getElementById('serialInput');
  const clearBtn = document.getElementById('clearBtn');
  const toastBox = document.getElementById('toastBox');
  const toastMsg = document.getElementById('toastMsg');
  const recentBox = document.getElementById('recentSearches');

  // Input clear button toggle
  inputEl.addEventListener('input', () => {
    clearBtn.style.display = inputEl.value.trim() ? 'block' : 'none';
  });
  if (inputEl.value.trim()) clearBtn.style.display = 'block';

  clearBtn.addEventListener('click', () => {
    inputEl.value = '';
    clearBtn.style.display = 'none';
    inputEl.focus();
  });

  // Copy to clipboard helper
  function copyToClipboard(text, msg) {
    if (navigator.clipboard) {
      navigator.clipboard.writeText(text).then(() => showToast(msg || 'Copied!'));
    } else {
      const ta = document.createElement('textarea');
      ta.value = text;
      document.body.appendChild(ta);
      ta.select();
      document.execCommand('copy');
      document.body.removeChild(ta);
      showToast(msg || 'Copied!');
    }
  }

  function showToast(msg) {
    toastMsg.innerText = msg;
    toastBox.style.display = 'flex';
    setTimeout(() => {
      toastBox.style.display = 'none';
    }, 2400);
  }

  // Delete & Unlink Modal handlers with OTP verification
  let activeDeleteSerial = '';
  let activeDeletePhone = '';
  let activeDeleteMode = 'unlink';
  let unlinkSessionId = '';

  function openDeleteModal(serial, phone) {
    activeDeleteSerial = serial;
    activeDeletePhone = phone;
    unlinkSessionId = '';
    document.getElementById('modalSerialDisplay').innerText = `Serial: ${serial}${phone ? ' (Owner: +91 ' + phone + ')' : ''}`;
    document.getElementById('modalOptionView').style.display = 'block';
    document.getElementById('modalOtpView').style.display = 'none';
    document.getElementById('confirmOtpBtn').style.display = 'none';
    document.getElementById('modalStatusMsg').style.display = 'none';
    document.getElementById('deleteModal').style.display = 'flex';
  }

  function closeDeleteModal() {
    document.getElementById('deleteModal').style.display = 'none';
  }

  async function startUnlinkOtpFlow(mode) {
    if (!activeDeleteSerial) return;
    activeDeleteMode = mode;

    const statusEl = document.getElementById('modalStatusMsg');
    statusEl.style.display = 'block';
    statusEl.style.background = 'rgba(0,194,255,0.15)';
    statusEl.style.color = '#38BDF8';
    statusEl.innerText = '⏳ Requesting verification OTP to registered mobile...';

    try {
      const resp = await fetch('delete_inverter.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          action: 'request_unlink_otp',
          serial: activeDeleteSerial,
          phone: activeDeletePhone,
        })
      });

      const resJson = await resp.json();

      if (resJson.is_unclaimed) {
        // No phone attached, perform direct unlink
        executeDirectUnlink(mode);
        return;
      }

      if (resJson.success) {
        unlinkSessionId = resJson.session_id || '';
        document.getElementById('modalOptionView').style.display = 'none';
        document.getElementById('modalOtpView').style.display = 'block';
        document.getElementById('confirmOtpBtn').style.display = 'inline-flex';
        document.getElementById('confirmOtpBtn').innerText = mode === 'unlink' ? 'Verify & Unlink' : 'Verify & Delete';
        document.getElementById('modalOtpInstructions').innerHTML = `Enter the 6-digit verification code sent to <strong>${resJson.masked_phone || 'the registered number'}</strong> to authorize ${mode === 'unlink' ? 'unlinking' : 'deletion'} of inverter <strong>${activeDeleteSerial}</strong>.`;
        
        statusEl.style.display = 'none';
        const otpInput = document.getElementById('unlinkOtpInput');
        otpInput.value = '';
        otpInput.focus();
      } else {
        statusEl.style.background = 'rgba(244,63,94,0.2)';
        statusEl.style.color = '#FDA4AF';
        statusEl.innerText = `❌ ${resJson.message || 'Failed to send OTP.'}`;
      }
    } catch (err) {
      statusEl.style.background = 'rgba(244,63,94,0.2)';
      statusEl.style.color = '#FDA4AF';
      statusEl.innerText = `❌ Network error: ${err}`;
    }
  }

  async function resendUnlinkOtp() {
    startUnlinkOtpFlow(activeDeleteMode);
  }

  async function submitUnlinkWithOtp() {
    const otpVal = document.getElementById('unlinkOtpInput').value.trim();
    if (otpVal.length < 4) {
      alert('Please enter a valid 6-digit OTP code.');
      return;
    }

    const statusEl = document.getElementById('modalStatusMsg');
    statusEl.style.display = 'block';
    statusEl.style.background = 'rgba(0,194,255,0.15)';
    statusEl.style.color = '#38BDF8';
    statusEl.innerText = '⏳ Verifying OTP code...';

    try {
      const resp = await fetch('delete_inverter.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          action: activeDeleteMode === 'unlink' ? 'verify_and_unlink' : 'delete',
          mode: activeDeleteMode,
          serial: activeDeleteSerial,
          phone: activeDeletePhone,
          otp: otpVal,
          session_id: unlinkSessionId,
        })
      });

      const resJson = await resp.json();
      if (resJson.status === 'success' || resJson.success === true) {
        statusEl.style.background = 'rgba(16,185,129,0.2)';
        statusEl.style.color = '#34D399';
        statusEl.innerText = `✅ ${resJson.message || 'Inverter unlinked successfully!'}`;

        setTimeout(() => {
          closeDeleteModal();
          showToast(resJson.message || 'Inverter unlinked successfully!');
          window.location.href = `lookup_inverter.php?serial=${encodeURIComponent(activeDeleteSerial)}`;
        }, 1400);
      } else {
        statusEl.style.background = 'rgba(244,63,94,0.2)';
        statusEl.style.color = '#FDA4AF';
        statusEl.innerText = `❌ ${resJson.message || 'Invalid OTP code. Please try again.'}`;
      }
    } catch (err) {
      statusEl.style.background = 'rgba(244,63,94,0.2)';
      statusEl.style.color = '#FDA4AF';
      statusEl.innerText = `❌ Network error: ${err}`;
    }
  }

  async function executeDirectUnlink(mode) {
    const statusEl = document.getElementById('modalStatusMsg');
    statusEl.style.display = 'block';
    statusEl.innerText = '⏳ Unlinking unclaimed inverter...';

    try {
      const resp = await fetch('delete_inverter.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          action: mode,
          mode: mode,
          serial: activeDeleteSerial,
        })
      });

      const resJson = await resp.json();
      if (resJson.status === 'success' || resJson.success === true) {
        statusEl.style.background = 'rgba(16,185,129,0.2)';
        statusEl.style.color = '#34D399';
        statusEl.innerText = `✅ ${resJson.message || 'Inverter unlinked successfully!'}`;
        setTimeout(() => {
          closeDeleteModal();
          window.location.href = `lookup_inverter.php?serial=${encodeURIComponent(activeDeleteSerial)}`;
        }, 1200);
      } else {
        statusEl.style.background = 'rgba(244,63,94,0.2)';
        statusEl.style.color = '#FDA4AF';
        statusEl.innerText = `❌ ${resJson.message || 'Failed to unlink inverter.'}`;
      }
    } catch(err) {
      statusEl.style.background = 'rgba(244,63,94,0.2)';
      statusEl.style.color = '#FDA4AF';
      statusEl.innerText = `❌ Network error: ${err}`;
    }
  }

  // Manage Recent Searches in LocalStorage
  const RECENT_KEY = 'idx_inverter_lookup_history';
  function saveRecentSearch(serial) {
    if (!serial) return;
    try {
      let list = JSON.parse(localStorage.getItem(RECENT_KEY) || '[]');
      list = list.filter(s => s.toLowerCase() !== serial.toLowerCase());
      list.unshift(serial);
      if (list.length > 6) list = list.slice(0, 6);
      localStorage.setItem(RECENT_KEY, JSON.stringify(list));
    } catch(e) {}
  }

  function renderRecentSearches() {
    try {
      const list = JSON.parse(localStorage.getItem(RECENT_KEY) || '[]');
      if (list.length === 0) {
        recentBox.style.display = 'none';
        return;
      }
      recentBox.style.display = 'flex';
      recentBox.innerHTML = '<span>Recent:</span>';
      list.forEach(item => {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'chip-btn';
        btn.innerText = item;
        btn.onclick = () => {
          inputEl.value = item;
          document.getElementById('searchForm').submit();
        };
        recentBox.appendChild(btn);
      });
    } catch(e) {}
  }

  <?php if (!empty($searchSerial) && $resultData): ?>
    saveRecentSearch(<?= json_encode($resultData['serial']) ?>);
  <?php endif; ?>

  renderRecentSearches();
</script>
</body>
</html>
