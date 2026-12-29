---
name: gk-commits
description: Redactar commits técnicos en español según Conventional Commits para el paquete gk-redes. Usar solo cuando se solicite crear un commit.
---

# Commits

Fuente: `.github/copilot-instructions.md`.

- Formato `tipo(ámbito): descripción`, en español castellano, preferentemente con menos de 72 caracteres y verbo en infinitivo cuando corresponda.
- Tipos: `feat`, `fix`, `refactor`, `perf`, `docs`, `style`, `test`, `chore`, `build`, `ci`.
- Ámbitos habituales: `oauth`, `facebook`, `instagram`, `inbox`, `publicacion`, `config`, `vue`, `deps`, `release`.
- Cambios incompatibles: `!` tras el ámbito y `BREAKING CHANGE:` en el cuerpo (implica versión `MAJOR`).
- Evitar títulos genéricos y cuerpos en inglés.
- Crear commits, tags o push **únicamente si se solicitan**; revisar el contenido preparado y no incluir secretos ni cambios ajenos al alcance. Seguir las instrucciones del entorno sobre trailers y autoría.
