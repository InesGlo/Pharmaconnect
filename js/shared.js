// PharmaConnect Rwanda v2 — shared.js
(function(){
  var scripts=document.querySelectorAll('script[src]');
  var base='/';
  scripts.forEach(function(s){var m=s.src.match(/(.+\/pharmaconnect\/)/);if(m)base=m[1];});
  window._BASE=base;
  window._API=base+'api.php';
})();
var APP={user:null};

async function api(action,data){
  data=data||{}; data.action=action;
  try{
    var r=await fetch(window._API,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(data),credentials:'same-origin'});
    return await r.json();
  }catch(e){return{success:false,message:'Network error: '+e.message};}
}

async function initSession(){
  var r=await api('session');
  if(r.logged_in&&r.user){APP.user=r.user;APP.user.name=r.user.full_name;APP.user.user_id=r.user.id;}
  else APP.user=null;
  return APP.user;
}

function requireAuth(role){
  if(!APP.user){location.href=window._BASE+'pages/login.html';return false;}
  if(role&&APP.user.role!==role){location.href=window._BASE+'pages/login.html';return false;}
  return true;
}

function buildHeader(){
  var el=document.getElementById('site-header'); if(!el)return;
  var u=APP.user; var b=window._BASE;
  var links='';
  if(!u){
    links=lnk(b+'pages/login.html','fa-sign-in-alt','Sign In')+lnk(b+'pages/register.html','fa-user-plus','Register');
  } else if(u.role==='patient'){
    links=lnk(b+'pages/pharmacies.html','fa-map-marked-alt','Pharmacies')+lnk(b+'pages/medicines.html','fa-pills','Medicines')+lnk(b+'pages/patient/dashboard.html','fa-tachometer-alt','Dashboard')+lnk(b+'pages/patient/orders.html','fa-box','Orders')+lnk(b+'pages/patient/messages.html','fa-comments','Messages');
  } else if(u.role==='pharmacist'){
    links=lnk(b+'pages/pharmacist/dashboard.html','fa-chart-bar','Dashboard')+
      '<a class="nav-link" href="'+b+'pages/pharmacist/orders.html" style="position:relative"><i class="fas fa-clipboard-list"></i> <span>Orders</span><span id="orders-badge" style="position:absolute;top:-3px;right:-6px;background:#c41e1e;color:#fff;min-width:16px;height:16px;border-radius:8px;font-size:9px;font-weight:800;display:none;align-items:center;justify-content:center;padding:0 3px;line-height:1">0</span></a>'+
      '<a class="nav-link" href="'+b+'pages/pharmacist/prescriptions.html" style="position:relative"><i class="fas fa-file-medical"></i> <span>Verify Rx</span><span id="rx-badge" style="position:absolute;top:-3px;right:-6px;background:#c41e1e;color:#fff;min-width:16px;height:16px;border-radius:8px;font-size:9px;font-weight:800;display:none;align-items:center;justify-content:center;padding:0 3px;line-height:1">0</span></a>'+
      lnk(b+'pages/pharmacist/inventory.html','fa-warehouse','Inventory')+lnk(b+'pages/pharmacist/messages.html','fa-comments','Messages');
  } else if(u.role==='admin'){
    links=''; // Admin nav is injected as a persistent sidebar below
    // Inject persistent admin sidebar + topbar on every admin page
    if(!document.getElementById('adm-sidebar-injected')){
      // Topbar CSS + Sidebar CSS
      var admStyle=document.createElement('style');
      admStyle.innerHTML=[
        'body{padding-top:60px!important;padding-left:220px!important}',
        '.site-header{display:none!important}',
        '#adm-topbar{position:fixed;top:0;left:0;right:0;z-index:300;height:60px;background:#fff;border-bottom:1px solid #e2e8f0;display:flex;align-items:center;padding:0 20px 0 240px;box-shadow:0 1px 6px rgba(0,0,0,.06)}',
        '#adm-topbar .adm-logo-top{display:flex;align-items:center;gap:10px;font-weight:800;font-size:15px;color:#0052cc;text-decoration:none;margin-right:auto}',
        '#adm-topbar .adm-logo-top .lm{width:34px;height:34px;background:linear-gradient(135deg,#0052cc,#1a6bff);border-radius:9px;display:flex;align-items:center;justify-content:center;font-size:17px}',
        '#adm-topbar .adm-logo-top .lt{line-height:1.2}',
        '#adm-topbar .adm-logo-top .lt span{font-size:10px;font-weight:500;color:#64748b;display:block}',
        '#adm-topbar .adm-right{display:flex;align-items:center;gap:10px}',
        '#adm-topbar .adm-chip{display:flex;align-items:center;gap:8px;font-size:13px;font-weight:600;color:#1e2532}',
        '#adm-topbar .adm-av{width:32px;height:32px;border-radius:50%;background:#0052cc;color:#fff;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:13px;flex-shrink:0}',
        '#adm-topbar .adm-out{background:#f1f5f9;border:1px solid #e2e8f0;border-radius:8px;padding:6px 12px;font-size:12px;font-weight:700;color:#64748b;cursor:pointer;display:flex;align-items:center;gap:6px;transition:all .15s;font-family:inherit}',
        '#adm-topbar .adm-out:hover{background:#fee2e2;border-color:#fca5a5;color:#dc2626}',
        '#adm-sidebar{position:fixed;top:60px;left:0;bottom:0;width:220px;background:#0b1a3e;z-index:200;display:flex;flex-direction:column;padding:16px 0;overflow-y:auto}',
        '#adm-sidebar .sb-label{font-size:10px;font-weight:700;color:rgba(255,255,255,.3);text-transform:uppercase;letter-spacing:1px;padding:0 18px;margin:14px 0 5px}',
        '#adm-sidebar a{display:flex;align-items:center;gap:11px;padding:10px 18px;font-size:13px;font-weight:600;color:rgba(255,255,255,.6);text-decoration:none;transition:all .15s;border-left:3px solid transparent}',
        '#adm-sidebar a:hover{background:rgba(255,255,255,.07);color:#fff;border-left-color:rgba(255,255,255,.25)}',
        '#adm-sidebar a.sb-active{background:rgba(0,82,204,.3);color:#fff;border-left-color:#1a6bff}',
        '#adm-sidebar a i{width:17px;text-align:center;font-size:13px;flex-shrink:0}',
        '.page-wrap,.wrap{max-width:100%!important;padding:24px 28px 80px!important}'
      ].join('');
      document.head.appendChild(admStyle);

      // Topbar HTML
      var topbar=document.createElement('div');
      topbar.id='adm-topbar';
      var initials=(u.full_name||'A').charAt(0).toUpperCase();
      var firstName=(u.full_name||'Admin').split(' ')[0];
      topbar.innerHTML=
        '<a class="adm-logo-top" href="'+b+'index.html">'+
          '<div class="lm">💊</div>'+
          '<div class="lt">PharmaConnect<span>Rwanda</span></div>'+
        '</a>'+
        '<div class="adm-right">'+
          '<div class="adm-chip"><div class="adm-av">'+initials+'</div><span>'+esc(firstName)+'</span></div>'+
          '<button class="adm-out" onclick="doLogout()"><i class="fas fa-sign-out-alt"></i> Logout</button>'+
        '</div>';
      document.body.insertBefore(topbar, document.body.firstChild);

      // Sidebar HTML
      var sidebar=document.createElement('div');
      sidebar.id='adm-sidebar-injected';
      sidebar.innerHTML=
        '<div class="sb-label">Navigation</div>'+
        '<a href="'+b+'pages/admin/dashboard.html"><i class="fas fa-shield-alt"></i> Dashboard</a>'+
        '<a href="'+b+'pages/admin/users.html"><i class="fas fa-users"></i> Users</a>'+
        '<a href="'+b+'pages/admin/pharmacies.html"><i class="fas fa-hospital-alt"></i> Pharmacies</a>'+
        '<a href="'+b+'pages/admin/medicines.html"><i class="fas fa-pills"></i> Medicines</a>'+
        '<a href="'+b+'pages/admin/orders.html"><i class="fas fa-box"></i> Orders</a>'+
        '<a href="'+b+'pages/admin/pharmacists.html"><i class="fas fa-user-md"></i> Pharmacists</a>';
      // Add id for CSS targeting
      sidebar.setAttribute('id','adm-sidebar');
      document.body.insertBefore(sidebar, document.body.firstChild);

      // Mark active link
      var cur2=location.href;
      sidebar.querySelectorAll('a').forEach(function(a){
        if(cur2.indexOf(a.getAttribute('href').split('/').pop())>-1) a.classList.add('sb-active');
      });
    }
  }
  var userHtml=u?
    '<div class="user-chip"><div class="user-av">'+(u.full_name||'U').charAt(0).toUpperCase()+'</div><span>'+esc(u.full_name.split(' ')[0])+'</span></div>'+
    '<button class="btn btn-ghost btn-sm" onclick="doLogout()"><i class="fas fa-sign-out-alt"></i></button>':
    '<a class="btn btn-primary btn-sm" href="'+b+'pages/login.html"><i class="fas fa-sign-in-alt"></i> Sign In</a>';
  el.innerHTML='<a class="site-logo" href="'+b+'index.html"><div class="logo-mark">💊</div><div class="logo-text"><span class="name">PharmaConnect</span><span class="sub">Rwanda</span></div></a>'+
    '<nav class="site-nav">'+links+'</nav>'+
    '<div class="hdr-right">'+userHtml+'</div>';
  var cur=location.href;
  el.querySelectorAll('.nav-link').forEach(function(a){if(cur.indexOf(a.getAttribute('href'))>-1)a.classList.add('active');});
  // Add cart icon for patients
  if(u&&u.role==='patient'){
    var cartBtn=document.createElement('div');
    cartBtn.id='hdr-cart';
    cartBtn.innerHTML='<button onclick="toggleGlobalCart()" style="position:relative;background:#e8f0fe;border:none;width:36px;height:36px;border-radius:10px;cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:16px;transition:all .15s" title="View Cart">🛒<span id="cart-count-badge" style="position:absolute;top:-4px;right:-4px;background:#c41e1e;color:#fff;width:16px;height:16px;border-radius:50%;font-size:10px;font-weight:800;display:none;align-items:center;justify-content:center">0</span></button>';
    var hdrRight=el.querySelector('.hdr-right');
    if(hdrRight) hdrRight.insertBefore(cartBtn,hdrRight.firstChild);
  }
  // Add message badge for patients and pharmacists
  if(u&&(u.role==='patient'||u.role==='pharmacist')){
    var msgBase=u.role==='patient'?b+'pages/patient/messages.html':b+'pages/pharmacist/messages.html';
    var msgBtn=document.createElement('div');
    msgBtn.id='hdr-msg';
    msgBtn.innerHTML='<a href="'+msgBase+'" style="position:relative;background:#e8f0fe;border:none;width:36px;height:36px;border-radius:10px;cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:16px;transition:all .15s;text-decoration:none" title="Messages">💬<span id="msg-count-badge" style="position:absolute;top:-4px;right:-4px;background:#c41e1e;color:#fff;width:16px;height:16px;border-radius:50%;font-size:10px;font-weight:800;display:none;align-items:center;justify-content:center;line-height:1">0</span></a>';
    var hdrRight2=el.querySelector('.hdr-right');
    if(hdrRight2) hdrRight2.insertBefore(msgBtn,hdrRight2.firstChild);
    // Poll for unread messages every 8 seconds
    setTimeout(function pollUnread(){
      checkUnreadMessages();
      setTimeout(pollUnread,8000);
    },2000);
  }
  // Poll pending orders/rx for pharmacist
  if(u&&u.role==='pharmacist'){
    setTimeout(function pollPhCounts(){
      checkPhCounts();
      setTimeout(pollPhCounts,5000);
    },1500);
  }
}

