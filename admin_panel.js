const apiBase = 'admin_panel.php';
let currentTab = 'orders';
let currentData = { orders: [], requests: [], approvals: [], express: [], regular: [], messages: [], entities: [], reviews: [], onlineAgents: [] };
let selectedIds = new Set();

const qInput = document.getElementById('q');
const leftList = document.getElementById('leftList');
const leftTitle = document.getElementById('leftTitle');
const resultsCount = document.getElementById('resultsCount');
const dynamicFilters = document.getElementById('dynamicFilters');
const statsContent = document.getElementById('statsContent');
const refreshBtn = document.getElementById('refreshBtn');
const exportBtn = document.getElementById('exportBtn');
const actionButtons = document.getElementById('actionButtons');
const memoBtn = document.createElement('button');
memoBtn.className = 'btn ghost'; 
memoBtn.id = 'memoBtn';
memoBtn.innerHTML = '<i class="fa fa-print"></i> Delivery Memo';
memoBtn.style.display = 'none'; 
actionButtons.insertBefore(memoBtn, exportBtn);

function debounce(fn, wait=300){ let t; return function(){ clearTimeout(t); t=setTimeout(()=>fn.apply(this,arguments), wait); } }

// dynamic filters
function loadFiltersForTab(){
    let html = '';
    selectedIds.clear(); // clear selections on tab change
    updateBatchButtons();

    if(currentTab === 'orders'){
        html += `<div class="filter-pill"><i class="fa fa-sort"></i><select id="orderSort" class="filter-select"><option value="id">Newest</option><option value="status">Status</option><option value="user_id">User ID</option></select></div>
                 <div class="filter-pill"><i class="fa fa-tag"></i><select id="statusFilter" class="filter-select"><option value="">All Status</option><option value="pending">Pending</option><option value="delivered">Delivered</option><option value="failed">Failed</option></select></div>
                 <div class="filter-pill"><i class="fa fa-user"></i><input id="userFilter" class="filter-input" type="number" placeholder="User ID"></div>
                 
                 <div class="filter-pill" style="border-left:2px solid #ddd; padding-left:10px; margin-left:5px;">
                    <span class="small" style="margin-right:5px;">Select Top:</span>
                    <input type="number" id="selectNOrdersInput" style="width:50px; padding:4px; border:1px solid #ccc; border-radius:4px;" placeholder="10">
                    <button class="btn primary" onclick="selectTopNOrders()" style="padding:4px 8px; font-size:12px; margin-left:5px;">Go</button>
                 </div>`;
    } else if (currentTab === 'express_monitoring' || currentTab === 'regular_monitoring') {
        const theme = currentTab === 'express_monitoring' ? 'var(--accent)' : '#28a745';
        html += `<div class="filter-pill"><span class="small" style="color:${theme}">${currentTab === 'express_monitoring' ? 'Express' : 'Regular'} Monitoring</span></div>
                 <div class="filter-pill"><i class="fa fa-filter"></i>
                    <select id="statusFilter" class="filter-select">
                        <option value="">Active (Not Delivered)</option>
                        <option value="pending">Pending</option>
                        <option value="packed">Packed</option>
                        <option value="handed_over">Handed Over</option>
                        <option value="picked">Picked Up</option>
                        <option value="out_for_delivery">Out for Delivery</option>
                        <option value="arrived">Arrived</option>
                        <option value="delivered">Delivered</option>
                        <option value="failed_attempt">Failed Attempt</option>
                        <option value="refund_processing">Refund Processing</option>
                    </select>
                 </div>`;
    } else if (currentTab === 'stats') {
        html += `<div class="filter-pill"><i class="fa fa-calendar"></i><select id="statsRange" class="filter-select" onchange="fetchStats()"><option value="day">Today</option><option value="7days">7 Days</option><option value="30days">30 Days</option><option value="all" selected>All Time</option></select></div>`;
    } else if (currentTab === 'delete_requests') {
        html += `<div class="filter-pill"><i class="fa fa-tag"></i><select id="statusFilter" class="filter-select"><option value="">All</option><option value="pending">Pending</option><option value="approved">Approved</option><option value="denied">Denied</option></select></div>`;
    } else if (currentTab === 'post_approvals') {
        html += `<div class="filter-pill"><i class="fa fa-tag"></i><select id="statusFilter" class="filter-select">
                    <option value="pending">Pending</option>
                    <option value="recent">Recent (7 Days)</option>
                    <option value="approved">Approved</option>
                    <option value="denied">Denied</option>
                    <option value="all">All History</option>
                 </select></div>`;
    } else if (currentTab === 'users_sellers') {
        html += `<div class="filter-pill"><i class="fa fa-users"></i><select id="entityType" class="filter-select"><option value="user">Users</option><option value="seller">Sellers</option></select></div>`;
    } else if (currentTab === 'reviews') {
        html += `<div class="filter-pill"><span class="small">Latest 100 Reviews</span></div>`;
    } else if (currentTab === 'promotions') {
        html += `
        <div class="filter-pill" style="padding:0; overflow:hidden; border:1px solid #ddd;">
            <button class="btn ghost" style="border:none; border-radius:0; padding:5px 10px;" onclick="renderPromoCreateUI()">
                <i class="fa fa-plus"></i> New
            </button>
            <button class="btn ghost" style="border:none; border-radius:0; padding:5px 10px; background:#e2e6ea;" onclick="fetchPromotionsList()">
                <i class="fa fa-list"></i> Manage All
            </button>
        </div>

        <div id="promoCreateFilters" style="display:flex; gap:10px; align-items:center;">
            <div class="filter-pill">
                <select id="promoTarget" class="filter-select" onchange="togglePromoInputs()">
                    <option value="all">Fetch Latest</option>
                    <option value="category">By Category</option>
                    <option value="top_sold">Best Sellers</option>
                    <option value="specific_seller">Seller ID</option>
                </select>
            </div>
            <div class="filter-pill" id="promoInputContainer" style="display:none; width: 150px;">
                <input id="promoVal" class="filter-input" placeholder="Value...">
            </div>
            <div class="filter-pill">
                <button class="btn primary" style="padding:4px 12px;" onclick="fetchTargetProducts()">Fetch</button>
            </div>
        </div>
        `;
    }
    dynamicFilters.innerHTML = html;
    
    const uF = document.getElementById('userFilter');
    if(uF) uF.addEventListener('input', debounce(()=>fetchData(), 350));
}

dynamicFilters.addEventListener('change', (e) => { fetchData(); });
qInput.addEventListener('input', debounce(()=> { if(currentTab==='stats') fetchStats(); else fetchData(); }, 400));

// batch actions & buttons
function updateBatchButtons() {
    const count = selectedIds.size;
    
    if (count > 0 && currentTab === 'orders') {
        refreshBtn.innerHTML = `Refresh`; 
        
        memoBtn.style.display = 'inline-block';
        memoBtn.innerHTML = `<i class="fa fa-truck"></i> Delivery Memo (${count})`;
        memoBtn.className = 'btn delivery'; 
        
        exportBtn.innerHTML = `<i class="fa fa-file-csv"></i> Export CSV (${count})`;
        exportBtn.classList.add('action-highlight');
        exportBtn.classList.remove('ghost');
    } else {
        refreshBtn.innerHTML = 'Refresh';
        memoBtn.style.display = 'none'; 
        
        exportBtn.innerHTML = 'Export CSV';
        exportBtn.classList.remove('action-highlight');
        exportBtn.classList.add('ghost');
    }
}

