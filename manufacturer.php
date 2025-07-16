<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

require_once 'db_connect.php';
session_start();

// Authentication check
if (!isset($_SESSION['user_id']) {
    http_response_code(401);
    echo json_encode(["status" => "error", "message" => "Unauthorized"]);
    exit;
}

$response = ["status" => "error", "message" => "Invalid request"];
$requestMethod = $_SERVER['REQUEST_METHOD'];

try {
    $conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);
    
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }

    if ($requestMethod === 'GET') {
        // Handle different GET requests based on parameters
        if (isset($_GET['action'])) {
            switch ($_GET['action']) {
                case 'get_dealers':
                    $response = getDealersWithStats($conn);
                    break;
                case 'get_users':
                    $response = getUsers($conn);
                    break;
                default:
                    $response = ["status" => "error", "message" => "Invalid action"];
            }
        } else {
            // Default GET - get dashboard summary
            $response = getDashboardSummary($conn);
        }
        
    } elseif ($requestMethod === 'POST') {
        $data = json_decode(file_get_contents("php://input"), true);
        
        if (isset($data['action'])) {
            switch ($data['action']) {
                case 'update_dealer':
                    $response = updateDealer($conn, $data);
                    break;
                case 'create_user':
                    $response = createUser($conn, $data);
                    break;
                case 'reset_password':
                    $response = resetPassword($conn, $data);
                    break;
                default:
                    $response = ["status" => "error", "message" => "Invalid action"];
            }
        }
    }
    
} catch (Exception $e) {
    http_response_code(500);
    $response = ["status" => "error", "message" => $e->getMessage()];
} finally {
    if (isset($conn)) $conn->close();
    echo json_encode($response);
}

// Function to get dealers with their inverter stats
function getDealersWithStats($conn) {
    $query = "
        SELECT 
            d.dealer_code,
            d.name AS dealer_name,
            d.phone AS dealer_phone,
            COUNT(c.id) AS inverter_count,
            SUM(i.capacity) AS total_capacity,
            SUM(CASE WHEN i.status = 'faulty' THEN 1 ELSE 0 END) AS faulty_count,
            SUM(CASE WHEN i.last_update < NOW() - INTERVAL 5 MINUTE THEN 1 ELSE 0 END) AS offline_count,
            SUM(idn.today_generation) AS today_generation,
            SUM(idn.total_generation) AS total_generation
        FROM dealer_data d
        LEFT JOIN customer_data c ON d.dealer_code = c.dealer_code
        LEFT JOIN inverter_data i ON c.inverter_id = i.inverter_id
        LEFT JOIN inverter_data_now idn ON c.inverter_id = idn.inverter_id
        GROUP BY d.dealer_code
    ";
    
    $result = $conn->query($query);
    $dealers = [];
    
    while ($row = $result->fetch_assoc()) {
        $dealers[] = $row;
    }
    
    return [
        "status" => "success",
        "data" => $dealers,
        "total" => count($dealers)
    ];
}

// Function to get all users
function getUsers($conn) {
    $query = "SELECT id, phone, user_type, created_at FROM users";
    $result = $conn->query($query);
    $users = [];
    
    while ($row = $result->fetch_assoc()) {
        $users[] = $row;
    }
    
    return [
        "status" => "success",
        "data" => $users,
        "total" => count($users)
    ];
}

// Function to create new user
function createUser($conn, $data) {
    if (empty($data['phone']) || empty($data['password']) || empty($data['user_type'])) {
        return ["status" => "error", "message" => "Missing required fields"];
    }
    
    // Check if phone already exists
    $check = $conn->prepare("SELECT id FROM users WHERE phone = ?");
    $check->bind_param("s", $data['phone']);
    $check->execute();
    $check->store_result();
    
    if ($check->num_rows > 0) {
        return ["status" => "error", "message" => "Phone number already registered"];
    }
    
    $hashedPassword = password_hash($data['password'], PASSWORD_DEFAULT);
    $stmt = $conn->prepare("INSERT INTO users (phone, password, user_type) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $data['phone'], $hashedPassword, $data['user_type']);
    
    if ($stmt->execute()) {
        return ["status" => "success", "message" => "User created successfully"];
    } else {
        return ["status" => "error", "message" => "Failed to create user"];
    }
}

// Function to update dealer information
function updateDealer($conn, $data) {
    if (empty($data['dealer_code'])) {
        return ["status" => "error", "message" => "Dealer code is required"];
    }
    
    $fields = [];
    $params = [];
    $types = "";
    
    if (!empty($data['name'])) {
        $fields[] = "name = ?";
        $params[] = $data['name'];
        $types .= "s";
    }
    
    if (!empty($data['phone'])) {
        $fields[] = "phone = ?";
        $params[] = $data['phone'];
        $types .= "s";
    }
    
    if (!empty($data['password'])) {
        $fields[] = "password = ?";
        $params[] = password_hash($data['password'], PASSWORD_DEFAULT);
        $types .= "s";
    }
    
    if (empty($fields)) {
        return ["status" => "error", "message" => "No fields to update"];
    }
    
    $params[] = $data['dealer_code'];
    $types .= "s";
    
    $query = "UPDATE dealer_data SET " . implode(", ", $fields) . " WHERE dealer_code = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param($types, ...$params);
    
    if ($stmt->execute()) {
        return ["status" => "success", "message" => "Dealer updated successfully"];
    } else {
        return ["status" => "error", "message" => "Failed to update dealer"];
    }
}

// Function to get dashboard summary
function getDashboardSummary($conn) {
    // Total dealers
    $dealers = $conn->query("SELECT COUNT(*) AS total FROM dealer_data")->fetch_assoc();
    
    // Total users
    $users = $conn->query("SELECT COUNT(*) AS total FROM users")->fetch_assoc();
    
    // Total inverters
    $inverters = $conn->query("SELECT COUNT(*) AS total FROM inverter_data")->fetch_assoc();
    
    // Faulty inverters
    $faulty = $conn->query("SELECT COUNT(*) AS total FROM inverter_data WHERE status = 'faulty'")->fetch_assoc();
    
    // Offline inverters (not updated in last 5 minutes)
    $offline = $conn->query("
        SELECT COUNT(*) AS total 
        FROM inverter_data_now 
        WHERE last_update < NOW() - INTERVAL 5 MINUTE
    ")->fetch_assoc();
    
    // Today's generation
    $today = $conn->query("SELECT SUM(today_generation) AS total FROM inverter_data_now")->fetch_assoc();
    
    return [
        "status" => "success",
        "data" => [
            "dealers" => $dealers['total'],
            "users" => $users['total'],
            "inverters" => $inverters['total'],
            "faulty_inverters" => $faulty['total'],
            "offline_inverters" => $offline['total'],
            "today_generation" => $today['total'] ?? 0
        ]
    ];
}
?>