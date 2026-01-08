const sellerId = sessionStorage.getItem('seller_id');
const sellerName = sessionStorage.getItem('seller_fullname');
const shopName = sessionStorage.getItem('shop_name');
const sellerAddress = sessionStorage.getItem('seller_address') || "Address not set";
const sellerCity = sessionStorage.getItem('seller_city') || "";
const sellerDivision = sessionStorage.getItem('seller_division') || "";

let selectedFiles = [];       // product image file objects
let selectedBanners = [];     // banner file objects
let editingId = null;

// drag indices 
let dragSrcIndex = null;
let dragSrcBannerIndex = null;

// element selectors
const form = document.getElementById('product-form');
const fileInput = document.getElementById('product-images') || document.getElementById('file-input');
const bannerInput = document.querySelector('input[name="banners[]"]') || document.getElementById('banner-input');
const imgPreviewBox = document.getElementById('img-preview-box') || document.getElementById('image-preview');
const bannerPreviewBox = document.getElementById('banner-preview-box');
const productsContainer = document.getElementById('products-container');
const ordersList = document.getElementById('orders-list');

// safe dom existence checks
function $(id) { return document.getElementById(id); }

// init
document.addEventListener('DOMContentLoaded', () => {
    // security redirect if not logged in
    if (!sessionStorage.getItem('seller_loggedIn')) {
        console.warn("User not logged in. Redirecting.");
        window.location.href = 'seller_loginpage.php';
        return;
    }

    // populate top bar if present
    if ($('top-seller-name') && sellerName) $('top-seller-name').textContent = sellerName;
    if ($('top-shop-name') && shopName) $('top-shop-name').textContent = shopName;
    if ($('top-address') && sellerAddress) $('top-address').textContent = `${sellerAddress}, ${sellerCity}, ${sellerDivision}`;

    loadSellerProfile();
    loadStats();
    loadProducts();
    loadOrders();

    // auto-refresh logic
    setInterval(() => {
        // only refresh orders if on the orders tab
        if(document.getElementById('orders-section').classList.contains('active-section')){
            loadOrders();
        }
        // only refresh stats if on dashboard
        if(document.getElementById('dashboard-section').classList.contains('active-section')){
            loadStats();
        }
    }, 15000);

    // poll for messages independently every 5s if section is active
    setInterval(() => {
        if(document.getElementById('support-section').classList.contains('active-section')) {
            loadMessages();
        }
    }, 5000);

    setupEventListeners();
});

//load seller info
function loadSellerProfile() {
    if(!sellerId) return;

    fetch(`fetch_seller_info.php?seller_id=${sellerId}`)
    .then(r => r.json())
    .then(res => {
        if (res.success && res.data) {
            const d = res.data;

            if ($('top-shop-name')) $('top-shop-name').textContent = d.shop_name;

            // smart address formatting
            let locationParts = [];
            
            if (d.address) locationParts.push(d.address);
            if (d.city) locationParts.push(d.city);
            if (d.division) locationParts.push(d.division);

            const finalAddress = locationParts.length > 0 ? locationParts.join(', ') : "Address not set";
            
            if ($('top-address')) $('top-address').textContent = finalAddress;
            
            // update session storage for other pages to use
            sessionStorage.setItem('shop_name', d.shop_name);
            sessionStorage.setItem('seller_address', d.address || '');
            sessionStorage.setItem('seller_city', d.city || '');
            sessionStorage.setItem('seller_division', d.division || '');
        }
    })
    .catch(err => console.error("Profile load error:", err));
}