refreshBtn.addEventListener('click', () => { if(currentTab==='stats') fetchStats(); else fetchData(); });

memoBtn.addEventListener('click', () => {
    if (selectedIds.size > 0 && currentTab === 'orders') {
        const ids = Array.from(selectedIds).join(',');
        const url = `${apiBase}?action=print_delivery_memo&ids=${ids}`;
        window.open(url, '_blank');
    }
});

exportBtn.addEventListener('click', () => {
    let url = `${apiBase}?action=export_csv`;
    if (selectedIds.size > 0) url += `&ids=${Array.from(selectedIds).join(',')}`;
    window.location.href = url;
});

function buildFilterParams(){
    const params = { action: 'fetch', tab: currentTab };
    params.q = encodeURIComponent(qInput.value || '');
    const sortEl = document.getElementById('orderSort');
    if(sortEl) params.sort = sortEl.value;
    const statusEl = document.getElementById('statusFilter');
    if(statusEl && statusEl.value) params.status_filter = statusEl.value;
    const userEl = document.getElementById('userFilter');
    if(userEl && userEl.value) params.user_filter = userEl.value;
    const entType = document.getElementById('entityType');
    if(entType) params.type = entType.value;
    return params;
}

// fetch data
function fetchData(){
    if(currentTab === 'stats'){
        document.getElementById('statsContent').style.display = 'block';
        fetchStats(); return;
    }
    document.getElementById('statsContent').style.display = 'none';

    if(currentTab === 'messages') {
        fetch('admin_messages_api.php?action=list_conversations').then(r=>r.json()).then(d=>{ currentData.messages=d; renderMessagesList(d); });
        return;
    }

    const usp = new URLSearchParams(buildFilterParams());
    fetch(`${apiBase}?${usp.toString()}`).then(r=>r.json()).then(resp=>{
        if(!resp.ok){ console.error(resp); return; }
        if(currentTab === 'orders') currentData.orders = resp.orders || [];
        if(currentTab === 'express_monitoring') {
            currentData.express = resp.express || [];
            currentData.onlineAgents = resp.online_agents || [];
        }
        if(currentTab === 'regular_monitoring') {
            currentData.regular = resp.regular || [];
            currentData.onlineAgents = resp.online_agents || [];
        }
        if(currentTab === 'delete_requests') currentData.requests = resp.requests || [];
        if(currentTab === 'post_approvals') currentData.approvals = resp.approvals || [];
        if(currentTab === 'users_sellers') currentData.entities = resp.entities || [];
        if(currentTab === 'reviews') currentData.reviews = resp.reviews || [];
        renderList();
    }).catch(e => { leftList.innerHTML='<div class="small">Loading error...</div>'; });
}

// render list
function renderList(){
  leftList.innerHTML = '';
  resultsCount.textContent = '';

  if(currentTab === 'orders'){
    const arr = currentData.orders;
    resultsCount.textContent = arr.length + ' orders';
    if(!arr.length){ leftList.innerHTML='<div class="small">No orders.</div>'; return; }
    arr.forEach(o => leftList.appendChild(createOrderCard(o)));
  }
  else if(currentTab === 'express_monitoring'){
    const arr = currentData.express;
    resultsCount.textContent = arr.length + ' active express';
    if(!arr.length){ leftList.innerHTML='<div class="small">No active express orders.</div>'; return; }
    arr.forEach(e => leftList.appendChild(createExpressCard(e)));
  }
  else if(currentTab === 'regular_monitoring'){
    const arr = currentData.regular;
    resultsCount.textContent = arr.length + ' regular orders';
    if(!arr.length){ leftList.innerHTML='<div class="small">No active regular deliveries.</div>'; return; }
    arr.forEach(r => leftList.appendChild(createRegularCard(r)));
  }
  else if(currentTab === 'delete_requests'){
    const arr = currentData.requests;
    resultsCount.textContent = arr.length + ' requests';
    if(!arr.length){ leftList.innerHTML='<div class="small">No requests.</div>'; return; }
    arr.forEach(r => leftList.appendChild(createRequestCard(r)));
  }
  else if(currentTab === 'post_approvals'){
    const arr = currentData.approvals;
    resultsCount.textContent = arr.length + ' pending';
    if(!arr.length){ leftList.innerHTML='<div class="small">No pending posts.</div>'; return; }
    arr.forEach(p => leftList.appendChild(createApprovalCard(p)));
  }
  else if(currentTab === 'users_sellers'){
    const arr = currentData.entities;
    resultsCount.textContent = arr.length + ' results';
    if(!arr.length){ leftList.innerHTML='<div class="small">No results found.</div>'; return; }
    arr.forEach(e => leftList.appendChild(createEntityCard(e)));
  }
  else if(currentTab === 'reviews'){
    const arr = currentData.reviews;
    resultsCount.textContent = arr.length + ' reviews';
    if(!arr.length){ leftList.innerHTML='<div class="small">No reviews found.</div>'; return; }
    arr.forEach(r => leftList.appendChild(createReviewCard(r)));
  }
}

// card creators
function createOrderCard(o){
  const el = document.createElement('div'); el.className = 'order-card';
  let img = 'img/only-logo.png';
  if(o.images){ try{ const j=JSON.parse(o.images); if(j.length) img=j[0]; }catch(e){} }
  const expressBadge = (o.delivery_type === 'express') ? '<span style="color:var(--accent);margin-left:5px;"><i class="fa fa-bolt"></i> Express</span>' : '';

  const isSelected = selectedIds.has(o.id) ? 'checked' : '';

  el.innerHTML = `
    <div style="display:flex;align-items:center;gap:12px">
      <input type="checkbox" data-id="${o.id}" style="width:18px;height:18px" onclick="toggleSelect(event, ${o.id})" ${isSelected}>
      <a href="productpage.php?id=${o.product_id}" target="_blank" title="View Product Page" style="display:block; cursor:pointer;">
        <img src="${img}" style="width:60px;height:60px;object-fit:cover;border-radius:4px;border:1px solid #eee">
      </a>
    </div>
    <div class="meta" style="flex:1">
      <h4>${escapeHtml(o.product_name||'—')} ${expressBadge}</h4>
      <p class="small">Order #${o.id} · Buyer: ${escapeHtml(o.fullname||'—')}</p>
      <p class="small" style="margin-top:6px">Qty: ${o.quantity} · ৳${Number(o.total_price).toFixed(2)}</p>
      <p class="small">Color: <strong>${escapeHtml(o.color||'—')}</strong> · Size: <strong>${escapeHtml(o.size||'—')}</strong></p>
    </div>
    <div style="display:flex;flex-direction:column;align-items:flex-end;gap:8px">
      <div class="badge ${ (o.order_status||'pending').toLowerCase() }">${escapeHtml(o.order_status||'pending')}</div>
      <div style="display:flex;gap:8px">
        <button class="btn ghost" onclick="viewOrder(${o.id})"><i class="fa fa-eye"></i></button>
        <button class="btn" style="background:#17a2b8;color:#fff" onclick="quickChangeStatus(${o.id},'delivered')">Delivered</button>
        <button class="btn" style="background:#ffc107;color:#111" onclick="quickChangeStatus(${o.id},'failed')">Failed</button>
      </div>
    </div>
  `;
  return el;
}

