# Instrucciones para generar commits

Todos los mensajes de commit deben estar redactados en español.

Utilizar el estándar Conventional Commits con los siguientes tipos:

- feat: nuevas funcionalidades.
- fix: correcciones de errores.
- refactor: refactorización de código.
- perf: mejoras de rendimiento.
- docs: documentación.
- style: cambios de formato.
- test: pruebas.
- chore: mantenimiento y configuración.
- build: dependencias y compilación.
- ci: integración continua.

Ámbitos habituales de este paquete (`gkcode-ok/gk-redes`):

- oauth, facebook, instagram, inbox, publicacion, config, vue, deps, release.

Reglas:
- Escribir siempre en español castellano.
- Utilizar descripciones técnicas, claras y concisas.
- El título debe comenzar con el tipo correspondiente.
- Utilizar verbos en infinitivo cuando corresponda.
- No utilizar descripciones genéricas.
- No escribir el cuerpo del commit en inglés.
- El título debe tener preferentemente menos de 72 caracteres.
- No crear commits, tags ni push sin solicitud expresa.
- Los cambios incompatibles se marcan con `!` tras el ámbito y se explican en el cuerpo (`BREAKING CHANGE:`).

Ejemplos:

feat(inbox): consultar conversaciones con Instagram Login

fix(oauth): restaurar conexión eliminada al reconectar la cuenta

refactor(config): centralizar versiones de Graph API en MetaGraphService

perf(inbox): resolver fotos de perfil en paralelo con caché

docs(release): documentar versionado SemVer en el README

style(vue): ajustar contraste de la barra superior del inbox

test(oauth): agregar pruebas del intercambio de tokens de Facebook

chore(config): agregar opciones de ruta y timeout en redes.php

build(deps): declarar dependencias de socialite e intervention/image-laravel

chore(release): publicar versión 1.0.0
