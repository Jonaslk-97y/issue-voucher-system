<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';
requireRole('admin');

$user_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$user_id) {
    header('Location: list.php');
    exit();
}

$stmt = $pdo->prepare("SELECT id, username, full_name, email, role, is_active, last_login, created_at FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();
if (!$user) {
    header('Location: list.php');
    exit();
}

$error = '';
$roles = getUserRoles();
$is_self = ($user['id'] == $_SESSION['user_id']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        verifyCsrf();

        $full_name = trim($_POST['full_name'] ?? '');
        $email     = trim($_POST['email'] ?? '');
        $role      = $_POST['role'] ?? '';
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        $password  = $_POST['new_password'] ?? '';
        $confirm   = $_POST['confirm_password'] ?? '';

        if ($full_name === '' || mb_strlen($full_name) > 100) {
            throw new Exception('Full name is required (max 100 characters).');
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Please enter a valid email address.');
        }
        if (!isset($roles[$role])) {
            throw new Exception('Please select a valid role.');
        }

        // Prevent lock-outs
        if ($is_self && (!$is_active || $role !== 'admin')) {
            throw new Exception('You cannot deactivate your own account or remove your own administrator role.');
        }
        if ($user['role'] === 'admin' && $user['is_active'] && ($role !== 'admin' || !$is_active)
            && countActiveAdmins($user['id']) === 0) {
            throw new Exception('This is the only active administrator. Make another user an administrator first.');
        }

        $reset_password = ($password !== '' || $confirm !== '');
        if ($reset_password && ($msg = passwordError($password, $confirm))) {
            throw new Exception($msg);
        }

        $pdo->beginTransaction();

        $stmt = $pdo->prepare("UPDATE users SET full_name = ?, email = ?, role = ?, is_active = ? WHERE id = ?");
        $stmt->execute([$full_name, $email !== '' ? $email : null, $role, $is_active, $user['id']]);

        if ($reset_password) {
            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
        }

        $changes = [];
        if ($role !== $user['role']) $changes[] = "role: {$user['role']} -> {$role}";
        if ($is_active != $user['is_active']) $changes[] = $is_active ? 'reactivated' : 'deactivated';
        if ($reset_password) $changes[] = 'password reset';
        logActivity($_SESSION['user_id'], 'Updated user account', 'users', $user['id'],
            "User: {$user['username']}" . ($changes ? ' (' . implode(', ', $changes) . ')' : ''));

        $pdo->commit();

        if ($is_self) {
            $_SESSION['user_name'] = $full_name;
            $_SESSION['user_email'] = $email;
        }

        header('Location: list.php?success=updated');
        exit();
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error = $e->getMessage();
    }
}

// Form values: submitted values after an error, otherwise the stored ones
$form = $_SERVER['REQUEST_METHOD'] === 'POST' ? [
    'full_name' => $_POST['full_name'] ?? '',
    'email'     => $_POST['email'] ?? '',
    'role'      => $_POST['role'] ?? $user['role'],
    'is_active' => isset($_POST['is_active']),
] : $user;

include_once '../../includes/header.php';
?>

<div class="row">
    <div class="col-md-8 offset-md-2">
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-pencil"></i> Edit User: <?php echo htmlspecialchars($user['username']); ?></h5>
            </div>
            <div class="card-body">
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <p class="text-muted small">
                    Created <?php echo date('d M Y', strtotime($user['created_at'])); ?> &middot;
                    Last login: <?php echo $user['last_login'] ? date('d M Y H:i', strtotime($user['last_login'])) : 'Never'; ?>
                </p>

                <form method="POST" action="" autocomplete="off">
                    <?php echo csrfField(); ?>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="full_name" class="form-label">Full Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="full_name" name="full_name" maxlength="100" required
                                   value="<?php echo htmlspecialchars($form['full_name']); ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Username</label>
                            <input type="text" class="form-control" value="<?php echo htmlspecialchars($user['username']); ?>" disabled>
                            <small class="text-muted">Usernames cannot be changed</small>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" class="form-control" id="email" name="email" maxlength="100"
                                   value="<?php echo htmlspecialchars($form['email'] ?? ''); ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="role" class="form-label">Role <span class="text-danger">*</span></label>
                            <select class="form-select" id="role" name="role" required>
                                <?php foreach ($roles as $value => $label): ?>
                                    <option value="<?php echo $value; ?>" <?php echo $form['role'] === $value ? 'selected' : ''; ?>>
                                        <?php echo $label; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="form-check form-switch mb-4">
                        <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1"
                               <?php echo $form['is_active'] ? 'checked' : ''; ?>>
                        <label class="form-check-label" for="is_active">Account active</label>
                        <div><small class="text-muted">Deactivated users cannot log in. Their voucher history is kept.</small></div>
                    </div>

                    <h6 class="border-top pt-3">Reset Password</h6>
                    <p class="text-muted small">Leave blank to keep the current password.</p>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="new_password" class="form-label">New Password</label>
                            <input type="password" class="form-control" id="new_password" name="new_password"
                                   minlength="8" autocomplete="new-password">
                            <small class="text-muted">At least 8 characters, with a letter and a number</small>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="confirm_password" class="form-label">Confirm New Password</label>
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password"
                                   minlength="8" autocomplete="new-password">
                        </div>
                    </div>

                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <a href="list.php" class="btn btn-secondary me-md-2">Cancel</a>
                        <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include_once '../../includes/footer.php'; ?>
