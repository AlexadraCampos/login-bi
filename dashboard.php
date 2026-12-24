<?php

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';

exigir_login();

$usuario = usuario_atual();

registrar_log(
    'DASHBOARD_ABERTO',
    $usuario['id'],
    $usuario['email']
);
?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard | <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= e(url('assets/asset.php?f=style.css')) ?>">
</head>
<body class="app-body">
<header class="topbar">
    <div class="topbar-title">
        <img
            src="<?= e(url('assets/asset.php?f=favicon.png')) ?>"
            alt=""
            width="38"
            height="38"
        >
        <strong><?= e(APP_NAME) ?></strong>
    </div>

    <nav>
        <span><?= e($usuario['nome']) ?></span>

        <?php if ($usuario['perfil'] === 'admin'): ?>
            <a href="<?= e(url('admin/index.php')) ?>">
                Administração
            </a>
        <?php endif; ?>

        <a class="logout-link" href="<?= e(url('logout.php')) ?>">
            Sair
        </a>
    </nav>
</header>

<main class="dashboard-container">
    <section id="bi-area">
        <aside id="bi-menu">
            <button
                type="button"
                class="bi-relatorio bi-ativo"
                data-relatorio="vgv"
                data-title="VGV"
            >
                VGV 
            </button>

            <button
                type="button"
                class="bi-relatorio"
                data-relatorio="leads"
                data-title="Leads"
            >
                Leads
            </button>

            <select
                id="excel-opcao"
                aria-label="Escolha o conteúdo que deseja baixar"
                hidden
            ></select>

            <button
                id="excel-button"
                type="button"
                title="Escolher e baixar uma tabela em Excel"
            >
                Baixar no Excel
            </button>
        </aside>

        <div id="bi-frame" aria-label="Relatório do Power BI"></div>
    </section>
</main>

<script
    src="https://cdn.jsdelivr.net/npm/powerbi-client@2.23.1/dist/powerbi.min.js"
    nonce="<?= e(csp_nonce()) ?>"
></script>
<script nonce="<?= e(csp_nonce()) ?>">
const models = window['powerbi-client'].models;
const bi = window.powerbi;
const frame = document.getElementById('bi-frame');

async function carregarRelatorio(relatorio, titulo) {
        frame.setAttribute('aria-label', 'Relatório ' + (titulo || 'do Power BI'));
        frame.setAttribute('aria-busy', 'true');

        try {
            const resposta = await fetch(
                <?= json_encode(url('api/embed_token.php'), JSON_UNESCAPED_SLASHES) ?>
                    + '?relatorio=' + encodeURIComponent(relatorio),
                { credentials: 'same-origin', cache: 'no-store' }
            );

            const dados = await resposta.json();

            if (!resposta.ok || dados.erro) {
                throw new Error(dados.erro || 'Não foi possível carregar o relatório.');
            }

            bi.reset(frame);
            const relatorio_embed = bi.embed(frame, {
                type: 'report',
                tokenType: models.TokenType.Embed,
                accessToken: dados.embedToken,
                embedUrl: dados.embedUrl,
                id: dados.reportId,
                settings: {
                    panes: { filters: { visible: false } },
                },
            });

            relatorio_embed.off('error');
            relatorio_embed.on('error', function (event) {
                const detalhe = event.detail || {};
                console.error('Erro do Power BI ao incorporar relatório:', detalhe);
                frame.textContent =
                    'Erro ao carregar o relatório (' +
                    (detalhe.errorCode || 'desconhecido') +
                    '): ' +
                    (detalhe.message || 'sem detalhes.');
            });
        } catch (erro) {
            frame.textContent = erro.message || 'Não foi possível carregar o relatório.';
        } finally {
            frame.removeAttribute('aria-busy');
        }
    }