function createExpressCard(e){
  const el = document.createElement('div'); el.className = 'order-card';
  let img = 'img/only-logo.png';
  if(e.images){ try{ const j=JSON.parse(e.images); if(j.length) img=j[0]; }catch(e){} }
  
  // 1. Updated Status Logic (Aligned with Regular)
  let stClass = 'badge inactive'; // Default gray
  if(e.express_status === 'pending') stClass = 'badge pending'; // Yellow/Orange
  if(e.express_status === 'packed') stClass = 'badge warning'; // Orange
  if(e.express_status === 'handed_over') stClass = 'badge approved'; // Green
  if(e.express_status === 'picked') stClass = 'badge express-picked'; // Blueish
  if(e.express_status === 'out_for_delivery') stClass = 'badge express-out'; // Blue
  if(e.express_status === 'arrived') stClass = 'badge express-arrived'; // Purple
  if(e.express_status === 'failed_attempt') stClass = 'badge express-failed'; // Red
  if(e.express_status === 'delivered') stClass = 'badge delivered';

  // 2. Updated Agent Assignment Logic
  let agentHtml = '';
  if (e.agent_name) {
      // Case A: Agent already assigned
      agentHtml = `<div class="small" style="color:#28a745"><i class="fa fa-user-check"></i> ${escapeHtml(e.agent_name)}</div>`;
  } else if (e.express_status === 'handed_over') {
      // Case B: Ready for assignment (Handed Over)
      let options = `<option value="">Select Agent...</option>`;
      if(currentData.onlineAgents) {
          currentData.onlineAgents.forEach(a => {
              options += `<option value="${a.id}">${escapeHtml(a.fullname)} (${escapeHtml(a.city)})</option>`;
          });
      }
      
      agentHtml = `
          <div style="margin-top:5px; display:flex; gap:5px;">
              <select id="agent_sel_${e.id}" class="filter-select" style="width:120px; padding:4px;">${options}</select>
              <button class="btn primary" style="padding:4px 8px; font-size:11px;" onclick="assignAgent(${e.id})">Assign</button>
          </div>`;
  } else {
      // Case C: Not ready yet (Pending or Packed)
      agentHtml = `<div class="small" style="color:#999; font-style:italic;">Waiting for Seller to Handover</div>`;
  }

  el.innerHTML = `
    <div style="display:flex;align-items:center;gap:12px">
      <img src="${img}" style="width:60px;height:60px;object-fit:cover;border-radius:4px;border:1px solid #eee">
    </div>
    <div class="meta" style="flex:1">
      <h4>${escapeHtml(e.product_name||'—')}</h4>
      <p class="small">#${e.id} · Agent: ${agentHtml}</p>
      <div class="badge ${stClass}" style="margin-top:5px; display:inline-block; font-size:10px;">${e.express_status.toUpperCase().replace(/_/g, ' ')}</div>
    </div>
    <div>
      <button class="btn ghost" onclick="viewOrder(${e.id})"><i class="fa fa-eye"></i></button>
    </div>
  `;
  return el;
}

function createRegularCard(o) {
    const el = document.createElement('div'); el.className = 'order-card';
    let img = 'img/only-logo.png';
    if(o.images){ try{ const j=JSON.parse(o.images); if(j.length) img=j[0]; }catch(e){} }
    
    // Status Logic
    const st = o.regular_status || 'pending';
    let stClass = 'badge inactive';
    if(st === 'pending') stClass = 'badge pending';
    if(st === 'packed') stClass = 'badge warning';
    if(st === 'handed_over') stClass = 'badge approved';
    if(st === 'picked') stClass = 'badge express-picked';
    if(st === 'out_for_delivery') stClass = 'badge express-out';
    if(st === 'arrived') stClass = 'badge express-arrived';
    if(st === 'delivered') stClass = 'badge delivered';
    
    // Agent Assignment Logic
    let agentHtml = '';
    if (o.agent_name) {
        agentHtml = `<div class="small" style="color:#28a745"><i class="fa fa-user-check"></i> ${escapeHtml(o.agent_name)}</div>`;
    } else if (st === 'handed_over') {
        let options = `<option value="">Select Agent...</option>`;
        if(currentData.onlineAgents) {
            currentData.onlineAgents.forEach(a => {
                options += `<option value="${a.id}">${escapeHtml(a.fullname)} (${escapeHtml(a.city)})</option>`;
            });
        }
        agentHtml = `
            <div style="margin-top:5px; display:flex; gap:5px;">
                <select id="agent_sel_${o.id}" class="filter-select" style="width:120px; padding:4px;">${options}</select>
                <button class="btn primary" style="padding:4px 8px; font-size:11px;" onclick="assignAgent(${o.id})">Assign</button>
            </div>`;
    } else {
        agentHtml = `<div class="small" style="color:#999; font-style:italic;">Waiting for Seller to Handover</div>`;
    }

    el.innerHTML = `
      <div style="display:flex;align-items:center;gap:12px">
        <img src="${img}" style="width:60px;height:60px;object-fit:cover;border-radius:4px;border:1px solid #eee">
      </div>
      <div class="meta" style="flex:1">
        <h4>${escapeHtml(o.product_name||'—')}</h4>
        <p class="small">#${o.id} · Buyer: ${escapeHtml(o.fullname)}</p>
        <div class="badge ${stClass}" style="margin-top:5px; display:inline-block; font-size:10px;">${st.toUpperCase().replace(/_/g, ' ')}</div>
        <div style="margin-top:6px;">${agentHtml}</div>
      </div>
      <div>
        <button class="btn ghost" onclick="viewOrder(${o.id})"><i class="fa fa-eye"></i></button>
      </div>
    `;
    return el;
}

function assignAgent(orderId) {
    const sel = document.getElementById(`agent_sel_${orderId}`);
    const agentId = sel.value;
    
    if(!agentId) return alert("Please select an agent");
    
    fetch(apiBase + '?action=assign_agent', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({ order_id: orderId, agent_id: agentId })
    })
    .then(r => r.json())
    .then(d => {
        if(d.ok) {
            fetchData(); 
        } else {
            alert("Error: " + d.error);
        }
    });
}

function createReviewCard(r) {
    const el = document.createElement('div'); el.className = 'order-card';
    let img = 'img/only-logo.png';
    if(r.images){ try{const j=JSON.parse(r.images);if(j.length)img=j[0];}catch(e){} }
    
    let stars = '';
    for(let i=1; i<=5; i++) {
        stars += `<i class="fa fa-star" style="color:${i <= r.rating ? '#ffc107' : '#e3e6f0'}; font-size:12px;"></i>`;
    }

    el.innerHTML = `
    <div style="display:flex;align-items:center;gap:12px">
      <img src="${img}" style="width:50px;height:50px;object-fit:cover;border-radius:4px;border:1px solid #eee">
    </div>
    <div class="meta" style="flex:1">
        <div style="margin-bottom:2px;">${stars} <span class="small" style="font-weight:bold;">${r.rating}.0</span></div>
        <h4 style="font-size:14px; margin-bottom:2px;">${escapeHtml(r.product_name)}</h4>
        <p class="small">By: ${escapeHtml(r.user_name)}</p>
        <p class="small" style="color:#555; margin-top:4px; font-style:italic;">"${escapeHtml(r.review_text).substring(0, 50)}${r.review_text.length>50?'...':''}"</p>
    </div>
    <div>
       <button class="btn ghost" onclick="viewReview(${r.id})"><i class="fa fa-eye"></i></button>
    </div>`;
    return el;
}

