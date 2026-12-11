<?php
/*
 * Funções do gerador da loja (mudas e treinamentos UniEco). Quem executa é gerar-loja.php.
 * Contrato com o Sistema Ecotec: LOJA-INTEGRACAO.md (raiz do site).
 * Depende de blog.php (h, slug_valido, corpo_para_html, Modelo, gravar, pode_gravar, ErroBlog).
 *
 * Regras de segurança seguidas aqui (as mesmas do blog):
 *  - todo texto vindo dos dados é escapado antes de ir para o HTML;
 *  - a descrição aceita só as marcações do blog, aplicadas depois do escape;
 *  - nenhum caminho de arquivo é montado sem validar o slug;
 *  - nada é gravado se algum produto publicado estiver inválido;
 *  - o site nunca recebe nem mostra a quantidade em estoque, só a disponibilidade.
 */

declare(strict_types=1);

const LOJA_DISPONIBILIDADES = [
    'disponivel'    => 'Disponível',
    'sob_encomenda' => 'Sob encomenda',
    'esgotado'      => 'Esgotado',
];

/** Slug da loja: só o formato e o tamanho. Os nomes reservados do blog (posts, miniaturas) não valem aqui. */
function loja_slug_valido(mixed $slug): bool
{
    return is_string($slug) && strlen($slug) >= 1 && strlen($slug) <= 60 && preg_match(SLUG_RE, $slug) === 1;
}

function preco_br(int $centavos): string
{
    return 'R$ ' . number_format($centavos / 100, 2, ',', '.');
}

/* ------------------------------------------------------------------ */
/* Leitura e validação                                                 */
/* ------------------------------------------------------------------ */

/**
 * Lê loja/_dados/<slug>.json. O arquivo por produto é a fonte da verdade;
 * produtos.json (índice) é ignorado. Rascunhos (publicado != true) são ignorados.
 * Produto publicado sem foto no site fica de fora com um aviso (a foto pode
 * ainda estar chegando do SharePoint); qualquer outro erro bloqueia tudo.
 * @return array{publicados: array<int,array>, avisos: string[]}
 */
function carregar_produtos(string $raiz, array $cfg): array
{
    $dir = $raiz . '/loja/_dados';
    if (!is_dir($dir)) {
        throw new ErroBlog('Pasta loja/_dados não encontrada.');
    }

    $avisos = [];
    $publicados = [];
    $slugsPorTipo = [];

    foreach (scandir($dir) as $arq) {
        if (!str_ends_with($arq, '.json') || $arq === 'produtos.json') {
            continue;
        }
        $slug = substr($arq, 0, -5);
        if (!loja_slug_valido($slug)) {
            $avisos[] = "Arquivo ignorado (nome inválido): loja/_dados/$arq";
            continue;
        }
        $json = file_get_contents("$dir/$arq");
        $p = json_decode($json === false ? '' : $json, true);
        if (!is_array($p)) {
            throw new ErroBlog("loja/_dados/$arq não é um JSON válido.");
        }
        if (($p['slug'] ?? null) !== $slug) {
            throw new ErroBlog("loja/_dados/$arq: o campo slug deve ser \"$slug\".");
        }
        if (($p['publicado'] ?? false) !== true) {
            continue;
        }

        $imagem = "assets/images/loja/$slug.jpg";
        $info = ($p['imagem'] ?? null) === $imagem ? @getimagesize("$raiz/$imagem") : false;
        if ($info === false && ($p['imagem'] ?? null) === $imagem && !is_file("$raiz/$imagem")) {
            $avisos[] = "Produto \"$slug\" não entrou no site: a foto $imagem ainda não chegou.";
            continue;
        }

        $p['_atualizado'] = gmdate('Y-m-d', (int)filemtime("$dir/$arq"));
        $v = validar_produto($p, $raiz, $cfg);
        $tipo = $v['tipo'];
        if (isset($slugsPorTipo[$tipo][$slug])) {
            throw new ErroBlog("Produto \"$slug\" duplicado.");
        }
        $slugsPorTipo[$tipo][$slug] = true;
        $publicados[] = $v;
    }

    // Ordem estável: tipo, depois ordem alfabética do título.
    usort($publicados, fn($a, $b) => [$a['tipo'], mb_strtolower($a['titulo'])] <=> [$b['tipo'], mb_strtolower($b['titulo'])]);
    return ['publicados' => $publicados, 'avisos' => $avisos];
}

