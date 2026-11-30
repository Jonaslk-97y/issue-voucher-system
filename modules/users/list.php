<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';
requireRole('admin');

$search = trim($_GET['search'] ?? '');
$status = $_GET['status'] ?? '';
$roles = getUserRoles();

try {
    $sql = "SELECT id, username, full_name, email, role, is_active, last_login, created_at
            FROM users WHERE 1=1";
    $params = [];

    if ($search !== '') {
        $sql .= " AND (username LIKE ? OR full_name LIKE ? OR email LIKE ?)";
        $term = "%{$search}%";
        array_push($params, $term, $term, $term);
    }
    if ($status === 'active') {
        $sql .= " AND is_active = 1";
    } elseif ($status === 'inactive') {
        $sql .= " AND is_active = 0";
    }
    $sql .= " ORDER BY is_active DESC, full_name ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $users = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("List users error: " . $e->getMessage());
    $users = [];
    $error = 'Error loading users.';
}

$messages = [
    'added'   => 'User account created successfully.',
    'updated' => 'User account updated successfully.',
];

include_once '../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0"><i class="bi bi-people"></i> User Accounts</h4>
    <a href="add.php" class="btn btn-primary"><i class="bi bi-person-plus"></i> Add User</a>
</div>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>
<?php if (isset($messages[$_GET['success'] ?? ''])): ?>
    <div class="alert alert-success"><?php echo $messages[$_GET['success']]; ?></div>
<?php endif; ?>

<div class="card mb-3">
    <div class="card-body">
        <form method="GET" class="row g-2">
            <div class="col-md-6">
                <input type="text" class="form-control" name="search" placeholder="Search name, username or email"
                       value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <div class="col-md-3">
                <select class="form-select" name="status">
                    <option value="">All Users</option>
                    <option value="active" <?php echo $status === 'active' ? 'selected' : ''; ?>>Active</option>
                    <option value="inactive" <?php echo $status === 'inactive' ? 'selected' : ''; ?>>Deactivated</option>
                </select>
            </div>
            <div class="col-md-3 d-grid">
                <button type="submit" class="btn btn-outline-secondary"><i class="bi bi-search"></i> Filter</button>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Full Name</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Last Login</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$users): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">No users found.</td></tr>
                <?php endif; ?>
                <?php foreach ($users as $user): ?>
                    <tr class="<?php echo $user['is_active'] ? '' : 'text-muted'; ?>">
                        <td>
                            <?php echo htmlspecialchars($user['full_name']); ?>
                            <?php if ($user['id'] == $_SESSION['user_id']): ?>
                                <span class="badge bg-light text-dark border">You</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo htmlspecialchars($user['username']); ?></td>
                        <td><?php echo htmlspecialchars($user['email'] ?? ''); ?></td>
                        <td>
                            <span class="badge <?php echo $user['role'] === 'admin' ? 'bg-primary' : 'bg-secondary'; ?>">
                                <?php echo htmlspecialchars($roles[$user['role']] ?? $user['role']); ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($user['is_active']): ?>
                                <span class="badge bg-success">Active</span>
                            <?php else: ?>
                                <span class="badge bg-danger">Deactivated</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo $user['last_login'] ? date('d M Y H:i', strtotime($user['last_login'])) : 'Never'; ?></td>
                        <td class="text-end">
                            <a href="edit.php?id=<?php echo (int) $user['id']; ?>" class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-pencil"></i> Edit
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include_once '../../includes/footer.php'; ?>