// event listeners setup
function setupEventListeners() {
    document.querySelectorAll('.nav-item').forEach(item => {
        item.addEventListener('click', (e) => {
            const section = e.currentTarget.getAttribute('data-section');
            switchSection(section);
        });
    });

    // search & filter listeners
    const prodSearch = document.getElementById('product-search');
    const prodFilter = document.getElementById('status-filter');
    if(prodSearch) prodSearch.addEventListener('input', () => { clearTimeout(searchDebounceTimer); searchDebounceTimer = setTimeout(loadProducts, 400); });
    if(prodFilter) prodFilter.addEventListener('change', loadProducts);

    const orderSearch = document.getElementById('order-search');
    const orderFilter = document.getElementById('order-filter');
    if (orderSearch) {
        orderSearch.addEventListener('input', () => {
            clearTimeout(orderDebounceTimer);
            orderDebounceTimer = setTimeout(loadOrders, 400);
        });
    }
    if (orderFilter) orderFilter.addEventListener('change', loadOrders);

    // logout
    const logoutBtn = $('logout-btn') || document.querySelector('#logout-btn');
    if (logoutBtn) {
        logoutBtn.addEventListener('click', () => {
            if (confirm('Are you sure you want to log out?')) {
                sessionStorage.clear();
                window.location.href = 'seller_loginpage.php';
            }
        });
    }

    // form submit
    if (form) form.addEventListener('submit', handleFormSubmit);

    // cancel edit
    const cancelBtn = $('cancel-edit-btn');
    if (cancelBtn) cancelBtn.addEventListener('click', resetForm);

    // file inputs
    if (fileInput) fileInput.addEventListener('change', () => handleFileSelect(fileInput, selectedFiles, 5, renderImagePreviews));
    if (bannerInput) bannerInput.addEventListener('change', () => handleFileSelect(bannerInput, selectedBanners, 3, renderBannerPreviews));

    // drag & drop
    if (imgPreviewBox) setupDragAndDrop(imgPreviewBox, selectedFiles, renderImagePreviews, (v) => dragSrcIndex = v, () => dragSrcIndex);
    if (bannerPreviewBox) setupDragAndDrop(bannerPreviewBox, selectedBanners, renderBannerPreviews, (v) => dragSrcBannerIndex = v, () => dragSrcBannerIndex);

    // chat send button listener
    const sendBtn = document.getElementById('send-msg-btn');
    if(sendBtn) {
        sendBtn.addEventListener('click', sendMessage);
    }
    
    // send on enter key in input field
    const msgInput = document.getElementById('msg-input');
    if(msgInput) {
        msgInput.addEventListener('keypress', function (e) {
            if (e.key === 'Enter') sendMessage();
        });
    }
}

// navigation logic
function switchSection(sectionName) {
    document.querySelectorAll('.nav-item').forEach(el => el.classList.remove('active'));
    const activeNav = document.querySelector(`.nav-item[data-section="${sectionName}"]`);
    if (activeNav) activeNav.classList.add('active');

    document.querySelectorAll('.section').forEach(el => el.classList.remove('active-section'));
    const target = document.getElementById(sectionName + '-section');
    if (target) target.classList.add('active-section');

    if (sectionName === 'products') loadProducts();
    if (sectionName === 'orders') loadOrders();
    if (sectionName === 'dashboard') loadStats();
    if (sectionName === 'support') loadMessages();
}

// load stats
let dashboardData = {}; 

function loadStats() {
    fetch(`fetch_dashboard_stats.php?seller_id=${sellerId}`)
    .then(r => r.json())
    .then(data => {
        dashboardData = data;
        updateStatCard('sold');
        updateStatCard('earn');
        updateStatCard('posts');
        if($('val-low')) $('val-low').textContent = data.stock_low || 0;
        if($('val-out')) $('val-out').textContent = data.stock_out || 0;
        if($('pending-count')) $('pending-count').textContent = data.orders_pending || 0;
    })
    .catch(err => console.error("Stats Error:", err));
}

// helper update card ui based on dropdown
function updateStatCard(type) {
    if (!dashboardData) return;
    let filterVal = 'all'; 
    let displayVal = 0;

    if (type === 'sold') {
        filterVal = document.getElementById('filter-sold').value;
        displayVal = dashboardData[`sold_${filterVal}`] || 0;
        $('val-sold').textContent = displayVal;
    }
    else if (type === 'earn') {
        filterVal = document.getElementById('filter-earn').value;
        displayVal = parseFloat(dashboardData[`earn_${filterVal}`] || 0).toFixed(2);
        $('val-earn').textContent = '৳' + displayVal;
    }
    else if (type === 'posts') {
        filterVal = document.getElementById('filter-posts').value;
        displayVal = dashboardData[`posts_${filterVal}`] || 0;
        $('val-posts').textContent = displayVal;
    }
}

