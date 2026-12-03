<?php

declare(strict_types=1);

session_start();
require_once __DIR__ . '/../../configs/perfis.php';
exigirAcessoEstabelecimento();

// ── Exige login ────────────────────────────────────────────────────────────
if (!isset($_SESSION['id'])) {
    header('Location: ../../auth/index.php');
    exit;
}

include '../criar-cardapio/conexao.php';

$usuarioId   = (int) $_SESSION['id'];
$nomeUsuario = $_SESSION['nome'] ?? 'Usuário';
$mostrarAviso = isset($_GET['salvo']);
$mostrarAtualizado = isset($_GET['atualizado']);
$mostrarExcluido = isset($_GET['excluido']);
$mostrarPersonalizado = isset($_GET['personalizado']);
$mostrarErroNaoEncontrado = ($_GET['erro'] ?? '') === 'naoencontrado';
$mostrarErroEmUso = ($_GET['erro'] ?? '') === 'emuso';

// ── Busca os cardápios do usuário logado ──────────────────────────────────
$cardapios = [];

$stmt = $conexao->prepare(
    'SELECT id, nome_restaurante, categoria, data_criacao, cor_primaria, cor_texto, cor_fundo_cardapio, cor_fundo_item, logo
     FROM cardapios
     WHERE usuario_id = ?
     ORDER BY data_criacao DESC'
);
$stmt->bind_param('i', $usuarioId);
$stmt->execute();
$resultado = $stmt->get_result();

while ($cardapio = $resultado->fetch_assoc()) {
    // ── Busca os itens de cada cardápio ───────────────────────────────────────
    $stmtItens = $conexao->prepare(
        'SELECT nome, preco, disponivel, imagem
         FROM itens_cardapio
         WHERE cardapio_id = ?
         ORDER BY id'
    );
    $stmtItens->bind_param('i', $cardapio['id']);
    $stmtItens->execute();
    $cardapio['itens'] = $stmtItens->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmtItens->close();

    $cardapios[] = $cardapio;
}
$stmt->close();
?>
<!doctype html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Meus Cardápios — S.O.P.A.</title>
    <link href="../../img/icon.svg" rel="icon" class="icon">
    
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
        href="https://fonts.googleapis.com/css2?family=Poppins:wght@500;600;700;800&family=Inter:wght@400;500;600&family=Cormorant+Garamond:wght@500;600&display=swap"
        rel="stylesheet" />

    <link rel="stylesheet" href="../../CSS/style.css" />
    <link rel="stylesheet" href="../../dashboard/dashboard.css" />
    <link rel="stylesheet" href="style-ver-cardapio.css" />

</head>

