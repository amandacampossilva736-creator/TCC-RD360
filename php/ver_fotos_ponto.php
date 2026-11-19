<?php
session_start();
require_once __DIR__ . '/conexao.php';

if (!isset($_SESSION['id_usuario'])) {
    header('Location: ../login.html');
    exit;
}

$id = (int)($_GET['id'] ?? 0);

if ($id <= 0) {
    die('Ponto inválido.');
}

$sql = "SELECT id_foto, caminho_imagem
        FROM fotos
        WHERE fk_pontos_coletados_id_ponto = ?
        ORDER BY id_foto DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();

$resultado = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Fotos do Ponto | RD360°</title>

<style>
body {
    font-family: Arial, sans-serif;
    background: #f4f6f9;
    color: #333;
    padding: 25px;
}

h2 {
    color: #082c63;
    margin-bottom: 25px;
    text-align: center;
}

.galeria {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 20px;
    max-width: 1200px;
    margin: auto;
}

.foto {
    background: white;
    padding: 15px;
    border-radius: 10px;
    box-shadow: 0 2px 6px rgba(0,0,0,0.1);
    min-width: 0;
}

.foto img {
    display: block;
    width: 100%;
    height: 450px;
    object-fit: contain;
    border-radius: 8px;
    background: #f0f0f0;
    cursor: zoom-in;
}

.foto label {
    display: block;
    margin-top: 12px;
}

.foto input {
    width: auto;
    margin-right: 5px;
}

.acoes {
    display: flex;
    justify-content: center;
    gap: 10px;
    flex-wrap: wrap;
    margin-top: 25px;
}

button, .voltar {
    padding: 11px 18px;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    text-decoration: none;
    font-size: 14px;
}

.excluir {
    background: #dc3545;
    color: white;
}

.excluir:hover {
    background: #b02a37;
}

.excluir-individual {
    width: 100%;
    margin-top: 12px;
}

.voltar {
    background: #0b5ed7;
    color: white;
}

.vazio {
    text-align: center;
    margin-top: 40px;
}

/* Visualização ampliada da foto */
.ampliar-foto {
    display: none;
    position: fixed;
    z-index: 1000;
    inset: 0;
    background: rgba(0, 0, 0, 0.92);
    justify-content: center;
    align-items: center;
    padding: 20px;
}

.ampliar-foto img {
    max-width: 95%;
    max-height: 90vh;
    object-fit: contain;
}

.fechar-foto {
    position: absolute;
    top: 15px;
    right: 25px;
    color: white;
    font-size: 35px;
    background: transparent;
    padding: 5px 12px;
}

@media (max-width: 750px) {
    body {
        padding: 15px;
    }

    .galeria {
        grid-template-columns: 1fr;
    }

    .foto img {
        height: 380px;
    }
}
</style>
</head>

<body>

<h2>Fotos do Ponto</h2>

<?php if (mysqli_num_rows($resultado) == 0) { ?>

    <p class="vazio">
        Nenhuma foto cadastrada para este ponto.
    </p>

<?php } else { ?>

<form id="form-fotos" action="excluir_foto.php" method="POST">

    <input type="hidden" name="id_ponto"
           value="<?php echo $id; ?>">

    <div class="galeria">

    <?php while ($foto = mysqli_fetch_assoc($resultado)) {

        $caminho = ltrim(
            str_replace('\\', '/', $foto['caminho_imagem']),
            '/'
        );

        $arquivo = __DIR__ . '/../' . $caminho;
    ?>

        <div class="foto">

        <?php if (is_file($arquivo)) { ?>

            <img
                src="../<?php echo htmlspecialchars($caminho, ENT_QUOTES, 'UTF-8'); ?>"
                alt="Foto do ponto"
                onclick="ampliarFoto(this.src)">

        <?php } else { ?>

            <p>Arquivo da foto não encontrado.</p>

        <?php } ?>

            <label>
                <input
                    type="checkbox"
                    name="fotos[]"
                    value="<?php echo (int)$foto['id_foto']; ?>">

                Selecionar foto
            </label>

            <button
                type="button"
                class="excluir excluir-individual"
                onclick="excluirUmaFoto(<?php echo (int)$foto['id_foto']; ?>)">

                Excluir esta foto

            </button>

        </div>

    <?php } ?>

    </div>

    <div class="acoes">

        <button
            type="button"
            class="excluir"
            onclick="excluirSelecionadas()">

            Excluir selecionadas

        </button>

        <a href="../pontos.html" class="voltar">
            Voltar aos Pontos
        </a>

    </div>

</form>

<?php } ?>

<?php if (mysqli_num_rows($resultado) == 0) { ?>

<div class="acoes">
    <a href="../pontos.html" class="voltar">
        Voltar aos Pontos
    </a>
</div>

<?php } ?>

<!-- Janela para visualizar a foto ampliada -->
<div class="ampliar-foto" id="janela-foto"
     onclick="fecharFotoFora(event)">

    <button
        type="button"
        class="fechar-foto"
        onclick="fecharFoto()">
        &times;
    </button>

    <img id="imagem-ampliada" src="" alt="Foto ampliada">

</div>

<script>

function ampliarFoto(caminho) {
    const janela = document.getElementById("janela-foto");
    const imagem = document.getElementById("imagem-ampliada");

    imagem.src = caminho;
    janela.style.display = "flex";
}

function fecharFoto() {
    const janela = document.getElementById("janela-foto");

    janela.style.display = "none";
    document.getElementById("imagem-ampliada").src = "";
}

function fecharFotoFora(event) {
    if (event.target.id === "janela-foto") {
        fecharFoto();
    }
}

document.addEventListener("keydown", function(event) {
    if (event.key === "Escape") {
        fecharFoto();
    }
});

function excluirUmaFoto(id) {

    const formulario = document.getElementById("form-fotos");

    const caixas = formulario.querySelectorAll(
        'input[name="fotos[]"]'
    );

    caixas.forEach(caixa => {
        caixa.checked = Number(caixa.value) === Number(id);
    });

    if (!confirm("Deseja realmente excluir esta foto?")) {
        return;
    }

    formulario.action = "excluir_foto.php";
    formulario.submit();
}

function excluirSelecionadas() {

    const formulario = document.getElementById("form-fotos");

    const selecionadas = formulario.querySelectorAll(
        'input[name="fotos[]"]:checked'
    );

    if (selecionadas.length === 0) {
        alert("Selecione pelo menos uma foto.");
        return;
    }

    if (!confirm(
        "Deseja realmente excluir " +
        selecionadas.length +
        " foto(s) selecionada(s)?"
    )) {
        return;
    }

    formulario.submit();
}

</script>

</body>
</html>