async function checkUnreadMessages(){
  try{
    var r=await api('get_unread_count');
    var badge=document.getElementById('msg-count-badge');
    if(!badge)return;
    var count=r.count||0;
    if(count>0){badge.style.display='flex';badge.textContent=count>9?'9+':count;}
    else badge.style.display='none';
  }catch(e){}
}
async function checkPhCounts(){
  try{
    var r=await api('get_dashboard_stats');
    if(!r.success)return;
    var d=r.data||{};
    var ob=document.getElementById('orders-badge');
    var rb=document.getElementById('rx-badge');
    // Orders badge = only truly pending orders needing pharmacist action
    var pending=parseInt(d.pending_orders)||0;
    var pendingRx=parseInt(d.pending_prescriptions)||0;
    if(ob){
      if(pending>0){ob.style.display='flex';ob.textContent=pending>9?'9+':pending;ob.style.background='#c41e1e';}
      else ob.style.display='none';
    }
    // Rx badge = only pending prescriptions linked to active orders
    if(rb){
      if(pendingRx>0){rb.style.display='flex';rb.textContent=pendingRx>9?'9+':pendingRx;}
      else rb.style.display='none';
    }
  }catch(e){}
}

function updateCartBadge(count){
  var badge=document.getElementById('cart-count-badge');
  if(!badge)return;
  // Also check sessionStorage for persisted cart
  if(!count){
    try{
      var sc=sessionStorage.getItem('pharmaCart');
      if(sc){var c=JSON.parse(sc);var n=0;Object.values(c).forEach(function(ph){Object.values(ph).forEach(function(i){n+=i.qty||0;});});count=n;}
    }catch(e){}
  }
  if(count>0){badge.style.display='flex';badge.textContent=count>9?'9+':count;}
  else badge.style.display='none';
}
function toggleGlobalCart(){
  // If on pharmacies page, open the cart panel
  var cartPanel=document.getElementById('cart-panel');
  if(cartPanel){
    cartPanel.classList.toggle('open');
    var overlay=document.getElementById('overlay');
    if(overlay&&cartPanel.classList.contains('open'))overlay.classList.add('show');
    return;
  }
  // Otherwise navigate to pharmacies
  location.href=window._BASE+'pages/pharmacies.html';
}
function lnk(href,ico,label){return '<a class="nav-link" href="'+href+'"><i class="fas '+ico+'"></i><span>'+label+'</span></a>';}

