/**
 * Dashboard JavaScript
 * Handles document listing, search, upload, and actions
 */

// Check authentication
Auth.requireAuth();

// Global state
let currentPage = 1;
let currentUser = null;
let categories = [];

// Initialize dashboard
document.addEventListener('DOMContentLoaded', async () => {
    await loadCurrentUser();
    await loadCategories();
    await loadDocuments();
});

/**
 * Load current user info
 */
async function loadCurrentUser() {
    try {
        const user = Auth.getUser();
        console.log('Current User Role:', user ? user.role : 'No user'); // DEBUG LOG
        if (user) {
            currentUser = user;
            document.getElementById('userName').textContent = user.full_name || user.username;
            document.getElementById('userRole').textContent = user.role.toUpperCase();

            // Show upload button if user can manage
            if (Auth.canManage()) {
                document.getElementById('uploadBtn').style.display = 'block';
            }
        }
    } catch (error) {
        console.error('Failed to load user:', error);
    }
}

/**
 * Load categories for filter and form
 */
async function loadCategories() {
    try {
        const response = await api.getCategories();
        if (response.success) {
            categories = response.data;

            // Populate filter dropdown
            const filterSelect = document.getElementById('categoryFilter');
            filterSelect.innerHTML = '<option value="">Semua Kategori</option>';
            categories.forEach(cat => {
                filterSelect.innerHTML += `<option value="${cat.id}">${cat.name}</option>`;
            });

            // Populate form dropdown
            const formSelect = document.getElementById('docCategory');
            formSelect.innerHTML = '<option value="">-- Pilih Kategori --</option>';
            categories.forEach(cat => {
                formSelect.innerHTML += `<option value="${cat.id}">${cat.name}</option>`;
            });
        }
    } catch (error) {
        console.error('Failed to load categories:', error);
        alert('Gagal memuat kategori: ' + error.message);
    }
}

/**
 * Load documents with pagination and filters
 */
async function loadDocuments(page = 1) {
    currentPage = page;

    const searchInput = document.getElementById('searchInput').value;
    const categoryFilter = document.getElementById('categoryFilter').value;

    const params = {
        page: page,
        limit: 10
    };

    if (searchInput) {
        params.search = searchInput;
    }

    if (categoryFilter) {
        params.category_id = categoryFilter;
    }

    showLoading();

    try {
        const response = await api.getDocuments(params);

        if (response.success) {
            const documents = response.data.documents;
            const pagination = response.data.pagination;

            if (documents.length === 0) {
                showEmpty();
            } else {
                renderDocuments(documents);
                renderPagination(pagination);
                showTable();
            }
        }
    } catch (error) {
        console.error('Failed to load documents:', error);
        alert('Gagal memuat dokumen: ' + error.message);
        showEmpty();
    }
}

/**
 * Render documents table
 */
function renderDocuments(documents) {
    const tbody = document.getElementById('documentsTableBody');
    tbody.innerHTML = '';

    documents.forEach(doc => {
        const row = document.createElement('tr');

        // Format tags
        const tagsHtml = doc.tags.map(tag => `<span class="tag">${tag}</span>`).join('');

        // Format date
        const date = new Date(doc.created_at).toLocaleDateString('id-ID');

        // Build actions based on user role
        let actionsHtml = `
            <button class="btn-sm btn-info btn-icon" onclick="viewDocument(${doc.id})" title="Lihat">
                <i class='bx bx-show'></i>
            </button>
            <button class="btn-sm btn-info btn-icon" onclick="downloadDocument(${doc.id}, '${doc.original_name}')" title="Download">
                <i class='bx bx-download'></i>
            </button>
        `;

        if (Auth.canManage()) {
            actionsHtml += `
                <button class="btn-sm btn-warning btn-icon" onclick="editDocument(${doc.id})" title="Edit">
                    <i class='bx bx-edit'></i>
                </button>
            `;
        }

        if (Auth.isAdmin()) {
            actionsHtml += `
                <button class="btn-sm btn-danger btn-icon" onclick="deleteDocument(${doc.id}, '${doc.title}')" title="Hapus">
                    <i class='bx bx-trash'></i>
                </button>
            `;
        }

        row.innerHTML = `
            <td><strong>${doc.title}</strong></td>
            <td>${doc.original_name}</td>
            <td>${doc.category && doc.category.name ? doc.category.name : '-'}</td>
            <td>${tagsHtml || '-'}</td>
            <td>${(doc.uploaded_by.full_name || doc.uploaded_by.username) || 'Unknown'}</td>
            <td>${date}</td>
            <td>
                <div class="actions">
                    ${actionsHtml}
                </div>
            </td>
        `;

        tbody.appendChild(row);
    });
}

