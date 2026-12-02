"""Prépare le dossier dist/ (et lerelief-site.zip) à déposer sur l'hébergement Infomaniak de lerelief.ch.
- Page d'accueil = version artistique (art/index.html), chemins remis à la racine, indexable.
- Garde : pages légales, 404, assets, site-config.js, robots.txt, sitemap.xml.
Usage : python3 tools/build-infomaniak.py
"""
import pathlib, re, shutil, zipfile
root = pathlib.Path(__file__).resolve().parent.parent
dist = root / 'dist'
if dist.exists(): shutil.rmtree(dist)
dist.mkdir()

html = (root / 'art/index.html').read_text()
html = re.sub(r'<meta name="robots" content="noindex, nofollow">\s*', '', html)
html = html.replace('https://lerelief.ch/art/', 'https://lerelief.ch/')
html = html.replace('"../', '"').replace(' ../assets/', ' assets/')
html = re.sub(r'"art\.(js|css)\?', r'"art/art.\1?', html)
assert '../' not in html and 'noindex' not in html
(dist / 'index.html').write_text(html)

(dist / 'art').mkdir()
for f in ('art.js', 'art.css'):
    (dist / 'art' / f).write_text((root / 'art' / f).read_text())

for f in ('404.html', 'mentions-legales.html', 'confidentialite.html', 'site-config.js', 'robots.txt'):
    shutil.copy(root / f, dist / f)
shutil.copytree(root / 'assets', dist / 'assets', ignore=shutil.ignore_patterns('relief-3d.min.js', 'relief-ui.js', 'poster-*.webp'))

(dist / 'sitemap.xml').write_text('''<?xml version="1.0" encoding="UTF-8"?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
  <url><loc>https://lerelief.ch/</loc><changefreq>monthly</changefreq><priority>1.0</priority></url>
  <url><loc>https://lerelief.ch/mentions-legales.html</loc><priority>0.2</priority></url>
  <url><loc>https://lerelief.ch/confidentialite.html</loc><priority>0.2</priority></url>
</urlset>
''')
(dist / '.htaccess').write_text('''# Réglages par défaut d'Infomaniak (repris tels quels)
SetOutputFilter DEFLATE
AddOutputFilterByType DEFLATE "application/atom+xml" "application/javascript" "application/json" "application/ld+json" "application/manifest+json" "application/rdf+xml" "application/rss+xml" "application/schema+json" "application/vnd.geo+json" "application/vnd.ms-fontobject" "application/x-font-ttf" "application/x-javascript" "application/x-web-app-manifest+json" "application/xhtml+xml" "application/xml" "font/eot" "font/opentype" "image/bmp" "image/svg+xml" "image/vnd.microsoft.icon" "image/x-icon" "text/cache-manifest" "text/css" "text/html" "text/javascript" "text/plain" "text/vcard" "text/vnd.rim.location.xloc" "text/vtt" "text/x-component" "text/x-cross-domain-policy" "text/xml"

# SECTION BEGIN GIT PROTECTION
RedirectMatch 404 /\\.git
# SECTION END GIT PROTECTION

# Le Relief
ErrorDocument 404 /404.html
Options -Indexes
<IfModule mod_expires.c>
  ExpiresActive On
  ExpiresByType image/webp "access plus 1 month"
  ExpiresByType font/woff2 "access plus 1 year"
  ExpiresByType text/css "access plus 1 week"
  ExpiresByType application/javascript "access plus 1 week"
</IfModule>
''')

z = root / 'lerelief-site.zip'
with zipfile.ZipFile(z, 'w', zipfile.ZIP_DEFLATED) as zf:
    for p in sorted(dist.rglob('*')):
        if p.is_file(): zf.write(p, p.relative_to(dist))
print(z, z.stat().st_size // 1024, 'Ko')
