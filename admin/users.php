<?php
$page_title = 'Manage Users';
include __DIR__ . '/header.php';

$db = getDB();
$users = $db->query("SELECT * FROM users ORDER BY created_at DESC");
?>

<div class="content-card">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h5 class="fw-bold mb-0">Registered Users (<?= $users->num_rows ?>)</h5>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Status</th>
                    <th>Joined</th>
                    <th>Orders</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($users && $users->num_rows > 0): ?>
                    <?php while ($u = $users->fetch_assoc()):
                        $order_count = $db->query("SELECT COUNT(*) as cnt FROM orders WHERE user_id = {$u['id']}")->fetch_assoc()['cnt'];
                    ?>
                    <tr>
                        <td><span class="fw-semibold">#<?= $u['id'] ?></span></td>
                        <td><?= htmlspecialchars($u['full_name']) ?></td>
                        <td><?= htmlspecialchars($u['username']) ?></td>
                        <td><?= htmlspecialchars($u['email']) ?></td>
                        <td><?= htmlspecialchars($u['phone'] ?? 'N/A') ?></td>
                        <td>
                            <?php if ($u['is_active']): ?>
                                <span class="badge bg-success">Active</span>
                            <?php else: ?>
                                <span class="badge bg-secondary">Inactive</span>
                            <?php endif; ?>
                        </td>
                        <td><small class="text-muted"><?= date('M j, Y', strtotime($u['created_at'])) ?></small></td>
                        <td><span class="badge bg-info"><?= $order_count ?></span></td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="8" class="text-center py-4 text-muted">No users yet</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/footer.php'; ?>
