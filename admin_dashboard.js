const trans = {
    en: {
        no_orders: "No orders yet...",
        add_user: "Add User",
        edit_user: "Edit User",
        delete: "Delete",
        edit: "Edit",
        role: "Role",
        action: "Action",
        price: "Price",
        description: "Description",
        table_number: "Table Number",
        status: "Status",
        order_number: "Order #",
        user: "User",
        table: "Table",
        total: "Total",
        
        items: "Items",
id: "#",
        name: "Name",
        email: "Email",
        message: "Message",
        date: "Date",
        confirm_delete_user: "Are you sure to delete this user?",
        confirm_delete_table: "Are you sure to delete this table?",
        confirm_delete_product: "Are you sure to delete this product?",
pending: "Pending",
        completed: "Completed",
        cancelled: "Cancelled",
        add_table: "Add Table",
        edit_table: "Edit Table",

        add_product: "Add Product",
        edit_product: "Edit Product",

        no_messages: "No messages yet...",
        flavor: "Flavors",
        image: "Image",
        stock_quantity: "Stock",
        category_id: "Category ID"
    },

    ar: {
        no_orders: "لا توجد طلبات حتى الآن...",
        add_user: "إضافة مستخدم",
        edit_user: "تعديل مستخدم",
        delete: "حذف",
        edit: "تعديل",
        role: "الدور",
        action: "الإجراء",
        price: "السعر",
        description: "الوصف",
        table_number: "رقم الطاولة",
        status: "الحالة",
        order_number: "رقم الطلب",
        user: "المستخدم",
        table: "الطاولة",
        total: "الإجمالي",
        
        items: "العناصر",
        confirm_delete_user: "هل أنت متأكد من حذف المستخدم؟",
        confirm_delete_table: "هل أنت متأكد من حذف الطاولة؟",
        confirm_delete_product: "هل أنت متأكد من حذف المنتج؟",
pending: "قيد الانتظار",
        completed: "مكتمل",
        cancelled: "ملغي",
        add_table: "إضافة طاولة",
        edit_table: "تعديل طاولة",

        add_product: "إضافة منتج",
        edit_product: "تعديل منتج",
id: "#",
        name: "الاسم",
        email: "الإيميل",
        message: "الرسالة",
        date: "التاريخ",
        no_messages: "لا توجد رسائل حتى الآن...",
        flavor: "النكهات",
        image: "الصورة",
        stock_quantity: "المخزون",
        category_id: "رقم القسم"
    }
};
// ===== أول ما الصفحة تفتح =====
// بنشغل تحميل التحليلات مباشرة لانها التاب الافتراضي
// analytics iframe موجود في HTML فـ مفيش حاجة نتحملها

// ===== نظام التابات (Sidebar Navigation) =====
// الهدف: تغيير المحتوى حسب التاب اللي المستخدم يضغط عليه
document.querySelectorAll('.sidebar a').forEach(link => {
    link.addEventListener('click', function(e){
        e.preventDefault(); // منع إعادة تحميل الصفحة

        // نشيل active من كل التابات
        document.querySelectorAll('.sidebar a').forEach(l => l.classList.remove('active'));

        // نحط active على التاب الحالي
        this.classList.add('active');

        // نجيب اسم التاب اللي اتضغط عليه
        let tab = this.getAttribute('data-tab');

        // نخفي كل المحتوى ونظهر المحتوى المطلوب
        document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
        document.getElementById(tab).classList.add('active');

        // نحدد أي دالة تتنفذ حسب التاب
        if(tab==='orders') loadOrders();
        else if(tab==='tables') loadTables();
        else if(tab==='products') loadProducts();
        else if(tab==='users') loadUsers();
        else if(tab==='reports') loadReports();
        else if(tab==='analytics') {
    // مفيش حاجة نعملها لأنه iframe جاهز
};
    });
});