function validar_produto(array $p, string $raiz, array $cfg): array
{
    $slug = $p['slug'];
    $erros = [];
    $lj = $cfg['loja'];

    $texto = function (string $campo, int $min, int $max, bool $obrig = true) use ($p, &$erros): ?string {
        $v = $p[$campo] ?? null;
        if ($v === null || $v === '') {
            if ($obrig) {
                $erros[] = "$campo é obrigatório";
            }
            return null;
        }
        if (!is_string($v)) {
            $erros[] = "$campo deve ser texto";
            return null;
        }
        $v = trim($v);
        if (!mb_check_encoding($v, 'UTF-8') || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $v)) {
            $erros[] = "$campo tem caracteres inválidos";
            return null;
        }
        if (preg_match('/[\r\n]/', $v)) {
            $erros[] = "$campo não pode ter quebra de linha";
            return null;
        }
        $n = mb_strlen($v);
        if ($n < $min || $n > $max) {
            $erros[] = $min <= 1
                ? "$campo deve ter no máximo $max caracteres (tem $n)"
                : "$campo deve ter de $min a $max caracteres (tem $n)";
        }
        return $v;
    };

    $inteiro = function (string $campo, int $min, int $max, bool $nuloOk = false, ?int $padrao = null) use ($p, &$erros): ?int {
        $v = $p[$campo] ?? null;
        if ($v === null) {
            if ($nuloOk || $padrao !== null) {
                return $padrao;
            }
            $erros[] = "$campo é obrigatório";
            return null;
        }
        if (!is_int($v) || $v < $min || $v > $max) {
            $erros[] = "$campo deve ser um número inteiro de $min a $max";
            return null;
        }
        return $v;
    };

    $tipo = $p['tipo'] ?? null;
    if (!is_string($tipo) || !isset($lj['tipos'][$tipo])) {
        throw new ErroBlog("Produto \"$slug\" não pode ser publicado: tipo deve ser um de: " . implode(', ', array_keys($lj['tipos'])) . '.');
    }
    $cfgTipo = $lj['tipos'][$tipo];

    $titulo  = $texto('titulo', 1, 110);
    $resumo  = $texto('resumo', 1, 200);
    $unidade = $texto('unidade', 1, 40);
    $alt     = $texto('imagem_alt', 5, 200);

    $categoria = $p['categoria'] ?? null;
    // Categorias criadas no Sistema Ecotec chegam com o nome junto (categoria_nome).
    $categoriaNome = $p['categoria_nome'] ?? null;
    $categoriaNome = is_string($categoriaNome) ? trim($categoriaNome) : '';
    if ($categoriaNome !== '' && (mb_strlen($categoriaNome, 'UTF-8') > 60 || preg_match('/[\x00-\x1F\x7F]/', $categoriaNome))) {
        $erros[] = 'categoria_nome deve ter até 60 caracteres, sem quebra de linha';
    }
    if ($categoriaNome === '' && is_string($categoria)) {
        $categoriaNome = $cfgTipo['categorias'][$categoria] ?? '';
    }
    if (!is_string($categoria) || $categoria === 'todos' || strlen($categoria) > 60
        || !preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/D', $categoria) || $categoriaNome === '') {
        $erros[] = 'categoria deve ser uma de: ' . implode(', ', array_keys($cfgTipo['categorias']))
            . ', ou uma categoria nova (letras minúsculas, números e hífen) com categoria_nome';
    }

    $disp = $p['disponibilidade'] ?? null;
    if (!is_string($disp) || !isset(LOJA_DISPONIBILIDADES[$disp])) {
        $erros[] = 'disponibilidade deve ser: ' . implode(', ', array_keys(LOJA_DISPONIBILIDADES));
    }

    $preco = $p['preco_centavos'] ?? null;
    if ($preco !== null && (!is_int($preco) || $preco < 1 || $preco > 100000000)) {
        $erros[] = 'preco_centavos deve ser um inteiro maior que zero, ou nulo para "sob consulta"';
    }

    $minimo = $inteiro('pedido_minimo', 1, 9999, true, 1);

    $atualizado = $p['atualizado_em'] ?? null;
    if ($atualizado === null) {
        $atualizado = $p['_atualizado'];
    } elseif (!is_string($atualizado) || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $atualizado, $m)
        || !checkdate((int)$m[2], (int)$m[3], (int)$m[1])) {
        $erros[] = 'atualizado_em deve estar no formato AAAA-MM-DD';
    }

    $imagem = "assets/images/loja/$slug.jpg";
    if (($p['imagem'] ?? null) !== $imagem) {
        $erros[] = "imagem deve ser \"$imagem\"";
    } else {
        $info = @getimagesize("$raiz/$imagem");
        if ($info === false || $info[2] !== IMAGETYPE_JPEG) {
            $erros[] = "imagem não encontrada ou não é JPG ($imagem)";
        }
    }

    $checkout = $p['checkout'] ?? null;
    if ($checkout !== null) {
        $prov = is_array($checkout) ? ($checkout['provedor'] ?? null) : null;
        $url = is_array($checkout) ? ($checkout['url'] ?? null) : null;
        if (!is_string($prov) || trim($prov) === '' || mb_strlen($prov) > 60
            || !is_string($url) || !preg_match('#^https://[^\s/\\\\]+[^\s]*$#i', $url) || strlen($url) > 500
            || preg_match('/[\x00-\x1F\x7F]/', $url)) {
            $erros[] = 'checkout deve ser nulo ou {"provedor": "...", "url": "https://..."}';
            $checkout = null;
        } else {
            $checkout = ['provedor' => trim($prov), 'url' => $url];
        }
    }

    // Descrição: texto simples no formato do blog; obrigatória na publicação.
    $descricao = $p['descricao'] ?? null;
    $corpoHtml = '';
    if (!is_string($descricao) || trim($descricao) === '') {
        $erros[] = 'descricao é obrigatória';
    } elseif (!mb_check_encoding($descricao, 'UTF-8') || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $descricao)) {
        $erros[] = 'descricao tem caracteres inválidos';
    } elseif (mb_strlen($descricao) > 8000) {
        $erros[] = 'descricao deve ter no máximo 8000 caracteres (tem ' . mb_strlen($descricao) . ')';
    } else {
        try {
            $corpoHtml = corpo_para_html($descricao, $slug, $raiz);
        } catch (ErroBlog $e) {
            $erros[] = $e->getMessage();
        }
    }

    // Campos opcionais próprios de cada tipo.
    $extra = [];
    if ($tipo === 'muda') {
        $extra['nome_cientifico'] = $texto('nome_cientifico', 3, 180, false);
        $extra['porte'] = $texto('porte', 2, 120, false);
        $extra['uso'] = $texto('uso', 2, 200, false);
    } else {
        $extra['carga_horaria'] = $inteiro('carga_horaria', 1, 2000, true);
        $extra['modalidade'] = $texto('modalidade', 3, 40, false);
        $extra['validade_acesso_dias'] = $inteiro('validade_acesso_dias', 0, 9999, true);
        $cert = $p['certificado'] ?? null;
        if ($cert !== null && !is_bool($cert)) {
            $erros[] = 'certificado deve ser verdadeiro ou falso';
        }
        $extra['certificado'] = $cert === true;
        $extra['publico_alvo'] = $texto('publico_alvo', 3, 300, false);
        $conteudo = $p['conteudo'] ?? [];
        $itens = [];
        if (!is_array($conteudo) || count($conteudo) > 40) {
            $erros[] = 'conteudo deve ser uma lista de até 40 textos';
        } else {
            foreach ($conteudo as $i) {
                if (!is_string($i) || trim($i) === '' || mb_strlen($i) > 300 || preg_match('/[\x00-\x1F\x7F]/', $i)) {
                    $erros[] = 'conteudo tem item inválido (texto de 1 a 300 caracteres, sem quebra de linha)';
                    break;
                }
                $itens[] = trim($i);
            }
        }
        $extra['conteudo'] = $itens;

        // Combo: lista dos treinamentos incluídos (só texto; o site não recebe nada interno da UniEco).
        $inclui = $p['inclui'] ?? [];
        $incluidos = [];
        if (!is_array($inclui) || count($inclui) > 30) {
            $erros[] = 'inclui deve ser uma lista de até 30 treinamentos';
        } else {
            foreach ($inclui as $i) {
                $tit = is_array($i) ? ($i['titulo'] ?? null) : null;
                $ch = is_array($i) ? ($i['carga_horaria'] ?? null) : null;
                if (!is_string($tit) || trim($tit) === '' || mb_strlen($tit) > 110 || preg_match('/[\x00-\x1F\x7F]/', $tit)
                    || ($ch !== null && (!is_int($ch) || $ch < 1 || $ch > 2000))) {
                    $erros[] = 'inclui tem item inválido (titulo de 1 a 110 caracteres; carga_horaria inteira opcional)';
                    break;
                }
                $incluidos[] = ['titulo' => trim($tit), 'carga_horaria' => $ch];
            }
        }
        $extra['inclui'] = $incluidos;
    }

    if ($erros) {
        throw new ErroBlog("Produto \"$slug\" não pode ser publicado: " . implode('; ', $erros) . '.');
    }

    return [
        'slug'            => $slug,
        'tipo'            => $tipo,
        'titulo'          => $titulo,
        'resumo'          => $resumo,
        'corpo_html'      => $corpoHtml,
        'categoria'       => $categoria,
        'categoria_nome'  => $categoriaNome,
        'preco'           => $preco,
        'unidade'         => $unidade,
        'disponibilidade' => $disp,
        'pedido_minimo'   => $minimo,
        'imagem'          => $imagem,
        'imagem_alt'      => $alt,
        'atualizado'      => $atualizado,
        'checkout'        => $checkout,
        'extra'           => $extra,
    ];
}

