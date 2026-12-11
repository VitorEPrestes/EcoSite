<?php
/*
 * Configuração do gerador do blog.
 * Este arquivo está no repositório público: não colocar senhas, chaves,
 * endereços internos do servidor nem caminhos absolutos.
 */

return [
    // Endereço público do site, sem barra no fim.
    'site_url' => 'https://ecotecsolucoes.com.br',

    // Categorias fixas: valor => nome exibido. Categoria nova exige mudança aqui
    // e um botão de filtro novo (o gerador cria os botões a partir desta lista).
    'categorias' => [
        'reflorestamento' => 'Reflorestamento',
        'noticias'        => 'Notícias',
        'dicas'           => 'Dicas Ambientais',
    ],

    'autor_padrao' => 'Equipe Ecotec',

    // Quantos textos aparecem em "Continue lendo" e nos destaques da página inicial.
    'relacionados' => 3,
    'destaques'    => 3,

    // Páginas fixas do site para o sitemap.xml (o gerador acrescenta o blog).
    // Ao mudar uma dessas páginas, atualizar o lastmod aqui.
    'sitemap_fixas' => [
        ['/',                                              '2026-12-03', '1.0'],
        ['/servicos/conservacao-florestas-nativas/',       '2026-11-11', '0.9'],
        ['/servicos/plantio-mudas-restauracao/',           '2026-11-11', '0.9'],
        ['/servicos/paisagismo-jardinagem/',               '2026-11-11', '0.9'],
        ['/servicos/rocagem-limpeza-areas/',               '2026-11-11', '0.9'],
        ['/servicos/controle-de-pragas/',                  '2026-11-11', '0.9'],
        ['/servicos/banheiros-quimicos/',                  '2026-11-11', '0.9'],
        ['/servicos/sistemas-agroflorestais/',             '2026-11-22', '0.9'],
        ['/servicos/educacao-ambiental/',                  '2026-11-22', '0.9'],
        ['/servicos/cercamento-isolamento-areas/',         '2026-11-22', '0.9'],
        ['/trabalhe-conosco/',                             '2026-12-03', '0.8'],
        ['/trabalhe-conosco/estagio/',                     '2026-11-11', '0.6'],
        ['/trabalho-decente/',                             '2026-12-03', '0.6'],
    ],

    // ---- Loja (mudas e treinamentos UniEco). Contrato: LOJA-INTEGRACAO.md ----
    'loja' => [
        // WhatsApp da Ecotec, só dígitos com DDI. Os pedidos saem por aqui enquanto não há gateway.
        'whatsapp' => '5513997218738',
        // true = o menu e o rodapé das páginas geradas mostram o selo "Em breve" em Mudas e UniEco.
        // Ao lançar, trocar para false aqui e tirar o selo das páginas fixas (ver LOJA-INTEGRACAO.md).
        'menu_em_breve' => true,
        // Prazo de liberação do acesso (login e senha) depois do pagamento, mostrado na página do treinamento.
        'prazo_acesso' => '',
        // Categorias fixas por tipo: valor => nome exibido. Categoria nova exige mudança aqui
        // e o mesmo valor no Sistema Ecotec.
        'tipos' => [
            'muda' => [
                'secao'               => 'mudas',
                'titulo_lista'        => 'Mudas nativas',
                'subtitulo_lista'     => 'Mudas nativas produzidas no viveiro da Ecotec, para restauração e paisagismo',
                'descricao_lista'     => 'Mudas nativas da Ecotec Soluções Ambientais: espécies para restauração florestal, arborização e áreas verdes. Retirada no viveiro em Cajati/SP.',
                'titulo_relacionados' => 'Outras mudas',
                'titulo_embreve'      => 'As mudas chegam em breve',
                'vazio'               => 'Estamos preparando o catálogo de mudas nativas do viveiro da Ecotec. Enquanto isso, fale com a gente pelo WhatsApp para saber o que está em produção.',
                'aviso_lista'         => 'Preço e disponibilidade são confirmados no atendimento. Retirada no viveiro em Cajati/SP; entrega sob consulta.',
                'aviso_produto'       => 'O valor e a disponibilidade são confirmados pela equipe no atendimento. Retirada no viveiro em Cajati/SP; entrega sob consulta.',
                'categorias'          => [
                    'arvores-nativas'     => 'Árvores nativas',
                    'frutiferas-nativas'  => 'Frutíferas nativas',
                    'ornamentais-nativas' => 'Ornamentais nativas',
                ],
            ],
            'treinamento' => [
                'secao'               => 'unieco',
                'titulo_lista'        => 'Treinamentos UniEco',
                'subtitulo_lista'     => 'Cursos online da UniEco para quem trabalha com meio ambiente, viveiro e restauração',
                'descricao_lista'     => 'Treinamentos online da UniEco, da Ecotec Soluções Ambientais, sobre restauração, viveiros e gestão ambiental. Acesso liberado pela equipe depois da confirmação do pagamento.',
                'titulo_relacionados' => 'Outros treinamentos',
                'titulo_embreve'      => 'Os treinamentos chegam em breve',
                'vazio'               => 'Estamos preparando os treinamentos da UniEco para venda. Fale com a gente pelo WhatsApp para saber das próximas turmas.',
                'aviso_lista'         => 'Você compra o acesso ao treinamento. Depois da confirmação do pagamento, a equipe cria o seu login e a sua senha e envia para você.',
                'aviso_produto'       => 'Você compra o acesso ao treinamento. Depois da confirmação do pagamento, a equipe cria o seu login e a sua senha e envia para você.',
                'categorias'          => [
                    'restauracao' => 'Restauração',
                    'viveiro'     => 'Viveiro',
                    'gestao'      => 'Gestão',
                ],
            ],
        ],
    ],
];
