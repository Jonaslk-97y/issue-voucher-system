<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';
requireLogin();

$kit_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$kit_id) {
    header('Location: list.php');
    exit();
}

try {
    $stmt = $pdo->prepare(
        "SELECT ki.*, l1.location_name as from_office_name, l2.location_name as to_office_name
         FROM kit_issues ki
         JOIN locations l1 ON ki.from_office = l1.id
         JOIN locations l2 ON ki.to_office = l2.id
         WHERE ki.id = ? AND ki.status = 'issued'"
    );
    $stmt->execute([$kit_id]);
    $kit = $stmt->fetch();

    if (!$kit) {
        header('Location: list.php');
        exit();
    }

} catch (PDOException $e) {
    error_log("Return kit issue error: " . $e->getMessage());
    header('Location: list.php');
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $return_date = sanitize($_POST['return_date'] ?? date('Y-m-d'));
        $return_condition = sanitize($_POST['return_condition'] ?? 'Good');
        $notes = sanitize($_POST['notes'] ?? '');

        $stmt = $pdo->prepare(
            "UPDATE kit_issues
             SET status = 'returned', actual_return_date = ?, kit_condition = ?
             WHERE id = ?"
        );
        $stmt->execute([$return_date, $return_condition, $kit_id]);

        logActivity(
            $_SESSION['user_id'],
            'Returned toolkit',
            'kit_issues',
            $kit_id,
            "Kit returned: {$kit['kit_issue_no']} - {$kit['toolkit_description']} - Condition: {$return_condition}" . ($notes ? " - Notes: {$notes}" : '')
        );

        $success = "Toolkit marked as returned successfully!";

        // Refresh kit data
        $stmt = $pdo->prepare(
            "SELECT ki.*, l1.location_name as from_office_name, l2.location_name as to_office_name
             FROM kit_issues ki
             JOIN locations l1 ON ki.from_office = l1.id
             JOIN locations l2 ON ki.to_office = l2.id
             WHERE ki.id = ?"
        );
        $stmt->execute([$kit_id]);
        $kit = $stmt->fetch();

    } catch (Exception $e) {
        $error = "Error processing return: " . $e->getMessage();
    }
}

include_once '../../includes/header.php';
?>

<div class="row">
    <div class="col-md-8 offset-md-2">
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-arrow-return-left"></i> Process Toolkit Return</h5>
            </div>
            <div class="card-body">
                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <?php echo $success; ?>
                        <a href="view.php?id=<?php echo $kit_id; ?>" class="alert-link">View kit issue details</a>
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>

                <?php if (!$success): ?>
                    <div class="alert alert-info">
                        <div class="row">
                            <div class="col-md-6">
                                <strong>Sheet #:</strong> <?php echo htmlspecialchars($kit['kit_issue_no']); ?><br>
                                <strong>Toolkit:</strong> <?php echo htmlspecialchars($kit['toolkit_description']); ?><br>
                                <strong>Quantity:</strong> <?php echo (int)$kit['quantity']; ?>
                            </div>
                            <div class="col-md-6">
                                <strong>Received By:</strong> <?php echo htmlspecialchars($kit['received_by_name']); ?><br>
                                <strong>From:</strong> <?php echo htmlspecialchars($kit['from_office_name']); ?><br>
                                <strong>To:</strong> <?php echo htmlspecialchars($kit['to_office_name']); ?>
                            </div>
                        </div>
                    </div>

                    <form method="POST" action="">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="return_date" class="form-label">Return Date <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="return_date" name="return_date"
                                       value="<?php echo date('Y-m-d'); ?>" required>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label for="return_condition" class="form-label">Condition on Return <span class="text-danger">*</span></label>
                                <select class="form-select" id="return_condition" name="return_condition" required>
                                    <option value="New">New</option>
                                    <option value="Good" selected>Good</option>
                                    <option value="Old">Old</option>
                                    <option value="Repairable">Repairable</option>
                                    <option value="Damaged">Damaged</option>
                                </select>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="notes" class="form-label">Return Notes</label>
                            <textarea class="form-control" id="notes" name="notes" rows="3"
                                      placeholder="Any additional notes about the return..."></textarea>
                        </div>

                        <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                            <a href="view.php?id=<?php echo $kit_id; ?>" class="btn btn-secondary me-md-2">
                                <i class="bi bi-x-circle"></i> Cancel
                            </a>
                            <button type="submit" class="btn btn-success">
                                <i class="bi bi-check-circle"></i> Confirm Return
                            </button>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include_once '../../includes/footer.php'; ?>