async function doLogout(){ await api('logout'); location.href=window._BASE+'index.html'; }

function esc(s){if(!s&&s!==0)return'';return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');}
function val(id){var e=document.getElementById(id);return e?e.value:'';}
function setText(id,v){var e=document.getElementById(id);if(e)e.textContent=v;}
function fmtDate(s){if(!s)return'—';try{return new Date(s).toLocaleString('en-RW',{day:'2-digit',month:'short',year:'numeric',hour:'2-digit',minute:'2-digit'});}catch(e){return s;}}
function fmtPrice(n){return Number(n||0).toLocaleString()+' RWF';}
function fmtStatus(s){return{pending:'Pending',approved:'Approved',rejected:'Rejected',paid:'Paid',dispatched:'Dispatched',delivered:'Delivered',cancelled:'Cancelled',unpaid:'Unpaid'}[s]||s;}
function statusBadge(s){var cls={pending:'badge-pending',approved:'badge-approved',rejected:'badge-rejected',paid:'badge-paid',dispatched:'badge-dispatched',delivered:'badge-delivered',cancelled:'badge-cancelled'}[s]||'badge-pending';return'<span class="badge '+cls+'">'+fmtStatus(s)+'</span>';}
function loadingHTML(){return'<div class="state-box"><i class="fas fa-spinner fa-spin"></i><p>Loading…</p></div>';}
function emptyHTML(m){return'<div class="state-box"><i class="fas fa-inbox"></i><p>'+esc(m)+'</p></div>';}
function errorHTML(m){return'<div class="state-box" style="color:var(--danger)"><i class="fas fa-exclamation-circle"></i><p>'+esc(m)+'</p></div>';}

function openModal(id){var e=document.getElementById(id);if(e){e.style.display='flex';document.body.style.overflow='hidden';}}
function closeModal(id){var e=document.getElementById(id);if(e){e.style.display='none';document.body.style.overflow='';}}

function toast(msg,type){
  type=type||'info';
  var icons={success:'check-circle',error:'times-circle',info:'info-circle',warning:'exclamation-triangle'};
  var t=document.createElement('div'); t.className='toast '+type;
  t.innerHTML='<i class="fas fa-'+icons[type]+'" style="font-size:15px;flex-shrink:0"></i><span>'+esc(msg)+'</span>';
  var c=document.getElementById('_toasts'); if(c){c.appendChild(t);setTimeout(function(){if(t.parentNode){t.style.opacity='0';t.style.transform='translateX(20px)';setTimeout(function(){t.remove();},300);}},3500);}
}


// Stop all background processes when navigating away
window.addEventListener('beforeunload', function(){
  // Clear any running intervals (message polling etc)
  var id = window.setInterval(function(){},99999);
  for(var i=0;i<=id;i++) window.clearInterval(i);
});

document.addEventListener('DOMContentLoaded',async function(){
  try{
    await initSession();
  }catch(e){ console.error('Session init failed:',e); APP.user=null; }
  try{
    buildHeader();
  }catch(e){ console.error('Header build failed:',e); }
  try{
    if(typeof onPageReady==='function') onPageReady();
  }catch(e){ console.error('onPageReady failed:',e); }
  // Sync cart badge from sessionStorage on every page (AFTER header is built)
  setTimeout(function(){ try{ updateCartBadge(0); }catch(e){}}, 0);
  // Auto-load AI chatbot (non-blocking)
  setTimeout(function(){
    try{
      var cb=document.createElement('div');
      document.body.appendChild(cb);
      fetch(window._BASE+'chatbot.html').then(function(r){return r.text();}).then(function(h){
        cb.innerHTML=h;
        cb.querySelectorAll('script').forEach(function(s){
          var ns=document.createElement('script');
          ns.textContent=s.textContent;
          document.body.appendChild(ns);
          s.remove();
        });
      }).catch(function(){});
    }catch(e){}
  },100);
});
