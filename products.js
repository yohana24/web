// ===== Helpers =====
function esc(value){
    return String(value ?? '').replace(/[&<>"']/g, c => ({
        '&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#39;'
    }[c]));
}

const CART_KEY = 'cafeteria_cart_' + (window.CAFE_USER_ID || 'guest');
const LAST_ORDER_KEY = 'cafeteria_last_order';

// ===== Cart persistence (survives refresh) =====
function loadCart(){
    try {
        const raw = localStorage.getItem(CART_KEY);
        const data = JSON.parse(raw || '[]');
        return Array.isArray(data) ? data : [];
    } catch (e) {
        return [];
    }
}

function saveCart(){
    try {
        localStorage.setItem(CART_KEY, JSON.stringify(cart));
    } catch (e) { /* storage may be disabled */ }
}

let cart = loadCart();

// ===== Elements =====
const searchInput = document.querySelector(".search_input");
const cartCountEl = document.getElementById("cartCount");
const cartItemsEl = document.getElementById("cartItems");
const totalPriceEl = document.getElementById("totalPrice");
const cartPopup = document.getElementById("cartPopup");
const cartOverlay = document.getElementById("cartOverlay");
const cartEmptyEl = document.getElementById("cartEmpty");
const tableSelect = document.getElementById("tableSelect");

// ===== Search =====
if (searchInput) {
    const cards = document.querySelectorAll(".card-container");
    searchInput.addEventListener("input", () => {
        const value = searchInput.value.toLowerCase();
        cards.forEach(card => {
            const name = (card.dataset.name || '').toLowerCase();
            card.style.display = name.includes(value) ? "" : "none";
        });
    });
}

// ===== Cart =====
function addToCart(product_id, name, price, quantity = 1, flavor = "", flavor_id = 0) {
    let existing = cart.find(item => item.product_id == product_id && item.flavor_id == flavor_id);
    if (existing) {
        existing.quantity += quantity;
    } else {
        cart.push({
            product_id,
            name,
            price: parseFloat(price) || 0,
            quantity,
            flavor,
            flavor_id,
            note: ""
        });
    }
    renderCart();
}

function renderCart() {
    if (!cartItemsEl || !totalPriceEl || !cartCountEl) return;

    cartItemsEl.innerHTML = "";
    let total = 0, count = 0;

    cart.forEach((item, index) => {
        const price = parseFloat(item.price) || 0;
        const quantity = parseInt(item.quantity) || 0;
        total += price * quantity;
        count += quantity;

        const li = document.createElement("li");
        li.className = "cart-item";
        li.innerHTML = `
            <div class="cart-item-main">
                <span class="cart-item-name">${esc(item.name)}${item.flavor ? " · " + esc(item.flavor) : ""}</span>
                <span class="cart-item-price">${(price * quantity).toFixed(2)} EGP</span>
            </div>

            <div class="cart-item-controls">
                <div class="quantity-control">
                    <button type="button" class="qty-btn" onclick="decreaseQty(${index})" aria-label="Decrease">−</button>
                    <span class="qty-number">${quantity}</span>
                    <button type="button" class="qty-btn" onclick="increaseQty(${index})" aria-label="Increase">+</button>
                </div>

                <input type="text" class="note-input" placeholder="Special note"
                       value="${esc(item.note || "")}"
                       oninput="updateNote(${index},this.value)">

                <button type="button" class="remove-btn" onclick="removeItem(${index})" aria-label="Remove">
                    <i class="ri-delete-bin-6-line"></i>
                </button>
            </div>
        `;
        cartItemsEl.appendChild(li);
    });

    totalPriceEl.textContent = total.toFixed(2);
    cartCountEl.textContent = count;

    if (cartEmptyEl) {
        cartEmptyEl.style.display = cart.length === 0 ? "block" : "none";
    }

    saveCart();
}

function updateNote(index, value) {
    if (!cart[index]) return;
    cart[index].note = value;
    saveCart();
}

function increaseQty(index) {
    if (!cart[index]) return;
    cart[index].quantity++;
    renderCart();
}

function decreaseQty(index) {
    if (!cart[index]) return;
    if (cart[index].quantity > 1) cart[index].quantity--;
    else cart.splice(index, 1);
    renderCart();
}

function removeItem(index) {
    cart.splice(index, 1);
    renderCart();
}

