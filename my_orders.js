// ===== Helpers =====
function esc(value){
    return String(value ?? '').replace(/[&<>"']/g, c => ({
        '&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#39;'
    }[c]));
}

const IS_AR = window.CAFE_LANG === 'ar';
const TXT = {
    empty:   IS_AR ? 'لا توجد طلبات حتى الآن.' : 'You have no orders yet.',
    loading: IS_AR ? 'جاري التحميل...' : 'Loading...',
    noItems: IS_AR ? 'لا توجد تفاصيل' : 'No product details',
    total:   IS_AR ? 'الإجمالي' : 'Total',
    again:   IS_AR ? 'اطلب مرة أخرى' : 'Order Again',
    confirm: IS_AR ? 'هل تريد طلب نفس العناصر مرة أخرى؟' : 'Do you want to order the same items again?',
    success: IS_AR ? 'تم إنشاء الطلب بنجاح!' : 'Order placed successfully!',
    failed:  IS_AR ? 'فشل إعادة الطلب' : 'Failed to reorder',
    loadErr: IS_AR ? 'تعذر تحميل الطلبات' : 'Could not load your orders'
};

let isLoadingOrders = false;
let isLoadingNotifications = false;
let lastOrdersHTML = "";

// ===== Orders =====
function loadMyOrders(){

    if (isLoadingOrders) return;
    isLoadingOrders = true;

    fetch('get_my_orders.php', { headers: { 'Accept': 'application/json' } })
        .then(res => res.json())
        .then(data => {

            const container = document.getElementById("ordersContainer");
            if (!container) return;

            if (!Array.isArray(data)) data = [];

            updateStats(data);

            if (data.length === 0) {
                if (lastOrdersHTML !== "__empty__") {
                    container.innerHTML = `<p class="empty-state">${esc(TXT.empty)}</p>`;
                    lastOrdersHTML = "__empty__";
                }
                return;
            }

            let html = "";

            data.forEach(order => {

                const status = String(order.status || "").toLowerCase();
                const statusClass = "status-" + status;

                let orderDetails = `<p class="muted">${esc(TXT.noItems)}</p>`;

                if (Array.isArray(order.items) && order.items.length > 0) {
                    orderDetails = "<ul>";
                    order.items.forEach(item => {
                        const subtotal = Number(item.subtotal || (item.price * item.quantity) || 0);
                        const note = item.note && String(item.note).trim()
                            ? `<span class="item-note">${esc(item.note)}</span>`
                            : "";

                        orderDetails += `
                            <li>
                                <span>${esc(item.product_name)} × ${esc(item.quantity)}</span>
                                <strong>${subtotal.toFixed(2)} EGP</strong>
                                ${note}
                            </li>
                        `;
                    });
                    orderDetails += "</ul>";
                }

                html += `
                    <article class="order-card">

                        <div class="order-header">
                            <div>
                                <span class="order-number">Order #${esc(order.order_number)}</span>
                                <div class="order-table">${esc(order.display_table || "")}</div>
                            </div>

                            <span class="order-status ${statusClass}">${esc(order.status || "")}</span>
                        </div>

                        <div class="order-details">
                            ${orderDetails}
                        </div>

                        <div class="total">
                            ${esc(TXT.total)}: ${Number(order.total_amount || 0).toFixed(2)} EGP
                        </div>

                        <button type="button" class="action-btn" onclick="reorder(${Number(order.order_id)})">
                            ${esc(TXT.again)}
                        </button>

                    </article>
                `;
            });

            if (html !== lastOrdersHTML) {
                container.innerHTML = html;
                lastOrdersHTML = html;
            }

        })
        .catch(err => {
            console.error("Orders Error:", err);
            const container = document.getElementById("ordersContainer");
            if (container && lastOrdersHTML === "") {
                container.innerHTML = `<p class="empty-state">${esc(TXT.loadErr)}</p>`;
            }
        })
        .finally(() => {
            isLoadingOrders = false;
        });
}

function updateStats(orders){
    const totalEl = document.getElementById("statTotal");
    const activeEl = document.getElementById("statActive");
    const spentEl = document.getElementById("statSpent");

    let active = 0;
    let spent = 0;

    orders.forEach(o => {
        const status = String(o.status || "").toLowerCase();
        if (status !== "completed" && status !== "cancelled") active++;
        spent += Number(o.total_amount || 0);
    });

    if (totalEl) totalEl.textContent = orders.length;
    if (activeEl) activeEl.textContent = active;
    if (spentEl) spentEl.textContent = spent.toFixed(2);
}

// ===== Notifications =====
function checkNotifications(){

    if (isLoadingNotifications) return;
    isLoadingNotifications = true;

    fetch('get_notifications.php', { headers: { 'Accept': 'application/json' } })
        .then(res => res.json())
        .then(data => {

            const popup = document.getElementById("order-popup");
            if (!popup) return;

            if (!Array.isArray(data) || data.length === 0) return;

            const latest = data[0];
            if (!latest || !latest.message) return;

            popup.textContent = latest.message;
            popup.hidden = false;

            setTimeout(() => { popup.hidden = true; }, 4000);

            fetch('mark_notification_read.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id: latest.notification_id })
            }).catch(() => {});
        })
        .catch(err => console.error("Notifications Error:", err))
        .finally(() => {
            isLoadingNotifications = false;
        });
}

// ===== Reorder =====
function reorder(orderId){

    if (!confirm(TXT.confirm)) return;

    fetch("reorder.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ order_id: orderId })
    })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                alert(TXT.success);
                loadMyOrders();
            } else {
                alert(data.message || TXT.failed);
            }
        })
        .catch(err => console.error("Reorder Error:", err));
}

// ===== Polling (no overlapping requests) =====
loadMyOrders();
checkNotifications();

setTimeout(function ordersLoop(){
    loadMyOrders();
    setTimeout(ordersLoop, 8000);
}, 8000);

setTimeout(function notifLoop(){
    checkNotifications();
    setTimeout(notifLoop, 5000);
}, 5000);

// ===== Nav toggle =====
(function(){
    const toggle = document.getElementById('navToggle');
    const links  = document.getElementById('navLinks');
    if (!toggle || !links) return;

    const setOpen = (open) => {
        links.classList.toggle('open', open);
        toggle.setAttribute('aria-expanded', open);
        const icon = toggle.firstElementChild;
        if (icon) icon.className = open ? 'ri-close-line' : 'ri-menu-line';
    };

    toggle.addEventListener('click', (e) => {
        e.stopPropagation();
        setOpen(!links.classList.contains('open'));
    });
    document.addEventListener('click', (e) => {
        if (!links.contains(e.target)) setOpen(false);
    });
    window.addEventListener('resize', () => {
        if (window.innerWidth > 900) setOpen(false);
    });
})();
