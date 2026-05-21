<?php
session_start();
session_destroy();
header("Location: aindex.php");
exit;
