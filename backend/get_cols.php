<?php
$c = new mysqli('localhost', 'root', '', 'optovision');
$r = $c->query('SHOW COLUMNS FROM users');
while($row = $r->fetch_assoc()) echo $row['Field'] . "\n";
?>