/** Itens da loja para o sitemap.xml. Nunca falha: sem dados válidos, devolve vazio. */
function loja_extras_sitemap(string $raiz, array $cfg): array
{
    if (!isset($cfg['loja']) || !is_dir("$raiz/loja/_dados")) {
        return [];
    }
    try {
        $produtos = carregar_produtos($raiz, $cfg)['publicados'];
    } catch (Throwable $e) {
        fwrite(STDERR, 'aviso: a loja ficou fora do sitemap.xml: ' . $e->getMessage() . "\n");
        return [];
    }
    $extras = [];
    foreach ($cfg['loja']['tipos'] as $tipo => $t) {
        $doTipo = array_values(array_filter($produtos, fn($p) => $p['tipo'] === $tipo));
        if (!$doTipo) {
            continue;
        }
        $extras[] = ["/{$t['secao']}/", max(array_column($doTipo, 'atualizado')), '0.8'];
        usort($doTipo, fn($a, $b) => strcmp($a['slug'], $b['slug']));
        foreach ($doTipo as $p) {
            $extras[] = ["/{$t['secao']}/{$p['slug']}/", $p['atualizado'], '0.7'];
        }
    }
    return $extras;
}

/* ------------------------------------------------------------------ */
/* Modelos HTML                                                        */
/* ------------------------------------------------------------------ */

