<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';
requireLogin();

$search = sanitize($_GET['search'] ?? '');
$status = sanitize($_GET['status'] ?? '');
$condition = sanitize($_GET['condition'] ?? '');

try {
    $sql = "SELECT ki.*, u.full_name as issued_by_name,
            l1.location_name as from_office_name, l2.location_name as to_office_name
            FROM kit_issues ki
            JOIN users u ON ki.issued_by = u.id
            JOIN locations l1 ON ki.from_office = l1.id
            JOIN locations l2 ON ki.to_office = l2.id
            WHERE 1=1";

    $params = [];

    if ($search) {
        $sql .= " AND (ki.kit_issue_no LIKE ? OR ki.toolkit_description LIKE ? OR ki.received_by_name LIKE ?)";
        $search_param = "%{$search}%";
        $params = array_merge($params, [$search_param, $search_param, $search_param]);
    }

    if ($status) {
        $sql .= " AND ki.status = ?";
        $params[] = $status;
    }

    if ($condition) {
        $sql .= " AND ki.kit_condition = ?";
        $params[] = $condition;
    }

    $sql .= " ORDER BY ki.created_at DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $kit_issues = $stmt->fetchAll();

} catch (PDOException $e) {
    $kit_issues = [];
    $error = "Error loading kit issues: " . $e->getMessage();
}

include_once '../../includes/header.php';
?>

<div class="row mb-4">
    <div class="col-md-8">
        <h2><i class="bi bi-tools"></i> Kit Issue Sheets</h2>
    </div>
    <div class="col-md-4 text-end">
        <a href="create.php" class="btn btn-primary">
            <i class="bi bi-plus-circle"></i> Issue Toolkit
        </a>
    </div>
</div>

<!-- Search and Filter -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="">
            <div class="row g-3">
                <div class="col-md-4">
                    <input type="text" class="form-control" name="search" placeholder="Search kit issues..."
                           value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="col-md-3">
                    <select class="form-select" name="status">
                        <option value="">All Status</option>
                        <option value="issued" <?php echo $status === 'issued' ? 'selected' : ''; ?>>Issued</option>
                        <option value="returned" <?php echo $status === 'returned' ? 'selected' : ''; ?>>Returned</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <select class="form-select" name="condition">
                        <option value="">All Conditions</option>
                        <option value="New" <?php echo $condition === 'New' ? 'selected' : ''; ?>>New</option>
                        <option value="Old" <?php echo $condition === 'Old' ? 'selected' : ''; ?>>Old</option>
                        <option value="Repairable" <?php echo $condition === 'Repairable' ? 'selected' : ''; ?>>Repairable</option>
                        <option value="Good" <?php echo $condition === 'Good' ? 'selected' : ''; ?>>Good</option>
                        <option value="Damaged" <?php echo $condition === 'Damaged' ? 'selected' : ''; ?>>Damaged</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-secondary w-100">
                        <i class="bi bi-search"></i> Filter
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Kit Issues Table -->
<div class="card">
    <div class="card-body">
        <?php if (isset($error)): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>

        <?php if ($kit_issues): ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Sheet #</th>
                            <th>Toolkit</th>
                            <th>Qty</th>
                            <th>From → To</th>
                            <th>Issued By</th>
                            <th>Received By</th>
                            <th>Date</th>
                            <th>Condition</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($kit_issues as $kit): ?>
                            <tr>
                                <td>
                                    <a href="view.php?id=<?php echo $kit['id']; ?>" class="fw-bold">
                                        <?php echo htmlspecialchars($kit['kit_issue_no']); ?>
                                    </a>
                                </td>
                                <td><?php echo htmlspecialchars($kit['toolkit_description']); ?></td>
                                <td><?php echo (int)$kit['quantity']; ?></td>
                                <td>
                                    <span class="badge bg-info"><?php echo htmlspecialchars($kit['from_office_name']); ?></span>
                                    <i class="bi bi-arrow-right"></i>
                                    <span class="badge bg-primary"><?php echo htmlspecialchars($kit['to_office_name']); ?></span>
                                </td>
                                <td><?php echo htmlspecialchars($kit['issued_by_name']); ?></td>
                                <td><?php echo htmlspecialchars($kit['received_by_name']); ?></td>
                                <td><?php echo date('d-m-Y', strtotime($kit['issue_date'])); ?></td>
                                <td>
                                    <?php
                                    $cond_class = match($kit['kit_condition']) {
                                        'New' => 'bg-success',
                                        'Good' => 'bg-primary',
                                        'Old' => 'bg-secondary',
                                        'Repairable' => 'bg-warning',
                                        'Damaged' => 'bg-danger',
                                        default => 'bg-secondary'
                                    };
                                    ?>
                                    <span class="badge <?php echo $cond_class; ?>"><?php echo htmlspecialchars($kit['kit_condition']); ?></span>
                                </td>
                                <td>
                                    <?php $badge_class = $kit['status'] === 'issued' ? 'bg-warning' : 'bg-success'; ?>
                                    <span class="badge <?php echo $badge_class; ?>">
                                        <?php echo strtoupper($kit['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a href="view.php?id=<?php echo $kit['id']; ?>" class="btn btn-outline-primary">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        <?php if ($kit['status'] === 'issued'): ?>
                                            <a href="return.php?id=<?php echo $kit['id']; ?>" class="btn btn-outline-success">
                                                <i class="bi bi-arrow-return-left"></i>
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p class="text-muted text-center my-4">
                <i class="bi bi-inbox"></i> No kit issues found.
            </p>
        <?php endif; ?>
    </div>
</div>

<?php include_once '../../includes/footer.php'; ?>
