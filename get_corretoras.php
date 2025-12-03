<?php
require_once "conexao.php";
header("Content-Type: application/json; charset=utf-8");

$sql = "SELECT id_corretora, nome FROM corretora ORDER BY nome";
$result = mysqli_query($id, $sql);

$corretoras = [];
while ($row = mysqli_fetch_assoc($result)) {
    $corretoras[] = $row;
}

echo json_encode($corretoras);
?>