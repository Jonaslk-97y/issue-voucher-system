<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';
requireLogin();

$error = '';
$success = '';

try {
    $offices = getAllLocations();
} catch (PDOException $e) {
    $error = "Error loading data: " . $e->getMessage();
    $offices = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $received_by_name = sanitize($_POST['received_by_name'] ?? '');
        $toolkit_description = sanitize($_POST['toolkit_description'] ?? '');
        $quantity = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT) ?: 1;
        $from_office = filter_input(INPUT_POST, 'from_office', FILTER_VALIDATE_INT);
        $to_office = filter_input(INPUT_POST, 'to_office', FILTER_VALIDATE_INT);
        $kit_condition = sanitize($_POST['kit_condition'] ?? 'Good');
        $issue_date = sanitize($_POST['issue_date'] ?? date('Y-m-d'));
        $expected_return_date = sanitize($_POST['expected_return_date'] ?? '');
        $remarks = sanitize($_POST['remarks'] ?? '');

        // Validation
        if (!$received_by_name || !$toolkit_description || !$from_office || !$to_office) {
            throw new Exception('Please fill in all required fields.');
        }

        if ($quantity < 1) {
            throw new Exception('Quantity must be at least 1.');
        }

        if ($from_office == $to_office) {
            throw new Exception('Issuing office and receiving office must be different.');
        }

        // Generate kit issue sheet number
        $kit_issue_no = generateKitIssueNumber();

        $stmt = $pdo->prepare(
            "INSERT INTO kit_issues
             (kit_issue_no, issue_date, issued_by, received_by_name, toolkit_description,
              quantity, from_office, to_office, kit_condition, expected_return_date, remarks, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'issued')"
        );
        $stmt->execute([
            $kit_issue_no, $issue_date, $_SESSION['user_id'], $received_by_name, $toolkit_description,
            $quantity, $from_office, $to_office, $kit_condition,
            $expected_return_date ?: null, $remarks
        ]);
        $kit_issue_id = $pdo->lastInsertId();

        // Log activity
        logActivity(
            $_SESSION['user_id'],
            'Issued toolkit',
            'kit_issues',
            $kit_issue_id,
            "Kit Issue Sheet: {$kit_issue_no} - {$toolkit_description} to {$received_by_name}"
        );

        $success = "Toolkit issued successfully! Kit Issue Sheet #: {$kit_issue_no}";

        // Clear form data
        $_POST = [];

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
                <h5 class="mb-0"><i class="bi bi-tools"></i> Issue Toolkit</h5>
            </div>
            <div class="card-body">
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <?php echo $success; ?>
                        <a href="list.php" class="alert-link">View all kit issues</a>
                    </div>
                <?php endif; ?>

                <form method="POST" action="">
                    <div class="row">
                        <div class="col-md-8 mb-3">
                            <label for="toolkit_description" class="form-label">Toolkit Description <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="toolkit_description" name="toolkit_description"
                                   placeholder="e.g., Computer hand toolkit - screwdrivers, cable tester, crimping tool"
                                   value="<?php echo htmlspecialchars($_POST['toolkit_description'] ?? ''); ?>" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="quantity" class="form-label">Quantity <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="quantity" name="quantity" value="1" min="1" required>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="received_by_name" class="form-label">Received By (Name) <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="received_by_name" name="received_by_name"
                                   placeholder="Full name of the person receiving the toolkit"
                                   value="<?php echo htmlspecialchars($_POST['received_by_name'] ?? ''); ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="kit_condition" class="form-label">Status/Condition <span class="text-danger">*</span></label>
                            <select class="form-select" id="kit_condition" name="kit_condition" required>
                                <option value="New">New</option>
                                <option value="Old">Old</option>
                                <option value="Repairable">Repairable</option>
                                <option value="Good">Good</option>
                                <option value="Damaged">Damaged</option>
                            </select>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="from_office" class="form-label">Issuing Unit/Office <span class="text-danger">*</span></label>
                            <select class="form-select" id="from_office" name="from_office" required>
                                <option value="">Select Office</option>
                                <?php foreach ($offices as $office): ?>
                                    <option value="<?php echo $office['id']; ?>">
                                        <?php echo htmlspecialchars($office['location_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="to_office" class="form-label">Receiving Unit/Office <span class="text-danger">*</span></label>
                            <select class="form-select" id="to_office" name="to_office" required>
                                <option value="">Select Office</option>
                                <?php foreach ($offices as $office): ?>
                                    <option value="<?php echo $office['id']; ?>">
                                        <?php echo htmlspecialchars($office['location_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="issue_date" class="form-label">Date Issued <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="issue_date" name="issue_date"
                                   value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="expected_return_date" class="form-label">Expected Return Date</label>
                            <input type="date" class="form-control" id="expected_return_date" name="expected_return_date">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="remarks" class="form-label">Remarks</label>
                        <textarea class="form-control" id="remarks" name="remarks" rows="3"
                                  placeholder="Any additional notes about this kit issue..."></textarea>
                    </div>

                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <a href="list.php" class="btn btn-secondary me-md-2">Cancel</a>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-circle"></i> Issue Toolkit
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include_once '../../includes/footer.php'; ?>
