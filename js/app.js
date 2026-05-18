// ============================================================
// TabangTa — Main JavaScript (FIXED)
// File: js/app.js
// Fixed: Modal only closes with X button, not when clicking outside
// ============================================================

// ── State ────────────────────────────────────────────────────
const State = {
    user: null,          // { id, username, name, role, barangay }
    posts: [],
    categories: [],
    currentView: 'feed', // 'feed' | 'activity' | 'messages' | 'profile' | 'admin'
    activeFilter: { search: '', category: '', type: '' },
    msgPartner: null,    // { id, name } for open conversation
};

// ── DOM helpers ──────────────────────────────────────────────
const $ = (sel, ctx = document) => ctx.querySelector(sel);
const $$ = (sel, ctx = document) => [...ctx.querySelectorAll(sel)];

function show(el) { if (el) el.classList.remove('hidden'); }
function hide(el) { if (el) el.classList.add('hidden'); }

// ── AJAX helper ──────────────────────────────────────────────
async function ajax(url, data = null, method = 'GET') {
    const opts = { method, headers: {} };

    if (data) {
        opts.method = 'POST';
        opts.body = new URLSearchParams(data);
        opts.headers['Content-Type'] = 'application/x-www-form-urlencoded';
    }

    const res = await fetch(url, opts);

    const text = await res.text();
    console.log("RAW RESPONSE:", text);

    try {
        return JSON.parse(text);
    } catch (e) {
        console.error("Invalid JSON from server:", text);
        throw e;
    }
}

// ── SweetAlert helpers ───────────────────────────────────────
function swAlert(icon, title, text) {
    return Swal.fire({ icon, title, text, confirmButtonText: 'OK' });
}

function swAuthPrompt() {
    return Swal.fire({
        icon: 'info',
        title: 'Join the Community',
        text: 'You need an account to interact with neighbors and offer help.',
        showDenyButton: true,
        showCancelButton: true,
        confirmButtonText: 'Login',
        denyButtonText: 'Register',
        cancelButtonText: 'Cancel',
        confirmButtonColor: '#3aafa9',
        denyButtonColor: '#f97316',
    }).then(result => {
        if (result.isConfirmed) openAuthModal('login');
        if (result.isDenied)   openAuthModal('register');
    });
}

function swConfirm(title, text, confirmText = 'Yes, proceed') {
    return Swal.fire({
        icon: 'warning',
        title,
        text,
        showCancelButton: true,
        confirmButtonText: confirmText,
        cancelButtonText: 'Cancel',
        confirmButtonColor: '#ef4444',
    });
}