final class ModeloLoja
{
    public function __construct(
        private Modelo $m,
        private array $cfg,
        private string $raiz,
    ) {}

    private function versaoImg(array $p): string
    {
        return '/' . $p['imagem'] . '?v=' . filemtime("$this->raiz/{$p['imagem']}");
    }

    private function selo(string $disp): string
    {
        return '<span class="loja-selo loja-selo-' . h($disp) . '">' . h(LOJA_DISPONIBILIDADES[$disp]) . '</span>';
    }

    private function precoTexto(array $p): string
    {
        if ($p['preco'] === null) {
            return '<span class="loja-preco loja-preco-consulta">Preço sob consulta</span>';
        }
        return '<span class="loja-preco">' . h(preco_br($p['preco'])) . '</span> <span class="loja-unidade">por ' . h($p['unidade']) . '</span>';
    }

    public function cartao(array $p, bool $comCategoria): string
    {
        $t = $this->cfg['loja']['tipos'][$p['tipo']];
        $nomeCat = h($p['categoria_nome']);
        $dataCat = $comCategoria ? ' data-category="' . h($p['categoria']) . '"' : '';
        $seta = $this->m->icone('arrow-right');
        $img = h($this->versaoImg($p));
        return <<<HTML
        <article class="blog-card loja-card fade-in"{$dataCat}>
          <div class="blog-card-image">
            <img src="{$img}" alt="{$this->a($p['imagem_alt'])}" loading="lazy" width="1600" height="1200">
          </div>
          <div class="blog-card-body">
            <span class="blog-card-category">{$nomeCat}</span>
            <h3>{$this->a($p['titulo'])}</h3>
            <p>{$this->a($p['resumo'])}</p>
            <p class="loja-card-linha">{$this->precoTexto($p)} {$this->selo($p['disponibilidade'])}</p>
            <a href="/{$t['secao']}/{$p['slug']}/" class="blog-card-link">Ver detalhes {$seta}</a>
          </div>
        </article>
HTML;
    }

    private function a(string $s): string
    {
        return h($s);
    }

