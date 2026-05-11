<?php
session_start();

/* ===== SESSION DESTROY ===== */
$_SESSION = [];
session_unset();
session_destroy();

/* ===== BROWSER HISTORY / CACHE DISABLE ===== */
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

/* ===== REDIRECT TO MAIN PAGE ===== */
header("Location: main.html");
exit;
?>