// ── Auth Modal (FIXED - No outside click closing) ───────────
function openAuthModal(tab = 'login') {
    const existing = $('#authModal');
    if (existing) existing.remove();

    const modal = document.createElement('div');
    modal.id = 'authModal';
    modal.className = 'modal-overlay';
    modal.innerHTML = `
        <div class="modal" role="dialog" aria-modal="true">
            <div class="modal-header">
                <div>
                    <div class="modal-title">🤝 TabangTa</div>
                    <div class="modal-subtitle">Connect with your community</div>
                </div>
                <button class="modal-close" id="closeAuthModal" aria-label="Close">✕</button>
            </div>
            <div class="modal-body">
                <div class="auth-tabs">
                    <button class="auth-tab ${tab==='login'?'active':''}" data-tab="login">Login</button>
                    <button class="auth-tab ${tab==='register'?'active':''}" data-tab="register">Register</button>
                </div>

                <!-- Login Form -->
                <div id="loginForm" class="${tab==='register'?'hidden':''}">
                    <div class="form-group">
                        <label class="form-label">Email or Username</label>
                        <input type="text" class="form-control" id="loginIdentifier" placeholder="yourname or email@example.com">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Password</label>
                        <input type="password" class="form-control" id="loginPassword" placeholder="••••••••">
                    </div>
                    <button class="btn btn-primary" style="width:100%;margin-top:4px;" id="doLogin">Login</button>
                    <p class="text-sm text-muted" style="text-align:center;margin-top:12px;">
                        <a href="#" id="forgotPassLink">Forgot password?</a>
                    </p>
                </div>

                <!-- Register Form -->
                <div id="registerForm" class="${tab==='login'?'hidden':''}">
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Full Name *</label>
                            <input type="text" class="form-control" id="regName" placeholder="Juan dela Cruz">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Username *</label>
                            <input type="text" class="form-control" id="regUsername" placeholder="juandc">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Email *</label>
                        <input type="email" class="form-control" id="regEmail" placeholder="juan@email.com">
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Contact Number *</label>
                            <input type="tel" class="form-control" id="regContact" placeholder="09XXXXXXXXX">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Barangay *</label>
                            <input type="text" class="form-control" id="regBarangay" placeholder="Brgy. Name">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Password *</label>
                            <input type="password" class="form-control" id="regPassword" placeholder="Min. 8 chars">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Confirm Password *</label>
                            <input type="password" class="form-control" id="regConfirm" placeholder="Repeat password">
                        </div>
                    </div>
                    <button class="btn btn-accent" style="width:100%;margin-top:4px;" id="doRegister">Create Account</button>
                </div>
            </div>
        </div>
    `;

    document.body.appendChild(modal);

    // Tab switch
    $$('.auth-tab', modal).forEach(btn => {
        btn.addEventListener('click', () => {
            $$('.auth-tab', modal).forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            if (btn.dataset.tab === 'login') {
                show($('#loginForm', modal));
                hide($('#registerForm', modal));
            } else {
                hide($('#loginForm', modal));
                show($('#registerForm', modal));
            }
        });
    });

    // FIXED: Close modal ONLY via X button - REMOVED outside click handler
    $('#closeAuthModal', modal).addEventListener('click', () => modal.remove());
    
    // Optional: Allow closing with Escape key (good UX - remove if you don't want this)
    const escHandler = (e) => {
        if (e.key === 'Escape') {
            modal.remove();
            document.removeEventListener('keydown', escHandler);
        }
    };
    document.addEventListener('keydown', escHandler);
    
    // Clean up escape listener when modal is removed
    const originalRemove = modal.remove;
    modal.remove = function() {
        document.removeEventListener('keydown', escHandler);
        originalRemove.call(this);
    };

    // Login submit
    $('#doLogin', modal).addEventListener('click', handleLogin);
    $('#loginPassword', modal).addEventListener('keydown', e => { if (e.key === 'Enter') handleLogin(); });

    // Register submit
    $('#doRegister', modal).addEventListener('click', handleRegister);

    // Forgot password
    $('#forgotPassLink', modal).addEventListener('click', async (e) => {
        e.preventDefault();

        const { value: email } = await Swal.fire({
            title: 'Forgot Password',
            input: 'email',
            inputLabel: 'Enter your email',
            inputPlaceholder: 'you@example.com',
            showCancelButton: true,
            confirmButtonText: 'Send Reset Link'
        });

        if (!email) return;

        const res = await ajax('php/auth.php', {
            action: 'forgot_password',
            email
        });

        if (res.success) {
            Swal.fire({
                icon: 'success',
                title: 'Check your email',
                text: 'Reset link has been generated'
            });

            console.log("RESET LINK:", res.link);
        } else {
            swAlert('error', 'Error', res.message);
        }
    });
}

async function handleLogin() {
    const identifier = $('#loginIdentifier').value.trim();
    const password   = $('#loginPassword').value;

    if (!identifier || !password) {
        return swAlert('warning', 'Missing Fields', 'Please enter your email/username and password.');
    }

    const btn = $('#doLogin');
    btn.disabled = true; btn.textContent = 'Logging in…';

    try {
        const res = await ajax('php/auth.php', { action: 'login', identifier, password });
        if (res.success) {
            State.user = { name: res.name, role: res.role, barangay: res.barangay };
            $('#authModal')?.remove();
            await Swal.fire({
                icon: 'success',
                title: 'Welcome Back!',
                text: 'You are now connected with your community.',
                timer: 1800,
                showConfirmButton: false,
            });
            location.reload();
        } else {
            swAlert('error', 'Login Failed', res.message);
        }
    } catch {
        swAlert('error', 'Error', 'Something went wrong. Please try again.');
    } finally {
        btn.disabled = false; btn.textContent = 'Login';
    }
}

