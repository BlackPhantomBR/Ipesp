<?php
// arquivo: logout.php
session_start();
session_destroy();
header("Location: index.php?msg=logout_success");
exit();
?>