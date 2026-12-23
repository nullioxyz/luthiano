<?php

namespace App\Enums;

enum UserRole: string
{
    /** Dono da oficina: peças, categorias, conteúdo, visitas e configurações. */
    case Admin = 'admin';

    /** Suporte técnico: tudo do admin, mais a fila de envios e os eventos do Facebook. */
    case SuperAdmin = 'super_admin';
}