async function handleRegister() {
    const data = {
        action:    'register',
        full_name: $('#regName').value.trim(),
        username:  $('#regUsername').value.trim(),
        email:     $('#regEmail').value.trim(),
        contact:   $('#regContact').value.trim(),
        barangay:  $('#regBarangay').value.trim(),
        password:  $('#regPassword').value,
        confirm:   $('#regConfirm').value,
    };

    const btn = $('#doRegister');
    btn.disabled = true; btn.textContent = 'Creating account…';

    try {
        const res = await ajax('php/auth.php', data);
        if (res.success) {
            $('#authModal')?.remove();
            await Swal.fire({
                icon: 'success',
                title: 'Account Created!',
                text: 'Welcome to TabangTa. Thank you for supporting Bayanihan. 🤝',
                timer: 2200,
                showConfirmButton: false,
            });
            location.reload();
        } else {
            swAlert('error', 'Registration Failed', res.message);
        }
    } catch {
        swAlert('error', 'Error', 'Something went wrong. Please try again.');
    } finally {
        btn.disabled = false; btn.textContent = 'Create Account';
    }
}

// ── Quick Log Post Modal ─────────────────────────────────────
async function openQuickLog() {
    if (!State.user) return swAuthPrompt();

    const catOptions = State.categories.map(c =>
        `<option value="${c.id}">${c.icon} ${c.name}</option>`
    ).join('');

    const { value: formValues } = await Swal.fire({
        title: '📝 Quick Log',
        html: `
            <div style="text-align:left">
                <div class="form-group">
                    <label class="form-label">I want to…</label>
                    <div style="display:flex;gap:8px;margin-bottom:12px">
                        <label style="flex:1;text-align:center;padding:10px;border:2px solid var(--border);border-radius:12px;cursor:pointer">
                            <input type="radio" name="qtype" value="need" style="margin-right:6px">
                            🙏 Ask for Help
                        </label>
                        <label style="flex:1;text-align:center;padding:10px;border:2px solid var(--border);border-radius:12px;cursor:pointer">
                            <input type="radio" name="qtype" value="offer" style="margin-right:6px">
                            🤝 Offer Help
                        </label>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Title *</label>
                    <input id="qTitle" class="form-control" placeholder="Brief title of your need or offer">
                </div>
                <div class="form-group">
                    <label class="form-label">Description *</label>
                    <textarea id="qDesc" class="form-control" rows="3" placeholder="Describe what you need or what you can offer..."></textarea>
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
                    <div class="form-group">
                        <label class="form-label">Category *</label>
                        <select id="qCat" class="form-control">${catOptions}</select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Urgency</label>
                        <select id="qUrgency" class="form-control">
                            <option value="low">🟢 Low</option>
                            <option value="medium" selected>🟡 Medium</option>
                            <option value="high">🟠 High</option>
                            <option value="emergency">🔴 Emergency</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Contact Option (optional)</label>
                    <input id="qContact" class="form-control" placeholder="e.g., 09XXXXXXXXX or 'Message me'">
                </div>
            </div>
        `,
        showCancelButton: true,
        confirmButtonText: 'Post to Community',
        cancelButtonText: 'Cancel',
        confirmButtonColor: '#f97316',
        width: '520px',
        preConfirm: () => {
            const type  = document.querySelector('input[name="qtype"]:checked')?.value;
            const title = document.getElementById('qTitle').value.trim();
            const desc  = document.getElementById('qDesc').value.trim();

            if (!type)  { Swal.showValidationMessage('Please select Need or Offer.'); return false; }
            if (!title) { Swal.showValidationMessage('Title is required.'); return false; }
            if (!desc)  { Swal.showValidationMessage('Description is required.'); return false; }

            return {
                type,
                title,
                description: desc,
                category_id: document.getElementById('qCat').value,
                urgency:     document.getElementById('qUrgency').value,
                contact_opt: document.getElementById('qContact').value.trim(),
            };
        },
    });

    if (formValues) {
        try {
            const res = await ajax('php/posts.php', { action: 'create', ...formValues });
            if (res.success) {
                await Swal.fire({
                    icon: 'success',
                    title: 'Posted!',
                    text: res.message,
                    timer: 1600,
                    showConfirmButton: false,
                });
                loadFeed();
            } else {
                swAlert('error', 'Error', res.message);
            }
        } catch {
            swAlert('error', 'Error', 'Failed to post. Please try again.');
        }
    }
}

// ── Logout ───────────────────────────────────────────────────
async function handleLogout() {
    const res = await swConfirm('Logout?', 'You will be signed out of TabangTa.', 'Yes, logout');
    if (res.isConfirmed) {
        await ajax('php/auth.php', { action: 'logout' });
        location.reload();
    }
}

