"""Génère espace/lib/brief-form.html : le formulaire /brief/ branché sur l'espace équipe.
- envoi vers l'API de l'espace (enregistrement + e-mail), avec jeton CSRF ; plus de Formspree
- « Brief rempli par » = la personne connectée (le serveur l'impose de toute façon)
- brouillon local séparé par compte
Usage : python3 tools/build-espace.py  (à relancer après chaque modification de brief/index.html)
"""
import pathlib
root = pathlib.Path(__file__).resolve().parent.parent
t = (root / 'brief/index.html').read_text()

def rep(old, new, count=1):
    global t
    assert t.count(old) == count, (old, t.count(old))
    t = t.replace(old, new)

rep('<title>Brief client · Le Relief</title>', '<title>Nouveau brief · Espace Le Relief</title>')
rep('<script src="jspdf.umd.min.js" defer></script>', '<script>/*__ESPACE__*/</script>\n<script src="../brief/jspdf.umd.min.js" defer></script>')
rep("var MAILER = 'envoi.php';", "var ESP = window.RELIEF_ESPACE;\n  var MAILER = ESP.api;")
rep("var KEY = 'lerelief-brief-v1', KEY_SELLER = 'lerelief-brief-commercial';", "var KEY = 'lerelief-espace-brief-' + ESP.uid, KEY_SELLER = 'lerelief-espace-seller-' + ESP.uid;")
rep("l: 'Brief rempli par', t: 'one', req: 1, help: 'Tu reçois une copie du brief avec le PDF sur ton adresse @lerelief.ch.', o: ['Maik Hufschmid', 'Boris Stankovski', 'Darko Spasenov'] }", "l: 'Brief rempli par', t: 'one', help: 'Le brief est enregistré sur ton compte ; tu reçois une copie avec le PDF sur ton adresse @lerelief.ch.', o: [ESP.name] }")
rep("commercial: store(KEY_SELLER) || ''", "commercial: ESP.name")
rep("headers: { 'Content-Type': 'application/json', Accept: 'application/json' }", "headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF': ESP.csrf }, credentials: 'same-origin'")
rep("post(ENDPOINT).then(function () { return 1; }, function () { return 0; })", "Promise.resolve(0)")
rep("var p = payload();\n", "var p = payload(); p._raw = data; data.commercial = ESP.name;\n")
rep("' est arrivé à ' + MAIL + (data.commercial ? ', avec une copie pour ' + data.commercial.split(' ')[0] : '') + '.", "' est enregistré dans l’espace équipe et envoyé à ' + MAIL + ', avec une copie pour vous.")
rep('data-new>Nouveau brief</button></div></section>', "data-new>Nouveau brief</button><a class=\"btn btn-line\" href=\"' + esc(ESP.list) + '\">Voir les briefs</a></div></section>")
rep('<b>L’envoi n’a pas abouti.</b> Le brief reste enregistré sur cet appareil : réessayez dès que la connexion revient.', '<b>L’envoi n’a pas abouti.</b> Le brief reste enregistré sur cet appareil : réessayez dès que la connexion revient. Si vous avez été déconnecté, <a href="./" target="_blank">reconnectez-vous</a> puis rechargez cette page : le brief sera repris.')
rep('<a class="logo" href="../" aria-label="Le Relief, site">', '<a class="logo" href="./" aria-label="Espace équipe Le Relief">')
rep('<span class="tag">Brief client</span>', '<a class="tag" href="./" style="text-decoration:none">← Espace équipe</a>')
out = root / 'espace/lib/brief-form.html'
out.write_text(t)
print(out, len(t))