// load products
let searchDebounceTimer;
function loadProducts() {
    if (!productsContainer) return;
    const searchTerm = document.getElementById('product-search') ? document.getElementById('product-search').value : '';
    const statusFilter = document.getElementById('status-filter') ? document.getElementById('status-filter').value : '';
    const url = `fetch_seller_posts.php?seller_id=${sellerId}&q=${encodeURIComponent(searchTerm)}&status=${encodeURIComponent(statusFilter)}`;

    fetch(url).then(r => r.json()).then(posts => {
        productsContainer.innerHTML = '';
        if (!Array.isArray(posts) || posts.length === 0) {
            productsContainer.innerHTML = '<p style="color:#888; width:100%; text-align:center; padding:20px;">No products found.</p>';
            return;
        }

        posts.forEach(post => {
            let images = [];
            try { images = JSON.parse(post.images || "[]"); } catch (e) { images = []; }
            const thumb = (images && images.length > 0) ? images[0] : 'img/default.jpg';

            let statusClass = 'status-pending';
            if (['approved', 'denied', 'rejected'].includes(post.approval_status)) {
                statusClass = post.approval_status === 'approved' ? 'status-approved' : 'status-rejected';
            }

            const qty = parseInt(post.quantity || 0);
            let stockBadge = '';
            if (qty === 0) stockBadge = '<div class="stock-badge stock-out">Out of Stock</div>';
            else if (qty < 3) stockBadge = '<div class="stock-badge stock-low">Low Stock (' + qty + ')</div>';

            const price = parseFloat(post.product_price || 0);
            const discount = parseInt(post.discount_percent || 0);
            const discountedPrice = price - (price * (discount / 100 || 0));

            let priceHtml = `<span class="current-price">৳${discountedPrice.toFixed(2)}</span>`;
            if (discount > 0) {
                priceHtml += `<span class="original-price">৳${price.toFixed(2)}</span><span class="discount-badge-tile">-${discount}%</span>`;
            }

            const card = document.createElement('div');
            card.className = 'product-tile';
            card.innerHTML = `
                <div class="status-badge ${statusClass}">${post.approval_status || 'pending'}</div>
                ${stockBadge} <img src="${thumb}" class="tile-img" alt="Product Image">
                <div class="tile-body">
                    <div class="tile-title" title="${escapeHtml(post.product_name)}">${post.product_name || ''}</div>
                    <div class="tile-prices">${priceHtml}</div>
                    <div class="tile-actions">
                        <button class="tile-btn btn-edit" data-id="${post.id}">Edit</button>
                        <button class="tile-btn btn-del" data-id="${post.id}">Delete</button>
                    </div>
                </div>
            `;
            // click card to view
            card.addEventListener('click', (e) => {
                if (!e.target.closest('button')) window.open(`productpage.php?id=${post.id}`, '_blank');
            });
            productsContainer.appendChild(card);
        });

        productsContainer.querySelectorAll('.btn-edit').forEach(btn => btn.addEventListener('click', (e) => { e.stopPropagation(); setupEdit(e.currentTarget.dataset.id); }));
        productsContainer.querySelectorAll('.btn-del').forEach(btn => btn.addEventListener('click', (e) => { e.stopPropagation(); requestDelete(e.currentTarget.dataset.id); }));
    }).catch(err => {
        console.error("Load Products Error:", err);
    });
}

// delete request
function requestDelete(id) {
    if (!confirm("Request admin to delete this product?")) return;
    fetch('request_delete.php', {
        method: 'POST',
        body: `id=${encodeURIComponent(id)}&seller_id=${encodeURIComponent(sellerId)}`,
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' }
    }).then(r => r.text()).then(msg => {
        alert(msg);
        loadProducts();
    });
}

// file handling
function handleFileSelect(inputElement, fileArray, maxFiles, renderFunc) {
    const files = Array.from(inputElement.files);
    if (fileArray.length + files.length > maxFiles) {
        alert(`You can upload a maximum of ${maxFiles} images.`);
        inputElement.value = "";
        return;
    }
    fileArray.push(...files);
    renderFunc();
    inputElement.value = "";
}