// ── Feed ─────────────────────────────────────────────────────
async function loadFeed() {
    const feedEl = $('#feedList');
    if (!feedEl) return;

    feedEl.innerHTML = '<div class="spinner"></div>';

    const params = new URLSearchParams({
        action:   'fetch',
        search:   State.activeFilter.search,
        category: State.activeFilter.category,
        type:     State.activeFilter.type,
    });

    try {
        const res = await ajax(`php/posts.php?${params}`);
        feedEl.innerHTML = '';

        if (!res.posts || res.posts.length === 0) {
            feedEl.innerHTML = `
                <div class="empty-state">
                    <div class="icon">🏘️</div>
                    <h3>No posts yet</h3>
                    <p>Be the first to ask for help or offer assistance in your community!</p>
                </div>`;
            return;
        }

        res.posts.forEach(post => feedEl.appendChild(buildPostCard(post)));
    } catch {
        feedEl.innerHTML = '<div class="empty-state"><div class="icon">⚠️</div><h3>Failed to load feed</h3><p>Please refresh the page.</p></div>';
    }
}

function buildPostCard(post) {
    const card = document.createElement('div');
    card.className = 'post-card';
    card.dataset.postId = post.id;

    const isOwner   = State.user && (State.user.id == post.user_id);
    const isAdmin   = State.user && State.user.role === 'admin';
    const initials  = post.full_name.charAt(0).toUpperCase();
    const badgeCls  = post.type === 'need' ? 'badge-need' : 'badge-offer';
    const badgeText = post.type === 'need' ? '🙏 Need' : '🤝 Offer';

    const msgBtn    = `<button class="action-btn" title="Message" onclick="messageUser(${post.user_id},'${escHtml(post.full_name)}')">✉️</button>`;
    const shareBtn  = `<button class="action-btn" title="Share" onclick="sharePost(${post.id})">↗️</button>`;
    const reportBtn = `<button class="action-btn danger" title="Report/Delete" onclick="reportOrDelete(${post.id},${post.user_id})">⚠️</button>`;
    const resolveBtn = (isOwner || isAdmin) && post.status === 'active'
        ? `<button class="action-btn" title="Mark Resolved" onclick="resolvePost(${post.id})" style="color:#22c55e">✔️</button>` : '';
    const editBtn    = (isOwner || isAdmin)
        ? `<button class="action-btn" title="Edit" onclick="editPost(${post.id})">✏️</button>` : '';

    const flagIcon = post.is_flagged == 1 ? '<span title="Flagged" style="color:#ef4444">🚩</span>' : '';

    card.innerHTML = `
        <div class="post-card-header">
            <div class="avatar">${initials}</div>
            <div class="post-user-info">
                <div class="post-user-name">${escHtml(post.full_name)} ${post.is_verified == 1 ? '✅' : ''}</div>
                <div class="post-meta">
                    <span>${escHtml(post.barangay)}</span>·
                    <span>${post.time_ago}</span>
                    ${flagIcon}
                </div>
            </div>
            <span class="badge ${badgeCls}">${badgeText}</span>
        </div>
        <div class="post-title">${escHtml(post.title)}</div>
        <div class="post-desc">${escHtml(post.description)}</div>
        <div class="post-footer">
            <div class="post-tags">
                <span class="cat-tag" style="color:${post.category_color}">${post.category_icon} ${escHtml(post.category)}</span>
                <span class="urgency-dot urgency-${post.urgency}" title="Urgency: ${post.urgency}"></span>
                ${post.status === 'resolved' ? '<span class="badge badge-resolved">Resolved</span>' : ''}
            </div>
            <div class="post-actions">
                ${msgBtn}${shareBtn}${resolveBtn}${editBtn}${reportBtn}
            </div>
        </div>
    `;
    return card;
}

// ── Post Actions ─────────────────────────────────────────────
async function messageUser(userId, userName) {
    if (!State.user) return swAuthPrompt();
    State.msgPartner = { id: userId, name: userName };
    switchView('messages');
}

async function sharePost(postId) {
    if (!State.user) return swAuthPrompt();
    const url = `${location.origin}${location.pathname}?post=${postId}`;
    try {
        await navigator.clipboard.writeText(url);
        Swal.fire({ icon: 'success', title: 'Link Copied!', text: 'Post link copied to clipboard.', timer: 1400, showConfirmButton: false });
    } catch {
        swAlert('info', 'Share Post', `Copy this link: ${url}`);
    }
}