    public function lista(string $tipo, array $produtos): string
    {
        $t = $this->cfg['loja']['tipos'][$tipo];
        $secao = $t['secao'];
        $cab = $this->m->cabecalho([
            'titulo'    => h($t['titulo_lista']) . ' | Ecotec Soluções Ambientais',
            'descricao' => h($t['descricao_lista']),
            'url'       => $this->m->url("/$secao/"),
            'og_type'   => 'website',
            'imagem'    => $produtos ? h($this->m->url('/' . $produtos[0]['imagem'])) : $this->m->url('/assets/images/servico1.jpg'),
            'img_h'     => $produtos ? 1200 : 900,
            'meta_extra' => $produtos ? '' : "  <meta name=\"robots\" content=\"noindex, follow\">\n",
        ]);

        // Um botão por categoria presente: as do config primeiro, depois as novas por nome.
        $presentes = array_column($produtos, 'categoria_nome', 'categoria');
        $ordem = array_intersect_key($t['categorias'], $presentes);
        $novas = array_diff_key($presentes, $t['categorias']);
        asort($novas);
        $botoes = '';
        if (count($presentes) > 1) {
            $b = ['        <button type="button" class="blog-filter-btn active" data-filter="todos">Todos</button>'];
            foreach (array_keys($ordem + $novas) as $valor) {
                $b[] = '        <button type="button" class="blog-filter-btn" data-filter="' . h((string)$valor) . '">' . h($presentes[$valor]) . '</button>';
            }
            $botoes = "      <div class=\"blog-filters\" role=\"group\" aria-label=\"Filtrar por categoria\">\n" . implode("\n", $b) . "\n      </div>\n";
        }

        if ($produtos) {
            $cartoes = implode("\n", array_map(fn($p) => $this->cartao($p, true), $produtos));
            $rodapeLista = '      <p class="loja-aviso">' . h($t['aviso_lista']) . '</p>';
            $grade = "      <div class=\"blog-page-grid\">\n$cartoes\n      </div>";
        } else {
            $wa = 'https://wa.me/' . $this->cfg['loja']['whatsapp'] . '?text=' . rawurlencode('Olá, Ecotec! Vim pelo site e quero saber mais sobre: ' . $t['titulo_lista'] . '.');
            $grade = '      <div class="loja-embreve">' . "\n"
                . '        <span class="eyebrow">Em breve</span>' . "\n"
                . '        <h2>' . h($t['titulo_embreve']) . '</h2>' . "\n"
                . '        <p>' . h($t['vazio']) . '</p>' . "\n"
                . '        <a class="btn btn-primary" href="' . h($wa) . '" target="_blank" rel="noopener">Falar pelo WhatsApp</a>' . "\n"
                . '      </div>';
            $rodapeLista = '';
        }

        $titulo = h($t['titulo_lista']);
        $sub = h($t['subtitulo_lista']);

        return $cab . <<<HTML
  <header class="page-header">
    <div class="container">
      <ol class="breadcrumb"><li><a href="/">Início</a></li><li>{$titulo}</li></ol>
      <h1>{$titulo}</h1>
      <p>{$sub}</p>
    </div>
  </header>

  <main>
  <section class="blog-page">
    <div class="container">
{$botoes}{$grade}
{$rodapeLista}
    </div>
  </section>
  </main>

HTML . $this->m->rodape();
    }

    /** Mensagem do WhatsApp; {qtd} é trocado no navegador quando a pessoa muda a quantidade. */
    private function mensagem(array $p, string $url, bool $consulta, string $qtd): string
    {
        $t = $p['titulo'];
        if ($p['tipo'] === 'treinamento') {
            return "Olá, Ecotec! Quero o acesso ao treinamento \"$t\" da UniEco.\n"
                . "Nome completo: \nWhatsApp ou e-mail para receber o login e a senha: \n(Página: $url)";
        }
        if ($p['disponibilidade'] === 'esgotado') {
            return "Olá, Ecotec! A muda \"$t\" está esgotada no site. Podem me avisar quando houver?\n(Página: $url)";
        }
        $acao = $consulta ? 'Gostaria de um orçamento para' : 'Quero pedir';
        $q = $qtd;
        return "Olá, Ecotec! $acao $q {$p['unidade']}(s) de \"$t\".\n"
            . "Prefiro: retirada no viveiro ou entrega? \nCidade: \n(Página: $url)";
    }

