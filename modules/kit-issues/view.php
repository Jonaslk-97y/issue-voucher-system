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
    $kit = getKitIssueById($kit_id);

    if (!$kit) {
        header('Location: list.php');
        exit();
    }

    // Get audit trail for this kit issue
    $stmt = $pdo->prepare(
        "SELECT * FROM audit_log
         WHERE table_name = 'kit_issues' AND record_id = ?
         ORDER BY created_at DESC LIMIT 10"
    );
    $stmt->execute([$kit_id]);
    $audit_trail = $stmt->fetchAll();

} catch (PDOException $e) {
    error_log("View kit issue error: " . $e->getMessage());
    header('Location: list.php');
    exit();
}

include_once '../../includes/header.php';
?>

<div class="row">
    <div class="col-md-12">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>
                <i class="bi bi-tools"></i> Kit Issue Sheet
                <small class="text-muted">#<?php echo htmlspecialchars($kit['kit_issue_no']); ?></small>
            </h2>
            <div>
                <a href="list.php" class="btn btn-secondary">
                    <i class="bi bi-arrow-left"></i> Back
                </a>
                <?php if ($kit['status'] === 'issued'): ?>
                    <a href="return.php?id=<?php echo $kit['id']; ?>" class="btn btn-success">
                        <i class="bi bi-arrow-return-left"></i> Process Return
                    </a>
                <?php endif; ?>
                <button onclick="window.print()" class="btn btn-primary">
                    <i class="bi bi-printer"></i> Print
                </button>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-8">
        <div class="card mb-4">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-info-circle"></i> Kit Issue Information</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-borderless">
                            <tr>
                                <td><strong>Kit Issue Sheet #:</strong></td>
                                <td><code><?php echo htmlspecialchars($kit['kit_issue_no']); ?></code></td>
                            </tr>
                            <tr>
                                <td><strong>Status:</strong></td>
                                <td>
                                    <?php $badge_class = $kit['status'] === 'issued' ? 'bg-warning' : 'bg-success'; ?>
                                    <span class="badge <?php echo $badge_class; ?>">
                                        <?php echo strtoupper($kit['status']); ?>
                                    </span>
                                </td>
                            </tr>
                            <tr>
                                <td><strong>Condition:</strong></td>
                                <td><?php echo htmlspecialchars($kit['kit_condition']); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Date Issued:</strong></td>
                                <td><?php echo date('d-m-Y', strtotime($kit['issue_date'])); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Expected Return:</strong></td>
                                <td>
                                    <?php
                                    if ($kit['expected_return_date']) {
                                        echo date('d-m-Y', strtotime($kit['expected_return_date']));
                                    } else {
                                        echo '<span class="text-muted">Not specified</span>';
                                    }
                                    ?>
                                </td>
                            </tr>
                            <?php if ($kit['actual_return_date']): ?>
                            <tr>
                                <td><strong>Actual Return:</strong></td>
                                <td><?php echo date('d-m-Y', strtotime($kit['actual_return_date'])); ?></td>
                            </tr>
                            <?php endif; ?>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-borderless">
                            <tr>
                                <td><strong>Issued By:</strong></td>
                                <td><?php echo htmlspecialchars($kit['issued_by_name']); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Issued By Email:</strong></td>
                                <td><?php echo htmlspecialchars($kit['issued_by_email']); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Received By:</strong></td>
                                <td><?php echo htmlspecialchars($kit['received_by_name']); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Quantity:</strong></td>
                                <td><?php echo (int)$kit['quantity']; ?></td>
                            </tr>
                        </table>
                    </div>
                </div>

                <div class="mt-3">
                    <strong>Toolkit Description:</strong>
                    <p class="mt-1"><?php echo nl2br(htmlspecialchars($kit['toolkit_description'])); ?></p>
                </div>

                <?php if ($kit['remarks']): ?>
                <div class="mt-3">
                    <strong>Remarks:</strong>
                    <p class="mt-1"><?php echo nl2br(htmlspecialchars($kit['remarks'])); ?></p>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Office Information -->
        <div class="card mb-4">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-geo-alt"></i> Office Movement</h5>
            </div>
            <div class="card-body">
                <div class="row text-center">
                    <div class="col-md-5">
                        <div class="p-3 bg-light rounded">
                            <h6 class="text-muted">Issuing Unit/Office</h6>
                            <h5><?php echo htmlspecialchars($kit['from_office_name']); ?></h5>
                        </div>
                    </div>
                    <div class="col-md-2 d-flex align-items-center justify-content-center">
                        <i class="bi bi-arrow-right-circle fs-1 text-primary"></i>
                    </div>
                    <div class="col-md-5">
                        <div class="p-3 bg-light rounded">
                            <h6 class="text-muted">Receiving Unit/Office</h6>
                            <h5><?php echo htmlspecialchars($kit['to_office_name']); ?></h5>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Sidebar -->
    <div class="col-md-4">
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-clock-history"></i> Audit Trail</h5>
            </div>
            <div class="card-body" style="max-height: 300px; overflow-y: auto;">
                <?php if ($audit_trail): ?>
                    <div class="timeline">
                        <?php foreach ($audit_trail as $log): ?>
                            <div class="mb-3">
                                <small class="text-muted">
                                    <?php echo date('d-m-Y H:i', strtotime($log['created_at'])); ?>
                                </small>
                                <div><?php echo htmlspecialchars($log['action']); ?></div>
                                <?php if ($log['details']): ?>
                                    <small class="text-muted"><?php echo htmlspecialchars($log['details']); ?></small>
                                <?php endif; ?>
                                <hr>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="text-muted text-center">No audit records</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include_once '../../includes/footer.php'; ?>
