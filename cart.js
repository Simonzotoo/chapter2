const CART_KEY = 'c2cart';
let CATALOG = {};
const catalogReady = fetch('data/products.json')
  .then(r => r.json())
  .then(list => {
    list.forEach(p => CATALOG[p.id] = p);
    return CATALOG;
  })
  .catch(err => { console.error('Failed to load product catalog', err); return CATALOG; });

function escapeHtml(s){
  return String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
}

function categoryLabel(p){
  const c = p.categories && p.categories[0];
  return c ? c.charAt(0).toUpperCase() + c.slice(1) : '';
}

function getCart(){ try{ return JSON.parse(localStorage.getItem(CART_KEY)) || []; }catch(e){ return []; } }
function saveCart(c){ localStorage.setItem(CART_KEY, JSON.stringify(c)); updateBadge(); }

function addToCart(item){
  const c = getCart();
  const found = c.find(i => i.id === item.id && i.size === item.size);
  if (found) found.qty += (item.qty || 1);
  else c.push({...item, qty: item.qty || 1});
  saveCart(c);
}

function addFromShop(id){
  addToCart({...CATALOG[id], size:'M'});
  return false;
}

function updateBadge(){
  const n = getCart().reduce((s,i) => s + i.qty, 0);
  document.querySelectorAll('.cart span').forEach(e => e.textContent = n);
}

function setQty(idx, delta){
  const c = getCart();
  if (!c[idx]) return;
  c[idx].qty += delta;
  if (c[idx].qty < 1) c.splice(idx, 1);
  saveCart(c);
  if (typeof renderCart === 'function') renderCart();
}

function removeItem(idx){
  const c = getCart();
  c.splice(idx, 1);
  saveCart(c);
  if (typeof renderCart === 'function') renderCart();
}

function cartTotal(){
  return getCart().reduce((s,i) => s + i.price * i.qty, 0);
}

document.addEventListener('DOMContentLoaded', updateBadge);