function createEntityCard(e) {
    const el = document.createElement('div'); el.className = 'order-card';
    const isSeller = e.entity_type === 'seller';
    const name = isSeller ? (e.shop_name + ' (' + e.fullname + ')') : e.fullname;
    const img = (e.profile_image) ? 'uploads/'+e.profile_image : 'img/default_user.png';
    const status = isSeller ? 'Active' : (e.status || 'Active'); 

    el.innerHTML = `
    <div style="display:flex;align-items:center;gap:12px">
      <img src="${img}" style="width:50px;height:50px;object-fit:cover;border-radius:50%;border:1px solid #eee" onerror="this.src='img/default_user.png'">
    </div>
    <div class="meta" style="flex:1">
      <h4>${escapeHtml(name)}</h4>
      <p class="small">ID: ${e.id} · ${escapeHtml(e.email)}</p>
      <p class="small">${escapeHtml(e.contact || 'No contact')}</p>
    </div>
    <div style="display:flex;flex-direction:column;align-items:flex-end;gap:8px">
       <div class="badge ${status.toLowerCase()}">${status}</div>
       <button class="btn ghost" onclick="viewEntity(${e.id}, '${e.entity_type}')"><i class="fa fa-eye"></i> View</button>
    </div>`;
    return el;
}

function createRequestCard(r){
    const el = document.createElement('div'); el.className = 'order-card';
    let img = 'img/only-logo.png';
    if(r.images){ try{const j=JSON.parse(r.images);if(j.length)img=j[0];}catch(e){} }
    
    el.innerHTML = `
    <div style="display:flex;align-items:center;gap:12px">
      <a href="productpage.php?id=${r.post_id}" target="_blank" title="View Product Page" style="display:block;cursor:pointer">
        <img src="${img}" style="width:60px;height:60px;object-fit:cover;border-radius:4px;border:1px solid #eee">
      </a>
    </div>
    <div class="meta" style="flex:1">
        <h4>Request #${r.id}</h4>
        <p class="small">${escapeHtml(r.product_name)}</p>
        <p class="small">Seller: ${escapeHtml(r.seller_name)}</p>
    </div>
    <div style="display:flex;flex-direction:column;align-items:flex-end;gap:8px">
        <div class="badge ${r.status === 'pending' ? 'pending' : (r.status === 'approved' ? 'approved' : 'denied')}">${r.status}</div>
        <div style="display:flex;gap:8px; align-items:center;">
            <button class="btn ghost" onclick="viewRequest(${r.id})"><i class="fa fa-eye"></i></button>
            <button class="btn primary" style="background:#28a745;padding:6px 12px;" onclick="approveRequest(${r.id})">✔</button>
            <button class="btn" style="background:var(--danger);color:#fff;padding:6px 12px;" onclick="denyRequest(${r.id})">✖</button>
        </div>
    </div>`;
    return el;
}

function createApprovalCard(p){
    const el = document.createElement('div'); el.className = 'order-card';
    let pl = {}; try{pl=p.payload_data||JSON.parse(p.payload);}catch(e){}
    let img = 'img/only-logo.png';
    if(pl.images){ try{const j=JSON.parse(pl.images);if(j.length)img=j[0];}catch(e){} }
    else if(p.current_images){ try{const j=JSON.parse(p.current_images);if(j.length)img=j[0];}catch(e){} }

    const isEdit = (p.approval_status === 'pending' && p.post_id);
    const typeBadge = isEdit 
    ? '<span style="background:#ffc107; color:#000; padding:2px 6px; border-radius:4px; font-size:10px; font-weight:bold;">EDIT</span>' 
    : '<span style="background:#28a745; color:#fff; padding:2px 6px; border-radius:4px; font-size:10px; font-weight:bold;">NEW</span>';

    // diff logic
    let diffHtml = '';
    const fields = ['product_name','product_price','quantity','discount_percent','colors','sizes','categories'];
    fields.forEach(f => {
        let oldV = p['current_'+f];
        let newV = pl[f];
        if(oldV != newV) {
            diffHtml += `<div class="diff-row">
                <span class="diff-label">${f.replace('product_','').replace('_',' ')}:</span> 
                <span class="diff-old">${oldV||''}</span> 
                <i class="fa fa-arrow-right" style="font-size:0.7em"></i> 
                <span class="diff-new">${newV}</span>
            </div>`;
        }
    });

    el.innerHTML = `
    <div style="display:flex;align-items:center;gap:12px">
      <a href="productpage.php?id=${p.post_id}" target="_blank" title="View Product Page" style="display:block;cursor:pointer">
        <img src="${img}" style="width:60px;height:60px;object-fit:cover;border-radius:4px;border:1px solid #eee">
      </a>
    </div>
    <div class="meta" style="flex:1">
        <div style="display:flex;gap:5px;align-items:center;">${typeBadge} <h4>Post #${p.post_id}</h4></div>
        <p class="small" style="margin-bottom:5px;">${escapeHtml(pl.product_name||'Update')}</p>
        <div class="diff-box">${diffHtml || '<span style="color:#777">Check details for full changes</span>'}</div>
    </div>
    <div style="display:flex;gap:8px;align-items:center;">
        <button class="btn ghost" onclick="viewApproval(${p.id})"><i class="fa fa-eye"></i></button>
        <button class="btn primary" onclick="approvePost(${p.id})">✔</button>
        <button class="btn" style="background:var(--danger);color:#fff" onclick="denyPost(${p.id})">✖</button>
    </div>`;
    return el;
}

// view details
function viewOrder(id){
    // Search in all possible data sources
    const o = currentData.orders.find(x=>x.id==id) || 
              currentData.express.find(x=>x.id==id) || 
              (currentData.regular ? currentData.regular.find(x=>x.id==id) : null);
              
    if(!o) return;
    
    const isExpress = (o.delivery_type==='express');
    const isRegular = (o.delivery_type==='regular');
    
    let html = `<div><strong>Order #${o.id}</strong></div>
                <div class="small">User: ${escapeHtml(o.fullname)}</div>
                <div class="small">Status: <b>${escapeHtml(o.order_status)}</b></div>`;
    
    // Unified Logic for Delivery Details
    if(isExpress || isRegular) {
        const typeLabel = isExpress ? 'Express' : 'Regular';
        const statusKey = isExpress ? o.express_status : o.regular_status;
        const themeColor = isExpress ? '#d63384' : '#28a745'; // Pink vs Green
        const icon = isExpress ? '⚡' : '🚚';

        html += `<hr><div class="small" style="color:${themeColor}; font-weight:bold;">${icon} ${typeLabel} Delivery</div>
                 <div class="small">Workflow: ${escapeHtml(statusKey).toUpperCase().replace(/_/g, ' ')}</div>
                 <div class="small">Agent: ${escapeHtml(o.agent_name||'Unassigned')}</div>
                 <div class="small">OTP: <span style="font-family:monospace; background:#eee; padding:2px 4px; border-radius:4px;">${o.delivery_otp||'--'}</span></div>`;
    }

    html += `<hr><div class="small">Address: ${escapeHtml(o.delivery_address)}</div>`;
    
    html += `<div style="margin-top:15px">
             <button class="btn primary" onclick="quickChangeStatus(${o.id}, 'delivered')">Mark Delivered</button>
             <button class="btn" style="background:#ffc107;color:#000" onclick="quickChangeStatus(${o.id}, 'failed')">Mark Failed</button>
             </div>`;
             
    document.getElementById('detailContent').innerHTML = html;
}

