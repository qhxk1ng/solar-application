<?php
session_start();
if (isset($_GET['serial']) && isset($_GET['username'])) {
    $_SESSION['serial'] = $_GET['serial'];
    $_SESSION['username'] = $_GET['username'];
    header("Location: /dashboard");
    exit();
} else {
    echo "Missing parameters.";
}
?>
