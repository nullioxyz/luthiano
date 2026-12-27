<?php

return [
    // Mostra no site público o conteúdo de database/data/catalog.php sem passar pelo banco.
    // Desligado, o site mostra o que está no painel.
    'demo' => env('CATALOG_DEMO', false),
];
