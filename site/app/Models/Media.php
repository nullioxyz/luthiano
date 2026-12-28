<?php

namespace App\Models;

use Spatie\MediaLibrary\MediaCollections\Models\Media as BaseMedia;

class Media extends BaseMedia
{
    protected $table = 'media';

    /** Só isto vai para o navegador: o endereço no bucket, o disco e o resto não aparecem nas páginas. */
    protected $visible = ['id', 'uuid', 'name', 'order_column'];
}