function renderPreviewsCommon(fileArray, container, renderFunc) {
    if (!container) return;
    container.innerHTML = "";
    fileArray.forEach((file, index) => {
        const reader = new FileReader();
        reader.onload = (e) => {
            const wrapper = document.createElement("div");
            wrapper.className = "preview-img-box";
            wrapper.draggable = true;
            wrapper.dataset.index = index;
            if (index === 0) wrapper.classList.add("main-image");

            wrapper.innerHTML = `<img src="${e.target.result}"><div class="preview-remove" data-index="${index}">×</div>`;
            container.appendChild(wrapper);

            wrapper.querySelector('.preview-remove').addEventListener('click', (ev) => {
                ev.stopPropagation();
                fileArray.splice(parseInt(ev.target.dataset.index), 1);
                renderFunc();
            });
        };
        reader.readAsDataURL(file);
    });
}

function renderImagePreviews() { renderPreviewsCommon(selectedFiles, imgPreviewBox, renderImagePreviews); }
function renderBannerPreviews() { renderPreviewsCommon(selectedBanners, bannerPreviewBox, renderBannerPreviews); }

function setupDragAndDrop(container, fileArray, renderFunc, setDragIndex, getDragIndex) {
    container.addEventListener("dragstart", (e) => {
        const item = e.target.closest(".preview-img-box");
        if(item) { setDragIndex(+item.dataset.index); e.dataTransfer.effectAllowed = "move"; }
    });
    container.addEventListener("dragover", (e) => { e.preventDefault(); e.dataTransfer.dropEffect = "move"; });
    container.addEventListener("drop", (e) => {
        e.preventDefault();
        const item = e.target.closest(".preview-img-box");
        if (!item) return;
        const dropIndex = +item.dataset.index;
        const dragIndexValue = getDragIndex();
        if (dragIndexValue !== null && dragIndexValue !== dropIndex) {
            const draggedFile = fileArray.splice(dragIndexValue, 1)[0];
            fileArray.splice(dropIndex, 0, draggedFile);
            renderFunc();
        }
        setDragIndex(null);
    });
}

// submit handler
function handleFormSubmit(e) {
    e.preventDefault();
    if (!form) return;
    const formData = new FormData(form);
    formData.append('seller_id', sellerId);
    selectedFiles.forEach(file => formData.append('product_images[]', file));
    selectedBanners.forEach(b => formData.append('banners[]', b));
    if (editingId) formData.append('post_id', editingId);

    fetch(editingId ? 'update_post.php' : 'add_product.php', { method: 'POST', body: formData })
    .then(r => r.json())
    .then(res => {
        if (res && res.success) {
            alert(res.message);
            resetForm();
            switchSection('products');
        } else {
            alert("Error: " + (res.error || "Unknown error"));
        }
    });
}

// edit mode
async function setupEdit(id) {
    try {
        const r = await fetch(`fetch_single_post.php?id=${encodeURIComponent(id)}`);
        const data = await r.json();
        if (!data || !data.id) return alert("Could not fetch details.");
        
        editingId = data.id;
        // Populate inputs
        const setVal = (id, val) => { if($(id)) $(id).value = val || ''; };
        setVal('p_name', data.product_name);
        setVal('p_price', data.product_price);
        setVal('p_discount', data.discount_percent);
        setVal('p_qty', data.quantity);
        setVal('p_colors', data.colors);
        setVal('p_sizes', data.sizes);
        setVal('p_cats', data.categories);
        setVal('p_express', data.express_delivery);
        setVal('p_features', data.features);
        setVal('edit_post_id', data.id);

        if ($('form-header')) $('form-header').textContent = "Edit Product: " + data.product_name;
        if ($('submit-btn')) $('submit-btn').textContent = "Update Product";
        if ($('cancel-edit-btn')) $('cancel-edit-btn').style.display = 'inline-block';

        // load images
        selectedFiles = []; selectedBanners = [];
        const loadFiles = async (jsonStr, arr) => {
            try {
                const urls = JSON.parse(jsonStr || "[]");
                await Promise.all(urls.map(async (url, idx) => {
                    const resp = await fetch(url);
                    const blob = await resp.blob();
                    arr.push(new File([blob], `image${idx}.jpg`, { type: blob.type }));
                }));
            } catch(e) {}
        };
        await loadFiles(data.images, selectedFiles);
        await loadFiles(data.banners, selectedBanners);
        renderImagePreviews(); renderBannerPreviews();
        switchSection('add-product');
    } catch (err) { alert("Error loading product data."); }
}

