<?php
session_start();
session_destroy();
header("Location: ../telas/telainicial.html");
exit;
?>