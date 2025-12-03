<?php 
include("conexao.php");
header("Content-Type: application/json; charset=UTF-8");

if (isset($_GET['busca'])) {
    $busca = "%" . $_GET['busca'] . "%";
    $campo = $_GET['campo'] ?? 'nome';

    if (!in_array($campo, ['nome', 'endereco'])) {
        $campo = 'nome';
    }

    $sql = "SELECT nome, cidade, cnpj, telefone, hora_abre, hora_fecha, endereco, email 
            FROM corretora 
            WHERE $campo LIKE ?";

    $stmt = mysqli_prepare($id, $sql);
    mysqli_stmt_bind_param($stmt, "s", $busca);
    mysqli_stmt_execute($stmt);
    $resultado = mysqli_stmt_get_result($stmt);

    $dados = [];
    while ($row = mysqli_fetch_assoc($resultado)) {
        $dados[] = $row;
    }

    echo json_encode($dados, JSON_UNESCAPED_UNICODE);
}
?>