<body class="dashboard-page">
    <header class="site-header">
        <a href="../../dashboard/index.php" class="logo" aria-label="S.O.P.A. — voltar ao Painel">
            <img src="../../img/logotipoBranco.svg" alt="logotipo" class="logotipo" >    
        </a>

        <nav class="main-nav" id="main-nav">
            <a href="../../dashboard/index.php">Início</a>
            <a href="../criar-cardapio/criar-cardapio.php">Criar Cardápio</a>
            <a href="ver-cardapio.php">Ver Cardápio</a>
            <a href="../../comandas/comandas.php">Comandas</a>
            <a href="../../dashboard/gerenciar-delivery.php">Gerenciar Delivery</a>
            <a href="../../dashboard/pedidos-delivery.php">Pedidos Delivery</a>
            <a href="../../auth/logout.php" class="btn-sair">Sair</a>
        </nav>

         <button
        class="nav-toggle"
        id="nav-toggle"
        aria-label="Abrir menu"
        aria-expanded="false"
        aria-controls="main-nav"
      >
        <span></span><span></span><span></span>
      </button>
    </header>

    <main class="dashboard-shell">
        <div class="dashboard-card">
            <p class="dashboard-eyebrow">Área do Restaurante</p>
            <h1>Meus cardápios</h1>

            <?php if ($mostrarAviso): ?>
                <p class="aviso-sucesso">Cardápio salvo com sucesso!</p>
            <?php endif; ?>

            <?php if ($mostrarAtualizado): ?>
                <p class="aviso-sucesso">Cardápio atualizado com sucesso!</p>
            <?php endif; ?>

            <?php if ($mostrarExcluido): ?>
                <p class="aviso-sucesso">Cardápio excluído com sucesso!</p>
            <?php endif; ?>

            <?php if ($mostrarPersonalizado): ?>
                <p class="aviso-sucesso">Personalização salva com sucesso!</p>
            <?php endif; ?>

            <?php if ($mostrarErroNaoEncontrado): ?>
                <p style="background:#f8e5e5;color:#9b1c1c;padding:10px 14px;border-radius:10px;font-weight:600;">
                    Cardápio não encontrado (ou você não tem permissão para acessá-lo).
                </p>
            <?php endif; ?>

            <?php if ($mostrarErroEmUso): ?>
                <p style="background:#f8e5e5;color:#9b1c1c;padding:10px 14px;border-radius:10px;font-weight:600;">
                    Este cardápio não pode ser excluído porque seus itens estão vinculados ao histórico de comandas.
                </p>
            <?php endif; ?>

            <?php if (empty($cardapios)): ?>
                <div class="estado-vazio">
                    <p>Você ainda não criou nenhum cardápio.</p>
                    <a class="btn-pill" href="../criar-cardapio/criar-cardapio.php">Criar meu primeiro cardápio</a>
                </div>
            <?php else: ?>
                <div class="cardapios-lista">
                    <?php foreach ($cardapios as $cardapio): ?>
                        <article class="cardapio-bloco">
                            <?php
                            $corPrimariaPreview = $cardapio['cor_primaria'] ?: '#2f6b4f';
                            $corTextoPreview = $cardapio['cor_texto'] ?: '#1c1c1c';
                            $corFundoCardapioPreview = $cardapio['cor_fundo_cardapio'] ?: '#f7f5f0';
                            $corFundoItemPreview = $cardapio['cor_fundo_item'] ?: '#ffffff';
                            ?>
                            <a class="cardapio-preview-link" href="cardapio-publico.php?id=<?php echo (int) $cardapio['id']; ?>" aria-label="Abrir cardápio público de <?php echo htmlspecialchars($cardapio['nome_restaurante'], ENT_QUOTES, 'UTF-8'); ?>">
                                <div class="cardapio-preview">
                                    <div class="cardapio-preview-personalizado"
                                         style="background: <?php echo htmlspecialchars($corFundoCardapioPreview, ENT_QUOTES, 'UTF-8'); ?>; color: <?php echo htmlspecialchars($corTextoPreview, ENT_QUOTES, 'UTF-8'); ?>;">
                                    <div class="cardapio-preview-cabecalho">
                                        <?php if (!empty($cardapio['logo'])): ?>
                                            <img src="../../uploads/logos/<?php echo htmlspecialchars($cardapio['logo'], ENT_QUOTES, 'UTF-8'); ?>"
                                                 alt="Logo do restaurante">
                                        <?php endif; ?>

                                        <div class="cardapio-preview-titulo">
                                            <h3 style="color: <?php echo htmlspecialchars($corPrimariaPreview, ENT_QUOTES, 'UTF-8'); ?>;">
                                                <?php echo htmlspecialchars($cardapio['nome_restaurante'], ENT_QUOTES, 'UTF-8'); ?>
                                            </h3>
                                            <?php if (!empty($cardapio['categoria'])): ?>
                                                <span style="color: <?php echo htmlspecialchars($corPrimariaPreview, ENT_QUOTES, 'UTF-8'); ?>;">
                                                    <?php echo htmlspecialchars($cardapio['categoria'], ENT_QUOTES, 'UTF-8'); ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </div>

                                        <?php if (empty($cardapio['itens'])): ?>
                                            <div class="cardapio-preview-vazio-personalizado">Sem itens cadastrados</div>
                                        <?php else: ?>
                                            <?php foreach (array_slice($cardapio['itens'], 0, 2) as $item): ?>
                                                <div class="cardapio-preview-item-personalizado"
                                                     style="background: <?php echo htmlspecialchars($corFundoItemPreview, ENT_QUOTES, 'UTF-8'); ?>; color: <?php echo htmlspecialchars($corTextoPreview, ENT_QUOTES, 'UTF-8'); ?>;">
                                                    <span><?php echo htmlspecialchars($item['nome'], ENT_QUOTES, 'UTF-8'); ?></span>
                                                    <span>R$ <?php echo number_format((float) $item['preco'], 2, ',', '.'); ?></span>
                                                </div>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </a>

                            <div class="cardapio-info">
                                <div class="cardapio-bloco-topo">
                                    <h2><?php echo htmlspecialchars($cardapio['nome_restaurante'], ENT_QUOTES, 'UTF-8'); ?></h2>
                                </div>

                                <?php if (!empty($cardapio['categoria'])): ?>
                                    <span class="cardapio-categoria">
                                        <?php echo htmlspecialchars($cardapio['categoria'], ENT_QUOTES, 'UTF-8'); ?>
                                    </span>
                                <?php endif; ?>

                                <p class="cardapio-data">
                                    Criado em <?php echo date('d/m/Y \à\s H:i', strtotime($cardapio['data_criacao'])); ?>
                                </p>
                            </div>

                            <div class="cardapio-acoes">
                                <a class="btn-mini"
                                   href="../editar-cardapio/editar-cardapio.php?id=<?php echo (int) $cardapio['id']; ?>">
                                    Editar
                                </a>
                                <a class="btn-mini"
                                   href="qrcode-cardapio.php?id=<?php echo (int) $cardapio['id']; ?>">
                                    QR Code
                                </a>
                                <a class="btn-mini"
                                   href="../personalizar-cardapio/personalizar-cardapio.php?id=<?php echo (int) $cardapio['id']; ?>">
                                    Personalizar
                                </a>
                                <a class="btn-mini"
                                   href="../imprimir-cardapio/imprimir-cardapio.php?id=<?php echo (int) $cardapio['id']; ?>"
                                   target="_blank">
                                    Exportar PDF
                                </a>
                                <form action="../deletar-cardapio/deletarCardapio.php" method="POST"
                                      onsubmit="return confirm('Tem certeza que deseja excluir o cardápio &quot;<?php echo htmlspecialchars(addslashes($cardapio['nome_restaurante']), ENT_QUOTES, 'UTF-8'); ?>&quot;? Essa ação não pode ser desfeita.');">
                                    <input type="hidden" name="id" value="<?php echo (int) $cardapio['id']; ?>">
                                    <button type="submit" class="btn-mini excluir">Excluir</button>
                                </form>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

        </div>
    </main>

    <footer class="site-footer">
            <img src="../../img/logotipoBranco.svg" alt="logotipoFooter" class="logotipoFooter" >
        <p>Sistema Online de Pedidos e Atendimentos</p>
        <p class="footer-fine">
        &copy; 2026 S.O.P.A. — Projeto de TCC, ETEC João Gomes de Araújo.
      </p>
    </footer>

    <script src="../../JS/main-nav.js"></script>

</body>

</html>