function clearCart() {
    cart = [];
    try { localStorage.removeItem(CART_KEY); } catch (e) {}
    renderCart();
}

// ===== Cart drawer =====
function toggleCart() {
    if (!cartPopup) return;
    const isOpen = cartPopup.classList.toggle("open");
    if (cartOverlay) cartOverlay.classList.toggle("open", isOpen);
    document.body.classList.toggle("cart-open", isOpen);
}

function closeCart() {
    if (cartPopup) cartPopup.classList.remove("open");
    if (cartOverlay) cartOverlay.classList.remove("open");
    document.body.classList.remove("cart-open");
}

// ===== Place order =====
let orderSubmitting = false;

function confirmOrder(takeaway = false) {
    if (cart.length === 0) {
        alert("Your cart is empty!");
        return;
    }
    if (orderSubmitting) return;

    const tableId = takeaway
        ? 0
        : Number((tableSelect && tableSelect.value) || window.CAFE_TABLE_ID || 0);

    if (!takeaway && !tableId) {
        alert("Please choose a table or use Takeaway.");
        return;
    }

    const tableBtn = document.getElementById("confirmTableBtn");
    const takeawayBtn = document.getElementById("confirmTakeawayBtn");
    const originalTableText = tableBtn ? tableBtn.textContent : "";
    const originalTakeawayText = takeawayBtn ? takeawayBtn.textContent : "";

    orderSubmitting = true;
    if (tableBtn) { tableBtn.disabled = true; tableBtn.textContent = "Placing..."; }
    if (takeawayBtn) { takeawayBtn.disabled = true; }

    fetch("save_order.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
            cart: cart,
            takeaway: takeaway,
            table_id: tableId
        })
    })
    .then(async res => {
        let data;
        try { data = await res.json(); }
        catch (e) { data = { success: false, message: "Server error" }; }
        return data;
    })
    .then(data => {
        if (data.success) {
            try {
                localStorage.setItem(LAST_ORDER_KEY, JSON.stringify({
                    order_number: data.order_number,
                    at: Date.now()
                }));
            } catch (e) {}

            clearCart();
            closeCart();

            // Redirect so the saved order is visible immediately and after refresh.
            const target = "my_orders.php?placed=" + encodeURIComponent(data.order_number);
            window.location.href = (window.cafeUrl ? window.cafeUrl(target) : target);
            return;
        }

        alert("Error placing order: " + (data.message || "Unknown error"));
        orderSubmitting = false;
        if (tableBtn) { tableBtn.disabled = false; tableBtn.textContent = originalTableText; }
        if (takeawayBtn) { takeawayBtn.disabled = false; takeawayBtn.textContent = originalTakeawayText; }
    })
    .catch(() => {
        alert("Server Error!");
        orderSubmitting = false;
        if (tableBtn) { tableBtn.disabled = false; tableBtn.textContent = originalTableText; }
        if (takeawayBtn) { takeawayBtn.disabled = false; takeawayBtn.textContent = originalTakeawayText; }
    });
}

// ===== Add to cart buttons =====
document.addEventListener("click", function(e){
    const button = e.target.closest(".add-to-cart");
    if (!button || button.disabled) return;

    const text = button.querySelector("span");
    const card = button.closest(".card-container");
    const selectFlavor = card ? card.querySelector(".flavor-select") : null;

    let flavor = "";
    let flavorId = 0;
    let price = button.dataset.price;

    if (selectFlavor && selectFlavor.value) {
        const option = selectFlavor.selectedOptions[0];
        flavor = option.dataset.name;
        flavorId = Number(selectFlavor.value) || 0;
        price = option.dataset.price || price;
    }

    addToCart(button.dataset.id, button.dataset.name, price, 1, flavor, flavorId);

    button.classList.add("clicked");
    if (text) text.textContent = "Added";

    setTimeout(() => {
        button.classList.remove("clicked");
        if (text) text.textContent = "Add To Cart";
    }, 900);
});

// ===== Flavor image + price =====
function changeFlavorImage(img, newSrc){
    if (!img) return;
    img.classList.add("flavor-change");
    setTimeout(() => {
        img.src = newSrc;
        img.classList.remove("flavor-change");
        img.classList.add("flavor-show");
        setTimeout(() => { img.classList.remove("flavor-show"); }, 300);
    }, 150);
}

