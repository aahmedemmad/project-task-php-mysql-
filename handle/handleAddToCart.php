<?php 
// session 

session_start();
require_once '../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('location:../shop.php');
    exit;
}


$id = (int) ($_POST['id'] ?? 0); 
$quantity = (int) ($_POST['quantity'] ?? 1); 
if ($quantity < 1) {
    $quantity = 1;
}


$sql = "select * from products where id = $id";

$result = mysqli_query($conn , $sql);
$product = mysqli_fetch_assoc($result);

if(!$product){
    $_SESSION['errors'] = ['product not exist'];
    header('location:../shop.php');
    exit();
}

// ما ينفعش يضيف أكتر من المتاح في المخزون
if ($quantity > $product['quantity']) {
    $quantity = $product['quantity'];
}

if ($quantity < 1) {
    $_SESSION['errors'] = ['product out of stock'];
    header('location:../shop.php');
    exit();
}


// qty , id 


if(!isset($_SESSION['cart'])){
    $_SESSION['cart'] = [];
}

//store data 

if(isset($_SESSION['cart'][$id])){
    $_SESSION['cart'][$id]['cart_quantity'] += $quantity ; 
    // ما تتعداش المخزون حتى لو المنتج كان في السلة قبل كده
    if ($_SESSION['cart'][$id]['cart_quantity'] > $product['quantity']) {
        $_SESSION['cart'][$id]['cart_quantity'] = $product['quantity'];
    }
}else{
    $_SESSION['cart'][$id] = [
        'title' => $product['title'] , 
        'price' => $product['price'] , 
        'image' => $product['image'] , 
        'cart_quantity' => $quantity 
    ];
}


$_SESSION['success'] = ['product added to cart success']; 

header("location:../product.php?id=$id");
exit();
