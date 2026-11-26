
<?php
session_start();
require_once 'config/db.php';

/** @var mysqli $conn */

// Check cart
if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
    header('Location: shop.php');
    exit();
}

// Check login
if (!isset($_SESSION['logged_user'])) {
    $_SESSION['errors'] = ['Please login before placing an order'];
    header('Location: login.php');
    exit();
}

$errors = [];

if (isset($_POST['confirm_order'])) {

    // Get form data
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $postalCode = trim($_POST['postal_code'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $paymentType = $_POST['payment_type'] ?? '';

    // Validate payment method
    $allowedPayments = [
        'Cash_on_Delivery',
        'Credit_Card',
        'Fawry'
    ];

    if (!in_array($paymentType, $allowedPayments, true)) {
        $errors[] = 'Invalid payment method';
    }

    // Validate required fields
    if (
        empty($name) ||
        empty($email) ||
        empty($address) ||
        empty($city) ||
        empty($postalCode) ||
        empty($phone)
    ) {
        $errors[] = 'All fields are required';
    }

    // Validate email
    if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Invalid Email format';
    }

    // Save order if there are no errors
    if (empty($errors)) {

        $subTotal = 0;

        foreach ($_SESSION['cart'] as $item) {
            $subTotal += $item['price'] * $item['cart_quantity'];
        }

        // Coupon discount
        $couponDiscount = 0;

        if (isset($_SESSION['coupon'])) {
            $couponDiscount = $subTotal * ($_SESSION['coupon']['discount'] / 100);
        }

        // Calculate total
        $shipping = 50;
        $afterDiscount = $subTotal - $couponDiscount;
        $tax = $afterDiscount * 0.14;
        $total = $afterDiscount + $shipping + $tax;

        $userId = $_SESSION['logged_user']['id'];

        try {

            // Start transaction
            mysqli_begin_transaction($conn);

            // Insert order
            $sql = "INSERT INTO orders
            (
                user_id,
                customer_name,
                customer_email,
                customer_phone,
                shipping_address,
                city,
                postal_code,
                payment_method,
                status,
                total
            )
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?)";

            $stmt = mysqli_prepare($conn, $sql);

            mysqli_stmt_bind_param(
                $stmt,
                "isssssssd",
                $userId,
                $name,
                $email,
                $phone,
                $address,
                $city,
                $postalCode,
                $paymentType,
                $total
            );

            mysqli_stmt_execute($stmt);

            // Get new order ID
            $orderId = mysqli_insert_id($conn);

            // Insert order items
            $itemSql = "INSERT INTO order_items
            (
                order_id,
                product_id,
                product_title,
                quantity,
                unit_price
            )
            VALUES (?, ?, ?, ?, ?)";

            $itemStmt = mysqli_prepare($conn, $itemSql);

            foreach ($_SESSION['cart'] as $productId => $item) {

                $productTitle = $item['title'];
                $quantity = $item['cart_quantity'];
                $unitPrice = $item['price'];

                mysqli_stmt_bind_param(
                    $itemStmt,
                    "iisid",
                    $orderId,
                    $productId,
                    $productTitle,
                    $quantity,
                    $unitPrice
                );

                mysqli_stmt_execute($itemStmt);
            }

            // Commit transaction
            mysqli_commit($conn);

            // Clear cart after successful order
            unset($_SESSION['cart']);
            unset($_SESSION['coupon']);

            $_SESSION['success'] = ['Order confirmed successfully'];

            header('Location: shop.php');
            exit();

        } catch (Throwable $e) {

            mysqli_rollback($conn);

            $_SESSION['errors'] = ['Failed to save order. Please try again.'];

            header('Location: confirmOrder.php');
            exit();
        }
    }
}
?>

<?php include 'inc/header.php'; ?>

<section id="cart-add" class="section-p1">

    <div id="subTotal">

        <h3>Confirm Order</h3>
<h4>Order Summary</h4>

<table>
    <thead>
        <tr>
            <th>Product</th>
            <th>Price</th>
            <th>Quantity</th>
            <th>Subtotal</th>
        </tr>
    </thead>

    <tbody>
        <?php foreach ($_SESSION['cart'] as $id => $item): ?>

            <tr>
                <td>
                    <?= htmlspecialchars($item['title']) ?>
                </td>

                <td>
                    <?= number_format($item['price'], 2) ?> EGP
                </td>

                <td>
                    <?= $item['cart_quantity'] ?>
                </td>

                <td>
                    <?= number_format(
                        $item['price'] * $item['cart_quantity'],
                        2
                    ) ?> EGP
                </td>
            </tr>

        <?php endforeach; ?>
    </tbody>
</table>
        <?php if (!empty($errors)): ?>

            <div class="error-message">
                <?php foreach ($errors as $error): ?>
                    <p>
                        <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                    </p>
                <?php endforeach; ?>
            </div>

        <?php endif; ?>

        <form class="col-4" action="confirmOrder.php" method="POST">

            <label>Name</label>
            <input type="text" name="name" required>

            <label>Email</label>
            <input type="email" name="email" required>

            <label>Address</label>
            <input type="text" name="address" required>

            <label>City</label>
            <input type="text" name="city" required>

            <label>Postal Code</label>
            <input type="text" name="postal_code" required>

            <label>Phone</label>
            <input type="text" name="phone" required>

            <label>Payment Type</label>

            <select name="payment_type" required>

                <option value="Cash_on_Delivery">
                    Cash on Delivery
                </option>

                <option value="Credit_Card">
                    Credit Card
                </option>

                <option value="Fawry">
                    Fawry
                </option>

            </select>

            <button
                class="normal"
                type="submit"
                name="confirm_order">
                Proceed To Checkout
            </button>

        </form>

    </div>

</section>

<?php include 'inc/footer.php'; ?>
