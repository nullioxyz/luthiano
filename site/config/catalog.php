<?php

return [
    // Provisório: mostra o conteúdo fixo de database/data/catalog.php no site público,
    // no lugar do que está no banco. O admin não muda. Desligue quando o acervo real for cadastrado.
    'demo' => env('CATALOG_DEMO', true),
];
