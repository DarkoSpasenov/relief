import re,sys
src=open('dist/index.html').read()
css=open('proto/a.css').read()+open('proto/bc.css').read(); js=open('proto/bc.js').read()
for k in 'abc':
    sec=open(f'proto/{k}.html').read()
    h=re.sub(r'  <section class="section expertises".*?</section>\n',lambda m:sec,src,count=1,flags=re.S)
    h=h.replace('</head>',f'<style>{css}</style></head>').replace('</body>',f'<script>{js}</script></body>')
    open(f'dist/proto-{k}.html','w').write(h)
