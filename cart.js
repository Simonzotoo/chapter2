const CART_KEY = 'c2cart';
const CATALOG = {
  green:      {id:'green',      name:'Emerald & gold kaftan', price:650, img:'look-green.jpg'},
  terracotta: {id:'terracotta', name:'Terracotta signature',  price:750, img:'hero-terracotta.jpg'},
  magenta:    {id:'magenta',    name:'Magenta two-piece',     price:600, img:'look-magenta.jpg'},
  lilac:      {id:'lilac',      name:'Lilac senator set',     price:580, img:'look-lilac.jpg'},
  blue:       {id:'blue',       name:'Sky-blue senator',      price:520, img:'look-blue.jpg'},
  magluxe:    {id:'magluxe',    name:'Magenta luxe kaftan',   price:680, img:'bespoke-magenta.jpg'}
};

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
