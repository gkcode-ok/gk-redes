# Estándar GK-Code para Enums del paquete

## Objetivo

Definir cuándo usar enums de PHP en `GKCode\Redes\Enums\` (carpeta `src/Enums/`, hoy sin contenido).

## Cuándo usar un enum

Un conjunto **cerrado, pequeño y estable** que forma parte del contrato interno del código. Candidatos en este paquete:

- Redes soportadas: `facebook`, `instagram`.
- Tipos de acción de publicación: `button`, `link`, `icon`.
- Estados de procesamiento de contenedores de Instagram: `FINISHED`, `PUBLISHED`, `ERROR`, `EXPIRED`.

## Cuándo no

- Catálogos editables por el usuario o desde base de datos.
- Valores que cambian con frecuencia por negocio o por Meta (versiones de Graph API, scopes de permisos): van en configuración.

## Ejemplo

```php
<?php

namespace GKCode\Redes\Enums;

enum RedSocial: string
{
    case Facebook = 'facebook';
    case Instagram = 'instagram';

    public static function valores(): array
    {
        return array_column(self::cases(), 'value');
    }
}
```

Uso en validación: `Rule::in(RedSocial::valores())`.

## Reglas

- Enums *backed* (`string` o `int`) cuando se persisten o comparan.
- Nombres de casos claros y estables; sin literales duplicados si ya existe el enum.
- Introducir un enum es un cambio interno compatible (`PATCH`/`MINOR`) siempre que los valores persistidos no cambien.
- Documentar el enum en `CHANGELOG.md` si altera la validación visible.

## Checklist

1. Confirmar que el conjunto es cerrado y estable.
2. Crear en `src/Enums/`.
3. Reemplazar literales repetidos sin cambiar los valores guardados.
4. `php -l` y pruebas en el anfitrión.
