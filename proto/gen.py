import sys; sys.path.insert(0,'.'); from svgs import svg
D=[('vitrine','Site vitrine','Site vitrine','Présenter votre entreprise avec sérieux et être trouvé sur Google.','Artisans, indépendants, PME'),
('landing','Landing page','Landing page','Une page, une offre, un seul objectif : recevoir des demandes.','Lancement, campagne'),
('refonte','Refonte','Refonte','Votre site est daté, lent ou difficile à lire sur téléphone ? On le reprend.','Site existant à moderniser'),
('boutique','Boutique en ligne','Boutique en ligne','Vendre vos produits jour et nuit, du panier au paiement.','Commerces, marques, créateurs'),
('abonnement','Abonnement','Site avec abonnement','Inscriptions, espace membre et paiements en ligne.','Salles de sport, clubs, services')]
# B
tabs=''.join(f'<button type="button" role="tab" class="xb-tab" aria-selected="{"true" if i==0 else "false"}" aria-controls="xb-{k}" id="xbt-{k}"><span>0{i+1}</span>{short}</button>' for i,(k,short,p,d,f) in enumerate(D))
pans=''.join(f'<div class="xb-pan" role="tabpanel" id="xb-{k}" aria-labelledby="xbt-{k}"{"" if i==0 else " hidden"}>{svg(k)}<div class="xb-txt"><h3>{p}</h3><p>{d}</p><p class="xb-for">{f}</p><a class="btn btn-red" href="#contact" data-projet="{p}">Demander un devis <span aria-hidden="true">→</span></a></div></div>' for i,(k,short,p,d,f) in enumerate(D))
B=f'''  <section class="section expertises xb" id="expertises" aria-labelledby="t-expertises">
    <div class="wrap">
      <header class="sec-head" data-in>
        <p class="kicker"><b>02</b>Nos expertises</p>
        <h2 class="sec-title" id="t-expertises">Votre <em>projet</em>&nbsp;?</h2>
      </header>
      <div class="xb-box" data-in>
        <div class="xb-tabs" role="tablist" aria-label="Type de site">{tabs}</div>
        {pans}
      </div>
    </div>
  </section>
'''
open('b.html','w').write(B)
# C : ridge
pk=[(72,150),(196,118),(320,96),(444,70),(568,40)]  # x,y in 640x200
d='M0 200 L0 182 '
pts=[(0,182)]
mids=[(125,170),(255,150),(385,136),(515,116),(640,120)]
path='M0 200 L0 182 '+' '.join(f'L{x} {y} L{mx} {my}' for (x,y),(mx,my) in zip(pk,mids))+' L640 200Z'
flags=''.join(f'<g class="xc-pk{" is-on" if i==4 else ""}" data-i="{i}"><path d="M{x} {y} v-26" class="xc-pole"/><path d="M{x} {y-26} h14 l-4 5 l4 5 h-14z" class="xc-flag"/><circle cx="{x}" cy="{y}" r="4" class="xc-dot"/></g>' for i,(x,y) in enumerate(pk))
labels=''.join(f'<button type="button" class="xc-lab{" is-on" if i==4 else ""}" data-i="{i}" style="left:{pk[i][0]/6.4}%;top:{(pk[i][1]-34)/2}%"><span>0{i+1}</span>{short}</button>' for i,(k,short,p,d2,f) in enumerate(D))
order=[1,0,2,3,4]
pans=''.join(f'<div class="xc-pan" data-i="{j}"{"" if j==4 else " hidden"}><h3>{D[i][2]}</h3><p>{D[i][3]}</p><a href="#contact" data-projet="{D[i][2]}">Demander un devis →</a></div>' for j,i in enumerate(order))
labels=''.join(f'<button type="button" class="xc-lab{" is-on" if j==4 else ""}" data-i="{j}" style="left:{pk[j][0]/6.4:.2f}%;top:{pk[j][1]/2:.1f}%"><b><span>0{j+1}</span>{D[i][1]}</b><i aria-hidden="true"></i></button>' for j,i in enumerate(order))
C=f'''  <section class="section expertises xc" id="expertises" aria-labelledby="t-expertises">
    <div class="wrap">
      <header class="sec-head" data-in>
        <p class="kicker"><b>02</b>Nos expertises</p>
        <h2 class="sec-title" id="t-expertises">Choisissez <em>votre sommet</em></h2>
      </header>
      <div class="xc-ridge" data-in>
        <svg viewBox="0 0 640 200" preserveAspectRatio="none" aria-hidden="true"><path d="{path}" class="xc-m"/><path d="{path.replace(' L640 200Z','').replace('M0 200 L0 182','M0 182')}" class="xc-line"/></svg>
        {labels}
      </div>
      <div class="xc-pans" data-in>{pans}</div>
    </div>
  </section>
'''
open('c.html','w').write(C)