function resetForm() {
    if (form) form.reset();
    editingId = null;
    selectedFiles = []; selectedBanners = [];
    if (imgPreviewBox) imgPreviewBox.innerHTML = '';
    if (bannerPreviewBox) bannerPreviewBox.innerHTML = '';
    if ($('form-header')) $('form-header').textContent = "Add New Product";
    if ($('submit-btn')) $('submit-btn').textContent = "Publish Product";
    if ($('cancel-edit-btn')) $('cancel-edit-btn').style.display = 'none';
}

// load orders
let orderDebounceTimer;

function loadOrders() {
    if (!ordersList) return;
    const searchTerm = document.getElementById('order-search') ? document.getElementById('order-search').value : '';
    const statusFilter = document.getElementById('order-filter') ? document.getElementById('order-filter').value : '';
    
    const url = `fetch_orders.php?seller_id=${sellerId}&q=${encodeURIComponent(searchTerm)}&status=${encodeURIComponent(statusFilter)}`;

    fetch(url).then(r => r.json()).then(orders => {
        ordersList.innerHTML = '';
        
        if (!Array.isArray(orders) || orders.length === 0) {
            ordersList.innerHTML = '<div style="text-align:center; padding:30px; color:#888;">No orders found.</div>';
            return;
        }

        orders.forEach(order => {
            // process images
            let imgUrl = 'img/only-logo.png';
            if (order.images) {
                try {
                    const parsed = JSON.parse(order.images);
                    if (parsed.length > 0) imgUrl = parsed[0];
                } catch (e) {}
            }

            // determine workflow status (packed/handed over/picked/etc.)
            const deliveryType = order.delivery_type || 'regular';
            const workflowStatus = deliveryType === 'express' ? order.express_status : (order.regular_status || 'pending');
            const formattedWorkflow = workflowStatus.replace(/_/g, ' ').toUpperCase();

            // determine badge colors (main status)
            let mainStatusClass = 'badge-pending';
            if(order.order_status === 'delivered') mainStatusClass = 'badge-success';
            if(order.order_status === 'failed') mainStatusClass = 'badge-danger';

            // determine workflow badge color (sub status)
            let workflowClass = 'sub-pending';
            if (['packed', 'handed_over'].includes(workflowStatus)) workflowClass = 'sub-processing';
            if (['picked', 'out_for_delivery', 'arrived'].includes(workflowStatus)) workflowClass = 'sub-transit';
            if (workflowStatus === 'delivered') workflowClass = 'sub-done';

            // action buttons logic (inside accordion)
            let actionButtons = '';
            if (order.order_status === 'pending') {
                if (workflowStatus === 'pending') {
                    actionButtons = `<button class="btn-action btn-pack" onclick="updateOrderStatus(event, ${order.id}, 'packed')"><i class="fa fa-box"></i> Pack Order</button>`;
                } else if (workflowStatus === 'packed') {
                    actionButtons = `<button class="btn-action btn-handover" onclick="updateOrderStatus(event, ${order.id}, 'handed_over')"><i class="fa fa-handshake"></i> Hand Over</button>`;
                } else if (workflowStatus === 'handed_over') {
                    actionButtons = `<div class="workflow-step step-done"><i class="fa fa-check"></i> Handed Over</div>`;
                } else {
                    actionButtons = `<div class="workflow-step step-active">🚚 ${formattedWorkflow}</div>`;
                }
            }

            // create html
            const card = document.createElement('div');
            card.className = 'order-card-collapsible';
            
            card.innerHTML = `
                <div class="oc-header" onclick="toggleOrder(this)">
                    <div class="oc-left">
                        <span class="oc-id">#${order.id}</span>
                        <span class="oc-date">${new Date(order.order_date).toLocaleDateString()}</span>
                        <span class="oc-type">${deliveryType.toUpperCase()}</span>
                    </div>
                    <div class="oc-right">
                        <span class="oc-price">৳${parseFloat(order.total_price).toFixed(0)}</span>
                        
                        <span class="oc-sub-status ${workflowClass}">${formattedWorkflow}</span>

                        <span class="oc-badge ${mainStatusClass}">${order.order_status.toUpperCase()}</span>
                        <i class="fa fa-chevron-down oc-icon"></i>
                    </div>
                </div>

                <div class="oc-body">
                    <div class="oc-grid">
                        <div class="oc-img-col">
                            <a href="productpage.php?id=${order.product_id}" target="_blank" title="View Product Page">
                                <img src="${imgUrl}" alt="Product">
                                <span class="view-link">View Page <i class="fa fa-external-link-alt"></i></span>
                            </a>
                        </div>
                        <div class="oc-details-col">
                            <h4 class="oc-prod-name">${escapeHtml(order.product_name)}</h4>
                            <div class="oc-specs">
                                <span>Color: <b>${escapeHtml(order.color)}</b></span>
                                <span>Size: <b>${escapeHtml(order.size)}</b></span>
                                <span>Qty: <b>${order.quantity}</b></span>
                            </div>
                            <div class="oc-uname">
                                <i class="fa fa-user"></i> Customer: <b>${escapeHtml(order.customer_name || 'Guest')}</b>
                            </div>
                        </div>
                        <div class="oc-actions-col">
                            ${actionButtons}
                        </div>
                    </div>
                </div>
            `;
            ordersList.appendChild(card);
        });
    });
}