async function resolvePost(postId) {
    const res = await swConfirm('Mark as Resolved?', 'This will mark the request as fulfilled. You\'ll earn +10 Help Points! 🎉', 'Yes, Resolve');
    if (!res.isConfirmed) return;

    const result = await ajax('php/posts.php', { action: 'resolve', post_id: postId });
    if (result.success) {
        Swal.fire({ icon: 'success', title: 'Resolved!', text: result.message, timer: 1800, showConfirmButton: false });
        loadFeed();
    } else {
        swAlert('error', 'Error', result.message);
    }
}

async function reportOrDelete(postId, ownerId) {
    if (!State.user) return swAuthPrompt();

    const isOwner = State.user && (State.user.id == ownerId);
    const isAdmin = State.user && State.user.role === 'admin';

    if (isOwner || isAdmin) {
        const res = await swConfirm('Remove Post?', 'This action cannot be undone.', 'Delete');
        if (res.isConfirmed) {
            const result = await ajax('php/posts.php', { action: 'delete', post_id: postId });
            if (result.success) {
                Swal.fire({ icon: 'success', title: 'Removed', timer: 1200, showConfirmButton: false });
                loadFeed();
            }
        }
    } else {
        const res = await swConfirm('Report Post?', 'This post will be flagged for moderator review.', 'Yes, Report');
        if (res.isConfirmed) {
            const result = await ajax('php/posts.php', { action: 'report', post_id: postId, reason: 'Inappropriate content' });
            if (result.success) {
                Swal.fire({ icon: 'success', title: 'Reported', text: result.message, timer: 1600, showConfirmButton: false });
            }
        }
    }
}

async function editPost(postId) {
    const card    = document.querySelector(`[data-post-id="${postId}"]`);
    const title   = card?.querySelector('.post-title')?.textContent || '';
    const desc    = card?.querySelector('.post-desc')?.textContent  || '';

    const { value } = await Swal.fire({
        title: 'Edit Post',
        html: `
            <div style="text-align:left">
                <div class="form-group">
                    <label class="form-label">Title</label>
                    <input id="eTitle" class="form-control" value="${escHtml(title)}">
                </div>
                <div class="form-group">
                    <label class="form-label">Description</label>
                    <textarea id="eDesc" class="form-control" rows="3">${escHtml(desc)}</textarea>
                </div>
                <div class="form-group">
                    <label class="form-label">Urgency</label>
                    <select id="eUrgency" class="form-control">
                        <option value="low">🟢 Low</option>
                        <option value="medium">🟡 Medium</option>
                        <option value="high">🟠 High</option>
                        <option value="emergency">🔴 Emergency</option>
                    </select>
                </div>
            </div>
        `,
        showCancelButton: true,
        confirmButtonText: 'Save Changes',
        confirmButtonColor: '#3aafa9',
        preConfirm: () => ({
            title:   document.getElementById('eTitle').value.trim(),
            description: document.getElementById('eDesc').value.trim(),
            urgency: document.getElementById('eUrgency').value,
        }),
    });

    if (value) {
        const res = await ajax('php/posts.php', { action: 'update', post_id: postId, ...value });
        if (res.success) {
            Swal.fire({ icon: 'success', title: 'Updated!', timer: 1200, showConfirmButton: false });
            loadFeed();
        } else {
            swAlert('error', 'Error', res.message);
        }
    }
}

// ── Categories ───────────────────────────────────────────────
async function loadCategories() {
    try {
        const res = await ajax('php/admin.php?action=categories');
        if (res.success && res.categories.length > 0) {
            State.categories = res.categories;
        } else {
            throw new Error("Empty DB");
        }
    } catch (e) {
        State.categories = [
            { id: 1, name: 'Medicine', icon: '💊', slug: 'medicine' },
            { id: 2, name: 'Food/Water', icon: '🍱', slug: 'food-water' },
            { id: 3, name: 'Errands', icon: '🏃', slug: 'errands' },
            { id: 4, name: 'Others', icon: '📦', slug: 'others' }
        ];
    }
    renderFilterChips();
}

