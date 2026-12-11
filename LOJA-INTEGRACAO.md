# Loja do site: Sistema Ecotec → site

Mesmo padrão do blog (`BLOG-INTEGRACAO.md`): o sistema grava **somente dados (JSON) e fotos**; o gerador PHP do site monta as páginas estáticas. Este repositório é público: nada de senhas, chaves ou endereços internos aqui.

Status: **lado do site entregue em 2026-12-11** (gerador, modelos, testes). Sem gateway de pagamento: o pedido sai por WhatsApp.

## Páginas geradas

| Página | Endereço |
|---|---|
| Lista de mudas | `/mudas/` |
| Uma muda | `/mudas/<slug>/` |
| Lista de treinamentos UniEco | `/unieco/` |
| Um treinamento | `/unieco/<slug>/` |

O `sitemap.xml` passa a incluir essas páginas (o gerador do blog e o da loja montam o mesmo arquivo; os dois usam a mesma trava, `blog/.gerador.lock`). Uma lista sem nenhum produto publicado é gerada com aviso "sem produtos" e não entra no sitemap.

## O que o sistema grava

```
loja/_dados/<slug>.json            um arquivo por produto (fonte da verdade; o índice produtos.json é ignorado)
assets/images/loja/<slug>.jpg      capa JPG 4:3, 1600x1200
```
Logo depois: `php _gerador/gerar-loja.php` (linha de comando; código 0 = ok; diferente de 0 = mensagem de erro em stderr, nada foi gravado).

## Campos de um produto

| Campo | Regra |
|---|---|
| `slug` | minúsculas, números e hífen, até 60 caracteres; igual ao nome do arquivo; não muda depois de publicado |
| `tipo` | `muda` ou `treinamento` |
| `titulo` | obrigatório para publicar, **até 110** caracteres (sem mínimo) |
| `resumo` | obrigatório para publicar, **até 200** caracteres (sem mínimo) |
| `descricao` | **obrigatória para publicar**, texto simples no formato do blog (parágrafos, `## `, listas, `**negrito**`, links), **até 8000** caracteres (sem mínimo); imagens no meio do texto não são aceitas |
| `categoria` | identificador da categoria (letras minúsculas, números e hífen). As categorias são cadastradas no Sistema Ecotec |
| `categoria_nome` | nome exibido, até 60 caracteres. Sem ele, só valem as categorias de `_gerador/config.php` |
| `preco_centavos` | inteiro > 0, ou `null` = "Preço sob consulta" (0 é recusado) |
| `unidade` | 1–40 caracteres ("muda", "acesso") |
| `disponibilidade` | `disponivel`, `sob_encomenda` ou `esgotado`. **O site nunca recebe nem mostra quantidade.** Para mudas ligadas ao Viveiro, o sistema calcula este valor a partir do saldo do Viveiro e roda o gerador de novo quando o saldo muda |
| `pedido_minimo` | inteiro 1–9999 (padrão 1) |
| `imagem` | exatamente `assets/images/loja/<slug>.jpg` |
| `imagem_alt` | 5–200 caracteres |
| `checkout` | `null` ou `{"provedor": "...", "url": "https://..."}` (só https) |
| `publicado` | falso = rascunho (sem página e fora do sitemap) |
| `atualizado_em` | `AAAA-MM-DD` (opcional; sem ele vale a data do arquivo) |

Só muda (opcionais): `nome_cientifico` (até 180), `porte` (até 120), `uso` (até 200). Só treinamento (opcionais): `carga_horaria`, `modalidade`, `validade_acesso_dias` (0–9999), `certificado` (bool), `conteudo` (até 40 itens de até 300 caracteres), `publico_alvo` (até 300), `inclui` (combo: até 30 itens `{"titulo": "...", "carga_horaria": 8 ou null}`; o site mostra "Este pacote inclui" com a lista). O site nunca recebe identificadores internos da UniEco nem matrícula de ninguém. `checkout.provedor` até 60 caracteres. Estes limites são os mesmos do cadastro do Sistema Ecotec.

Produto **publicado cujo arquivo de foto ainda não está no site** fica de fora com um `aviso:` (a foto pode estar chegando do SharePoint) e não bloqueia os outros. Qualquer outro erro num produto publicado bloqueia a geração inteira e diz qual produto e qual campo.

## Como a pessoa compra (sem gateway)

- **Muda:** escolhe a quantidade (a partir do pedido mínimo), vê o total estimado e abre o WhatsApp da Ecotec com a mensagem pronta (quantidade, retirada ou entrega, cidade). A equipe confirma disponibilidade, valor e frete.
- **Treinamento:** "Quero o acesso" abre o WhatsApp pedindo nome e um contato (WhatsApp ou e-mail) para receber o login e a senha. Depois do pagamento a equipe cria o login e a senha manualmente e envia. O prazo de liberação pode ser escrito em `loja.prazo_acesso` no `config.php`.
- **Com checkout:** se o produto tiver `checkout`, aparece o botão "Comprar agora" (link do pagamento) e o WhatsApp vira botão secundário.
- O WhatsApp está em `loja.whatsapp` no `config.php`.

## Primeira instalação na VPS (uma vez só)

**Rodar logo depois do `git pull`, no mesmo passo:** o menu já aponta para `/mudas/` e `/unieco/`, e esses endereços só existem depois do comando abaixo.

O PHP roda como o usuário do Apache/PHP, e a raiz do site **não** é gravável por ele (decisão de segurança do blog). Por isso as pastas de primeiro nível (`mudas/`, `unieco/`, `loja/`, `assets/images/loja/`) precisam ser criadas por quem tem `sudo`. Isso vira **um comando**, que também roda os dois geradores:

```
cd <raiz do site>
sudo sh _gerador/preparar-loja.sh www-data /usr/bin/php      # usuário real do PHP e caminho do PHP de linha de comando
```

O usuário precisa ser o mesmo que o Sistema Ecotec usa ao gravar `loja/_dados/` e as fotos e ao chamar o gerador. Se o sistema roda com outro usuário, passe um grupo comum como 3º argumento (`... www-data /usr/bin/php grupo-comum`). O script só cria as cinco pastas e não apaga nada.

Depois disso tudo é automático: o sistema grava `loja/_dados/` e as fotos, chama o gerador, e as pastas de cada produto (`mudas/<slug>/`) o gerador cria sozinho. Cada `git pull` seguinte não mexe nessas pastas (estão no `.gitignore`).

Nginx: negar `^/loja/` (inteiro, não há nada público ali), `^/_gerador` e arquivos ocultos. Conferir que `https://ecotecsolucoes.com.br/loja/_dados/<slug>.json` dá 403/404. Incluir `loja/_dados/` e `assets/images/loja/` no backup.

Depois de cada `git pull` que mexa em `_gerador/`, `css/` ou `js/`: rodar `gerar-loja.php` e `gerar-blog.php` de novo (as páginas levam a versão do CSS/JS).

## Menu "Em breve", política de privacidade e termos de venda

- O menu e o rodapé já têm **Mudas** e **UniEco** com o selo "Em breve". Enquanto uma lista não tiver produto publicado, a página mostra o painel "Em breve" com botão de WhatsApp, fica fora do Google (`noindex`) e fora do `sitemap.xml`.
- **Para lançar** (quando houver produtos): rodar `sh _gerador/lancar-loja.sh` no computador de desenvolvimento. Ele tira o selo de todas as páginas fixas e dos modelos e liga `loja.menu_em_breve = false`. Depois, commitar, publicar e rodar os geradores na VPS.
- Configure `loja.prazo_acesso` no `config.php` quando o prazo de liberação estiver definido.
