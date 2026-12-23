<?php

namespace App\Enums;

enum UserRole: string
{
    /** Dono da oficina: peças, categorias, conteúdo, visitas e configurações. */
    case Admin = 'admin';

    /** Suporte técnico: tudo do admin, mais as contas do painel, a fila de envios e os eventos do Facebook. */
    case SuperAdmin = 'super_admin';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Dono',
            self::SuperAdmin => 'Suporte técnico',
        };
    }
}