// =========================
//  تحميل الطلبات من السيرفر
// =========================
function loadOrders(){
    fetch('orders/orders.php')
    .then(res => res.json())
    .then(data => {

        if(data.length === 0){
            document.getElementById('orders').innerHTML = `<p>${t('no_orders')}</p>`;
            return;
        }

        let html = `
        <table>
        <tr>
            <th>${t('id','orders')}</th>
            <th>${t('order_number','orders')}</th>
            <th>${t('user','orders')}</th>
            <th>${t('table','orders')}</th>
            <th>${t('total','orders')}</th>
            <th>${t('status','orders')}</th>
            <th>${t('date','orders')}</th>
            <th>${t('items','orders')}</th>
        </tr>
        `;

        data.forEach(o => {
            html += `
            <tr>
                <td>${esc(o.order_id)}</td>
                <td>${esc(o.order_number)}</td>
                <td>${esc(o.user_name)}</td>
                <td>${esc(o.table_number ?? '-')}</td>
                <td>${esc(o.total_amount)}</td>
                <td>${esc(o.status)}</td>
                <td>${esc(o.created_at)}</td>
                <td>
                    ${(o.items || []).map(i => `${esc(i.product_name)} (${esc(i.quantity)})`).join(", ")}
                </td>
            </tr>
            `;
        });

        html += "</table>";

        document.getElementById('orders').innerHTML = html;
    });
}


// =========================
//  تحميل المستخدمين
// =========================
function loadUsers(){
    fetch('users/users.php')
    .then(res => res.json())
    .then(data => {

        let html = `
        <button class="btn btn-primary" onclick="openUserModal()">
            ${t('add_user')}
        </button>

        <table>
            <tr>
                <th>#</th>
                <th>${t('name')}</th>
                <th>${t('email')}</th>
                <th>${t('role')}</th>
                <th>${t('action')}</th>
            </tr>`;

        data.forEach(u => {
            html += `<tr>
                <td>${u.id}</td>
                <td>${esc(u.name)}</td>
                <td>${esc(u.email)}</td>
                <td>${esc(u.role)}</td>

                <td>
                    <button class="btn btn-primary"
                        onclick="openUserModal(${u.id}, '${jsAttr(u.name)}', '${jsAttr(u.email)}', '${jsAttr(u.role)}', '')">
                        ${t('edit')}
                    </button>

                    <button class="btn btn-danger" onclick="deleteUser(${u.id})">
                        ${t('delete')}
                    </button>
                </td>
            </tr>`;
        });

        html += '</table>';
        document.getElementById('users').innerHTML = html;
    });
}

// =========================
//  User Modal (فتح / إغلاق)
// =========================
function openUserModal(id='', name='', email='', role='customer', password=''){
    document.getElementById('user_id').value = id;
    document.getElementById('user_name').value = name;
    document.getElementById('user_email').value = email;
    document.getElementById('user_password').value = password;
    document.getElementById('user_role').value = role;

    // تغيير العنوان حسب Add / Edit
    document.getElementById('userModalTitle').innerText = id ? t('edit_user') : t('add_user');

    openModal('userModal');
}

function closeUserModal(){ 
    closeModal('userModal');
}


// =========================
//  حفظ المستخدم
// =========================
document.getElementById('userForm').onsubmit = function(e){
    e.preventDefault();

    let formData = new FormData(this);

    fetch('users/save_user.php', {method:'POST', body:formData})
    .then(res => res.json())
    .then(data => {
        if(data.success){
            alert(data.message);
            closeUserModal();
            loadUsers(); // إعادة تحميل البيانات بعد الحفظ
        } else alert(data.message);
    });
}


// =========================
//  حذف مستخدم
// =========================
function deleteUser(id){
    if(confirm(t('confirm_delete_user'))){

        let formData = new FormData();
        formData.append('user_id', id);

        fetch('users/delete_user.php', {method:'POST', body:formData})
        .then(res => res.json())
        .then(data => {
            if(data.success) loadUsers();
            else alert(data.message);
        });
    }
}


