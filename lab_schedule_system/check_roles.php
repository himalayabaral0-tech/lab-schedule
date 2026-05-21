<?php
require_once 'db.php';
$result = mysqli_query($conn, "SELECT * FROM role");
while($row = mysqli_fetch_assoc($result)){
    echo "ID: " . $row['role_id'] . " - Name: " . $row['role_name'] . "\n";
}
?>
