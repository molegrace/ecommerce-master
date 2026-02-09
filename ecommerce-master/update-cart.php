<?php
// ...existing code...

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include 'config.php';

/* read & sanitize action first (try GET then fallback to REQUEST) */
$action = filter_input(INPUT_GET, 'action', FILTER_SANITIZE_STRING);
if ($action === null) {
    $action = isset($_REQUEST['action']) ? trim((string) $_REQUEST['action']) : null;
}

/* handle empty cart FIRST */
if ($action === 'empty') {
    unset($_SESSION['cart']);
    header('Location: cart.php');
    exit;
}

/* require action and validate it */
if ($action === null || $action === false) {
    // redirect instead of letting script continue with missing parameters
    header('Location: cart.php');
    exit;
}

if (!in_array($action, ['add', 'remove'], true)) {
    header('Location: cart.php');
    exit;
}

/* require and validate id for add/remove (try FILTER_INPUT then fallback) */
$product_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if ($product_id === null) {
    if (isset($_REQUEST['id'])) {
        $product_id = (int) $_REQUEST['id'];
    }
}
if ($product_id === null || $product_id === false || $product_id <= 0) {
    header('Location: cart.php');
    exit;
}

/* ensure DB connection exists */
if (!isset($conn) || !($conn instanceof mysqli)) {
    // fail-safe redirect
    header('Location: cart.php');
    exit;
}

/* fetch available stock using prepared statement */
try {
    $stmt = $conn->prepare('SELECT qty FROM products WHERE id = ?');
    if ($stmt === false) {
        header('Location: cart.php');
        exit;
    }
    $stmt->bind_param('i', $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
} catch (mysqli_sql_exception $e) {
    // don't expose DB errors to users; redirect back
    header('Location: cart.php');
    exit;
}

if ($result && $result->num_rows > 0) {

    $obj = $result->fetch_object();

    if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    if (!isset($_SESSION['cart'][$product_id])) {
        $_SESSION['cart'][$product_id] = 0;
    }

    switch ($action) {

        case 'add':
            if ($_SESSION['cart'][$product_id] + 1 <= $obj->qty) {
                $_SESSION['cart'][$product_id]++;
            }
            break;

        case 'remove':
            if (isset($_SESSION['cart'][$product_id])) {
                $_SESSION['cart'][$product_id]--;
                if ($_SESSION['cart'][$product_id] <= 0) {
                    unset($_SESSION['cart'][$product_id]);
                }
            }
            break;
    }
}

header('Location: cart.php');
exit;