<?php
session_start();
include("conexao.php");

$id_agenda = $_POST["id_agenda"] ?? 0;
$tipo = $_POST["tipo_agendamento"];
$motivo = $_POST["motivo_agendamento"];
$atraso = $_POST["atraso"];
$id_cliente = $_POST["id_cliente"];

$sqlVer = "SELECT * FROM agenda WHERE id_agenda = $id_agenda AND status_ag = 'L'";
$res = mysqli_query($id, $sqlVer);

if (mysqli_num_rows($res) == 0) {
    die("<h3>Horário já foi ocupado, escolha outro.</h3>");
}

$sqlOcupar = "UPDATE agenda SET status_ag = 'O' WHERE id_agenda = $id_agenda";
mysqli_query($id, $sqlOcupar);

$sqlInsert = "INSERT INTO agendamento (tipo_agendamento, motivo_agendamento, atraso, id_agenda, id_cliente)
              VALUES ('$tipo', '$motivo', '$atraso', $id_agenda, $id_cliente)";

if (mysqli_query($id, $sqlInsert)) {
    echo "<h2>Agendamento realizado com sucesso!</h2>";
    echo "<a href='lista_horario.php'>Voltar</a>";
} else {
    echo "Erro ao salvar: " . mysqli_error($id);
}
?>