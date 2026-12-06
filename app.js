const app = document.querySelector('#app');
const role = app.dataset.role;
const page = app.dataset.page;
const admin = ['admin', 'gestionnaire'].includes(role);
const staff = role !== 'etudiant';
const results = document.querySelector('#results');
const notice = document.querySelector('#notice');
const editor = document.querySelector('#editor');
const csrf = document.querySelector('meta[name="csrf"]').content;
let rows = [];
let companies = [];
let editingId = null;
function escapeHTML(value) {
    return String(value ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
}
async function api(route, method = 'GET', data = null) {
    const options = {method, headers: {'Accept':'application/json', 'X-CSRF-Token':csrf}};
    if (data !== null) {
        options.headers['Content-Type'] = 'application/json';
        options.body = JSON.stringify(data);
    }
    const response = await fetch('api.php?route=' + encodeURIComponent(route), options);
    if (!response.headers.get('content-type')?.includes('application/json')) {
        throw new Error('API inaccessible. Lancez le serveur avec router.php.');
    }
    const json = await response.json();
    if (!response.ok) throw new Error(json.error || 'Erreur serveur.');
    return json;
}
function showMessage(message, error = false) {
    notice.textContent = message;
    notice.className = error ? 'error' : 'success';
}
async function load() {
    results.textContent = 'Chargement…';
    try {
        if (page === 'dashboard') {
            const [ents, offers] = await Promise.all([api('entreprises'), api('offres')]);
            const stats = [['Entreprises', ents.length], ['Offres ouvertes', offers.filter(o => o.statut === 'ouverte').length], ['Offres clôturées', offers.filter(o => o.statut === 'clôturée').length]];
            if (admin) stats.push(['Comptes', (await api('utilisateurs')).length]);
            results.innerHTML = stats.map(([label, count]) => `<article class="card stat"><p>${label}</p><strong>${count}</strong></article>`).join('');
            return;
        }
        rows = await api(page);
        if (page === 'offres' && staff) {
            companies = await api('entreprises');
            editor.elements.entreprise_id.innerHTML = '<option value="">Choisir une entreprise</option>' + companies.map(c => `<option value="${Number(c.id)}">${escapeHTML(c.nom)}</option>`).join('');
        }
        render();
    } catch (error) {
        results.textContent = 'Impossible de charger les données.';
        showMessage(error.message, true);
    }
}
function action(label, action, id, css = 'secondary') {
    return `<button type="button" class="${css}" data-action="${action}" data-id="${Number(id)}">${label}</button>`;
}
function render() {
    const search = (document.querySelector('#search')?.value || '').trim().toLowerCase();
    const type = document.querySelector('#type')?.value || '';
    const status = document.querySelector('#status')?.value || '';
    const filtered = rows.filter(row => {
        const text = Object.values(row).join(' ').toLowerCase();
        return text.includes(search) && (!type || row.type === type) && (!status || row.statut === status);
    });
    results.innerHTML = filtered.map(row => {
        const e = escapeHTML;
        if (page === 'entreprises') {
            return `<article class="card"><p class="eyebrow">PARTENAIRE</p><h3>${e(row.nom)}</h3><p>${e(row.secteur || 'Secteur non renseigné')} · ${e(row.ville || 'Ville non renseignée')}</p><p class="small muted">${e(row.site_web)}</p><div class="actions">${action('Modifier','edit',row.id)}${admin ? action('Supprimer','delete',row.id,'danger') : ''}</div></article>`;
        }
        if (page === 'utilisateurs') {
            const roles = {admin:'Administrateur EPSI', gestionnaire:'Gestionnaire', etudiant:'Étudiant'};
            return `<article class="card"><p class="eyebrow">${e(roles[row.role])}</p><h3>${e(row.nom)}</h3><p>${e(row.email)}</p></article>`;
        }
        const open = row.statut === 'ouverte';
        return `<article class="card offer ${open ? '' : 'closed'}"><div class="meta"><span class="tag ${open?'open':''}">${e(row.statut)}</span><span class="muted">${e(row.type)}</span></div><h3>${e(row.titre)}</h3><p><strong>${e(row.entreprise)}</strong> · ${e(row.ville)}</p><p class="description">${e(row.description || 'Description non renseignée.')}</p><p class="small muted">${e(row.site_web)}</p>${staff ? `<div class="actions">${action('Modifier','edit',row.id)}${action(open?'Clôturer':'Rouvrir','toggle',row.id)}${admin?action('Supprimer','delete',row.id,'danger'):''}</div>` : ''}</article>`;
    }).join('') || '<p class="empty">Aucun résultat disponible.</p>';
}
function openEditor(row = null) {
    if (page === 'offres' && companies.length === 0) {
        showMessage('Ajoutez d’abord une entreprise partenaire.', true);
        return;
    }
    editor.reset();
    editingId = row?.id ?? null;
    document.querySelector('#form-title').textContent = (row ? 'Modifier' : 'Ajouter') + (page === 'offres' ? ' une offre' : ' une entreprise');
    if (row) {
        for (const field of editor.elements) {
            if (field.name && row[field.name] !== undefined) field.value = row[field.name];
        }
    }
    editor.hidden = false;
    editor.scrollIntoView({block:'nearest'});
}
// Événements : recherche, formulaires, boutons de modification et suppression.
for (const id of ['search','type','status']) {
    document.querySelector('#' + id)?.addEventListener('input', render);
}
if (editor) {
    document.querySelector('#add').addEventListener('click', () => openEditor());
    document.querySelector('#cancel').addEventListener('click', () => {editor.hidden = true; editingId = null;});
    editor.addEventListener('submit', async event => {
        event.preventDefault();
        const button = editor.querySelector('button');
        button.disabled = true;
        try {
            const data = Object.fromEntries(new FormData(editor));
            await api(page + (editingId ? '/' + editingId : ''), editingId ? 'PUT' : 'POST', data);
            editor.hidden = true;
            editingId = null;
            showMessage('Enregistrement réussi.');
            await load();
        } catch (error) { showMessage(error.message, true); }
        finally { button.disabled = false; }
    });
}
results.addEventListener('click', async event => {
    const button = event.target.closest('button[data-action]');
    if (!button) return;
    const id = Number(button.dataset.id);
    const row = rows.find(item => Number(item.id) === id);
    if (!row) return;
    if (button.dataset.action === 'edit') { openEditor(row); return; }
    button.disabled = true;
    try {
        if (button.dataset.action === 'delete') {
            const question = page === 'entreprises' ? 'Supprimer cette entreprise et ses offres ?' : 'Supprimer cette offre ?';
            if (!confirm(question)) return;
            await api(page + '/' + id, 'DELETE');
            showMessage('Suppression réussie.');
        } else if (button.dataset.action === 'toggle') {
            await api('offres/' + id, 'PUT', {...row, statut: row.statut === 'ouverte' ? 'clôturée' : 'ouverte'});
            showMessage('Statut modifié.');
        }
        if (editor) editor.hidden = true;
        await load();
    } catch (error) { showMessage(error.message, true); }
    finally { button.disabled = false; }
});
load();
