<?php
// Generate unique voucher number
function generateVoucherNumber() {
    return 'IV' . date('Y') . '-' . str_pad(rand(1, 99999), 5, '0', STR_PAD_LEFT);
}

// Generate unique kit issue sheet number
function generateKitIssueNumber() {
    global $pdo;
    do {
        $number = 'KIT' . date('Y') . '-' . str_pad(rand(1, 99999), 5, '0', STR_PAD_LEFT);
        $stmt = $pdo->prepare("SELECT id FROM kit_issues WHERE kit_issue_no = ?");
        $stmt->execute([$number]);
    } while ($stmt->fetch());
    return $number;
}

// Get kit issue by ID with related names
function getKitIssueById($id) {
    global $pdo;
    $stmt = $pdo->prepare(
        "SELECT ki.*, u.full_name as issued_by_name, u.email as issued_by_email,
         l1.location_name as from_office_name, l2.location_name as to_office_name
         FROM kit_issues ki
         JOIN users u ON ki.issued_by = u.id
         JOIN locations l1 ON ki.from_office = l1.id
         JOIN locations l2 ON ki.to_office = l2.id
         WHERE ki.id = ?"
    );
    $stmt->execute([$id]);
    return $stmt->fetch();
}

// Sanitize input
function sanitize($input) {
    return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
}

// Validate serial number format
function validateSerialNumber($serial) {
    return preg_match('/^[A-Za-z0-9\-]{5,50}$/', $serial);
}

// Get asset by ID
function getAssetById($id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM assets WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

// Get user by ID
function getUserById($id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT id, username, full_name, email, role FROM users WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

// User roles available in the system (value => label)
function getUserRoles() {
    return [
        'staff' => 'Staff',
        'admin' => 'Administrator',
    ];
}

// Validate username: 3-50 letters, numbers, dots, underscores or hyphens
function validateUsername($username) {
    return preg_match('/^[A-Za-z0-9._-]{3,50}$/', $username);
}

// Validate password strength; returns an error message or null if OK
function passwordError($password, $confirm) {
    if (strlen($password) < 8) {
        return 'Password must be at least 8 characters.';
    }
    if (!preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
        return 'Password must contain at least one letter and one number.';
    }
    if ($password !== $confirm) {
        return 'Passwords do not match.';
    }
    return null;
}

// Count active administrators (optionally ignoring one user)
function countActiveAdmins($exclude_id = null) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE role = 'admin' AND is_active = 1 AND id != ?");
    $stmt->execute([$exclude_id ?? 0]);
    return (int) $stmt->fetchColumn();
}

// Get location by ID
function getLocationById($id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM locations WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

// Check if asset is available
function isAssetAvailable($asset_id) {
    global $pdo;
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) as count FROM issue_vouchers 
         WHERE asset_id = ? AND status = 'issued'"
    );
    $stmt->execute([$asset_id]);
    $result = $stmt->fetch();
    return $result['count'] == 0;
}

// Get all available assets
function getAvailableAssets() {
    global $pdo;
    $stmt = $pdo->query(
        "SELECT a.* FROM assets a 
         WHERE a.status = 'available' 
         AND NOT EXISTS (
             SELECT 1 FROM issue_vouchers iv 
             WHERE iv.asset_id = a.id AND iv.status = 'issued'
         )
         ORDER BY a.device_name"
    );
    return $stmt->fetchAll();
}

// Get all users except current
function getAllUsers($exclude_id = null) {
    global $pdo;
    $sql = "SELECT id, username, full_name, email, role FROM users WHERE is_active = 1";
    if ($exclude_id) {
        $sql .= " AND id != ?";
    }
    $sql .= " ORDER BY full_name";
    $stmt = $pdo->prepare($sql);
    if ($exclude_id) {
        $stmt->execute([$exclude_id]);
    } else {
        $stmt->execute();
    }
    return $stmt->fetchAll();
}

// Get all locations
function getAllLocations() {
    global $pdo;
    $stmt = $pdo->query("SELECT * FROM locations ORDER BY location_name");
    return $stmt->fetchAll();
}

// Create voucher copies
function createVoucherCopies($voucher_id, $issued_by, $received_by) {
    global $pdo;
    
    // Original copy - goes to IT Senior
    $stmt = $pdo->prepare(
        "INSERT INTO voucher_copies (voucher_id, copy_type, holder_id) VALUES (?, 'original', ?)"
    );
    $stmt->execute([$voucher_id, $issued_by]);
    
    // Office copy - stays at issuing office
    $stmt = $pdo->prepare(
        "INSERT INTO voucher_copies (voucher_id, copy_type, holder_id) VALUES (?, 'office_copy', ?)"
    );
    $stmt->execute([$voucher_id, $issued_by]);
    
    // Receiver copy - goes to receiving party
    $stmt = $pdo->prepare(
        "INSERT INTO voucher_copies (voucher_id, copy_type, holder_id) VALUES (?, 'receiver_copy', ?)"
    );
    $stmt->execute([$voucher_id, $received_by]);
}

// Display flash message
function showMessage($type, $message) {
    $alert_class = $type === 'success' ? 'alert-success' : 
                   ($type === 'error' ? 'alert-danger' : 'alert-info');
    echo "<div class='alert {$alert_class} alert-dismissible fade show' role='alert'>
            {$message}
            <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
          </div>";
}
?>