(function(){
  var $=function(s,c){return (c||document).querySelector(s)}, $$=function(s,c){return Array.prototype.slice.call((c||document).querySelectorAll(s))};

  // Header au scroll
  var header=$('#header') || $('.site-header');
  if (header) {
    var onScroll=function(){header.classList.toggle('scrolled',window.scrollY>40)};
    window.addEventListener('scroll',onScroll,{passive:true});
    onScroll();
  }

  // Mobile menu
  var nav=$('#mainNav'), ov=$('#navOverlay');
  if (nav && ov) {
    function menu(o){nav.classList.toggle('open',o);ov.classList.toggle('show',o)}
    var mb=$('#menuBtn'), cb=$('#closeBtn');
    if (mb) mb.addEventListener('click',function(){menu(true)});
    if (cb) cb.addEventListener('click',function(){menu(false)});
    ov.addEventListener('click',function(){menu(false)});
  }

  // Search toggle
  var sf=$('#searchForm'), si=$('#searchInput'), sb=$('#searchBtn');
  if (sf && si && sb) {
    sb.addEventListener('click',function(){
      if(sf.classList.contains('open')&&si.value.trim()){sf.submit();return}
      sf.classList.toggle('open');
      if(sf.classList.contains('open'))si.focus();
    });
  }

  // Hero title letter reveal
  var ht=$('#heroTitle');
  if(ht){
    var t=ht.textContent;
    ht.textContent='';
    t.split('').forEach(function(c,i){
      var s=document.createElement('span');
      if(c===' '){s.className='sp'}
      else{s.className='ch';s.textContent=c;s.style.animationDelay=(0.15+i*0.05)+'s'}
      ht.appendChild(s);
    });
  }

  // Reveal on scroll
  if('IntersectionObserver' in window){
    var io=new IntersectionObserver(function(es){
      es.forEach(function(e){if(e.isIntersecting){e.target.classList.add('in');io.unobserve(e.target)}})
    },{threshold:.12});
    $$('.reveal').forEach(function(el,i){el.style.transitionDelay=((i%4)*0.08)+'s';io.observe(el)});
  } else {
    $$('.reveal').forEach(function(el){el.classList.add('in')})
  }

  // Toast
  var toast=$('#toast'),tt;
  if (toast) {
    window.showToast=function(m){
      toast.textContent=m;
      toast.classList.add('show');
      clearTimeout(tt);
      tt=setTimeout(function(){toast.classList.remove('show')},2600);
    };
  }

  // Product options (couleurs / tailles)
  $$('.swatches,.sizes').forEach(function(g){
    $$('.sw',g).forEach(function(b){
      b.addEventListener('click',function(){
        $$('.sw',g).forEach(function(x){x.classList.remove('active')});
        b.classList.add('active');
        var h=$('input[type=hidden]',g.parentNode);
        if(h)h.value=b.dataset.v;
      })
    })
  });

  var q=$('#qtyInput');
  if (q) {
    $$('[data-qty]').forEach(function(b){
      b.addEventListener('click',function(){
        var v=parseInt(q.value||1,10)+parseInt(b.dataset.qty,10);
        q.value=Math.max(1,Math.min(v,parseInt(q.max||99,10)));
      })
    });
  }

  // Add to cart (ajax)
  var af=$('#addForm');
  if(af){
    af.addEventListener('submit',function(e){
      e.preventDefault();
      var fd=new FormData(af);fd.append('ajax','1');
      fetch('cart_action.php',{method:'POST',body:fd}).then(function(r){return r.json()}).then(function(d){
        if(d.ok){
          var cb=$('#cartBadge');
          if(cb) cb.textContent=d.count;
          if (window.showToast) showToast('Ajouté au panier');
          if(af.dataset.buy==='1') location.href='checkout.php';
        } else if (window.showToast) showToast(d.msg||'Erreur');
      }).catch(function(){af.submit()});
    });
    var bn=$('#buyNow');
    if(bn) bn.addEventListener('click',function(){af.dataset.buy='1';af.requestSubmit()});
  }
})();