function renderFilterChips() {
    const container = $('#filterChips');
    if (!container) return;
    container.innerHTML = `
        <span class="chip active" data-filter="">All</span>
        <span class="chip" data-filter="need">🙏 Needs</span>
        <span class="chip" data-filter="offer">🤝 Offers</span>
    ` + State.categories.map(c =>
        `<span class="chip" data-cat="${c.slug || c.name.toLowerCase()}">${c.icon} ${c.name}</span>`
    ).join('');

    $$('.chip', container).forEach(chip => {
        chip.addEventListener('click', () => {
            $$('.chip', container).forEach(c => c.classList.remove('active'));
            chip.classList.add('active');
            if (chip.dataset.cat !== undefined) {
                State.activeFilter.category = chip.dataset.cat;
                State.activeFilter.type     = '';
            } else {
                State.activeFilter.type     = chip.dataset.filter;
                State.activeFilter.category = '';
            }
            loadFeed();
        });
    });
}

// ── Search ───────────────────────────────────────────────────
function initSearch() {
    const input = $('#searchInput');
    if (!input) return;
    let timer;
    input.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(() => {
            State.activeFilter.search = input.value.trim();
            loadFeed();
        }, 350);
    });
}

// ── View switcher ────────────────────────────────────────────
function switchView(view) {
    State.currentView = view;

    $$('.sidebar-item').forEach(i => i.classList.remove('active'));
    const activeItem = $(`.sidebar-item[data-view="${view}"]`);
    if (activeItem) activeItem.classList.add('active');

    $$('[data-panel]').forEach(p => hide(p));
    const panel = $(`[data-panel="${view}"]`);
    if (panel) show(panel);

    if (view === 'feed')     loadFeed();
    if (view === 'messages') loadMessages();
    if (view === 'activity') loadMyActivity();
    if (view === 'profile')  loadProfile();
    if (view === 'admin')    loadAdminDashboard();
}

// ── Messages ─────────────────────────────────────────────────
async function loadMessages() {
    const panel = $('[data-panel="messages"]');
    if (!panel) return;

    const res = await ajax('php/messages.php?action=inbox');
    if (!res.success) return;

    const convList = $('#convList', panel);
    convList.innerHTML = '';

    if (!res.conversations || res.conversations.length === 0) {
        convList.innerHTML = '<div style="padding:20px;text-align:center;color:var(--text-muted);font-size:13px">No conversations yet</div>';
    }

    res.conversations.forEach(conv => {
        const item = document.createElement('div');
        item.className = 'conv-item' + (conv.is_read == 0 ? ' unread' : '');
        item.innerHTML = `
            <div class="avatar" style="width:36px;height:36px;font-size:14px">${conv.partner_name.charAt(0)}</div>
            <div style="min-width:0;flex:1">
                <div style="font-weight:700;font-size:14px">${escHtml(conv.partner_name)}</div>
                <div class="preview">${escHtml(conv.body)}</div>
            </div>
        `;
        item.addEventListener('click', () => openConversation(conv.partner_id, conv.partner_name));
        convList.appendChild(item);
    });

    if (State.msgPartner) {
        openConversation(State.msgPartner.id, State.msgPartner.name);
        State.msgPartner = null;
    }
}

async function openConversation(partnerId, partnerName) {
    const panel = $('[data-panel="messages"]');
    if (!panel) return;

    const chatArea     = $('#chatArea', panel);
    const chatMessages = $('#chatMessages', panel);
    const chatTitle    = $('#chatTitle', panel);

    if (chatTitle) chatTitle.textContent = partnerName;
    chatArea.dataset.partnerId = partnerId;

    chatMessages.innerHTML = '<div class="spinner"></div>';

    const res = await ajax(`php/messages.php?action=conversation&partner_id=${partnerId}`);
    chatMessages.innerHTML = '';

    if (res.messages) {
        res.messages.forEach(msg => {
            const bubble = document.createElement('div');
            const isMine = msg.sender_id == (State.user?.id);
            bubble.className = 'message-bubble ' + (isMine ? 'sent' : 'received');
            bubble.textContent = msg.body;
            chatMessages.appendChild(bubble);
        });
        chatMessages.scrollTop = chatMessages.scrollHeight;
    }
}

async function sendMessage() {
    const panel     = $('[data-panel="messages"]');
    const chatArea  = $('#chatArea', panel);
    const input     = $('#msgInput', panel);
    const partnerId = chatArea?.dataset.partnerId;
    const body      = input?.value.trim();

    if (!partnerId || !body) return;

    const res = await ajax('php/messages.php', {
        action: 'send', receiver_id: partnerId, body
    });

    if (res.success) {
        input.value = '';
        openConversation(partnerId, $('#chatTitle', panel)?.textContent);
    } else {
        swAlert('error', 'Error', res.message);
    }
}