    public function pagina(array $p, array $outros): string
    {
        $t = $this->cfg['loja']['tipos'][$p['tipo']];
        $secao = $t['secao'];
        $url = $this->m->url("/$secao/{$p['slug']}/");
        $nomeCat = $p['categoria_nome'];
        $imgAbs = $this->m->url($this->versaoImg($p));
        $wa = $this->cfg['loja']['whatsapp'];
        $ehCurso = $p['tipo'] === 'treinamento';

        // ---- Dados estruturados ----
        $oferta = null;
        if ($p['preco'] !== null) {
            $oferta = [
                '@type' => 'Offer',
                'url' => $url,
                'priceCurrency' => 'BRL',
                'price' => number_format($p['preco'] / 100, 2, '.', ''),
                'availability' => match ($p['disponibilidade']) {
                    'disponivel' => 'https://schema.org/InStock',
                    'sob_encomenda' => 'https://schema.org/PreOrder',
                    default => 'https://schema.org/OutOfStock',
                },
                'seller' => ['@type' => 'Organization', 'name' => 'Ecotec Soluções Ambientais'],
            ];
        }
        $entidade = $ehCurso
            ? ['@type' => 'Course', 'name' => $p['titulo'], 'description' => $p['resumo'], 'url' => $url,
               'image' => $imgAbs, 'inLanguage' => 'pt-BR',
               'provider' => ['@type' => 'Organization', 'name' => 'Ecotec Soluções Ambientais', 'url' => $this->m->url('/')]]
            : ['@type' => 'Product', 'name' => $p['titulo'], 'description' => $p['resumo'], 'url' => $url,
               'image' => $imgAbs, 'category' => $nomeCat,
               'brand' => ['@type' => 'Brand', 'name' => 'Ecotec Soluções Ambientais']];
        if ($oferta !== null) {
            $entidade['offers'] = $oferta;
        }
        $ld = [
            '@context' => 'https://schema.org',
            '@graph' => [
                $entidade,
                [
                    '@type' => 'BreadcrumbList',
                    'itemListElement' => [
                        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Início', 'item' => $this->m->url('/')],
                        ['@type' => 'ListItem', 'position' => 2, 'name' => $t['titulo_lista'], 'item' => $this->m->url("/$secao/")],
                        ['@type' => 'ListItem', 'position' => 3, 'name' => $p['titulo'], 'item' => $url],
                    ],
                ],
            ],
        ];
        $ldJson = json_encode($ld, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            | JSON_HEX_TAG | JSON_HEX_AMP | JSON_THROW_ON_ERROR);

        $descMeta = mb_strlen($p['resumo']) > 160 ? rtrim(mb_substr($p['resumo'], 0, 157)) . '...' : $p['resumo'];
        $cab = $this->m->cabecalho([
            'titulo'     => h($p['titulo']) . ' | Ecotec',
            'descricao'  => h($descMeta),
            'url'        => $url,
            'og_type'    => 'website',
            'imagem'     => h($imgAbs),
            'img_h'      => 1200,
            'json_ld'    => "  <script type=\"application/ld+json\">\n$ldJson\n  </script>\n",
        ]);

        // ---- Caixa de compra ----
        $consulta = $p['preco'] === null;
        $esgotado = $p['disponibilidade'] === 'esgotado';
        $min = $p['pedido_minimo'];
        $modelo = $this->mensagem($p, $url, $consulta, '{qtd}');
        $padrao = str_replace('{qtd}', (string)$min, $modelo);
        $href = 'https://wa.me/' . $wa . '?text=' . rawurlencode($padrao);

        $qtdCampo = '';
        if (!$ehCurso && !$esgotado) {
            $qtdCampo = '<label class="loja-qtd">Quantidade'
                . '<input type="number" name="qtd" min="' . $min . '" max="9999" step="1" value="' . $min . '" inputmode="numeric"></label>';
        }
        $totalHtml = (!$ehCurso && !$esgotado && !$consulta)
            ? '<p class="loja-total" aria-live="polite">Total estimado: <strong data-loja-total>' . h(preco_br($p['preco'] * $min)) . '</strong></p>'
            : '';

        if ($ehCurso) {
            $rotulo = $esgotado ? 'Pedir aviso de novas vagas' : 'Quero o acesso';
        } elseif ($esgotado) {
            $rotulo = 'Pedir aviso pelo WhatsApp';
        } elseif ($consulta) {
            $rotulo = 'Pedir orçamento pelo WhatsApp';
        } elseif ($p['disponibilidade'] === 'sob_encomenda') {
            $rotulo = 'Encomendar pelo WhatsApp';
        } else {
            $rotulo = 'Pedir pelo WhatsApp';
        }

        $botaoCheckout = '';
        $classeWa = 'btn btn-primary';
        if ($p['checkout'] !== null && !$esgotado) {
            $botaoCheckout = '<a class="btn btn-primary" href="' . h($p['checkout']['url']) . '" rel="noopener nofollow">Comprar agora</a>';
            $classeWa = 'btn btn-secondary';
        }
        $totalAttr = (!$ehCurso && !$esgotado && !$consulta) ? ' data-preco="' . $p['preco'] . '"' : '';

        $compra = <<<HTML
    <div class="loja-compra" data-whatsapp="{$wa}" data-modelo="{$this->a($modelo)}"{$totalAttr}>
      <p class="loja-linha-preco">{$this->precoTexto($p)} {$this->selo($p['disponibilidade'])}</p>
      {$qtdCampo}
      {$totalHtml}
      <div class="loja-botoes">
        {$botaoCheckout}
        <a class="{$classeWa}" data-loja-wa href="{$this->a($href)}" target="_blank" rel="noopener">{$this->a($rotulo)}</a>
      </div>
      <p class="loja-aviso">{$this->a($t['aviso_produto'])}</p>
    </div>
HTML;

        // ---- Detalhes do tipo ----
        $linhas = [];
        $e = $p['extra'];
        if (!$ehCurso) {
            foreach (['nome_cientifico' => 'Nome científico', 'porte' => 'Porte', 'uso' => 'Indicação'] as $k => $rot) {
                if (!empty($e[$k])) {
                    $linhas[] = [$rot, $e[$k]];
                }
            }
            if ($min > 1) {
                $linhas[] = ['Pedido mínimo', $min . ' ' . $p['unidade'] . '(s)'];
            }
        } else {
            if (!empty($e['carga_horaria'])) {
                $linhas[] = ['Carga horária', $e['carga_horaria'] . ' horas'];
            }
            if (!empty($e['modalidade'])) {
                $linhas[] = ['Modalidade', ucfirst($e['modalidade'])];
            }
            if (!empty($e['validade_acesso_dias'])) {
                $linhas[] = ['Validade do acesso', $e['validade_acesso_dias'] . ' dias'];
            }
            $linhas[] = ['Certificado', $e['certificado'] ? 'Sim' : 'Não'];
            if (!empty($e['publico_alvo'])) {
                $linhas[] = ['Para quem é', $e['publico_alvo']];
            }
        }
        $detalhes = '';
        if ($linhas) {
            $dl = implode("\n", array_map(fn($l) => '        <div><dt>' . h($l[0]) . '</dt><dd>' . h((string)$l[1]) . '</dd></div>', $linhas));
            $detalhes = "    <dl class=\"loja-detalhes\">\n$dl\n    </dl>\n";
        }

        $conteudo = '';
        if ($ehCurso && $e['conteudo']) {
            $li = implode("\n", array_map(fn($i) => '        <li>' . h($i) . '</li>', $e['conteudo']));
            $conteudo = "    <section class=\"loja-bloco\">\n      <h2>O que você vai aprender</h2>\n      <ul>\n$li\n      </ul>\n    </section>\n";
        }

        if ($ehCurso && !empty($e['inclui'])) {
            $li = implode("\n", array_map(fn($i) => '        <li>' . h($i['titulo']) . ($i['carga_horaria'] ? ' (' . $i['carga_horaria'] . ' h)' : '') . '</li>', $e['inclui']));
            $conteudo = "    <section class=\"loja-bloco\">\n      <h2>Este pacote inclui</h2>\n      <ul>\n$li\n      </ul>\n    </section>\n" . $conteudo;
        }

        $passos = '';
        if ($ehCurso) {
            $prazo = trim((string)($this->cfg['loja']['prazo_acesso'] ?? ''));
            $prazoTxt = $prazo !== '' ? ' ' . h($prazo) : '';
            $passos = <<<HTML
    <section class="loja-bloco">
      <h2>Como funciona</h2>
      <ol class="loja-passos">
        <li>Clique em "Quero o acesso" e envie seu nome e um contato (WhatsApp ou e-mail) para receber os dados de acesso.</li>
        <li>Combinamos o pagamento pelo WhatsApp.</li>
        <li>Depois da confirmação do pagamento, nossa equipe cria o seu login e a sua senha e envia para você{$prazoTxt}.</li>
      </ol>
    </section>

HTML;
        }

        $corpo = preg_replace('/^(?=.)/m', '      ', $p['corpo_html']);
        $cat = h($nomeCat);
        $tituloLista = h($t['titulo_lista']);

        $relacionados = '';
        if ($outros) {
            $cartoes = implode("\n", array_map(fn($o) => $this->cartao($o, false), $outros));
            $tituloRel = h($t['titulo_relacionados']);
            $relacionados = <<<HTML

  <section class="post-related">
    <div class="container">
      <div class="section-head">
        <span class="eyebrow">Veja também</span>
        <h2 class="section-title">{$tituloRel}</h2>
      </div>
      <div class="blog-page-grid">
{$cartoes}
      </div>
    </div>
  </section>
HTML;
        }

        $img = h($this->versaoImg($p));
        $seta = $this->m->icone('arrow-left');

        return $cab . <<<HTML
  <header class="page-header">
    <div class="container">
      <ol class="breadcrumb"><li><a href="/">Início</a></li><li><a href="/{$secao}/">{$tituloLista}</a></li><li>{$cat}</li></ol>
      <p class="page-header-title">{$tituloLista}</p>
      <p>{$cat}</p>
    </div>
  </header>

  <main>
  <article class="post-content loja-produto">
    <h1>{$this->a($p['titulo'])}</h1>

    <div class="post-cover loja-cover">
      <img src="{$img}" alt="{$this->a($p['imagem_alt'])}" width="1600" height="1200" fetchpriority="high">
    </div>

{$compra}

{$detalhes}
    <div class="post-body">
{$corpo}
    </div>

{$conteudo}{$passos}
    <a href="/{$secao}/" class="post-back">{$seta} Voltar para {$tituloLista}</a>
  </article>
{$relacionados}
  </main>

HTML . $this->m->rodape();
    }
}