// function to handle the accordion toggle
function toggleOrder(headerEl) {
    const card = headerEl.parentElement;
    card.classList.toggle('active');
}

// function to update status (pack/handover)
function updateOrderStatus(e, orderId, newStatus) {
    e.stopPropagation(); // prevent accordion from toggling when clicking button
    
    if(!confirm(`Mark Order #${orderId} as ${newStatus.replace('_', ' ').toUpperCase()}?`)) return;

    fetch('seller_update_order.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            order_id: orderId,
            status: newStatus,
            seller_id: sellerId
        })
    })
    .then(r => r.json())
    .then(res => {
        if(res.success) {
            loadOrders(); // refresh to update ui
        } else {
            alert('Error: ' + res.error);
        }
    });
}

// support chat
function loadMessages() {
    const chatWindow = document.getElementById('chat-window');
    if(!chatWindow) return;

    fetch('admin_messages_api.php?action=fetch')
    .then(r => r.json())
    .then(msgs => {
        chatWindow.innerHTML = '';
        if(msgs.length === 0) {
            chatWindow.innerHTML = '<div style="text-align:center; color:#666; margin-top:20px;">No messages yet.</div>';
            return;
        }

        msgs.forEach(m => {
            const isMe = m.sender_type === 'seller';
            const div = document.createElement('div');
            div.className = `msg-bubble ${isMe ? 'msg-out' : 'msg-in'}`;
            div.innerHTML = `
                <div class="msg-badge">${isMe ? 'You' : 'Admin'}</div>
                ${escapeHtml(m.message)}
                <span class="msg-time">${new Date(m.created_at).toLocaleTimeString([], {hour:'2-digit', minute:'2-digit'})}</span>
            `;
            chatWindow.appendChild(div);
        });
        chatWindow.scrollTop = chatWindow.scrollHeight;
    });
}

function sendMessage() {
    const input = document.getElementById('msg-input');
    const txt = input.value.trim();
    if(!txt) return;

    fetch('admin_messages_api.php?action=send', {
        method: 'POST',
        headers: {'Content-Type':'application/json'},
        body: JSON.stringify({ message: txt })
    }).then(r=>r.json()).then(d=>{
        if(d.ok) {
            input.value = '';
            loadMessages();
        } else {
            alert("Failed to send. Please check your connection or login again.");
        }
    }).catch(e => console.error("Send Error", e));
}

function escapeHtml(str) {
    if (!str) return '';
    return String(str).replace(/[&<>"'`=\/]/g, s => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;', '`': '&#96;', '=': '&#61;', '/': '&#47;'
    })[s]);
}