# vipedia

Landing page da VIPEDia: página única com hero cinematográfico amarrado à rolagem.

- `index.html`: marcação da página, com os ícones já embutidos.
- `404.html`: página de erro com a identidade do site.
- `assets/css/site.css`: sistema visual (tokens de cor, escala tipográfica, espaçamentos e raios).
- `assets/js/site.js`: vídeo amarrado à rolagem, menu, revelações e frase de impacto.
- `assets/vendor/`: GSAP, ScrollTrigger, CustomEase e Lenis, guardados aqui para não depender de CDN.
- `assets/hero.mp4`: vídeo do hero, 1920×1080, todo frame é keyframe (necessário para a rolagem).
- `assets/`: poster, imagens das seções e ícone da marca.

## Para testar

Use um servidor que aceite requisições parciais (Range), como o Apache ou `npx serve`.
O `python3 -m http.server` não aceita e o vídeo não acompanha a rolagem nele.

## Para a página 404 valer no Apache

Aponte o erro para o arquivo no `.htaccess` da pasta publicada, ajustando o caminho:

    ErrorDocument 404 /vipedia/home/404.html

## Créditos e licenças

- Ícones: Solar, de 480 Design, licença CC BY 4.0, obtidos via Iconify.
- GSAP: licença padrão da GreenSock, de uso gratuito. Lenis: MIT.
- Fonte: Comfortaa, via Google Fonts.