function viewEntity(id, type) {
    const e = currentData.entities.find(x => x.id == id);
    if (!e) return;
    const isSeller = type === 'seller';
    
    let html = `<div><strong>${isSeller ? 'Seller' : 'User'} Details</strong></div>
                <hr>
                <div class="small"><strong>Full Name:</strong> ${escapeHtml(e.fullname)}</div>
                <div class="small"><strong>Email:</strong> ${escapeHtml(e.email)}</div>
                <div class="small"><strong>Contact:</strong> ${escapeHtml(e.contact || 'N/A')}</div>
                <div class="small"><strong>Address:</strong> ${escapeHtml(e.address || 'N/A')}</div>
                <div class="small"><strong>City:</strong> ${escapeHtml(e.city || 'N/A')}</div>
                <div class="small"><strong>Division:</strong> ${escapeHtml(e.division || 'N/A')}</div>`;
    
    if (isSeller) {
        html += `<hr><div class="small"><strong>Shop Name:</strong> ${escapeHtml(e.shop_name)}</div>`;
    } else {
        html += `<hr><div class="small"><strong>DOB:</strong> ${escapeHtml(e.dob || 'N/A')}</div>
                 <div class="small"><strong>Gender:</strong> ${escapeHtml(e.gender || 'N/A')}</div>`;
    }
    
    document.getElementById('detailContent').innerHTML = html;
}

function viewRequest(id){
    const r = currentData.requests.find(x=>x.id==id); if(!r) return;
    const hist = (r.history||[]).map(h=>`<div class="small">#${h.id} · ${h.status}</div>`).join('');
    let html = `<div><strong>Request #${r.id}</strong></div>
                <div class="small">Post: ${escapeHtml(r.product_name)}</div>
                <div class="small">Seller: ${escapeHtml(r.seller_name)}</div>
                <div class="small">Reason: ${escapeHtml(r.reason)}</div>
                <hr><div class="small">History:</div>${hist||'<div class="small">None</div>'}
                <div style="margin-top:15px"><button class="btn primary" onclick="approveRequest(${r.id})">Approve</button> <button class="btn" style="background:var(--danger);color:#fff" onclick="denyRequest(${r.id})">Deny</button></div>`;
    document.getElementById('detailContent').innerHTML = html;
}

function viewApproval(id){
    const p = currentData.approvals.find(x=>x.id==id); if(!p) return;
    let pl = {}; try{pl=p.payload_data||JSON.parse(p.payload);}catch(e){}
    
    // detail diff (expanded)
    let diff = '';
    const fields = ['product_name','product_price','quantity','discount_percent','colors','sizes','categories'];
    fields.forEach(f => {
        let oldV = p['current_'+f];
        let newV = pl[f];
        if(oldV != newV) diff += `<div class="small" style="margin-top:4px;"><span style="color:#888">${f}:</span> <span style="text-decoration:line-through;color:#999;">${oldV||''}</span> <i class="fa fa-arrow-right"></i> <b style="color:#28a745;">${newV}</b></div>`;
    });

    let html = `<div><strong>Post #${p.post_id}</strong></div>
                <div class="small">Seller: ${escapeHtml(p.seller_name)}</div>
                <div style="margin:10px 0;"><a href="productpage.php?id=${p.post_id}" target="_blank" style="color:var(--primary)">View Full Product Page <i class="fa fa-external-link-alt"></i></a></div>
                <hr>${diff||'<div class="small">No major changes visible.</div>'}
                <div style="margin-top:15px"><button class="btn primary" onclick="approvePost(${p.id})">Approve</button> <button class="btn" style="background:var(--danger);color:#fff" onclick="denyPost(${p.id})">Deny</button></div>`;
    document.getElementById('detailContent').innerHTML = html;
}

// actions
function quickChangeStatus(id, st){
    if(!confirm('Update status to '+st+'?')) return;
    fetch(apiBase + '?action=update_order', {
        method:'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({id:id, status:st})
    }).then(r=>r.json()).then(d=>{ fetchData(); viewOrder(id); });
}

function approveRequest(id){ fetch(apiBase + '?action=approve_delete', {method:'POST', headers:{'Content-Type': 'application/json'}, body:JSON.stringify({id})}).then(r=>r.json()).then(d=>{fetchData(); document.getElementById('detailContent').innerHTML='Done'; }); }
function denyRequest(id){ fetch(apiBase + '?action=deny_delete', {method:'POST', headers:{'Content-Type': 'application/json'}, body:JSON.stringify({id})}).then(r=>r.json()).then(d=>{fetchData(); document.getElementById('detailContent').innerHTML='Done'; }); }
function approvePost(id){ fetch(apiBase + '?action=approve_post', {method:'POST', headers:{'Content-Type': 'application/json'}, body:JSON.stringify({id})}).then(r=>r.json()).then(d=>{fetchData(); document.getElementById('detailContent').innerHTML='Done'; }); }
function denyPost(id){ fetch(apiBase + '?action=deny_post', {method:'POST', headers:{'Content-Type': 'application/json'}, body:JSON.stringify({id})}).then(r=>r.json()).then(d=>{fetchData(); document.getElementById('detailContent').innerHTML='Done'; }); }
function toggleSelect(e,id){ 
    if(e.target.checked) selectedIds.add(id); else selectedIds.delete(id); 
    updateBatchButtons();
}
function updateReview(id) {
    if(!confirm('Save changes to this review?')) return;
    const txt = document.getElementById('editReviewText').value;
    const rate = document.getElementById('editReviewRating').value;

    fetch(apiBase + '?action=update_review', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({id: id, review_text: txt, rating: rate})
    })
    .then(r => r.json())
    .then(d => {
        if(d.ok) {
            alert(d.message);
            fetchData(); // Refresh list
            document.getElementById('detailContent').innerHTML = 'Select an item to see details';
        } else {
            alert(d.error || 'Failed. Are you Super Admin?');
        }
    });
}

function deleteReview(id) {
    if(!confirm('Permanently delete this review? This cannot be undone.')) return;
    
    fetch(apiBase + '?action=delete_review', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({id: id})
    })
    .then(r => r.json())
    .then(d => {
        if(d.ok) {
            alert(d.message);
            fetchData();
            document.getElementById('detailContent').innerHTML = 'Select an item to see details';
        } else {
            alert(d.error || 'Failed. Are you Super Admin?');
        }
    });
}

// stats
function fetchStats(){
    const range = document.getElementById('statsRange')?.value || 'all';
    fetch(`${apiBase}?action=fetch&tab=stats&range=${range}`)
      .then(r=>r.json()).then(d=>{
        renderStatsInList(d);
      });
}

