<?php
/*
 * Gerador da loja da Ecotec (mudas e treinamentos UniEco).
 *
 * Uso (na raiz do site, pela linha de comando):
 *     php _gerador/gerar-loja.php
 *
 * Lê loja/_dados/<slug>.json e gera mudas/index.html, mudas/<slug>/index.html,
 * unieco/index.html, unieco/<slug>/index.html e atualiza o sitemap.xml
 * (que também tem os textos do blog). Remove páginas de produtos despublicados.
 *
 * Saída: código 0 em sucesso; 1 com a mensagem de erro em stderr.
 * Em erro, nenhum arquivo é alterado (tudo é montado antes de gravar).
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/blog.php';
require __DIR__ . '/loja.php';

$raiz = dirname(__DIR__);
$cfg = require __DIR__ . '/config.php';

// Mesma trava do gerador do blog: os dois escrevem o sitemap.xml e não podem rodar juntos.
$trava = @fopen("$raiz/blog/.gerador.lock", 'c');
if (!$trava || !flock($trava, LOCK_EX)) {
    fwrite(STDERR, "Sem permissão para gravar em blog/ (trava do gerador). Ver BLOG-INTEGRACAO.md, seção 8.\n");
    exit(1);
}

try {
    foreach (gerar_loja($raiz, $cfg) as $linha) {
        echo $linha, "\n";
    }
    exit(0);
} catch (Throwable $e) {
    $msg = $e instanceof ErroBlog ? $e->getMessage() : 'Erro inesperado no gerador: ' . $e->getMessage();
    fwrite(STDERR, $msg . "\n");
    exit(1);
} finally {
    flock($trava, LOCK_UN);
}