// ── My Activity ──────────────────────────────────────────────
async function loadMyActivity() {
    const panel = $('[data-panel="activity"]');
    if (!panel) return;

    panel.innerHTML = '<div class="spinner"></div>';

    const res = await ajax('php/posts.php?action=fetch&mine=1');
    panel.innerHTML = '<h2 class="welcome-text" style="margin-bottom:16px">My Activity</h2>';
    if (res.posts && res.posts.length > 0) {
        res.posts.forEach(p => panel.appendChild(buildPostCard(p)));
    } else {
        panel.innerHTML += '<div class="empty-state"><div class="icon">📋</div><h3>No posts yet</h3><p>Start by posting a need or an offer!</p></div>';
    }
}

// ── Profile ──────────────────────────────────────────────────
async function loadProfile() {
    const panel = $('[data-panel="profile"]');
    if (!panel || !State.user) return;

    panel.innerHTML = `
        <div style="text-align:center;padding:32px 0">
            <div class="avatar" style="width:80px;height:80px;font-size:32px;margin:0 auto 14px">
                ${State.user.name.charAt(0)}
            </div>
            <h2 class="font-head" style="font-size:22px">${escHtml(State.user.name)}</h2>
            <p class="text-muted">${escHtml(State.user.barangay || 'Unknown Barangay')}</p>
            <span class="badge" style="margin-top:8px;background:var(--accent-light);color:var(--accent)">${State.user.role || 'member'}</span>
        </div>
        <hr style="border:none;border-top:1px solid var(--border);margin-bottom:20px">
        <button class="btn btn-outline" style="width:100%;margin-bottom:10px" onclick="swAlert('info','Settings','Settings panel coming soon!')">⚙️ Settings</button>
        <button class="btn btn-ghost" style="width:100%;color:#ef4444" onclick="handleLogout()">🚪 Logout</button>
    `;
}

// ── Admin Dashboard ──────────────────────────────────────────
async function loadAdminDashboard() {
    const panel = $('[data-panel="admin"]');
    if (!panel) return;

    panel.innerHTML = '<div class="spinner"></div>';

    const res = await ajax('php/admin.php?action=analytics');
    if (!res.success) {
        panel.innerHTML = '<div class="empty-state"><div class="icon">⚠️</div><h3>Failed to load analytics</h3></div>';
        return;
    }

    const { totals, users, top_cats, top_brgy, reports } = res;

    panel.innerHTML = `
        <h2 class="welcome-text" style="margin-bottom:20px">📊 Admin Overview</h2>
        <div class="stat-grid">
            <div class="stat-card"><div class="stat-number">${totals.total_posts || 0}</div><div class="stat-label">Total Posts</div></div>
            <div class="stat-card"><div class="stat-number">${totals.total_needs || 0}</div><div class="stat-label">Needs</div></div>
            <div class="stat-card"><div class="stat-number">${totals.total_offers || 0}</div><div class="stat-label">Offers</div></div>
            <div class="stat-card"><div class="stat-number">${totals.resolved || 0}</div><div class="stat-label">Resolved</div></div>
            <div class="stat-card"><div class="stat-number" style="color:var(--accent)">${totals.flagged || 0}</div><div class="stat-label">Flagged</div></div>
            <div class="stat-card"><div class="stat-number">${users.total || 0}</div><div class="stat-label">Members</div></div>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-top:8px">
            <div>
                <h3 style="font-family:var(--font-head);margin-bottom:12px">🏆 Top Categories</h3>
                ${(top_cats||[]).map(c => `
                    <div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid var(--border)">
                        <span>${c.icon} ${escHtml(c.name)}</span>
                        <strong>${c.count}</strong>
                    </div>
                `).join('')}
            </div>
            <div>
                <h3 style="font-family:var(--font-head);margin-bottom:12px">📍 Active Barangays</h3>
                ${(top_brgy||[]).map(b => `
                    <div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid var(--border)">
                        <span>${escHtml(b.barangay)}</span>
                        <strong>${b.count}</strong>
                    </div>
                `).join('')}
            </div>
        </div>

        ${reports && reports.length > 0 ? `
        <div style="margin-top:24px">
            <h3 style="font-family:var(--font-head);margin-bottom:12px;color:#ef4444">🚩 Pending Reports (${reports.length})</h3>
            ${reports.map(r => `
                <div style="background:var(--bg-card);border:1px solid #fca5a5;border-radius:10px;padding:12px 16px;margin-bottom:10px;display:flex;justify-content:space-between;align-items:center">
                    <div>
                        <strong>${escHtml(r.post_title||'Unknown Post')}</strong>
                        <div class="text-sm text-muted">Reported by ${escHtml(r.reporter)} · ${escHtml(r.reason)}</div>
                    </div>
                    <div style="display:flex;gap:6px">
                        <button class="btn btn-danger btn-sm" onclick="adminRemovePost(${r.post_id},${r.id})">Remove</button>
                        <button class="btn btn-ghost btn-sm" onclick="dismissReport(${r.id})">Dismiss</button>
                    </div>
                </div>
            `).join('')}
        </div>` : ''}
    `;
}

