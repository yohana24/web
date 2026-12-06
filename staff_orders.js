// تأمين النصوص والقيم اللي بتترسم داخل innerHTML / onclick
function esc(value){
    return String(value ?? '').replace(/[&<>"']/g, c => ({
        '&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#39;'
    }[c]));
}

function jsonAttr(value){
    return JSON.stringify(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/'/g, '&#39;')
        .replace(/</g, '&lt;');
}

// translate the status coming from the database
function statusLabel(status){
    const map = {
        pending: STAFF_T.st_pending,
        preparing: STAFF_T.st_preparing,
        ready: STAFF_T.st_ready,
        completed: STAFF_T.st_completed
    };
    return map[(status || "").toLowerCase()] || status;
}


let isLoadingOrders = false;

// ======================
// تحميل الطلبات
// ======================
function loadOrders(){

    if(isLoadingOrders) return;
    isLoadingOrders = true;

    fetch('get_orders_staff.php')
    .then(res => res.json())
    .then(data => {

        const container = document.getElementById("ordersContainer");

        if(!data || data.length === 0){
            container.innerHTML = `<p class="empty-state">${esc(STAFF_T.staff_no_orders)}</p>`;
            return;
        }

        container.innerHTML = data.map(order => {

            const statusClass = "status-" + (order.status || "").toLowerCase();

            let itemsHTML = "";

            if(order.items && order.items.length > 0){
                itemsHTML = "<ul>";

                order.items.forEach(item => {

                    const subtotal = parseFloat(item.subtotal || (item.price * item.quantity));

                    itemsHTML += `
                        <li>
                            ${esc(item.product_name)} x ${esc(item.quantity)}
                            - ${subtotal.toFixed(2)} EGP

                            ${item.note ? `<div class="item-note">${esc(item.note)}</div>` : ""}
                        </li>
                    `;
                });

                itemsHTML += "</ul>";
            }

            // ======================
            // زر واحد (تأكيد + واتس)
            // ======================
            let actionButton = "";

            if(order.status !== "Completed"){

    actionButton = `
        <button class="action-btn"
            onclick='completeAndNotify(
                ${order.order_id},
                ${jsonAttr(order.phone || "")},
                ${jsonAttr(order.order_number)},
                ${jsonAttr(order.customer_name || "")},
                ${jsonAttr(order.items || [])}
            )'>
            ${STAFF_T.staff_confirm_btn}
        </button>
    `;
} else {
                actionButton = `<span class="order-status status-completed">${STAFF_T.staff_done}</span>`;
            }

            return `
                <div class="order-card">

                    <div class="order-header">

                        <div>
                            <span class="order-number">${STAFF_T.staff_order_no}${esc(order.order_number)}</span>

                            <div class="customer-name">
                                ${order.table_number ? esc(STAFF_T.staff_table_no) + " " + esc(order.table_number) : esc(STAFF_T.staff_takeaway)}
                                - ${esc(order.customer_name)} ${esc(STAFF_T.staff_created_by)}
                            </div>
                        </div>

                        <span class="order-status ${statusClass}">
                            ${statusLabel(order.status)}
                        </span>

                    </div>

                    <div class="order-details">
                        ${itemsHTML}
                    </div>

                    <div class="total">
                        ${STAFF_T.staff_total}: ${parseFloat(order.total_amount || 0).toFixed(2)} EGP
                    </div>

                    ${actionButton}

                </div>
            `;
        }).join("");

    })
    .catch(err => {
        console.error(STAFF_T.staff_load_error + ":", err);
        const container = document.getElementById("ordersContainer");
        if(container && !container.dataset.loaded){
            container.innerHTML = `<p class="empty-state">${esc(STAFF_T.staff_load_error)}</p>`;
        }
    })

    .finally(() => {
        isLoadingOrders = false;
    });
}


// ======================
// تأكيد + واتساب
// ======================
function completeAndNotify(orderId, phone, orderNumber, customerName, items){

    fetch('update_order.php', {
        method: 'POST',
        headers: {'Content-Type':'application/json'},
        body: JSON.stringify({order_id: orderId})
    })
    .then(res => res.json())
    .then(data => {

        if(data.success){

            let cleanPhone = (phone || "").replace(/\D/g, "");

            if(cleanPhone.startsWith("0")){
                cleanPhone = "20" + cleanPhone.substring(1);
            }

            // ===== بناء تفاصيل الطلب =====
            let orderItemsText = "";

            if(items && items.length > 0){
                orderItemsText = items
                    .map(item => `- ${item.product_name} x ${item.quantity}`)
                    .join("\n");
            } else {
                orderItemsText = STAFF_T.staff_no_details;
            }

            // ===== الرسالة النهائية =====
            let msg = `${STAFF_T.staff_wa_hello} ${customerName}

${STAFF_T.staff_wa_order}: ${orderNumber}

${STAFF_T.staff_wa_details}:
${orderItemsText}

${STAFF_T.staff_wa_ready}

${STAFF_T.staff_wa_thanks}`;

            let url = `https://wa.me/${cleanPhone}?text=${encodeURIComponent(msg)}`;

            if(cleanPhone){
                window.open(url, "_blank");
            } else {
                alert(STAFF_LANG === 'ar'
                    ? 'لا يوجد رقم هاتف لهذا العميل'
                    : 'No phone number for this customer');
            }

            loadOrders();

        } else {
            alert(STAFF_T.staff_update_error);
        }
    })
    .catch(err => {
        console.error('Update order error:', err);
        alert(STAFF_T.staff_update_error);
    });
}

// ======================
// أول تحميل
// ======================
loadOrders();

setInterval(loadOrders, 8000);

// ======================
// Nav toggle
// ======================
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