function renderStatsInList(data){
    const leftList = document.getElementById('leftList');
    leftList.innerHTML = `
      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;margin-bottom:12px">
        <div class="stat-card">
            <div class="stat-title">Total Sales</div>
            <div class="stat-value" style="color:var(--dark)">৳${Number(data.totalSalesAmount).toFixed(2)}</div>
            <div class="small">Gross volume</div>
        </div>
        <div class="stat-card">
            <div class="stat-title">Revenue (20%)</div>
            <div class="stat-value" style="color:var(--success)">৳${Number(data.totalRevenue).toFixed(2)}</div>
            <div class="small">Net profit</div>
        </div>
        <div class="stat-card">
            <div class="stat-title">Total Orders</div>
            <div class="stat-value">${data.totalSales}</div>
            <div class="small">Count</div>
        </div>
        <div class="stat-card">
            <div class="stat-title">Pending Orders</div>
            <div class="stat-value" style="color:var(--warning)">${data.ordersByStatus.pending||0}</div>
            <div class="small">Count</div>
        </div>
        <div class="stat-card">
            <div class="stat-title">Delivered Orders</div>
            <div class="stat-value" style="color:var(--success)">${data.ordersByStatus.delivered||0}</div>
            <div class="small">Count</div>
        </div>
        <div class="stat-card">
            <div class="stat-title">Failed Orders</div>
            <div class="stat-value" style="color:var(--danger)">${data.ordersByStatus.failed||0}</div>
            <div class="small">Count</div>
        </div>
        <div class="stat-card">
            <div class="stat-title">Total Users</div>
            <div class="stat-value">${data.totalUsers}</div>
            <div class="small">Count</div>
        </div>
        <div class="stat-card">
            <div class="stat-title">Total Sellers</div>
            <div class="stat-value">${data.totalSellers}</div>
            <div class="small">Count</div>
        </div>
      </div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
        <div style="background:white;padding:15px;border-radius:8px;box-shadow:0 2px 4px rgba(0,0,0,0.05);">
            <h4 style="margin:0 0 10px 0;font-size:0.9rem;color:#666;">Revenue Trend</h4>
            <canvas id="chartRevenue" height="150"></canvas>
        </div>
        <div style="background:white;padding:15px;border-radius:8px;box-shadow:0 2px 4px rgba(0,0,0,0.05);">
            <h4 style="margin:0 0 10px 0;font-size:0.9rem;color:#666;">Order Volume</h4>
            <canvas id="chartOrders" height="150"></canvas>
        </div>
      </div>
    `;
    
    if(window.myCharts) window.myCharts.forEach(c=>c.destroy());
    window.myCharts = [];

    const ctxR = document.getElementById('chartRevenue').getContext('2d');
    window.myCharts.push(new Chart(ctxR, {
        type: 'line',
        data: { labels: data.labels, datasets: [{ label: 'Revenue', data: data.revenue_series, borderColor: '#007bff', backgroundColor: 'rgba(0,123,255,0.1)', fill: true }] },
        options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
    }));

    const ctxO = document.getElementById('chartOrders').getContext('2d');
    window.myCharts.push(new Chart(ctxO, {
        type: 'bar',
        data: { labels: data.labels, datasets: [{ label: 'Orders', data: data.orders_series, backgroundColor: '#28a745' }] },
        options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
    }));
}

// messages
function renderMessagesList(data){
    leftList.innerHTML = '';
    if(!data.length) { leftList.innerHTML = '<div class="small">No conversations.</div>'; return; }
    data.forEach(c => {
        const el = document.createElement('div');
        el.className = 'order-card';
        if(c.unread>0) el.style.borderLeft = '4px solid var(--accent)';
        el.innerHTML = `
            <div style="flex:1" onclick="openChat(${c.id}, '${escapeHtml(c.fullname)}')">
                <div style="display:flex;justify-content:space-between">
                    <h4 style="margin:0">${escapeHtml(c.shop_name)}</h4>
                    <span class="small">${formatDate(c.last_time)}</span>
                </div>
                <p class="small" style="margin-top:4px;">${escapeHtml(c.last_msg)}</p>
                ${c.unread>0 ? `<span style="background:var(--danger);color:#fff;padding:2px 6px;border-radius:10px;font-size:0.7rem">${c.unread} new</span>` : ''}
            </div>`;
        leftList.appendChild(el);
    });
}
function openChat(sellerId, name){
    const d = document.getElementById('detailContent');
    d.innerHTML = `<b>Chat with ${name}</b>
                   <div id="chatWin" style="height:350px;overflow-y:auto;border:1px solid #e3e6f0;margin:10px 0;padding:15px;background:#fff;border-radius:8px;">Loading...</div>
                   <div style="display:flex;gap:10px"><input id="chatIn" style="flex:1;padding:8px;border:1px solid #ccc;border-radius:4px;" placeholder="Type reply..."><button onclick="sendMsg(${sellerId})" class="btn primary">Send</button></div>`;
    fetch(`admin_messages_api.php?action=fetch&seller_id=${sellerId}`).then(r=>r.json()).then(msgs=>{
        const win = document.getElementById('chatWin'); win.innerHTML='';
        if(!msgs.length) win.innerHTML = '<div style="text-align:center;color:#ccc;margin-top:20px;">No messages yet</div>';
        msgs.forEach(m => { 
            const isMe = m.sender_type==='admin';
            win.innerHTML += `<div class="msg-bubble ${isMe?'msg-out':'msg-in'}"><div class="msg-badge">${isMe?'You':'Seller'}</div>${escapeHtml(m.message)}</div>`; 
        });
        win.scrollTop = win.scrollHeight;
    });
}
function sendMsg(sellerId){
    const txt = document.getElementById('chatIn').value;
    if(!txt) return;
    fetch('admin_messages_api.php?action=send', {method:'POST', body:JSON.stringify({seller_id:sellerId, message:txt})})
    .then(r=>r.json()).then(d=>{ openChat(sellerId, 'Seller'); });
}

// promotion logic
function togglePromoInputs() {
    const t = document.getElementById('promoTarget').value;
    const con = document.getElementById('promoInputContainer');
    if(t === 'category' || t === 'specific_seller') con.style.display = 'block';
    else con.style.display = 'none';
}

function fetchTargetProducts() {
    const filter = document.getElementById('promoTarget').value;
    const valInput = document.getElementById('promoVal');
    const val = valInput ? valInput.value.trim() : '';
    
    // Validation: Don't search if tag is empty
    if(filter === 'category' && val === '') {
        alert("Please enter a Category or Tag name.");
        return;
    }

    leftList.innerHTML = '<div class="small" style="padding:20px; text-align:center;"><i class="fa fa-spinner fa-spin"></i> Fetching candidates...</div>';
    
    const url = `${apiBase}?action=search_products_for_promo&filter=${filter}&val=${encodeURIComponent(val)}`;
    console.log("Fetching URL:", url); // debugging line

    fetch(url)
    .then(r => r.text()) // use text() first to debug if json is broken
    .then(text => {
        try {
            const d = JSON.parse(text); // try parsing json
            if(d.ok) {
                if (d.products.length === 0) {
                    leftList.innerHTML = '<div class="small" style="padding:20px; text-align:center; color:#e74a3b;">No products found matching these tags.</div>';
                    return;
                }
                currentData.promoCandidates = d.products;
                renderPromoCandidates();
            } else {
                leftList.innerHTML = `<div class="small" style="color:red">Server Error: ${d.error}</div>`;
            }
        } catch (e) {
            console.error("JSON Parse Error:", e, "Response:", text);
            leftList.innerHTML = `<div class="small" style="color:red"><b>Data Error:</b> The server response was not valid JSON.<br>Check console for details.</div>`;
        }
    })
    .catch(err => {
        console.error("Fetch Error:", err);
        leftList.innerHTML = `<div class="small" style="color:red">Connection Failed. Check console.</div>`;
    });
}