// =========================
//  تحميل الطاولات
// =========================
function loadTables(){
    fetch('tables/tables.php')
    .then(res => res.json())
    .then(data => {

        let html = `
        <button class="btn btn-primary" onclick="openTableModal()">
            ${t('add_table')}
        </button>

        <table>
            <tr>
                <th>#</th>
                <th>${t('table_number')}</th>
                <th>${t('status')}</th>
                <th>${t('action')}</th>
            </tr>`;

        data.forEach(ti => {
            html += `<tr>
                <td>${ti.id}</td>
                <td>${ti.table_number}</td>
                <td>${ti.status}</td>

                <td>
                    <button class="btn btn-primary"
                        onclick="openTableModal(${ti.id},${ti.table_number},'${ti.status}')">
                        ${t('edit')}
                    </button>

                    <button class="btn btn-danger" onclick="deleteTable(${ti.id})">
                        ${t('delete')}
                    </button>
                </td>
            </tr>`;
        });

        html += '</table>';
        document.getElementById('tables').innerHTML = html;
    });
}


// =========================
//  Table Modal
// =========================
function openTableModal(id='', number='', status='available') {

    document.getElementById('table_id').value = id || '';
    document.getElementById('table_number').value = number || '';
    document.getElementById('table_status').value = status || 'available';

    const title = document.getElementById('tableModalTitle');
    if (title) {
        title.innerText = id ? t('edit_table') : t('add_table');
    }

    openModal('tableModal');
}

function closeTableModal(){ 
    closeModal('tableModal');
}


// =========================
//  حفظ الطاولة
// =========================
document.getElementById('tableForm').onsubmit = function(e){
    e.preventDefault();

    let formData = new FormData(this);

    fetch('tables/save_table.php',{method:'POST', body:formData})
    .then(res => res.json())
    .then(data => {
        if(data.success){
            alert(data.message);
            closeTableModal();
            loadTables();
        } else alert(data.message);
    });
}


// =========================
//  حذف طاولة
// =========================
function deleteTable(id){
    if(confirm(t('confirm_delete_table'))){
        let formData = new FormData();
        formData.append('table_id', id);

        fetch('tables/delete_table.php',{method:'POST', body:formData})
        .then(res => res.json())
        .then(data => {
            if(data.success) loadTables();
            else alert(data.message);
        });
    }
}


// =========================
//  تحميل المنتجات
// =========================
function loadProducts(){
    fetch('products/products.php')
    .then(res => res.json())
    .then(data => {

        let html = `
        <button class="btn btn-primary" onclick="openProductModal()">
            ${t('add_product')}
        </button>

        <table>
            <tr>
                <th>#</th>
                <th>${t('image')}</th>
                <th>${t('name')}</th>
                <th>${t('price')}</th>
                <th>${t('description')}</th>
                <th>${t('action')}</th>
            </tr>`;

        data.forEach(p => {
            const img = imageSrc(p.image);
            html += `<tr>
                <td>${p.id}</td>
                <td><img class="thumb" src="${esc(img)}" alt="${esc(p.name)}" loading="lazy"></td>
                <td>${esc(p.name)}</td>
                <td>${esc(p.price)}</td>
                <td>${esc(p.description)}</td>

                <td>
                    <button class="btn btn-primary"
                        onclick="openProductModal(${p.id},'${jsAttr(p.name)}',${Number(p.price)||0},'${jsAttr(p.description)}',${Number(p.stock_quantity)||0},${Number(p.category_id)||0})">
                        ${t('edit')}
                    </button>

                    <button class="btn btn-danger" onclick="deleteProduct(${p.id})">
                        ${t('delete')}
                    </button>

                    <button class="btn btn-secondary" onclick="openFlavors(${p.id})">
                        ${t('flavor')}
                    </button>
                </td>
            </tr>`;
        });

        html += '</table>';
        document.getElementById('products').innerHTML = html;
    });
}


// =========================
//  Product Modal
// =========================
function openProductModal(id='', name='', price='', description='', stock='', category=''){
    document.getElementById('product_id').value = id || '';
    document.getElementById('product_name').value = name || '';
    document.getElementById('product_price').value = price || '';
    
    const desc = document.getElementById('product_description');
    if(desc) desc.value = description || '';

    const st = document.getElementById('product_stock');
    if(st) st.value = stock || '';

    const cat = document.getElementById('product_category');
    if(cat) cat.value = category || '';

    const img = document.getElementById('product_image');
    if(img) img.value = '';

    document.getElementById('productModalTitle').innerText =
        id ? t('edit_product') : t('add_product');

    openModal('productModal');
}

