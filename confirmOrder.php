<?php
include 'inc/header.php';
require_once 'config/db.php';

if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
    header('location:shop.php');
    exit();
}

// لازم اليوزر يكون مسجّل دخول، لأن جدول orders محتاج user_id
if (!isset($_SESSION['logged_user'])) {
    $_SESSION['errors'][] = 'You must login first to confirm your order';
    header('location:login.php');
    exit();
}


if (isset($_POST['confirm_order'])) {

    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $address = trim($_POST['address']);
    $city = trim($_POST['city']);
    $postalCode = trim($_POST['postal_code']);
    $phone = trim($_POST['phone']);
    $paymentType = $_POST['payment_type'];


    $errors = [];


    if (
        empty($name) ||
        empty($email) ||
        empty($address) ||
        empty($city) ||
        empty($postalCode) ||
        empty($phone)
    ) {
        $errors[] = "All fields are required";
    }


    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid Email format";
    }

    if (empty($errors)) {

        // نجيب id اليوزر اللي مسجّل دخول
        $loggedUser = $_SESSION['logged_user'];
        if (is_array($loggedUser) && isset($loggedUser['id'])) {
            $userId = (int) $loggedUser['id'];
        } elseif (is_numeric($loggedUser)) {
            $userId = (int) $loggedUser;
        } else {
            // لو الـ session مش مخزّنة الـ id، ندوّر عليه بالإيميل
            $userId = null;
            $userStmt = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ? LIMIT 1");
            mysqli_stmt_bind_param($userStmt, 's', $email);
            mysqli_stmt_execute($userStmt);
            $userResult = mysqli_stmt_get_result($userStmt);
            if ($userRow = mysqli_fetch_assoc($userResult)) {
                $userId = (int) $userRow['id'];
            }
            mysqli_stmt_close($userStmt);
        }

        if (empty($userId)) {
            $errors[] = 'Could not find your user account. Please login again.';
        } else {

            $total = 0;
            foreach ($_SESSION['cart'] as $item) {
                $total += $item['price'] * $item['cart_quantity'];
            }

            // نحفظ الأوردر في الداتابيز: سطر في orders + سطر لكل منتج في order_items
            // والاتنين في transaction واحدة عشان يا يتسجّلوا كلهم يا ولا واحد
            mysqli_begin_transaction($conn);

            $orderSql = "INSERT INTO orders
                (user_id, customer_name, customer_email, customer_phone, shipping_address, city, postal_code, payment_method, total)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $orderStmt = mysqli_prepare($conn, $orderSql);
            mysqli_stmt_bind_param($orderStmt, 'isssssssd', $userId, $name, $email, $phone, $address, $city, $postalCode, $paymentType, $total);
            $orderSaved = mysqli_stmt_execute($orderStmt);

            $itemsSaved = false;
            $orderId = null;

            if ($orderSaved) {
                $orderId = mysqli_insert_id($conn);

                $itemSql = "INSERT INTO order_items
                    (order_id, product_id, product_title, quantity, unit_price)
                    VALUES (?, ?, ?, ?, ?)";
                $itemStmt = mysqli_prepare($conn, $itemSql);

                $itemsSaved = true;
                foreach ($_SESSION['cart'] as $productId => $item) {
                    mysqli_stmt_bind_param($itemStmt, 'iisid', $orderId, $productId, $item['title'], $item['cart_quantity'], $item['price']);
                    if (!mysqli_stmt_execute($itemStmt)) {
                        $itemsSaved = false;
                        break;
                    }
                }
                mysqli_stmt_close($itemStmt);
            }
            mysqli_stmt_close($orderStmt);

            if ($orderSaved && $itemsSaved) {
                mysqli_commit($conn);

                $order = [
                    'id' => $orderId,
                    'customer' => [
                        'name' => $name,
                        'email' => $email,
                        'address' => $address,
                        'city' => $city,
                        'postal_code' => $postalCode,
                        'phone' => $phone,
                        'payment_type' => $paymentType
                    ],
                    'products' => $_SESSION['cart'],
                    'total' => $total
                ];


                if (!isset($_SESSION['order'])) {
                    $_SESSION['order'] = [];
                }

                $_SESSION['order'] = $order;
                unset($_SESSION['cart']);

                $_SESSION['success'][] = 'order confirmed';
                header('location:shop.php');
                exit();
            }

            // لو أي حاجة فشلت، نرجّع الداتابيز زي ما كانت
            mysqli_rollback($conn);
            $errors[] = 'Something went wrong while saving your order. Please try again.';
        }
    }

    // لو فيه أخطاء، نخزّنها عشان تظهر في الصفحة
    $_SESSION['errors'] = array_merge($_SESSION['errors'] ?? [], $errors);
}




?>



<section id="cart-add" class="section-p1">

    <div id="coupon">

        <h3>Coupon</h3>

        <input
            type="text"
            name="coupon"
            placeholder="Enter coupon code">

        <button class="normal">
            Apply
        </button>

    </div>


    <div id="subTotal">

        <h3>Confirm Order</h3>

        <?php include 'inc/errors.php' ?>


        <form class="col-4" action="confirmOrder.php" method="POST">


            <label>Name</label>
            <input
                type="text"
                name="name">


            <label>Email</label>
            <input
                type="email"
                name="email">


            <label>Address</label>
            <input
                type="text"
                name="address">


            <label>City</label>
            <input
                type="text"
                name="city">


            <label>Postal Code</label>
            <input
                type="number"
                name="postal_code">


            <label>Phone</label>
            <input
                type="text"
                name="phone">


            <label>Payment Type</label>

            <select name="payment_type">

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
