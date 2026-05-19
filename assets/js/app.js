/* NOXARA front-end helpers */
(function(){
  // FAB toggle
  document.addEventListener('click', function(e){
    var fab = document.getElementById('fabBtn');
    var menu = document.getElementById('fabMenu');
    if(!fab || !menu) return;
    if (e.target === fab || fab.contains(e.target)) {
      menu.classList.toggle('open');
    } else if (!menu.contains(e.target)) {
      menu.classList.remove('open');
    }
  });

  // Modal helper
  window.openModal = function(id){
    var m = document.getElementById(id);
    if (m) m.classList.add('open');
  };
  window.closeModal = function(id){
    var m = document.getElementById(id);
    if (m) m.classList.remove('open');
  };

  // Quick chips
  document.querySelectorAll('[data-fill]').forEach(function(btn){
    btn.addEventListener('click', function(){
      var t = document.querySelector(btn.getAttribute('data-target'));
      if (t) t.value = btn.getAttribute('data-fill');
      document.querySelectorAll('.chip').forEach(c=>c.classList.remove('active'));
      btn.classList.add('active');
    });
  });

  // Copy to clipboard
  document.querySelectorAll('[data-copy]').forEach(function(btn){
    btn.addEventListener('click', function(){
      var v = btn.getAttribute('data-copy');
      navigator.clipboard.writeText(v).then(function(){
        btn.classList.add('flash-ok');
        var prev = btn.innerHTML;
        btn.innerHTML = '<i class="fa-solid fa-check"></i> Tersalin';
        setTimeout(function(){ btn.innerHTML = prev; btn.classList.remove('flash-ok'); }, 1500);
      });
    });
  });

  // Confirm before submit
  document.querySelectorAll('form[data-confirm]').forEach(function(f){
    f.addEventListener('submit', function(e){
      if(!confirm(f.getAttribute('data-confirm'))) e.preventDefault();
    });
  });

  // Disable double-click submit
  document.querySelectorAll('form[data-once]').forEach(function(f){
    f.addEventListener('submit', function(){
      var b = f.querySelector('button[type=submit]');
      if (b) { b.disabled = true; b.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Memproses...'; }
    });
  });

  // Format number input live (Rupiah)
  document.querySelectorAll('input[data-rupiah]').forEach(function(inp){
    inp.addEventListener('input', function(){
      var v = inp.value.replace(/\D/g,'');
      inp.value = v ? Number(v).toLocaleString('id-ID') : '';
    });
    if (inp.form) {
      inp.form.addEventListener('submit', function(){
        inp.value = inp.value.replace(/\D/g,'');
      });
    }
  });

  // Welcome popup auto open if data-welcome exists
  var w = document.getElementById('welcomeModal');
  if (w && w.getAttribute('data-show') === '1') openModal('welcomeModal');
})();
