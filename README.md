# vipedia

Site institucional da VIPEDia: página única com hero cinematográfico amarrado ao scroll.

- `index.html` — página completa (HTML, CSS e JS sem dependências).
- `assets/hero.mp4` — vídeo do hero, 1920×1080, todo frame é keyframe (necessário para o scroll).
- `assets/` — poster, imagens das seções e ícones.

Para testar localmente, use um servidor que aceite requisições parciais (Range), como o Apache
ou `npx serve`. O `python3 -m http.server` não aceita e o vídeo não acompanha o scroll nele.
