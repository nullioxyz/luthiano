<?php

/*
 * O que muda de um cliente para outro fora do painel e do tema.
 * Textos, cores e fotos ficam em resources/themes/<tema>; contato e condições, no painel.
 */

return [
    // Pasta em resources/themes. Trocar exige novo `npm run build`.
    'theme' => env('SITE_THEME', 'luthiano'),

    // Endereço público do catálogo: /acervo e /acervo/{peça}.
    'catalog_path' => env('SITE_CATALOG_PATH', 'acervo'),

    // Como o painel chama o que está no catálogo (menu, títulos e formulários).
    'item' => ['singular' => 'peça', 'plural' => 'peças'],

    // Largura da foto principal da peça no tema (atributo `sizes`): o navegador a baixa antes do JavaScript.
    'product_photo_sizes' => '(min-width:900px) 600px, 100vw',

    'titles' => [
        'catalog' => 'Acervo',
        'not_found' => 'Peça não encontrada',
        'page_not_found' => 'Página não encontrada',
    ],

    // Páginas além do catálogo: endereço, nome no menu e descrição para buscadores.
    // Só aparecem no menu e no sitemap quando têm conteúdo no painel.
    'pages' => [
        'services' => [
            'path' => 'servicos',
            'title' => 'Serviços',
            'description' => 'Serviços da oficina para o seu instrumento. Consulte pelo WhatsApp.',
        ],
        'videos' => [
            'path' => 'na-bancada',
            'title' => 'Na bancada',
            'description' => 'Vídeos da oficina e dos instrumentos.',
        ],
        'about' => [
            'path' => 'sobre',
            'title' => 'Sobre',
            'description' => 'Conheça a oficina, quem atende você e como visitar.',
        ],
    ],

    // Tamanho máximo de cada vídeo. O PHP e o servidor web precisam aceitar um pouco mais que isso.
    'video_max_mb' => 80,

    // Tipos de conteúdo do menu "Conteúdo do site". O tema recebe todos, agrupados pela chave.
    'sections' => [
        'about' => 'Sobre',
        'service' => 'Serviço',
        'luthier' => 'Luthier',
    ],

    // Medição de acessos: sempre em produção; no ambiente local, só com ANALYTICS_ENABLE_LOCAL=true.
    'tracking' => env('APP_ENV') === 'production' || env('ANALYTICS_ENABLE_LOCAL', false),
    'tracking_retention_days' => (int) env('ANALYTICS_RETENTION_DAYS', 180),
];
