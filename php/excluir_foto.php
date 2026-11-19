<?php
session_start();
require_once __DIR__ . '/conexao.php';

if (!isset($_SESSION['id_usuario'])) {
    header('Location: ../login.html');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../pontos.html');
    exit;
}

$idPonto = (int)($_POST['id_ponto'] ?? 0);

if ($idPonto <= 0 || empty($_POST['fotos'])) {
    header('Location: ../pontos.html');
    exit;
}

$fotos = array_unique(
    array_filter(
        array_map('intval', $_POST['fotos']),
        function ($id) {
            return $id > 0;
        }
    )
);

if (empty($fotos)) {
    header('Location: ../pontos.html');
    exit;
}

$arquivos = [];

$conn->begin_transaction();

try {

    $buscar = $conn->prepare(
        "SELECT caminho_imagem
         FROM fotos
         WHERE id_foto = ?
         AND fk_pontos_coletados_id_ponto = ?"
    );

    $excluir = $conn->prepare(
        "DELETE FROM fotos
         WHERE id_foto = ?
         AND fk_pontos_coletados_id_ponto = ?"
    );

    foreach ($fotos as $idFoto) {

        $buscar->bind_param("ii", $idFoto, $idPonto);
        $buscar->execute();

        $resultado = $buscar->get_result();
        $foto = $resultado->fetch_assoc();

        if (!$foto) {
            continue;
        }

        $excluir->bind_param("ii", $idFoto, $idPonto);

        if (!$excluir->execute()) {
            throw new Exception("Erro ao excluir foto.");
        }

        if ($excluir->affected_rows > 0) {
            $arquivos[] = $foto['caminho_imagem'];
        }
    }

    $conn->commit();

    // Exclui os arquivos físicos somente depois
    // da confirmação da exclusão no banco.

    $pastaUploads = realpath(__DIR__ . '/../uploads');

    if ($pastaUploads !== false) {

        foreach ($arquivos as $caminho) {

            $caminho = str_replace('\\', '/', $caminho);
            $caminho = ltrim($caminho, '/');

            $arquivo = realpath(__DIR__ . '/../' . $caminho);

            if (
                $arquivo !== false &&
                strpos(
                    $arquivo,
                    $pastaUploads . DIRECTORY_SEPARATOR
                ) === 0 &&
                is_file($arquivo)
            ) {
                unlink($arquivo);
            }
        }
    }

    $buscar->close();
    $excluir->close();

    echo '<script>
        alert("Foto(s) excluída(s) com sucesso!");
        location.href = "ver_fotos_ponto.php?id=' . $idPonto . '";
    </script>';

} catch (Exception $e) {

    $conn->rollback();

    die("Não foi possível excluir as fotos. Nenhuma alteração foi confirmada no banco.");
}
?>