/**
 * Render pagination controls
 */
function renderPagination(pagination) {
    const container = document.getElementById('paginationContainer');

    const prevDisabled = pagination.current_page <= 1;
    const nextDisabled = pagination.current_page >= pagination.total_pages;

    container.innerHTML = `
        <button ${prevDisabled ? 'disabled' : ''} onclick="loadDocuments(${pagination.current_page - 1})">
            ← Previous
        </button>
        <span class="page-info">
            Page ${pagination.current_page} of ${pagination.total_pages} (${pagination.total} total)
        </span>
        <button ${nextDisabled ? 'disabled' : ''} onclick="loadDocuments(${pagination.current_page + 1})">
            Next →
        </button>
    `;
}

/**
 * Show/hide UI states
 */
function showLoading() {
    document.getElementById('loadingContainer').style.display = 'block';
    document.getElementById('tableContainer').style.display = 'none';
    document.getElementById('emptyContainer').style.display = 'none';
}

function showTable() {
    document.getElementById('loadingContainer').style.display = 'none';
    document.getElementById('tableContainer').style.display = 'block';
    document.getElementById('emptyContainer').style.display = 'none';
}

function showEmpty() {
    document.getElementById('loadingContainer').style.display = 'none';
    document.getElementById('tableContainer').style.display = 'none';
    document.getElementById('emptyContainer').style.display = 'block';
}

/**
 * Upload modal functions
 */
/**
 * Upload/Edit modal functions
 */
function showUploadModal() {
    document.getElementById('uploadModal').classList.add('active');

    console.log('Opening Upload Modal...'); // Debug log
    document.getElementById('uploadForm').reset();

    // Reset to Upload mode
    document.getElementById('docId').value = '';
    document.getElementById('modalTitle').textContent = 'Upload Dokumen';
    document.getElementById('btnSubmit').textContent = 'Upload';
    document.getElementById('docFile').required = true;
    document.getElementById('fileRequiredStar').style.display = 'inline';
    document.getElementById('currentFileText').style.display = 'none';
}

function closeUploadModal() {
    console.log('Closing Upload Modal...'); // Debug log
    const modal = document.getElementById('uploadModal');
    modal.classList.remove('active');
    modal.style.display = ''; // Clear any inline style
}

/**
 * View modal functions
 */
function closeViewModal() {
    document.getElementById('viewModal').classList.remove('active');
}

// Handle upload/edit form submission
document.getElementById('uploadForm').addEventListener('submit', async (e) => {
    e.preventDefault();

    const docId = document.getElementById('docId').value;
    const title = document.getElementById('docTitle').value;
    const file = document.getElementById('docFile').files[0];
    const categoryId = document.getElementById('docCategory').value;
    const tags = document.getElementById('docTags').value;

    // Validate file only if creating new document
    if (!docId && !file) {
        alert('Please select a file');
        return;
    }

    try {
        let response;

        if (docId) {
            // Update existing document
            const data = { title };
            if (categoryId) data.category_id = categoryId;
            if (tags) data.tags = tags;

            // If file is provided in edit mode, we might need a separate endpoint or recreate logic
            // For now, API doesn't support file update via JSON endpoint easily without multipart
            // We'll stick to metadata update for now as per previous logic

            response = await api.updateDocument(docId, data);

            if (response.success) {
                alert('Dokumen berhasil diupdate!');
                closeUploadModal();
                loadDocuments(currentPage);
            }
        } else {
            // Create new document (Upload)
            const formData = new FormData();
            formData.append('title', title);
            formData.append('file', file);
            if (categoryId) formData.append('category_id', categoryId);
            if (tags) formData.append('tags', tags);

            response = await api.uploadDocument(formData);

            if (response.success) {
                alert('Dokumen berhasil diupload!');
                closeUploadModal();
                loadDocuments(currentPage);
            }
        }
    } catch (error) {
        alert('Gagal menyimpan dokumen: ' + error.message);
    }
});

