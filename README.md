# Login BI

Portal web em PHP com login próprio que incorpora relatórios do Power BI (VGV e Leads).

Tela de login:

<img width="1697" height="1032" alt="image" src="https://github.com/user-attachments/assets/06c66f81-0a55-406a-9d72-66d4b00dde66" />

## Objetivo

O custo de uma licença do Power BI para cada usuário inviabilizava liberar os relatórios para todo mundo. A solução foi um portal com login próprio, que incorpora os relatórios e controla quem entra.

## Funcionalidades

- Login com dois perfis: **administrador** e **usuário**
- Relatórios do Power BI incorporados na própria página
- Download de tabelas do relatório em Excel
- Gestão de usuários: cadastrar, ativar/desativar, alterar perfil, redefinir senha e excluir
- Registro de acessos

## Download em Excel

<img width="1919" height="1036" alt="dashboard2" src="https://github.com/user-attachments/assets/bad845ec-ad88-4835-b2fc-4627ea184071" />

No painel, clique em **Baixar no Excel**, escolha a tabela e clique em **Baixar selecionado**.

| Relatório | Tabelas disponíveis |
|---|---|
| VGV | VGV Total, VGV Unidade |
| Leads | SDR, Corretor, Métrica Corretor, Origem do Lead, Mídia do Lead |

Os dados são consultados no modelo do Power BI com DAX e o arquivo `.xlsx` é montado pelo próprio PHP, sem biblioteca externa.

## Registro de acessos

<img width="1902" height="302" alt="acessos" src="https://github.com/user-attachments/assets/fa346416-f75a-4e05-bd38-df5cb8c1bca8" />

Em **Administração > Acessos** o administrador consulta os últimos 500 registros, com data, evento, usuário, e-mail, IP e detalhes.

Logs:

<img width="1876" height="279" alt="log" src="https://github.com/user-attachments/assets/e33c147b-ac86-4898-b956-124aca4d5098" />

| Evento | Quando é gravado |
|---|---|
| `LOGIN_SUCESSO` / `LOGIN_FALHA` | Tentativa de login |
| `LOGOUT` | Saída do sistema |
| `DASHBOARD_ABERTO` | Abertura do painel |
| `EMBED_TOKEN_GERADO` / `EMBED_TOKEN_FALHA` | Carregamento de um relatório |
| `RELATORIO_EXCEL_GERADO` / `RELATORIO_EXCEL_FALHA` | Download em Excel |

## Segurança

- Senhas guardadas com hash (`password_hash`)
- Bloqueio após 5 falhas de login em 15 minutos (por e-mail e IP)
- Proteção CSRF no login e nas ações de usuários
- Consultas preparadas com PDO
- Content Security Policy com nonce e cabeçalhos de segurança
- Cookie de sessão `HttpOnly`, `SameSite=Lax` e `Secure` em HTTPS
- Chaves do Power BI fora do repositório

## Tecnologias

PHP, MySQL, JavaScript, CSS, Power BI Embedded, API REST do Power BI, DAX e Microsoft Entra ID.

## Como rodar

**Requisitos:** PHP 8.1 ou superior (extensões `pdo_mysql`, `curl`, `zip` e `mbstring`), MySQL, um app registrado no Microsoft Entra ID com acesso ao workspace do Power BI.

1. Coloque o projeto em uma pasta chamada `login_bi` no servidor (ou ajuste `BASE_URL` em `config/database.php`).
2. Crie um banco vazio. As tabelas são criadas automaticamente.
3. Defina as variáveis de ambiente `PORTAL_BI_DB_HOST`, `PORTAL_BI_DB_NAME`, `PORTAL_BI_DB_USER` e `PORTAL_BI_DB_PASS`.
4. Crie o arquivo `config/power_bi.php`:

```php
<?php
define('POWER_BI_TENANT_ID', 'SEU_TENANT_ID');
define('POWER_BI_CLIENT_ID', 'SEU_CLIENT_ID');
define('POWER_BI_CLIENT_SECRET', 'SEU_CLIENT_SECRET');
define('POWER_BI_WORKSPACE_ID', 'SEU_WORKSPACE_ID');
define('POWER_BI_REPORT_VGV_ID', 'SEU_REPORT_ID_1');
define('POWER_BI_REPORT_LEADS_ID', 'SEU_REPORT_ID_2');
```

5. Para criar o primeiro administrador, preencha `SETUP_TOKEN` em `config/database.php` com um texto longo, acesse `/login_bi/admin/` e depois apague o valor.

> As consultas DAX do download em Excel dependem das tabelas e medidas do modelo original. Para usar com outro modelo, ajuste `api/exportar_excel.php`.

- Aviso: este sistema é usado por uma empresa. Em respeito à LGPD (Lei nº 13.709/2018) e ao sigilo das informações, os dados pessoais e da empresa foram censurados ou removidos.