async function adminRemovePost(postId, reportId) {
    const res = await swConfirm('Remove Post?', 'This will remove the post and dismiss the report.', 'Remove');
    if (!res.isConfirmed) return;

    await ajax('php/admin.php', { action: 'remove_post', post_id: postId });
    await ajax('php/admin.php', { action: 'dismiss_report', report_id: reportId });
    Swal.fire({ icon: 'success', title: 'Post Removed', timer: 1200, showConfirmButton: false });
    loadAdminDashboard();
    loadFeed();
}

async function resetPassword(userId) {
    const res = await ajax('php/admin.php', {
        action: 'reset_password',
        user_id: userId
    });

    if (res.success) {
        Swal.fire({
            icon: 'success',
            title: 'Password Reset',
            text: 'Temporary password: ' + res.temp_password
        });
    } else {
        swAlert('error', 'Error', res.message);
    }
}

async function dismissReport(reportId) {
    await ajax('php/admin.php', { action: 'dismiss_report', report_id: reportId });
    Swal.fire({ icon: 'info', title: 'Dismissed', timer: 1000, showConfirmButton: false });
    loadAdminDashboard();
}

// ── Unread message badge ─────────────────────────────────────
async function refreshUnreadBadge() {
    if (!State.user) return;
    try {
        const res = await ajax('php/messages.php?action=unread_count');
        const badge = $('#msgBadge');
        if (badge) {
            if (res.count > 0) {
                badge.textContent = res.count;
                show(badge);
            } else {
                hide(badge);
            }
        }
    } catch { /* ignore */ }
}

// ── Utility ──────────────────────────────────────────────────
function escHtml(str) {
    if (!str) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

// ── Init ─────────────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
    const metaTag = document.getElementById('userMeta');
    if (metaTag) {
        try {
            const data = JSON.parse(metaTag.textContent);
            State.user = data.user;
            
            if (data.categories && data.categories.length > 0) {
                State.categories = data.categories;
            }
        } catch (e) {
            console.error("Error parsing userMeta", e);
        }
    }

    if (!State.categories || State.categories.length === 0) {
        loadCategories().then(() => {
             renderFilterChips();
             if (State.currentView === 'feed') loadFeed();
        });
    } else {
        renderFilterChips();
        if (State.currentView === 'feed') loadFeed();
    }

    initSearch();

    $$('.sidebar-item[data-view]').forEach(item => {
        item.addEventListener('click', () => switchView(item.dataset.view));
    });

    const fab = $('#fabBtn');
    if (fab) {
        fab.addEventListener('click', () => {
            if (State.user) openQuickLog();
            else swAuthPrompt();
        });
    }

    document.getElementById('guestLoginBtn')?.addEventListener('click',    () => openAuthModal('login'));
    document.getElementById('guestRegisterBtn')?.addEventListener('click', () => openAuthModal('register'));
    document.getElementById('heroLoginBtn')?.addEventListener('click',     () => openAuthModal('login'));
    document.getElementById('heroJoinBtn')?.addEventListener('click',      () => openAuthModal('register'));

    document.getElementById('logoutBtn')?.addEventListener('click', handleLogout);

    document.getElementById('sendMsgBtn')?.addEventListener('click', sendMessage);
    document.getElementById('msgInput')?.addEventListener('keydown', e => {
        if (e.key === 'Enter') sendMessage();
    });

    refreshUnreadBadge();
    setInterval(refreshUnreadBadge, 30000);

    setInterval(() => {
        if (State.currentView === 'feed') loadFeed();
    }, 60000);
});