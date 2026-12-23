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

    'titles' => [
        'catalog' => 'Acervo',
        'not_found' => 'Peça não encontrada',
    ],

    // Tipos de conteúdo do menu "Conteúdo do site". A home do tema recebe todos, agrupados pela chave.
    'sections' => [
        'about' => 'Sobre',
        'service' => 'Serviço',
        'luthier' => 'Luthier',
    ],

    // Medição de acessos: sempre em produção; no ambiente local, só com ANALYTICS_ENABLE_LOCAL=true.
    'tracking' => env('APP_ENV') === 'production' || env('ANALYTICS_ENABLE_LOCAL', false),
    'tracking_retention_days' => (int) env('ANALYTICS_RETENTION_DAYS', 180),
];