(function () {
    const botoes = document.querySelectorAll('#bi-menu .bi-relatorio');
    const excelButton = document.getElementById('excel-button');
    const excelOpcao = document.getElementById('excel-opcao');

    const opcoesPorRelatorio = {
        vgv: [
            {
                valor: 'vgv-total',
                texto: 'VGV Total',
                arquivo: 'VGV - VGV Total.xlsx'
            },
            {
                valor: 'vgv-unidade',
                texto: 'VGV Unidade',
                arquivo: 'VGV - VGV Unidade.xlsx'
            }
        ],
        leads: [
            {
                valor: 'sdr',
                texto: 'SDR',
                arquivo: 'Leads - SDR.xlsx'
            },
            {
                valor: 'corretor',
                texto: 'Corretor',
                arquivo: 'Leads - Corretor.xlsx'
            },
            {
                valor: 'metrica-corretor',
                texto: 'Métrica Corretor',
                arquivo: 'Leads - Métrica Corretor.xlsx'
            },
            {
                valor: 'origem-lead',
                texto: 'Origem do Lead',
                arquivo: 'Leads - Origem do Lead.xlsx'
            },
            {
                valor: 'midia-lead',
                texto: 'Mídia do Lead',
                arquivo: 'Leads - Mídia do Lead.xlsx'
            }
        ]
    };

    let botaoAtivo = document.querySelector(
        '#bi-menu .bi-relatorio.bi-ativo'
    );

    function fecharEscolhaExcel() {
        excelOpcao.hidden = true;
        excelOpcao.innerHTML = '';
        excelButton.textContent = 'Baixar no Excel';
        excelButton.disabled = false;
    }

    function abrirEscolhaExcel() {
        const relatorio = botaoAtivo?.dataset.relatorio;
        const opcoes = opcoesPorRelatorio[relatorio] || [];

        excelOpcao.innerHTML = '';

        opcoes.forEach(function (opcao) {
            const item = document.createElement('option');

            item.value = opcao.valor;
            item.textContent = opcao.texto;
            item.dataset.arquivo = opcao.arquivo;

            excelOpcao.appendChild(item);
        });

        excelOpcao.hidden = false;
        excelButton.textContent = 'Baixar selecionado';
        excelOpcao.focus();
    }

    botoes.forEach(function (botao) {
        botao.addEventListener('click', function () {
            botoes.forEach(function (item) {
                item.classList.remove('bi-ativo');
            });

            botao.classList.add('bi-ativo');
            botaoAtivo = botao;
            carregarRelatorio(botao.dataset.relatorio, botao.dataset.title);
            fecharEscolhaExcel();
        });
    });

    carregarRelatorio(botaoAtivo?.dataset.relatorio, botaoAtivo?.dataset.title);

    setInterval(function () {
        if (botaoAtivo?.dataset.relatorio) {
            carregarRelatorio(
                botaoAtivo.dataset.relatorio,
                botaoAtivo.dataset.title
            );
        }
    }, 30 * 60 * 1000);

    excelButton.addEventListener('click', async function () {
        if (!botaoAtivo?.dataset.relatorio) {
            return;
        }

        if (excelOpcao.hidden) {
            abrirEscolhaExcel();
            return;
        }

        const itemSelecionado =
            excelOpcao.options[excelOpcao.selectedIndex];

        if (!itemSelecionado) {
            return;
        }

        const textoOriginal = excelButton.textContent;

        excelButton.disabled = true;
        excelButton.textContent = 'Preparando...';

        try {
            const parametros = new URLSearchParams({
                relatorio: botaoAtivo.dataset.relatorio,
                opcao: itemSelecionado.value
            });

            const endereco =
                <?= json_encode(
                    url('api/exportar_excel.php'),
                    JSON_UNESCAPED_SLASHES
                ) ?>
                + '?' + parametros.toString();

            const resposta = await fetch(endereco, {
                credentials: 'same-origin',
                cache: 'no-store'
            });

            if (!resposta.ok) {
                const mensagem = await resposta.text();

                throw new Error(
                    mensagem || 'Não foi possível gerar o Excel.'
                );
            }

            const arquivo = await resposta.blob();
            const temporario = URL.createObjectURL(arquivo);
            const link = document.createElement('a');

            link.href = temporario;
            link.download =
                itemSelecionado.dataset.arquivo || 'relatorio.xlsx';
            link.style.display = 'none';

            document.body.appendChild(link);
            link.click();
            link.remove();

            setTimeout(function () {
                URL.revokeObjectURL(temporario);
            }, 1000);

            fecharEscolhaExcel();
        } catch (erro) {
            alert(
                erro?.message || 'Não foi possível baixar o Excel.'
            );

            excelButton.disabled = false;
            excelButton.textContent = textoOriginal;
        }
    });
})();
</script>
</body>
</html>