/**
 * Document actions
 */
async function viewDocument(id) {
    try {
        const response = await api.getDocument(id);
        if (response.success) {
            const doc = response.data;

            // Populate View Modal
            document.getElementById('viewTitle').textContent = doc.title;
            document.getElementById('viewFile').textContent = doc.original_name;
            document.getElementById('viewCategory').textContent = doc.category ? doc.category.name : '-';
            document.getElementById('viewTags').innerHTML = doc.tags.map(t => `<span class="tag">${t}</span>`).join('') || '-';
            document.getElementById('viewUploader').textContent = doc.uploaded_by.full_name || doc.uploaded_by.username;
            document.getElementById('viewDate').textContent = new Date(doc.created_at).toLocaleString('id-ID');

            // Show Modal
            document.getElementById('viewModal').classList.add('active');
        }
    } catch (error) {
        alert('Gagal memuat detail dokumen: ' + error.message);
    }
}

async function downloadDocument(id, filename) {
    try {
        // Create a temporary link to download
        const token = api.getToken();
        const url = `${api.baseURL}/documents/${id}/download`;

        const response = await fetch(url, {
            headers: {
                'Authorization': `Bearer ${token}`
            }
        });

        if (response.ok) {
            const blob = await response.blob();
            const downloadUrl = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = downloadUrl;
            a.download = filename;
            document.body.appendChild(a);
            a.click();
            window.URL.revokeObjectURL(downloadUrl);
            document.body.removeChild(a);
        } else {
            alert('Gagal download dokumen');
        }
    } catch (error) {
        alert('Gagal download dokumen: ' + error.message);
    }
}

async function editDocument(id) {
    try {
        const response = await api.getDocument(id);
        if (response.success) {
            const doc = response.data;

            // Populate Edit Form
            document.getElementById('docId').value = doc.id;
            document.getElementById('docTitle').value = doc.title;
            document.getElementById('docCategory').value = doc.category ? doc.category.id : '';
            document.getElementById('docTags').value = doc.tags.join(', ');

            // Update UI for Edit Mode
            document.getElementById('modalTitle').textContent = 'Edit Dokumen';
            document.getElementById('btnSubmit').textContent = 'Simpan Perubahan';

            // File is optional in edit
            document.getElementById('docFile').value = '';
            document.getElementById('docFile').required = false;
            document.getElementById('fileRequiredStar').style.display = 'none';
            document.getElementById('currentFileText').style.display = 'block';
            document.getElementById('currentFileName').textContent = doc.original_name;

            // Show Modal
            document.getElementById('uploadModal').classList.add('active');
        }
    } catch (error) {
        alert('Gagal memuat data untuk edit: ' + error.message);
    }
}

async function deleteDocument(id, title) {
    if (!confirm(`Apakah Anda yakin ingin menghapus dokumen "${title}"?\n\nTindakan ini tidak dapat dibatalkan.`)) {
        return;
    }

    try {
        const response = await api.deleteDocument(id);
        if (response.success) {
            alert('Dokumen berhasil dihapus!');
            loadDocuments(currentPage);
        }
    } catch (error) {
        alert('Gagal menghapus dokumen: ' + error.message);
    }
}

/**
 * Logout handler
 */
async function handleLogout() {
    if (confirm('Apakah Anda yakin ingin logout?')) {
        await Auth.logout();
    }
}

// Close modal when clicking outside
document.getElementById('uploadModal').addEventListener('click', (e) => {
    if (e.target.id === 'uploadModal') {
        closeUploadModal();
    }
});
