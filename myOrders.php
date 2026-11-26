<?php
session_start();

require_once 'config/db.php';

/** @var mysqli $conn */

if (!isset($_SESSION['logged_user'])) {
    header('Location: login.php');
    exit();
}

$userId = $_SESSION['logged_user']['id'];

$sql = "SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC";

$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param($stmt, "i", $userId);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$orders = mysqli_fetch_all($result, MYSQLI_ASSOC);
?>
<?php include 'inc/header.php'; ?>

<div class="container mt-5">
    <h2>My Orders</h2>

    <?php if (empty($orders)): ?>
        <p>You don't have any orders yet.</p>
    <?php else: ?>

        <table class="table table-bordered mt-3">
            <thead>
                <tr>
                    <th>Order ID</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Payment</th>
                    <th>Date</th>
                </tr>
            </thead>

            <tbody>
                <?php foreach ($orders as $order): ?>
                    <tr>
                        <td>
                        <a href="orderDetails.php?id=<?= (int) $order['id'] ?>">
                            #<?= (int) $order['id'] ?>
                        </a>
                    </td>
                        <td><?= htmlspecialchars($order['total']) ?> EGP</td>
                        <td><?= htmlspecialchars($order['status']) ?></td>
                        <td><?= htmlspecialchars($order['payment_method']) ?></td>
                        <td><?= htmlspecialchars($order['created_at']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

    <?php endif; ?>
</div>

<?php include 'inc/footer.php'; ?>