/* ------------------------------------------------------------------ */
/* Geração                                                             */
/* ------------------------------------------------------------------ */

/** Remove <secao>/<slug>/ de produtos que não estão mais publicados (só pastas com apenas index.html). */
function remover_orfaos_loja(string $raiz, string $secao, array $slugs): array
{
    $removidos = [];
    if (!is_dir("$raiz/$secao")) {
        return $removidos;
    }
    foreach (scandir("$raiz/$secao") as $nome) {
        $dir = "$raiz/$secao/$nome";
        if (!is_dir($dir) || !loja_slug_valido($nome) || in_array($nome, $slugs, true)) {
            continue;
        }
        $conteudo = array_values(array_diff(scandir($dir), ['.', '..']));
        if ($conteudo === ['index.html']) {
            unlink("$dir/index.html");
            rmdir($dir);
            $removidos[] = "$secao/$nome/";
        }
    }
    return $removidos;
}

/**
 * Geração completa da loja. Monta tudo na memória antes de gravar o primeiro arquivo.
 * Também refaz o sitemap.xml (blog + loja), porque os dois geradores o compartilham.
 * @return string[] linhas de relatório
 */
function gerar_loja(string $raiz, array $cfg): array
{
    $dados = carregar_produtos($raiz, $cfg);
    $produtos = $dados['publicados'];
    $rel = array_map(fn($a) => "aviso: $a", $dados['avisos']);

    $modelo = new Modelo($raiz, $cfg);
    $loja = new ModeloLoja($modelo, $cfg, $raiz);

    $arquivos = [];
    foreach ($cfg['loja']['tipos'] as $tipo => $t) {
        $doTipo = array_values(array_filter($produtos, fn($p) => $p['tipo'] === $tipo));
        $arquivos["{$t['secao']}/index.html"] = $loja->lista($tipo, $doTipo);
        foreach ($doTipo as $p) {
            $outros = array_values(array_filter($doTipo, fn($o) => $o['slug'] !== $p['slug']));
            $outros = array_slice($outros, 0, $cfg['relacionados']);
            $arquivos["{$t['secao']}/{$p['slug']}/index.html"] = $loja->pagina($p, $outros);
        }
    }

    // sitemap.xml: precisa dos textos do blog; se o blog não puder ser lido, o arquivo fica como está.
    try {
        $posts = carregar_posts($raiz, $cfg)['publicados'];
        $arquivos['sitemap.xml'] = $modelo->sitemap($posts, loja_extras_sitemap($raiz, $cfg));
    } catch (ErroBlog $e) {
        $rel[] = 'aviso: sitemap.xml não foi atualizado (' . $e->getMessage() . ')';
    }

    foreach (array_keys($arquivos) as $caminho) {
        if (!pode_gravar("$raiz/$caminho")) {
            throw new ErroBlog("Sem permissão para gravar $caminho. Nada foi alterado. "
                . 'Primeira instalação: as pastas mudas/, unieco/ e assets/images/loja/ precisam existir e pertencer ao usuário do PHP '
                . '(LOJA-INTEGRACAO.md, preparação da primeira instalação).');
        }
    }

    $alterados = 0;
    foreach ($arquivos as $caminho => $conteudo) {
        if (gravar("$raiz/$caminho", $conteudo)) {
            $alterados++;
            $rel[] = "gravado: $caminho";
        }
    }

    foreach ($cfg['loja']['tipos'] as $tipo => $t) {
        $slugs = array_column(array_filter($produtos, fn($p) => $p['tipo'] === $tipo), 'slug');
        foreach (remover_orfaos_loja($raiz, $t['secao'], $slugs) as $r) {
            $rel[] = "removido: $r";
        }
    }

    $rel[] = sprintf('ok: %d produto(s) publicado(s), %d arquivo(s) alterado(s).', count($produtos), $alterados);
    return $rel;
}