function closeProductModal(){ 
    closeModal('productModal');
}


// =========================
//  حفظ المنتج
// =========================
document.getElementById('productForm').onsubmit = function(e){
    e.preventDefault();

    let formData = new FormData(this);
    const submitBtn = this.querySelector('button[type="submit"]');
    if (submitBtn) submitBtn.disabled = true;

    fetch('products/save_product.php',{method:'POST', body:formData})
    .then(async res => {
        const text = await res.text();
        try { return JSON.parse(text); }
        catch (err) {
            console.error('Product save response:', text);
            return { success: false, message: 'Unexpected server response' };
        }
    })
    .then(data => {
        if(data.success){
            alert(data.message || "تم حفظ المنتج بنجاح");
            closeProductModal();
            loadProducts();
        } else {
            alert(data.message || 'Could not save the product');
        }
    })
    .catch(err => {
        console.error('Product save error:', err);
        alert('Could not save the product');
    })
    .finally(() => {
        if (submitBtn) submitBtn.disabled = false;
    });
}


// =========================
//  حذف منتج
// =========================
function deleteProduct(id){
    if(confirm(t('confirm_delete_product'))){

        let formData = new FormData();
        formData.append('product_id',id);

        fetch('products/delete_product.php',{method:'POST', body:formData})
        .then(res => res.json())
        .then(data => {
            if(data.success) loadProducts();
            else alert(data.message);
        });
    }
}


// =========================
//  التقارير
// =========================
function loadReports(){
    fetch('reports/get_reports.php')
    .then(res => res.json())
    .then(data => {

        if(data.length === 0){
            document.getElementById('reports').innerHTML = '<p>لا توجد رسائل حتى الآن...</p>';
            return;
        }

        let html = `
<table>
<tr>
    <th>${t('id','messages')}</th>
    <th>${t('name','messages')}</th>
    <th>${t('email','messages')}</th>
    <th>${t('message','messages')}</th>
    <th>${t('date','messages')}</th>
</tr>
`;

        data.forEach(r => {
            html += `<tr>
<td>${esc(r.id)}</td>
<td>${esc(r.name ?? ((r.first_name || '') + " " + (r.last_name || '')))}</td>
<td>${esc(r.email)}</td>
<td>${esc(r.message)}</td>
<td>${esc(r.created_at)}</td>
</tr>`;
        });

        html += '</table>';
        document.getElementById('reports').innerHTML = html;
    });
}


// =========================
//  تحديث تلقائي للبيانات
// =========================
setInterval(() => {

    let activeLink = document.querySelector('.sidebar a.active');
    if(!activeLink) return;

    let tab = activeLink.dataset.tab;

    if(tab === 'orders') loadOrders();
    else if(tab === 'users') loadUsers();
    else if(tab === 'tables') loadTables();

    // ❌ بلاش products auto refresh
    // لأنها فيها flavors و heavy

}, 10000);


// =========================
//  Flavors System
// =========================
let modalBusy = false;

function openFlavors(product_id){
    document.getElementById("flavor_product_id").value = product_id;
    openModal('flavorModal');
    loadFlavors(product_id);
}

let flavorLoading = false;

function loadFlavors(product_id){

    if(flavorLoading) return;
    flavorLoading = true;

    fetch("flavors/flavors.php?product_id=" + product_id)
    .then(async res => {
    const text = await res.text();
    console.log(text); // 👈 ده هيكشف المشكلة الحقيقية
    return JSON.parse(text);
})
    .then(data => {

        const list = document.getElementById("flavorsList");
        if(!list) return;

        let html = `
        <table>
            <tr>
                <th>ID</th>
                <th>الاسم</th>
                <th>السعر</th>
                <th>المخزون</th>
                <th>الإجراء</th>
            </tr>
        `;

        data.forEach(f => {
    html += `
    <tr>
        <td>${f.flavor_id}</td>
        <td>${esc(f.flavor_name)}</td>
        <td>${esc(f.price)}</td>
        <td>${esc(f.stock_quantity)}</td>
        <td>
            <button 
                onclick="openFlavorModal(
                    ${f.flavor_id},
                    '${jsAttr(f.flavor_name)}',
                    ${Number(f.price)||0},
                    ${Number(f.stock_quantity)||0}
                )">
                Edit
            </button>

            <button onclick="deleteFlavor(${f.flavor_id})">
                Delete
            </button>
        </td>
    </tr>
    `;
});

        html += `</table>`;
        list.innerHTML = html;
    })
    .finally(() => {
        flavorLoading = false;
    });
}


