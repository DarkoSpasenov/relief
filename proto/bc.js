(function(){
  var tabs=[].slice.call(document.querySelectorAll('.xb-tab'));
  tabs.forEach(function(t){t.addEventListener('click',function(){tabs.forEach(function(u){var on=u===t;u.setAttribute('aria-selected',on);document.getElementById(u.getAttribute('aria-controls')).hidden=!on;});});});
  var labs=[].slice.call(document.querySelectorAll('.xc-lab')),pans=[].slice.call(document.querySelectorAll('.xc-pan'));
  labs.forEach(function(l){l.addEventListener('click',function(){var i=l.getAttribute('data-i');labs.forEach(function(x){x.classList.toggle('is-on',x===l);});pans.forEach(function(p){p.hidden=p.getAttribute('data-i')!==i;});});});
})();
