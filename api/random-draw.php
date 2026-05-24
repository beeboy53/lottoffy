<?php
$numbers = [];
while(count($numbers) < 5){ $n = rand(1,69); if(!in_array($n,$numbers)) $numbers[] = $n; }
header('Content-Type: application/json');
echo json_encode(['draw_date'=>date('c'), 'numbers'=>$numbers]);
?>