function renderPromoCandidates() {
    leftList.innerHTML = '';
    const arr = currentData.promoCandidates || [];
    resultsCount.textContent = arr.length + ' candidates';
    
    // get current date for validation
    const now = new Date();
    now.setMinutes(now.getMinutes() - now.getTimezoneOffset());
    const minDate = now.toISOString().slice(0,16);

    // header (filters & global settings)
    const header = document.createElement('div');
    header.style.padding = "10px";
    header.style.background = "#f8f9fc";
    header.style.borderBottom = "1px solid #e3e6f0";
    header.innerHTML = `
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
            <label style="font-weight:bold; cursor:pointer">
                <input type="checkbox" onchange="toggleSelectAllPromo(this)"> Select All
            </label>
            
            <div style="display:flex; gap:5px; align-items:center; background:#fff; padding:3px 8px; border:1px solid #ddd; border-radius:4px;">
                <span class="small">Select First:</span>
                <input type="number" id="selectNCount" style="width:40px; padding:2px; border:none;" min="1" placeholder="10">
                <button class="btn ghost" onclick="selectFirstN()" style="padding:2px 8px; height:auto;">Go</button>
            </div>
        </div>

        <div style="display:flex; gap:8px; margin-bottom:8px;">
            <input id="newPromoName" placeholder="Sale Name (e.g. Winter Sale)" style="flex:2; padding:6px; border:1px solid #ddd; border-radius:4px;">
            <input id="newPromoPercent" type="number" placeholder="%" 
                   oninput="syncPromoPercent(this.value)"
                   style="flex:1; padding:6px; border:2px solid var(--accent); border-radius:4px; text-align:center;" 
                   title="Set Global %">
        </div>
        
        <div style="display:flex; gap:8px;">
            <div style="flex:1">
                <span class="small" style="display:block; margin-bottom:2px;">Start Date</span>
                <input id="newPromoStart" type="datetime-local" style="width:100%; padding:4px; border:1px solid #ddd; border-radius:4px;" min="${minDate}">
            </div>
            <div style="flex:1">
                <span class="small" style="display:block; margin-bottom:2px;">End Date</span>
                <input id="newPromoEnd" type="datetime-local" style="width:100%; padding:4px; border:1px solid #ddd; border-radius:4px;" min="${minDate}">
            </div>
        </div>
    `;
    leftList.appendChild(header);

    // scrollable product list container
    const listContainer = document.createElement('div');
    listContainer.style.height = "calc(100vh - 350px)"; 
    listContainer.style.overflowY = "auto";
    listContainer.style.padding = "10px";
    
    arr.forEach(p => {
        const el = document.createElement('div');
        el.className = 'order-card';
        el.style.flexShrink = "0"; 
        
        let img = 'img/only-logo.png';
        if(p.images){ try{const j=JSON.parse(p.images); if(j.length) img=j[0];}catch(e){} }
        
        el.innerHTML = `
            <div style="display:flex;align-items:center;gap:12px">
                <input type="checkbox" class="promo-check" value="${p.id}" onchange="updatePromoCount()">
                <img src="${img}" style="width:50px;height:50px;object-fit:cover;border-radius:4px;">
            </div>
            <div class="meta" style="flex:1">
                <h4 style="font-size:13px; margin-bottom:4px;">${escapeHtml(p.product_name)}</h4>
                <div style="display:flex; justify-content:space-between; align-items:center;">
                    <span class="small" style="color:#666;">Price: ৳${p.product_price}</span>
                    
                    <div style="display:flex; align-items:center; gap:4px; background:#f0f0f0; padding:2px 5px; border-radius:4px;">
                        <span class="small" style="font-weight:bold;">%</span>
                        <input type="number" class="item-percent-input" data-id="${p.id}" 
                               style="width:40px; text-align:center; padding:2px; border:none; background:transparent;" 
                               placeholder="0">
                    </div>
                </div>
            </div>
        `;
        listContainer.appendChild(el);
    });
    leftList.appendChild(listContainer);

    // sticky bottom action bar
    const footer = document.createElement('div');
    footer.className = "sticky-action-bar"; 
    footer.style.position = "sticky";
    footer.style.bottom = "0";
    footer.style.background = "white";
    footer.style.padding = "10px";
    footer.style.borderTop = "1px solid #ddd";
    footer.style.boxShadow = "0 -2px 10px rgba(0,0,0,0.05)";
    footer.style.zIndex = "10";
    
    footer.innerHTML = `
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
            <span id="promoSelCount" style="font-weight:bold; color:var(--primary);">0 selected</span>
        </div>
        <button class="btn primary" style="width:100%; padding:10px; font-size:14px;" onclick="submitPromotion()">
            <i class="fa fa-rocket"></i> Launch Promotion
        </button>
    `;
    leftList.appendChild(footer);
}

function updatePromoCount() {
    const c = document.querySelectorAll('.promo-check:checked').length;
    document.getElementById('promoSelCount').textContent = c + ' selected';
}

function toggleSelectAllPromo(source) {
    document.querySelectorAll('.promo-check').forEach(cb => cb.checked = source.checked);
    updatePromoCount();
}

function submitPromotion() {
    const checkboxes = document.querySelectorAll('.promo-check:checked');
    if(checkboxes.length === 0) return alert("Select at least one product");

    const name = document.getElementById('newPromoName').value;
    const globalInput = document.getElementById('newPromoPercent');
    const globalVal = globalInput.value ? parseInt(globalInput.value) : 0;
    
    const start = document.getElementById('newPromoStart').value;
    const end = document.getElementById('newPromoEnd').value;

    // basic field validation
    if(!name) return alert("Please enter a Promotion Name");
    if(!start || !end) return alert("Please select Start and End dates");
    
    // date logic
    if(new Date(start) < new Date()) return alert("Start date cannot be in the past");
    if(new Date(end) <= new Date(start)) return alert("End date must be after start date");

    // smart item validation
    let itemsPayload = [];
    let validationError = false;

    checkboxes.forEach(cb => {
        const pid = cb.value;
        const specificInput = document.querySelector(`.item-percent-input[data-id="${pid}"]`);
        
        // use manual value if exists, otherwise fallback to global
        let finalPercent = 0;
        
        if (specificInput && specificInput.value !== '') {
            finalPercent = parseInt(specificInput.value);
        } else if (globalVal > 0) {
            finalPercent = globalVal;
        }

        // if neither manual nor global provided a valid number
        if (finalPercent <= 0 || isNaN(finalPercent)) {
            validationError = true;
            // highlight the empty input to help the user
            if(specificInput) specificInput.style.border = "1px solid red";
        } else {
            if(specificInput) specificInput.style.border = "1px solid #ccc";
        }
        
        itemsPayload.push({
            id: pid,
            percent: finalPercent
        });
    });

    if (validationError) {
        return alert("Some selected items have 0% discount. Please set a Global % or enter Manual % for each checked item.");
    }

    if(!confirm(`Start "${name}" for ${itemsPayload.length} items?`)) return;

    // send to server
    fetch(`${apiBase}?action=create_promotion`, {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({ 
            name: name, 
            percent: globalVal, 
            start: start, 
            end: end, 
            items: itemsPayload 
        })
    })
    .then(r=>r.json())
    .then(d => {
        if(d.ok) {
            alert('Promotion Created Successfully!');
            fetchData(); 
        } else {
            alert('Error: ' + d.error);
        }
    });
}

