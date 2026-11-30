<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';
requireRole('admin');

$error = '';
$roles = getUserRoles();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        verifyCsrf();

        $username  = trim($_POST['username'] ?? '');
        $full_name = trim($_POST['full_name'] ?? '');
        $email     = trim($_POST['email'] ?? '');
        $role      = $_POST['role'] ?? '';
        $password  = $_POST['password'] ?? '';
        $confirm   = $_POST['confirm_password'] ?? '';

        if (!validateUsername($username)) {
            throw new Exception('Username must be 3-50 characters: letters, numbers, dots, underscores or hyphens.');
        }
        if ($full_name === '' || mb_strlen($full_name) > 100) {
            throw new Exception('Full name is required (max 100 characters).');
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Please enter a valid email address.');
        }
        if (!isset($roles[$role])) {
            throw new Exception('Please select a valid role.');
        }
        if ($msg = passwordError($password, $confirm)) {
            throw new Exception($msg);
        }

        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->execute([$username]);
        if ($stmt->fetch()) {
            throw new Exception('That username is already taken.');
        }

        $stmt = $pdo->prepare(
            "INSERT INTO users (username, password, full_name, email, role, is_active)
             VALUES (?, ?, ?, ?, ?, 1)"
        );
        $stmt->execute([
            $username, password_hash($password, PASSWORD_DEFAULT), $full_name,
            $email !== '' ? $email : null, $role
        ]);
        $new_id = $pdo->lastInsertId();

        logActivity($_SESSION['user_id'], 'Created user account', 'users', $new_id,
            "User: {$username} ({$roles[$role]})");

        header('Location: list.php?success=added');
        exit();
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

include_once '../../includes/header.php';
?>

<div class="row">
    <div class="col-md-8 offset-md-2">
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-person-plus"></i> Add User</h5>
            </div>
            <div class="card-body">
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <form method="POST" action="" autocomplete="off">
                    <?php echo csrfField(); ?>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="full_name" class="form-label">Full Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="full_name" name="full_name" maxlength="100" required
                                   value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="username" class="form-label">Username <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="username" name="username" maxlength="50" required
                                   value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">
                            <small class="text-muted">Letters, numbers, dots, underscores or hyphens</small>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" class="form-control" id="email" name="email" maxlength="100"
                                   value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="role" class="form-label">Role <span class="text-danger">*</span></label>
                            <select class="form-select" id="role" name="role" required>
                                <?php foreach ($roles as $value => $label): ?>
                                    <option value="<?php echo $value; ?>" <?php echo ($_POST['role'] ?? 'staff') === $value ? 'selected' : ''; ?>>
                                        <?php echo $label; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <small class="text-muted">Administrators can manage user accounts</small>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="password" class="form-label">Temporary Password <span class="text-danger">*</span></label>
                            <input type="password" class="form-control" id="password" name="password" required
                                   minlength="8" autocomplete="new-password">
                            <small class="text-muted">At least 8 characters, with a letter and a number</small>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="confirm_password" class="form-label">Confirm Password <span class="text-danger">*</span></label>
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" required
                                   minlength="8" autocomplete="new-password">
                        </div>
                    </div>

                    <div class="alert alert-info small mb-3">
                        <i class="bi bi-info-circle"></i> Give the user this password, then ask them to change it
                        under their name &rarr; <strong>Change Password</strong> after signing in.
                    </div>

                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <a href="list.php" class="btn btn-secondary me-md-2">Cancel</a>
                        <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Create User</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include_once '../../includes/footer.php'; ?>
