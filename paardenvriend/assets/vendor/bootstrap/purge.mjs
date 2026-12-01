import { PurgeCSS } from 'purgecss';
import fs from 'fs';
const res = await new PurgeCSS().purge({
  content: [
    '/home/claude/hsvdepaardenvriend/paardenvriend/**/*.php',
    '/home/claude/hsvdepaardenvriend/paardenvriend/assets/*.js',
    '/home/claude/hsv-wedstrijden/**/*.php',
    '/home/claude/hsv-wedstrijden/assets/*.js',
  ],
  css: ['/home/claude/pdfbuild/node_modules/bootstrap/dist/css/bootstrap.min.css'],
  safelist: { standard: [/^visually-hidden/, 'container', 'row'] },
  variables: true,
  keyframes: true,
  fontFace: true,
});
fs.writeFileSync('/tmp/pc/bs.min.css', '/*! Bootstrap v5.3.3 (MIT) – ingekort tot de gebruikte klassen */\n' + res[0].css);
console.log(res[0].css.length);