// =========================
//  حفظ الفلايفر
// =========================
document.getElementById("flavorForm").onsubmit = function(e){
    e.preventDefault();

    let formData = new FormData(this);

    fetch("flavors/save_flavor.php", {
        method:"POST",
        body:formData
    })
    .then(res => res.json())
    .then(data => {
        if(data.success){
            alert(data.message || "تم حفظ النكهة بنجاح");
            let product_id = document.getElementById("flavor_product_id").value;
            loadFlavors(product_id);
            closeFlavorModal();
        } else {
            alert(data.message);
        }
    });
}


// =========================
//  حذف flavor
// =========================
function deleteFlavor(id){

    if(confirm(t('confirm_delete_product'))){

        let formData = new FormData();
        formData.append("flavor_id",id);

        fetch("flavors/delete_flavor.php", {
            method:"POST",
            body:formData
        })
        .then(res=>res.json())
        .then(data=>{
            if(data.success){
                let product_id = document.getElementById("flavor_product_id").value;
                loadFlavors(product_id);
            }
        })
    }
}


// =========================
// فتح / تعديل flavor
// =========================
function openFlavorModal(id='', name='', price='', stock=''){

    const set = (id, val) => {
        const el = document.getElementById(id);
        if(el) el.value = val ?? '';
    };

    set('flavor_id', id);
    set('flavor_name', name);
    set('flavor_price', price);
    set('flavor_stock_quantity', stock);

    document.getElementById('flavorModalTitle').innerText =
        id ? 'تعديل نكهة' : 'إضافة نكهة';

    openModal('flavorModal');
}


// =========================
//  إغلاق flavor modal
// =========================
function closeFlavorModal(){ 
    closeModal('flavorModal');

    document.getElementById("flavorsList").innerHTML = '';
    document.getElementById("flavorDropdownContainer").innerHTML = '';
}


// =========================
//  فتح modal عام
// =========================
function openModal(modalId){
    let modal = document.getElementById(modalId);
    modal.classList.add('show');
    modal.style.display = 'flex';
}


// =========================
//  قفل modal عام
// =========================
function closeModal(modalId){
    let modal = document.getElementById(modalId);
    modal.classList.remove('show');

    setTimeout(() => {
        modal.style.display = 'none';
    }, 300);
}
function t(key, _unusedNamespace){
    return trans[LANG]?.[key] ?? key;
}

// تأمين النصوص اللي بتتحط جوّه innerHTML
function esc(value){
    return String(value ?? '').replace(/[&<>"']/g, c => ({
        '&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#39;'
    }[c]));
}

// تأمين القيم اللي بتتحط جوّه onclick="..." عشان ما يكسروش الـ string أو يعملوا XSS
function jsAttr(value){
    return String(value ?? '')
        .replace(/\\/g, '\\\\')
        .replace(/'/g, "\\'")
        .replace(/"/g, '&quot;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/\r?\n/g, ' ');
}

// نفس منطق product_image_src في helpers.php
function imageSrc(image){
    const value = String(image ?? '').trim();
    if (value === '') return 'images/default.png';
    if (value.includes('/')) return value;
    return 'images/' + encodeURIComponent(value);
}
function exportExcel(){
    let from = document.getElementById("from_date").value;
    let to = document.getElementById("to_date").value;

    window.open(`export_orders.php?from=${from}&to=${to}`);
}

function exportPDF(){
    let from = document.getElementById("from_date").value;
    let to = document.getElementById("to_date").value;

    window.open(`export_orders_pdf.php?from=${from}&to=${to}`);
}
document.addEventListener('click', function(e){
    const btn = e.target.closest('.edit-flavor');
    if(!btn) return;

    openFlavorModal(
        btn.dataset.id,
        btn.dataset.name,
        btn.dataset.price,
        btn.dataset.stock
    );
});