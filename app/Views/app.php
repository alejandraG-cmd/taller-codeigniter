<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Gestión PQRS — CodeIgniter 4</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { background-color: #f4f6f9; }
        .sidebar { min-height: 100vh; background: #1e293b; color: #cbd5e1; }
        .sidebar .nav-link { color: #cbd5e1; border-radius: .5rem; margin-bottom: .25rem; }
        .sidebar .nav-link:hover, .sidebar .nav-link.active { background: #334155; color: #fff; }
        .login-wrapper { min-height: 100vh; display: flex; align-items: center; justify-content: center; background: linear-gradient(135deg, #0f172a, #1e3a8a); }
        .card-stat { border: none; border-radius: .75rem; box-shadow: 0 2px 8px rgba(0,0,0,.06); }
    </style>
</head>
<body>

<!-- VISTA LOGIN -->
<div id="loginView" class="login-wrapper d-none">
    <div class="card shadow-lg border-0" style="width: 100%; max-width: 420px; border-radius: 1rem;">
        <div class="card-body p-4 p-md-5">
            <div class="text-center mb-4">
                <div class="bg-primary text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 56px; height: 56px;">
                    <i class="bi bi-shield-lock fs-3"></i>
                </div>
                <h4 class="fw-bold mb-1">Sistema PQRS</h4>
                <p class="text-muted small">CodeIgniter 4 · Autenticación JWT & RBAC</p>
            </div>
            <div id="loginAlert"></div>
            <form id="loginForm">
                <div class="mb-3">
                    <label class="form-label">Usuario o Correo</label>
                    <input type="text" class="form-control" id="loginUsername" placeholder="admin" required>
                </div>
                <div class="mb-4">
                    <label class="form-label">Contraseña</label>
                    <input type="password" class="form-control" id="loginPassword" placeholder="••••••••" required>
                </div>
                <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                    <i class="bi bi-box-arrow-in-right me-1"></i> Iniciar Sesión
                </button>
            </form>
        </div>
    </div>
</div>

<!-- VISTA PRINCIPAL (APP) -->
<div id="appView" class="container-fluid d-none">
    <div class="row">
        <!-- Sidebar -->
        <aside class="col-md-3 col-lg-2 px-3 py-4 sidebar d-flex flex-column">
            <div class="d-flex align-items-center mb-4 px-2">
                <i class="bi bi-envelope-paper-fill text-primary fs-4 me-2"></i>
                <span class="fs-5 fw-bold text-white">PQRS System</span>
            </div>
            <ul class="nav flex-column mb-auto" id="sidebarMenu"></ul>
            <hr class="border-secondary">
            <div class="px-2">
                <div class="small text-secondary">Sesión activa</div>
                <div class="fw-semibold text-white mb-2" id="currentUserLabel">—</div>
                <button class="btn btn-outline-light btn-sm w-100" id="logoutBtn">
                    <i class="bi bi-box-arrow-left me-1"></i> Cerrar Sesión
                </button>
            </div>
        </aside>

        <!-- Contenido -->
        <main class="col-md-9 col-lg-10 p-4">
            <div id="globalAlert"></div>
            <div id="mainContent"></div>
        </main>
    </div>
</div>

<!-- MODAL REUTILIZABLE -->
<div class="modal fade" id="appModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="appModalTitle">Formulario</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="appModalBody"></div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
const API_BASE = window.location.origin + '/api';
let currentUser = null;
let userPermissions = [];
let catalogs = { pqrsTypes: [], pqrsStatuses: [], documentTypes: [], userStatuses: [] };
let appModal = null;

document.addEventListener('DOMContentLoaded', () => {
    appModal = new bootstrap.Modal(document.getElementById('appModal'));
    document.getElementById('loginForm').addEventListener('submit', handleLogin);
    document.getElementById('logoutBtn').addEventListener('click', logout);
    initSession();
});

function getToken() { return localStorage.getItem('pqrs_token'); }

async function apiFetch(endpoint, options = {}) {
    const headers = { 'Content-Type': 'application/json', ...(options.headers || {}) };
    const token = getToken();
    if (token) headers['Authorization'] = `Bearer ${token}`;

    const res = await fetch(`${API_BASE}${endpoint}`, { ...options, headers });
    const data = await res.json().catch(() => ({}));

    if (res.status === 401 && !endpoint.startsWith('/auth/login')) {
        logout();
        throw new Error(data.message || 'Sesión expirada.');
    }
    if (!res.ok) {
        throw new Error(data.message || `Error HTTP ${res.status}`);
    }
    return data;
}

function showAlert(targetId, message, type = 'success') {
    const el = document.getElementById(targetId);
    if (!el) return;
    el.innerHTML = `<div class="alert alert-${type} alert-dismissible fade show" role="alert">
        ${escapeHtml(message)}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>`;
}

function escapeHtml(str) {
    return String(str ?? '').replace(/[&<>"']/g, m => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
    }[m]));
}

async function handleLogin(e) {
    e.preventDefault();
    const username = document.getElementById('loginUsername').value.trim();
    const password = document.getElementById('loginPassword').value;
    try {
        const res = await apiFetch('/auth/login', {
            method: 'POST',
            body: JSON.stringify({ username, password })
        });
        localStorage.setItem('pqrs_token', res.token);
        await initSession();
    } catch (err) {
        showAlert('loginAlert', err.message, 'danger');
    }
}

function logout() {
    localStorage.removeItem('pqrs_token');
    currentUser = null;
    userPermissions = [];
    document.getElementById('appView').classList.add('d-none');
    document.getElementById('loginView').classList.remove('d-none');
}

async function initSession() {
    const token = getToken();
    if (!token) {
        logout();
        return;
    }
    try {
        const [meRes, permRes, ptRes, psRes, dtRes, usRes] = await Promise.all([
            apiFetch('/auth/me'),
            apiFetch('/auth/permissions'),
            apiFetch('/catalogs/pqrs-types'),
            apiFetch('/catalogs/pqrs-statuses'),
            apiFetch('/catalogs/document-types'),
            apiFetch('/catalogs/user-statuses'),
        ]);
        currentUser = meRes.user;
        userPermissions = permRes.data || [];
        catalogs = {
            pqrsTypes: ptRes.data || [],
            pqrsStatuses: psRes.data || [],
            documentTypes: dtRes.data || [],
            userStatuses: usRes.data || [],
        };

        document.getElementById('currentUserLabel').textContent = currentUser.username;
        document.getElementById('loginView').classList.add('d-none');
        document.getElementById('appView').classList.remove('d-none');
        renderSidebar();
        navigateTo('#dashboard');
    } catch (err) {
        logout();
    }
}

function hasPerm(route, action) {
    const mod = userPermissions.find(m => m.route === route);
    return mod ? mod.permissions.includes(action) : false;
}

function isAdmin() {
    return userPermissions.some(m => (m.roles || []).includes('admin'));
}

function renderSidebar() {
    const menu = document.getElementById('sidebarMenu');
    const items = [];

    userPermissions.forEach(m => {
        if (m.permissions.includes('view')) {
            items.push({ route: m.route, name: m.module_name, icon: m.icon || 'bi-circle' });
        }
    });

    if (isAdmin()) {
        if (!items.some(i => i.route === '#modules')) {
            items.push({ route: '#modules', name: 'Módulos', icon: 'bi-grid' });
        }
        if (!items.some(i => i.route === '#permissions')) {
            items.push({ route: '#permissions', name: 'Permisos y Asignación', icon: 'bi-key' });
        }
    }

    if (items.length === 0) {
        items.push({ route: '#pqrs', name: 'Mis PQRS', icon: 'bi-envelope-paper' });
    }

    menu.innerHTML = items.map(item => `
        <li class="nav-item">
            <a href="${item.route}" class="nav-link d-flex align-items-center" onclick="event.preventDefault(); navigateTo('${item.route}')">
                <i class="bi ${escapeHtml(item.icon)} me-2"></i> ${escapeHtml(item.name)}
            </a>
        </li>
    `).join('');
}

function navigateTo(route) {
    document.querySelectorAll('#sidebarMenu .nav-link').forEach(a => {
        a.classList.toggle('active', a.getAttribute('href') === route);
    });
    switch (route) {
        case '#dashboard': return renderDashboard();
        case '#pqrs': return renderPqrs();
        case '#user': return renderUsers();
        case '#role': return renderRoles();
        case '#modules': return renderModules();
        case '#permissions': return renderPermissions();
        default: return renderDashboard();
    }
}

async function renderDashboard() {
    const container = document.getElementById('mainContent');
    container.innerHTML = `<h3 class="fw-bold mb-4">Dashboard</h3><div class="text-muted">Cargando resumen...</div>`;
    try {
        const pqrsRes = await apiFetch('/pqrs');
        const list = pqrsRes.data || [];
        const radicadas = list.filter(p => Number(p.pqrs_status_id) === 1).length;
        const enProceso = list.filter(p => Number(p.pqrs_status_id) === 2).length;
        const resueltas = list.filter(p => Number(p.pqrs_status_id) === 3).length;

        container.innerHTML = `
            <h3 class="fw-bold mb-4">Bienvenido, ${escapeHtml(currentUser.username)}</h3>
            <div class="row g-3 mb-4">
                <div class="col-md-3"><div class="card card-stat p-3"><div class="text-muted small">Total PQRS</div><div class="fs-2 fw-bold text-primary">${list.length}</div></div></div>
                <div class="col-md-3"><div class="card card-stat p-3"><div class="text-muted small">Radicadas</div><div class="fs-2 fw-bold text-secondary">${radicadas}</div></div></div>
                <div class="col-md-3"><div class="card card-stat p-3"><div class="text-muted small">En Proceso</div><div class="fs-2 fw-bold text-warning">${enProceso}</div></div></div>
                <div class="col-md-3"><div class="card card-stat p-3"><div class="text-muted small">Resueltas</div><div class="fs-2 fw-bold text-success">${resueltas}</div></div></div>
            </div>
            <div class="card card-stat p-4">
                <h5 class="fw-semibold mb-3">Tus Módulos y Permisos</h5>
                <div class="row g-2">
                    ${userPermissions.map(m => `
                        <div class="col-md-4">
                            <div class="border rounded p-3 bg-white">
                                <div class="fw-bold mb-1"><i class="bi ${escapeHtml(m.icon)} me-1"></i> ${escapeHtml(m.module_name)}</div>
                                <div>${m.permissions.map(p => `<span class="badge bg-primary-subtle text-primary me-1">${escapeHtml(p)}</span>`).join('')}</div>
                            </div>
                        </div>
                    `).join('')}
                </div>
            </div>
        `;
    } catch (err) {
        showAlert('globalAlert', err.message, 'danger');
    }
}

async function renderPqrs() {
    const container = document.getElementById('mainContent');
    try {
        const res = await apiFetch('/pqrs');
        const list = res.data || [];
        const canCreate = hasPerm('#pqrs', 'create') || true;

        container.innerHTML = `
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h3 class="fw-bold mb-0">Gestión de PQRS</h3>
                ${canCreate ? `<button class="btn btn-primary" onclick="openCreatePqrsModal()"><i class="bi bi-plus-lg me-1"></i> Radicar PQRS</button>` : ''}
            </div>
            <div class="card card-stat">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr><th>Radicado</th><th>Tipo</th><th>Asunto</th><th>Usuario</th><th>Estado</th><th>Acciones</th></tr>
                        </thead>
                        <tbody>
                            ${list.map(p => `
                                <tr>
                                    <td class="fw-semibold">${escapeHtml(p.tracking_number)}</td>
                                    <td>${escapeHtml(p.type_name)}</td>
                                    <td>${escapeHtml(p.subject)}</td>
                                    <td>${escapeHtml(p.user_username)}</td>
                                    <td><span class="badge bg-${escapeHtml(p.status_color || 'secondary')}">${escapeHtml(p.status_name)}</span></td>
                                    <td>
                                        <button class="btn btn-sm btn-outline-primary" onclick="openPqrsDetail(${p.id})"><i class="bi bi-eye"></i> Detalle</button>
                                    </td>
                                </tr>
                            `).join('') || '<tr><td colspan="6" class="text-center py-4 text-muted">No hay PQRS registradas.</td></tr>'}
                        </tbody>
                    </table>
                </div>
            </div>
        `;
    } catch (err) {
        showAlert('globalAlert', err.message, 'danger');
    }
}

function openCreatePqrsModal() {
    document.getElementById('appModalTitle').textContent = 'Radicar Nueva PQRS';
    document.getElementById('appModalBody').innerHTML = `
        <form onsubmit="submitCreatePqrs(event)">
            <div class="mb-3">
                <label class="form-label">Tipo de Solicitud</label>
                <select class="form-select" id="pqrsTypeId" required>
                    ${catalogs.pqrsTypes.map(t => `<option value="${t.id}">${escapeHtml(t.name)}</option>`).join('')}
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label">Asunto</label>
                <input type="text" class="form-control" id="pqrsSubject" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Descripción</label>
                <textarea class="form-control" id="pqrsDescription" rows="4" required></textarea>
            </div>
            <button type="submit" class="btn btn-primary">Radicar</button>
        </form>
    `;
    appModal.show();
}

async function submitCreatePqrs(e) {
    e.preventDefault();
    try {
        await apiFetch('/pqrs', {
            method: 'POST',
            body: JSON.stringify({
                pqrs_type_id: Number(document.getElementById('pqrsTypeId').value),
                subject: document.getElementById('pqrsSubject').value,
                description: document.getElementById('pqrsDescription').value,
            })
        });
        appModal.hide();
        showAlert('globalAlert', 'PQRS radicada correctamente.');
        renderPqrs();
    } catch (err) {
        showAlert('globalAlert', err.message, 'danger');
    }
}

async function openPqrsDetail(id) {
    try {
        const res = await apiFetch(`/pqrs/${id}`);
        const p = res.data;
        document.getElementById('appModalTitle').textContent = `PQRS ${p.tracking_number}`;
        document.getElementById('appModalBody').innerHTML = `
            <div class="mb-3">
                <span class="badge bg-${escapeHtml(p.status_color || 'secondary')} me-2">${escapeHtml(p.status_name)}</span>
                <span class="badge bg-info text-dark">${escapeHtml(p.type_name)}</span>
            </div>
            <h5>${escapeHtml(p.subject)}</h5>
            <p class="text-muted">${escapeHtml(p.description)}</p>
            ${isAdmin() ? `
                <div class="border rounded p-3 mb-3 bg-light">
                    <label class="form-label fw-semibold">Cambiar Estado</label>
                    <div class="input-group">
                        <select class="form-select" id="detailStatusSelect">
                            ${catalogs.pqrsStatuses.map(s => `<option value="${s.id}" ${Number(s.id) === Number(p.pqrs_status_id) ? 'selected' : ''}>${escapeHtml(s.name)}</option>`).join('')}
                        </select>
                        <button class="btn btn-outline-primary" onclick="updatePqrsStatus(${p.id})">Actualizar</button>
                    </div>
                </div>
            ` : ''}
            <hr>
            <h6>Respuestas / Trazabilidad</h6>
            <div class="mb-3">
                ${(p.responses || []).map(r => `
                    <div class="border rounded p-2 mb-2">
                        <div class="small fw-bold">${escapeHtml(r.author_username)} <span class="text-muted fw-normal">${escapeHtml(r.created_at)}</span></div>
                        <div>${escapeHtml(r.message)}</div>
                    </div>
                `).join('') || '<div class="text-muted small">Sin respuestas aún.</div>'}
            </div>
            <form onsubmit="submitPqrsResponse(event, ${p.id})">
                <div class="input-group">
                    <input type="text" class="form-control" id="newResponseMsg" placeholder="Escribir respuesta..." required>
                    <button class="btn btn-primary" type="submit">Enviar</button>
                </div>
            </form>
        `;
        appModal.show();
    } catch (err) {
        showAlert('globalAlert', err.message, 'danger');
    }
}

async function updatePqrsStatus(id) {
    try {
        await apiFetch(`/pqrs/${id}/status`, {
            method: 'PUT',
            body: JSON.stringify({ pqrs_status_id: Number(document.getElementById('detailStatusSelect').value) })
        });
        appModal.hide();
        showAlert('globalAlert', 'Estado de PQRS actualizado.');
        renderPqrs();
    } catch (err) {
        showAlert('globalAlert', err.message, 'danger');
    }
}

async function submitPqrsResponse(e, id) {
    e.preventDefault();
    try {
        await apiFetch(`/pqrs/${id}/responses`, {
            method: 'POST',
            body: JSON.stringify({ message: document.getElementById('newResponseMsg').value })
        });
        openPqrsDetail(id);
    } catch (err) {
        showAlert('globalAlert', err.message, 'danger');
    }
}

async function renderUsers() {
    const container = document.getElementById('mainContent');
    try {
        const [usersRes, rolesRes] = await Promise.all([apiFetch('/users'), apiFetch('/roles')]);
        const users = usersRes.data || [];
        window._rolesCache = rolesRes.data || [];

        container.innerHTML = `
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h3 class="fw-bold mb-0">Usuarios</h3>
                ${hasPerm('#user', 'create') ? `<button class="btn btn-primary" onclick="openCreateUserModal()"><i class="bi bi-person-plus me-1"></i> Nuevo Usuario</button>` : ''}
            </div>
            <div class="card card-stat"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
                <thead class="table-light"><tr><th>ID</th><th>Username</th><th>Email</th><th>Nombre</th><th>Roles</th><th>Estado</th><th>Acciones</th></tr></thead>
                <tbody>
                    ${users.map(u => `
                        <tr>
                            <td>${u.id}</td>
                            <td class="fw-semibold">${escapeHtml(u.username)}</td>
                            <td>${escapeHtml(u.email)}</td>
                            <td>${escapeHtml(u.profile ? `${u.profile.first_name} ${u.profile.last_name}` : '—')}</td>
                            <td>${(u.roles || []).map(r => `<span class="badge bg-info text-dark me-1">${escapeHtml(r.name)}</span>`).join('')}</td>
                            <td><span class="badge bg-${Number(u.status_id) === 1 ? 'success' : 'secondary'}">${escapeHtml(u.status_name)}</span></td>
                            <td>
                                ${hasPerm('#user', 'delete') ? `<button class="btn btn-sm btn-outline-danger" onclick="deactivateUser(${u.id})">Desactivar</button>` : ''}
                            </td>
                        </tr>
                    `).join('')}
                </tbody>
            </table></div></div>
        `;
    } catch (err) {
        showAlert('globalAlert', err.message, 'danger');
    }
}

function openCreateUserModal() {
    document.getElementById('appModalTitle').textContent = 'Crear Usuario';
    document.getElementById('appModalBody').innerHTML = `
        <form onsubmit="submitCreateUser(event)">
            <div class="row g-3">
                <div class="col-md-6"><label class="form-label">Username</label><input class="form-control" id="uUsername" required></div>
                <div class="col-md-6"><label class="form-label">Email</label><input type="email" class="form-control" id="uEmail" required></div>
                <div class="col-md-6"><label class="form-label">Contraseña</label><input type="password" class="form-control" id="uPassword" required></div>
                <div class="col-md-6"><label class="form-label">Rol</label>
                    <select class="form-select" id="uRoleId">${(window._rolesCache || []).map(r => `<option value="${r.id}">${escapeHtml(r.name)}</option>`).join('')}</select>
                </div>
                <div class="col-md-6"><label class="form-label">Nombres</label><input class="form-control" id="uFirst" required></div>
                <div class="col-md-6"><label class="form-label">Apellidos</label><input class="form-control" id="uLast" required></div>
                <div class="col-md-6"><label class="form-label">Tipo Documento</label>
                    <select class="form-select" id="uDocType">${catalogs.documentTypes.map(d => `<option value="${d.id}">${escapeHtml(d.name)}</option>`).join('')}</select>
                </div>
                <div class="col-md-6"><label class="form-label">Número Documento</label><input class="form-control" id="uDocNum" required></div>
            </div>
            <button class="btn btn-primary mt-3" type="submit">Guardar</button>
        </form>
    `;
    appModal.show();
}

async function submitCreateUser(e) {
    e.preventDefault();
    try {
        await apiFetch('/users', {
            method: 'POST',
            body: JSON.stringify({
                username: document.getElementById('uUsername').value,
                email: document.getElementById('uEmail').value,
                password: document.getElementById('uPassword').value,
                status_id: 1,
                role_ids: [Number(document.getElementById('uRoleId').value)],
                first_name: document.getElementById('uFirst').value,
                last_name: document.getElementById('uLast').value,
                document_type_id: Number(document.getElementById('uDocType').value),
                document_number: document.getElementById('uDocNum').value,
            })
        });
        appModal.hide();
        showAlert('globalAlert', 'Usuario creado correctamente.');
        renderUsers();
    } catch (err) {
        showAlert('globalAlert', err.message, 'danger');
    }
}

async function deactivateUser(id) {
    try {
        await apiFetch(`/users/${id}`, { method: 'DELETE' });
        showAlert('globalAlert', 'Usuario desactivado.');
        renderUsers();
    } catch (err) {
        showAlert('globalAlert', err.message, 'danger');
    }
}

async function renderRoles() {
    const container = document.getElementById('mainContent');
    try {
        const res = await apiFetch('/roles');
        const roles = res.data || [];
        container.innerHTML = `
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h3 class="fw-bold mb-0">Roles</h3>
                <button class="btn btn-primary" onclick="createSimpleResource('roles', 'Rol', renderRoles)">Nuevo Rol</button>
            </div>
            <div class="card card-stat"><table class="table table-hover mb-0">
                <thead class="table-light"><tr><th>ID</th><th>Nombre</th><th>Descripción</th><th>Estado</th><th>Acciones</th></tr></thead>
                <tbody>
                    ${roles.map(r => `<tr>
                        <td>${r.id}</td><td class="fw-semibold">${escapeHtml(r.name)}</td><td>${escapeHtml(r.description)}</td>
                        <td><span class="badge bg-${Number(r.is_active) === 1 ? 'success' : 'secondary'}">${Number(r.is_active) === 1 ? 'Activo' : 'Inactivo'}</span></td>
                        <td><button class="btn btn-sm btn-outline-danger" onclick="deleteResource('roles', ${r.id}, renderRoles)">Desactivar</button></td>
                    </tr>`).join('')}
                </tbody>
            </table></div>
        `;
    } catch (err) {
        showAlert('globalAlert', err.message, 'danger');
    }
}

async function renderModules() {
    const container = document.getElementById('mainContent');
    try {
        const res = await apiFetch('/modules');
        const modules = res.data || [];
        container.innerHTML = `
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h3 class="fw-bold mb-0">Módulos</h3>
                <button class="btn btn-primary" onclick="openCreateModuleModal()">Nuevo Módulo</button>
            </div>
            <div class="card card-stat"><table class="table table-hover mb-0">
                <thead class="table-light"><tr><th>ID</th><th>Nombre</th><th>Ruta</th><th>Icono</th><th>Estado</th><th>Acciones</th></tr></thead>
                <tbody>
                    ${modules.map(m => `<tr>
                        <td>${m.id}</td><td class="fw-semibold">${escapeHtml(m.name)}</td><td><code>${escapeHtml(m.route)}</code></td><td><i class="bi ${escapeHtml(m.icon)}"></i></td>
                        <td><span class="badge bg-${Number(m.is_active) === 1 ? 'success' : 'secondary'}">${Number(m.is_active) === 1 ? 'Activo' : 'Inactivo'}</span></td>
                        <td><button class="btn btn-sm btn-outline-danger" onclick="deleteResource('modules', ${m.id}, renderModules)">Desactivar</button></td>
                    </tr>`).join('')}
                </tbody>
            </table></div>
        `;
    } catch (err) {
        showAlert('globalAlert', err.message, 'danger');
    }
}

function openCreateModuleModal() {
    document.getElementById('appModalTitle').textContent = 'Nuevo Módulo';
    document.getElementById('appModalBody').innerHTML = `
        <form onsubmit="submitCreateModule(event)">
            <div class="mb-3"><label class="form-label">Nombre</label><input class="form-control" id="mName" required></div>
            <div class="mb-3"><label class="form-label">Ruta (ej. #reports)</label><input class="form-control" id="mRoute" required></div>
            <div class="mb-3"><label class="form-label">Icono Bootstrap</label><input class="form-control" id="mIcon" value="bi-grid"></div>
            <div class="mb-3"><label class="form-label">Descripción</label><input class="form-control" id="mDesc"></div>
            <button class="btn btn-primary" type="submit">Guardar</button>
        </form>
    `;
    appModal.show();
}

async function submitCreateModule(e) {
    e.preventDefault();
    try {
        await apiFetch('/modules', {
            method: 'POST',
            body: JSON.stringify({
                name: document.getElementById('mName').value,
                route: document.getElementById('mRoute').value,
                icon: document.getElementById('mIcon').value,
                description: document.getElementById('mDesc').value,
            })
        });
        appModal.hide();
        showAlert('globalAlert', 'Módulo creado.');
        renderModules();
    } catch (err) {
        showAlert('globalAlert', err.message, 'danger');
    }
}

async function renderPermissions() {
    const container = document.getElementById('mainContent');
    try {
        const [permsRes, usersRes, rolesRes, modsRes] = await Promise.all([
            apiFetch('/permissions'), apiFetch('/users'), apiFetch('/roles'), apiFetch('/modules')
        ]);
        const perms = permsRes.data || [];
        const users = usersRes.data || [];
        const roles = rolesRes.data || [];
        const mods  = modsRes.data || [];

        container.innerHTML = `
            <h3 class="fw-bold mb-4">Permisos y Asignación</h3>
            <div class="row g-4">
                <div class="col-lg-5">
                    <div class="card card-stat p-3">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 class="mb-0">Catálogo de Permisos</h5>
                            <button class="btn btn-sm btn-primary" onclick="createSimpleResource('permissions', 'Permiso', renderPermissions)">Nuevo</button>
                        </div>
                        <table class="table table-sm mb-0">
                            <thead><tr><th>ID</th><th>Nombre</th><th>Descripción</th><th></th></tr></thead>
                            <tbody>
                                ${perms.map(p => `<tr>
                                    <td>${p.id}</td><td class="fw-semibold">${escapeHtml(p.name)}</td><td>${escapeHtml(p.description)}</td>
                                    <td><button class="btn btn-sm btn-outline-danger" onclick="deleteResource('permissions', ${p.id}, renderPermissions)"><i class="bi bi-trash"></i></button></td>
                                </tr>`).join('')}
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="col-lg-7">
                    <div class="card card-stat p-3">
                        <h5 class="mb-3">Asignar Permisos (Usuario + Rol + Módulo)</h5>
                        <form onsubmit="submitAssignPerms(event)">
                            <div class="row g-2 mb-3">
                                <div class="col-md-4"><label class="form-label small">Usuario</label>
                                    <select class="form-select" id="aUserId">${users.map(u => `<option value="${u.id}">${escapeHtml(u.username)}</option>`).join('')}</select>
                                </div>
                                <div class="col-md-4"><label class="form-label small">Rol</label>
                                    <select class="form-select" id="aRoleId">${roles.map(r => `<option value="${r.id}">${escapeHtml(r.name)}</option>`).join('')}</select>
                                </div>
                                <div class="col-md-4"><label class="form-label small">Módulo</label>
                                    <select class="form-select" id="aModuleId">${mods.map(m => `<option value="${m.id}">${escapeHtml(m.name)}</option>`).join('')}</select>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small d-block">Permisos</label>
                                ${perms.map(p => `
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input assign-perm-check" type="checkbox" value="${p.id}" id="perm_${p.id}">
                                        <label class="form-check-label" for="perm_${p.id}">${escapeHtml(p.name)}</label>
                                    </div>
                                `).join('')}
                            </div>
                            <button class="btn btn-primary" type="submit">Asignar Permisos</button>
                        </form>
                    </div>
                </div>
            </div>
        `;
    } catch (err) {
        showAlert('globalAlert', err.message, 'danger');
    }
}

async function submitAssignPerms(e) {
    e.preventDefault();
    const permIds = Array.from(document.querySelectorAll('.assign-perm-check:checked')).map(c => Number(c.value));
    try {
        const res = await apiFetch('/permissions/assign', {
            method: 'POST',
            body: JSON.stringify({
                user_id: Number(document.getElementById('aUserId').value),
                role_id: Number(document.getElementById('aRoleId').value),
                module_id: Number(document.getElementById('aModuleId').value),
                permission_ids: permIds,
            })
        });
        showAlert('globalAlert', res.message);
    } catch (err) {
        showAlert('globalAlert', err.message, 'danger');
    }
}

function createSimpleResource(resource, label, cb) {
    document.getElementById('appModalTitle').textContent = `Nuevo ${label}`;
    document.getElementById('appModalBody').innerHTML = `
        <form onsubmit="submitSimpleResource(event, '${resource}', '${label}')">
            <div class="mb-3"><label class="form-label">Nombre</label><input class="form-control" id="srName" required></div>
            <div class="mb-3"><label class="form-label">Descripción</label><input class="form-control" id="srDesc"></div>
            <button class="btn btn-primary" type="submit">Guardar</button>
        </form>
    `;
    window._simpleCb = cb;
    appModal.show();
}

async function submitSimpleResource(e, resource, label) {
    e.preventDefault();
    try {
        await apiFetch(`/${resource}`, {
            method: 'POST',
            body: JSON.stringify({
                name: document.getElementById('srName').value,
                description: document.getElementById('srDesc').value,
            })
        });
        appModal.hide();
        showAlert('globalAlert', `${label} creado correctamente.`);
        if (window._simpleCb) window._simpleCb();
    } catch (err) {
        showAlert('globalAlert', err.message, 'danger');
    }
}

async function deleteResource(resource, id, cb) {
    try {
        const res = await apiFetch(`/${resource}/${id}`, { method: 'DELETE' });
        showAlert('globalAlert', res.message);
        cb();
    } catch (err) {
        showAlert('globalAlert', err.message, 'danger');
    }
}
</script>
</body>
</html>
