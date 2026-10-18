# Redes Sociales con Socialite

Esta guia describe los flujos OAuth de Facebook, Instagram y LinkedIn.

## Requisitos

Configurar estas variables en tu archivo .env:

- FACEBOOK_CLIENT_ID
- FACEBOOK_CLIENT_SECRET
- FACEBOOK_REDIRECT_URI
- INSTAGRAM_CLIENT_ID
- INSTAGRAM_CLIENT_SECRET
- INSTAGRAM_REDIRECT_URI
- LINKEDIN_CLIENT_ID
- LINKEDIN_CLIENT_SECRET
- LINKEDIN_REDIRECT_URI

Base local usada en este proyecto:

- APP_URL=http://localhost:8000

## Flujo de conexion

1. Entrar a la pantalla de Redes Sociales.
2. Pulsar Conectar o Reconectar en la tarjeta de la red.
3. Facebook y LinkedIn usan Socialite; Instagram abre Business Login en instagram.com.
4. Completar el consentimiento. El callback guarda o actualiza la conexion del usuario.

Instagram usa las credenciales de **Instagram API with Instagram Login**, no las de
Facebook Login. En Meta Developers configura el redirect exacto
`https://<dominio>/home/RedesSociales/oauth/instagram/callback` (o el dominio local
correspondiente). El flujo oculta el acceso con Facebook y fuerza el login de Instagram.

## Rutas nuevas

- GET /home/RedesSociales/oauth/{red}/redirect
- GET /home/RedesSociales/oauth/{red}/callback
- POST /home/RedesSociales/publicar-prueba
- PUT /home/RedesSociales/desconectar/{id}

## Publicacion de prueba

Desde el panel de Redes Sociales puedes publicar prueba real:

- Facebook: mensaje y enlace opcional
- Instagram: mensaje y imagen_url publica obligatoria
- LinkedIn: mensaje, enlace opcional

## Notas de permisos

Facebook requiere permisos de Página. El login independiente de Instagram requiere
una cuenta profesional (Business o Creator) y los permisos `instagram_business_basic`
y `instagram_business_content_publish` para identidad y publicación. El flujo también
solicita `instagram_business_manage_messages` y `instagram_business_manage_comments`.
Instagram Login también ofrece una API de mensajería sin Página, con
`instagram_business_manage_messages` y eventos webhook. La bandeja de GK existente aún
consulta Messenger Platform mediante un PAGE_ID y Page Access Token; falta integrar en
ella el endpoint de conversaciones de Instagram Login. Para cuentas de terceros, Meta
puede exigir Advanced Access y App Review. La app debe ser de tipo Business y tener
configurado el producto Instagram API with Instagram Login.
LinkedIn requiere alcance social para publicar en nombre del usuario.

## Migracion de datos

Se agrega migracion para:

- user_id en social_connections
- oauth_provider
- token_expires_at
- indice unico por user_id + red + nombre_conexion

Ejecutar:

- php artisan migrate
