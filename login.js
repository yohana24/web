// Auth page interactions: sign in / sign up / guest + tab-session binding.
const signinBtns = Array.from(document.querySelectorAll('.signinBtn'));
const signupBtns = Array.from(document.querySelectorAll('.signupBtn'));
const guestBtns  = Array.from(document.querySelectorAll('.guestBtn'));
const tabBtns    = Array.from(document.querySelectorAll('.auth-tab'));
const body = document.body;

function getTabInstance() {
    let v = sessionStorage.getItem('cafe_session_instance');
    if (!v) {
        v = (window.crypto && crypto.randomUUID)
            ? crypto.randomUUID()
            : String(Date.now()) + Math.random().toString(16).slice(2);
        sessionStorage.setItem('cafe_session_instance', v);
    }
    return v;
}

function freshTabSid() {
    const sid = (window.crypto && crypto.randomUUID)
        ? crypto.randomUUID().replace(/-/g, '').slice(0, 32)
        : ('tab' + Date.now().toString(16) + Math.random().toString(16).slice(2)).slice(0, 32);
    sessionStorage.setItem('cafe_tab_sid', sid);
    window.CAFE_SID = sid;
    return sid;
}

function setActiveTab(tabName) {
    tabBtns.forEach(btn => {
        const active = btn.dataset.tab === tabName;
        btn.classList.toggle('active', active);
        btn.setAttribute('aria-pressed', active ? 'true' : 'false');
    });
}

function showSignin() {
    body.classList.remove('slide');
    body.classList.remove('slide-guest');
    setActiveTab('signin');
}
function showSignup() {
    body.classList.add('slide');
    body.classList.remove('slide-guest');
    setActiveTab('signup');
}
function showGuest() {
    body.classList.add('slide-guest');
    body.classList.remove('slide');
    setActiveTab('guest');
}

signinBtns.forEach(btn => btn.addEventListener('click', showSignin));
signupBtns.forEach(btn => btn.addEventListener('click', showSignup));
guestBtns.forEach(btn => btn.addEventListener('click', showGuest));

// ===== Sign up =====
const signupForm = document.querySelector('#signupForm');
if (signupForm) {
    signupForm.onsubmit = function (e) {
        e.preventDefault();
        const formData = new FormData(signupForm);
        formData.append('session_instance', getTabInstance());
        const newSid = freshTabSid();
        formData.append('new_sid', newSid);
        formData.append('sid', newSid);

        fetch('register.php?sid=' + encodeURIComponent(newSid), { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    if (data.role === 'staff') {
                        window.location.href = 'staff_orders.php?sid=' + encodeURIComponent(newSid);
                    } else {
                        window.location.href = 'home.php?sid=' + encodeURIComponent(newSid);
                    }
                } else {
                    const el = document.querySelector('#signupError');
                    if (el) el.textContent = data.message || 'Sign up failed';
                }
            })
            .catch(err => {
                console.error(err);
                const el = document.querySelector('#signupError');
                if (el) el.textContent = 'Network error. Please try again.';
            });
    };
}

// ===== Sign in =====
const loginForm = document.querySelector('#loginForm');
if (loginForm) {
    loginForm.onsubmit = function (e) {
        e.preventDefault();
        const formData = new FormData(loginForm);
        formData.append('session_instance', getTabInstance());
        const newSid = freshTabSid();
        formData.append('new_sid', newSid);
        formData.append('sid', newSid);

        fetch('login.php?sid=' + encodeURIComponent(newSid), { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    const tableId = sessionStorage.getItem('table_id');
                    if (tableId) {
                        // optional: keep silent or show a small notice
                        // alert("You are at Table #" + tableId);
                    }

                    if (data.role === 'admin') {
                        window.location.href = 'admin_dashboard.php?sid=' + encodeURIComponent(newSid);
                    } else if (data.role === 'staff') {
                        window.location.href = 'staff_orders.php?sid=' + encodeURIComponent(newSid);
                    } else {
                        window.location.href = 'home.php?sid=' + encodeURIComponent(newSid);
                    }
                } else {
                    const el = document.querySelector('#loginError');
                    if (el) el.textContent = data.message || 'Login failed';
                    else alert(data.message || 'Login failed');
                }
            })
            .catch(err => {
                console.error(err);
                const el = document.querySelector('#loginError');
                if (el) el.textContent = 'Network error. Please try again.';
            });
    };
}

// ===== Guest login =====
const guestForm = document.querySelector('#guestForm');
if (guestForm) {
    guestForm.onsubmit = function (e) {
        e.preventDefault();
        const formData = new FormData(guestForm);
        formData.append('session_instance', getTabInstance());
        const newSid = freshTabSid();
        formData.append('new_sid', newSid);
        formData.append('sid', newSid);

        fetch('login.php?sid=' + encodeURIComponent(newSid), { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    window.location.href = 'home.php?sid=' + encodeURIComponent(newSid);
                } else {
                    const el = document.querySelector('#guestError');
                    if (el) el.textContent = data.message || 'Guest login failed';
                }
            })
            .catch(err => {
                console.error(err);
                const el = document.querySelector('#guestError');
                if (el) el.textContent = 'Network error. Please try again.';
            });
    };
}

// ===== Institute / department toggle (signup) =====
const institute = document.getElementById('institute');
const dept = document.getElementById('department');
const deptGroup = document.getElementById('departmentGroup');

function syncDepartmentVisibility() {
    if (!institute || !dept || !deptGroup) return;
    if (institute.value === 'engineering') {
        deptGroup.style.display = 'block';
        dept.style.display = 'block';
    } else {
        deptGroup.style.display = 'none';
        dept.style.display = 'none';
        dept.value = '';
    }
}

if (institute && dept && deptGroup) {
    institute.addEventListener('change', syncDepartmentVisibility);
    window.addEventListener('load', syncDepartmentVisibility);
    // run once now as well
    syncDepartmentVisibility();
}