// switch ui back to "create new" mode
function renderPromoCreateUI() {
    // show the filter container
    const filterContainer = document.getElementById('promoCreateFilters');
    if(filterContainer) {
        filterContainer.style.display = 'flex';
        filterContainer.style.flexWrap = 'wrap'; 
        filterContainer.style.gap = '8px';
    }

    // reset the list area
    leftList.innerHTML = `
        <div class="small" style="padding:40px 20px; text-align:center; color:#666;">
            <i class="fa fa-filter" style="font-size:24px; margin-bottom:10px; opacity:0.5;"></i><br>
            Select a filter above (e.g., By Category) and click <b>Fetch</b><br>
            to find products for your new campaign.
        </div>`;
    resultsCount.textContent = '';
}

// fetch and display the list
function fetchPromotionsList() {
    // hide the "create" filters to clean up ui
    const cf = document.getElementById('promoCreateFilters');
    if(cf) cf.style.display = 'none';

    leftList.innerHTML = '<div class="small" style="padding:20px; text-align:center;">Loading campaigns...</div>';

    fetch(`${apiBase}?action=fetch_promotions`)
    .then(r => r.json())
    .then(d => {
        if(d.ok) {
            renderPromotionsTable(d.promotions);
        }
    });
}

function renderPromotionsTable(list) {
    leftList.innerHTML = '';
    resultsCount.textContent = list.length + ' campaigns';

    if(list.length === 0) {
        leftList.innerHTML = '<div class="small" style="padding:20px; text-align:center;">No promotions found.</div>';
        return;
    }

    list.forEach(p => {
        const el = document.createElement('div');
        el.className = 'order-card';
        
        // status badge logic
        let badgeClass = 'badge inactive';
        if(p.status === 'active') badgeClass = 'badge approved'; // green
        if(p.status === 'upcoming') badgeClass = 'badge warning'; // yellow/orange
        
        // date formatting
        const startObj = new Date(p.start_date);
        const endObj = new Date(p.end_date);

        const start = startObj.toLocaleDateString('en-GB') + ' ' + startObj.toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'});
        const end = endObj.toLocaleDateString('en-GB') + ' ' + endObj.toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'});

        el.innerHTML = `
            <div style="flex:1">
                <div style="display:flex; justify-content:space-between; align-items:start;">
                    <h4 style="margin:0; font-size:15px;">${escapeHtml(p.name)}</h4>
                    <span class="${badgeClass}" style="text-transform:uppercase; font-size:10px;">${p.status}</span>
                </div>
                
                <div style="margin-top:8px; display:flex; gap:15px; color:#555; font-size:12px;">
                    <span><i class="fa fa-tag"></i> <b>${p.admin_discount_percent}%</b> OFF</span>
                    <span><i class="fa fa-box"></i> ${p.item_count} Items</span>
                </div>

                <div style="margin-top:6px; font-size:11px; color:#888;">
                    <div>Start: ${start}</div>
                    <div>End: &nbsp;&nbsp;${end}</div>
                </div>
            </div>
            
            <div style="display:flex; flex-direction:column; justify-content:center; padding-left:10px; border-left:1px solid #eee;">
                <button class="btn ghost" style="color:var(--danger);" onclick="deletePromotion(${p.id})" title="Delete Campaign">
                    <i class="fa fa-trash"></i>
                </button>
            </div>
        `;
        leftList.appendChild(el);
    });
}

function deletePromotion(id) {
    if(!confirm("Are you sure? This will remove the discount from all associated products immediately.")) return;

    fetch(`${apiBase}?action=delete_promotion`, {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({id})
    })
    .then(r => r.json())
    .then(d => {
        if(d.ok) {
            fetchPromotionsList(); 
        } else {
            alert("Error: " + d.error);
        }
    });
}

// sync global percentage to all item inputs
function syncPromoPercent(val) {
    const inputs = document.querySelectorAll('.item-percent-input');
    inputs.forEach(inp => {
        inp.value = val;
    });
}

// select first n logic
function selectFirstN() {
    const n = parseInt(document.getElementById('selectNCount').value);
    if(!n || n < 1) return;

    const all = document.querySelectorAll('.promo-check');
    all.forEach(cb => cb.checked = false); 

    for(let i=0; i<n && i<all.length; i++) {
        all[i].checked = true;
    }
    updatePromoCount();
}

function viewReview(id){
    const r = currentData.reviews.find(x => x.id == id);
    if(!r) return;

    // generate star options for editing
    let starOptions = '';
    for(let i=1; i<=5; i++) {
        starOptions += `<option value="${i}" ${i == r.rating ? 'selected' : ''}>${i} Star${i>1?'s':''}</option>`;
    }

    let html = `
        <div><strong>Review #${r.id}</strong></div>
        <div class="small">Product: <a href="productpage.php?id=${r.product_id}" target="_blank">${escapeHtml(r.product_name)}</a></div>
        <div class="small">User: ${escapeHtml(r.user_name)}</div>
        <div class="small" style="color:#888; margin-bottom:10px;">Date: ${formatDate(r.created_at)}</div>
        <hr>
        
        <div style="margin-bottom:12px;">
            <label class="small" style="font-weight:bold; display:block; margin-bottom:4px;">Rating</label>
            <select id="editReviewRating" class="filter-select" style="width:100%; padding:8px;">
                ${starOptions}
            </select>
        </div>

        <div style="margin-bottom:15px;">
            <label class="small" style="font-weight:bold; display:block; margin-bottom:4px;">Review Content</label>
            <textarea id="editReviewText" style="width:100%; height:120px; padding:10px; border:1px solid #ddd; border-radius:4px; resize:vertical;">${escapeHtml(r.review_text)}</textarea>
        </div>

        <div style="display:flex; gap:10px;">
            <button class="btn primary" onclick="updateReview(${r.id})">
                <i class="fa fa-save"></i> Save Changes
            </button>
            <button class="btn" style="background:var(--danger); color:white;" onclick="deleteReview(${r.id})">
                <i class="fa fa-trash"></i> Delete
            </button>
        </div>
    `;

    document.getElementById('detailContent').innerHTML = html;
}

function selectTopNOrders() {
    const input = document.getElementById('selectNOrdersInput');
    const n = parseInt(input.value);
    
    if(!n || n < 1) {
        alert("Please enter a valid number");
        return;
    }

    // reset current selection
    selectedIds.clear();
    const allCheckboxes = document.querySelectorAll('#leftList input[type="checkbox"]');
    
    // uncheck all first
    allCheckboxes.forEach(cb => cb.checked = false);

    // select the top n
    let count = 0;
    for(let i = 0; i < allCheckboxes.length; i++) {
        if(count >= n) break;
        
        const cb = allCheckboxes[i];
        cb.checked = true;
        const id = parseInt(cb.dataset.id);
        selectedIds.add(id);
        count++;
    }

    // update the batch action buttons (export/print)
    updateBatchButtons();
}

// helpers
function formatDate(ts){ if(!ts)return''; try{return new Date(ts).toLocaleString();}catch(e){return ts;} }
function escapeHtml(s){ if(s===null||s===undefined) return ''; return String(s).replace(/[&<>\"]/g, c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c])); }

// init
document.querySelectorAll('.menu-item').forEach(m => {
    m.addEventListener('click', (e) => {
        document.querySelectorAll('.menu-item').forEach(x => x.classList.remove('active'));
        m.classList.add('active');
        currentTab = m.dataset.tab;
        leftTitle.textContent = m.textContent;
        document.getElementById('detailContent').innerHTML = '<div class="small" style="color:#888; margin-top:20px; text-align:center;">Select an item to see details</div>';
        loadFiltersForTab();
        fetchData();
    });
});
loadFiltersForTab();
fetchData();