"""Prépare le dossier dist/ (et lerelief-site.zip) à déposer sur l'hébergement Infomaniak de lerelief.ch.
- Page d'accueil = version artistique (art/index.html), chemins remis à la racine, indexable.
- Garde : pages légales, 404, assets, site-config.js, robots.txt, sitemap.xml.
Usage : python3 tools/build-infomaniak.py
"""
import pathlib, re, shutil, subprocess, zipfile
root = pathlib.Path(__file__).resolve().parent.parent
dist = root / 'dist'
if dist.exists(): shutil.rmtree(dist)
dist.mkdir()

def to_dist(src, out, n):
    """Page de art/ (n dossiers sous la racine du dépôt) -> dist/ (un dossier de moins : art/ devient la racine)."""
    html = (root / 'art' / src).read_text()
    up, up1 = '../' * n, '../' * (n - 1)
    html = re.sub(r'<meta name="robots" content="noindex, nofollow">\s*', '', html)
    html = html.replace('https://lerelief.ch/art/', 'https://lerelief.ch/')
    html = html.replace('"' + up, '"' + up1).replace(' ' + up + 'assets/', ' ' + up1 + 'assets/')
    html = re.sub(r'"((?:\.\./)*)art\.(js|css)\?', r'"\1art/art.\2?', html)
    html = re.sub(r'<!-- Version de développement[^>]*-->\s*', '', html)
    html = html.replace('assets/og-image.jpg', 'assets/og-lerelief.jpg')
    fav = f'<link rel="icon" href="{up1}assets/favicon.png" type="image/png">'
    html = html.replace(fav, fav + f'\n<link rel="apple-touch-icon" href="{up1}assets/favicon.png">')
    assert '"' + up not in html and 'noindex' not in html and '/art/de/' not in html and 'lerelief.ch/art/' not in html, src
    f = dist / out; f.parent.mkdir(parents=True, exist_ok=True); f.write_text(html)

to_dist('index.html', 'index.html', 1)                          # accueil
to_dist('realisations/index.html', 'realisations/index.html', 2)  # réalisations
to_dist('de/index.html', 'de/index.html', 2)                    # Startseite (allemand)
to_dist('de/projekte/index.html', 'de/projekte/index.html', 3)  # Projekte (allemand)

(dist / 'art').mkdir()
for f in ('art.js', 'art.css'):
    (dist / 'art' / f).write_text((root / 'art' / f).read_text())

# Brief client (outil interne du commercial, non indexé) : /brief/
(dist / 'brief').mkdir()
for f in ('index.html', 'envoi.php', 'jspdf.umd.min.js', 'brief-client-vierge.pdf'):
    shutil.copy(root / 'brief' / f, dist / 'brief' / f)

# Espace équipe (PHP, connexion obligatoire) : /espace/  — config.php se crée à la main sur le serveur
subprocess.run(['python3', str(root / 'tools/build-espace.py')], check=True)
shutil.copytree(root / 'espace', dist / 'espace', ignore=shutil.ignore_patterns('config.php', 'data'))

for f in ('site-config.js', 'robots.txt'):
    shutil.copy(root / f, dist / f)
HEAD_EXTRA = '<link rel="icon" href="/assets/favicon.png" type="image/png">\n'
for f, extra in (('mentions-legales.html', '<link rel="canonical" href="https://lerelief.ch/mentions-legales.html">\n'),
                 ('confidentialite.html', '<link rel="canonical" href="https://lerelief.ch/confidentialite.html">\n'),
                 ('404.html', '<meta name="robots" content="noindex">\n')):
    t = (root / f).read_text()
    t = t.replace('href="index.html#', 'href="/#').replace('href="index.html"', 'href="/"')
    # chemins absolus : la page 404 est servie à n'importe quelle adresse
    t = t.replace('href="assets/', 'href="/assets/').replace('src="assets/', 'src="/assets/')
    t = t.replace('href="mentions-legales.html"', 'href="/mentions-legales.html"').replace('href="confidentialite.html"', 'href="/confidentialite.html"')
    t = t.replace('</title>\n', '</title>\n' + extra, 1).replace('</head>', HEAD_EXTRA + '</head>', 1)
    (dist / f).write_text(t)
shutil.copytree(root / 'assets', dist / 'assets', ignore=shutil.ignore_patterns('relief-3d.min.js', 'relief-ui.js', 'poster-*.webp'))

TODAY = __import__('datetime').date.today().isoformat()
(dist / 'sitemap.xml').write_text(f'''<?xml version="1.0" encoding="UTF-8"?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
  <url><loc>https://lerelief.ch/</loc><lastmod>{TODAY}</lastmod><changefreq>monthly</changefreq><priority>1.0</priority></url>
  <url><loc>https://lerelief.ch/de/</loc><lastmod>{TODAY}</lastmod><changefreq>monthly</changefreq><priority>0.9</priority></url>
  <url><loc>https://lerelief.ch/realisations/</loc><lastmod>{TODAY}</lastmod><changefreq>monthly</changefreq><priority>0.8</priority></url>
  <url><loc>https://lerelief.ch/de/projekte/</loc><lastmod>{TODAY}</lastmod><changefreq>monthly</changefreq><priority>0.7</priority></url>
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

# Le Relief : une seule adresse (https, sans www, sans index.html)
RewriteEngine On
RewriteCond %{HTTPS} off [OR]
RewriteCond %{HTTP_HOST} ^www\\. [NC]
RewriteRule ^ https://lerelief.ch%{REQUEST_URI} [L,R=301]
RewriteCond %{THE_REQUEST} \\s/index\\.html[\\s?]
RewriteRule ^index\\.html$ https://lerelief.ch/ [L,R=301]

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