document.querySelectorAll(".flavor-select").forEach(select => {
    select.addEventListener("change", function() {
        const card = this.closest(".card-container");
        if (!card) return;

        const img = card.querySelector("img");
        const title = card.querySelector("h2");
        const priceEl = card.querySelector(".price-value");
        const selectedOption = this.selectedOptions[0];

        if (selectedOption.value) {
            changeFlavorImage(img, selectedOption.dataset.image);
            if (priceEl) priceEl.textContent = (Number(selectedOption.dataset.price) || 0).toFixed(2);
            if (title) title.textContent = title.dataset.originalName + " · " + selectedOption.dataset.name;
        } else {
            changeFlavorImage(img, card.dataset.defaultImage);
            if (priceEl) priceEl.textContent = (Number(card.dataset.defaultPrice) || 0).toFixed(2);
            if (title) title.textContent = title.dataset.originalName;
        }
    });
});

// ===== Navbar toggle =====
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

// ===== Last order banner =====
(function showLastOrderBanner(){
    const banner = document.getElementById("lastOrderBanner");
    if (!banner) return;

    let last;
    try { last = JSON.parse(localStorage.getItem(LAST_ORDER_KEY) || 'null'); }
    catch (e) { last = null; }

    if (!last || !last.order_number) return;

    // Show for 5 seconds after the order.
    if (Date.now() - Number(last.at || 0) > 5 * 1000) {
        try { localStorage.removeItem(LAST_ORDER_KEY); } catch (e) {}
        return;
    }

    banner.innerHTML = `
        <span><i class="ri-checkbox-circle-fill"></i> Last order <strong>${esc(last.order_number)}</strong> was placed.</span>
        <a href="my_orders.php">View my orders</a>
        <button type="button" aria-label="Dismiss" onclick="this.parentElement.hidden=true">×</button>
    `;
    banner.hidden = false;

    // Auto hide after 5 seconds
    setTimeout(() => {
        banner.hidden = true;
        try { localStorage.removeItem(LAST_ORDER_KEY); } catch (e) {}
    }, 5000);
})();

// ===== Initial render =====
renderCart();

// ===== Product Rating System =====
(function initRatings(){
    const userStars = document.querySelectorAll('.user-stars');
    const userRatingMsg = {};

    userStars.forEach(container => {
        const productId = container.dataset.productId;
        const currentRating = parseFloat(container.dataset.currentRating) || 0;
        const stars = container.querySelectorAll('.user-star');
        const msg = document.getElementById('rating-msg-' + productId);

        // Set initial visual state
        updateUserStarDisplay(stars, currentRating);

        stars.forEach(star => {
            star.addEventListener('click', function(){
                const rating = parseInt(this.dataset.rating);
                submitRating(productId, rating, stars, msg);
            });
            star.addEventListener('mouseenter', function(){
                const hoverRating = parseInt(this.dataset.rating);
                updateUserStarDisplay(stars, hoverRating);
            });
            star.addEventListener('mouseleave', function(){
                updateUserStarDisplay(stars, currentRating);
            });
        });
    });

    function updateUserStarDisplay(stars, rating){
        stars.forEach(star => {
            const s = parseInt(star.dataset.rating);
            if (s <= Math.ceil(rating) && rating > 0) {
                star.classList.remove('ri-star-line');
                star.classList.add('ri-star-fill', 'star-filled');
                star.style.color = '#b5522f';
            } else {
                star.classList.remove('ri-star-fill', 'star-filled');
                star.classList.add('ri-star-line');
                star.style.color = '';
            }
        });
    }

    async function submitRating(productId, rating, stars, msg){
        try {
            const res = await fetch('rate_product.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ product_id: productId, rating: rating })
            });
            const data = await res.json();

            if (data.success){
                const container = document.querySelector('.user-stars[data-product-id="' + productId + '"]');
                if (container) container.dataset.currentRating = rating;
                updateUserStarDisplay(stars, rating);
                if (msg) {
                    msg.textContent = 'Thank you for your rating!';
                    msg.style.color = '#3f5d45';
                }
                // Refresh average stars
                location.reload();
            } else {
                if (msg) {
                    msg.textContent = data.message || 'Could not save rating';
                    msg.style.color = '#b33a3a';
                }
            }
        } catch (e){
            console.error('Rating error:', e);
            if (msg) {
                msg.textContent = 'Server error';
                msg.style.color = '#b33a3a';
            }
        }
    }
})();
