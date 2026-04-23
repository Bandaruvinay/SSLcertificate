/**
 * SSL Certificate Notification - Client List Page
 */

document.addEventListener('DOMContentLoaded', function() {
    // State
    let clients = [];
    let deleteTarget = null;
    let sendTarget = null;
    let editTarget = null;

    // DOM Elements
    const tasksTableBody = document.getElementById('tasksTableBody');
    const noTasks = document.getElementById('noTasks');

    // Initialize
    init();

    function init() {
        loadClients();
        setupEventListeners();
    }

    function setupEventListeners() {
        // Run all pending button
        document.getElementById('runAllPendingBtn').addEventListener('click', runAllPending);
        
        // Edit modal buttons
        document.getElementById('closeEditModal').addEventListener('click', closeEditModal);
        document.getElementById('cancelEditBtn').addEventListener('click', closeEditModal);
        document.getElementById('saveEditBtn').addEventListener('click', saveEdit);
        
        // Send modal buttons
        document.getElementById('closeSendModal').addEventListener('click', closeSendModal);
        document.getElementById('cancelSendBtn').addEventListener('click', closeSendModal);
        document.getElementById('confirmSendBtn').addEventListener('click', confirmSend);
        
        // Delete modal buttons
        document.getElementById('closeDeleteModal').addEventListener('click', closeDeleteModal);
        document.getElementById('cancelDeleteBtn').addEventListener('click', closeDeleteModal);
        document.getElementById('confirmDeleteBtn').addEventListener('click', confirmDelete);
    }

    // ==================== API Calls ====================

    async function loadClients() {
        try {
            const response = await fetch('api/tasks.php');
            const data = await response.json();
            
            if (data.success) {
                clients = data.tasks;
                renderClients();
                updateStats();
            }
        } catch (error) {
            console.error('Error loading clients:', error);
        }
    }

    async function updateClient(clientData) {
        try {
            const response = await fetch('api/tasks.php', {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(clientData)
            });
            
            const data = await response.json();
            
            if (data.success) {
                showNotification('success', 'Client updated successfully!');
                loadClients();
                return true;
            } else {
                showNotification('error', data.message);
                return false;
            }
        } catch (error) {
            console.error('Error updating client:', error);
            showNotification('error', 'Failed to update client');
            return false;
        }
    }

    async function executeTask(taskId) {
        try {
            const response = await fetch('api/tasks.php?action=execute', {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id: taskId })
            });
            
            const data = await response.json();
            
            if (data.success) {
                showNotification('success', 'Email sent successfully!');
                loadClients();
            } else {
                showNotification('error', data.message);
            }
            
            return data;
        } catch (error) {
            console.error('Error sending email:', error);
            showNotification('error', 'Failed to send email');
            return { success: false };
        }
    }

    async function deleteClient(clientId) {
        try {
            const response = await fetch(`api/tasks.php?id=${clientId}`, {
                method: 'DELETE'
            });
            
            const data = await response.json();
            
            if (data.success) {
                showNotification('success', 'Client deleted successfully');
                loadClients();
            } else {
                showNotification('error', data.message);
            }
        } catch (error) {
            console.error('Error deleting client:', error);
            showNotification('error', 'Failed to delete client');
        }
    }

    async function sendEmailNow(client, message) {
        try {
            const response = await fetch('api/send_emails.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'sendForTask',
                    task: {
                        id: client.id,
                        clientId: client.clientId,
                        clientName: client.clientName,
                        clientEmail: client.clientEmail,
                        organization: client.organization,
                        websites: client.websites,
                        certificateType: client.certificateType,
                        expiryDate: client.expiryDate,
                        message: message
                    }
                })
            });
            
            const data = await response.json();
            
            if (data.success) {
                // Update task status
                await fetch('api/tasks.php', {
                    method: 'PUT',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        id: client.id,
                        status: 'completed',
                        executedAt: new Date().toISOString().slice(0, 19).replace('T', ' ')
                    })
                });
                
                showNotification('success', 'Email sent successfully!');
                loadClients();
            } else {
                showNotification('error', data.message || 'Failed to send email');
            }
        } catch (error) {
            console.error('Error sending email:', error);
            showNotification('error', 'Failed to send email');
        }
    }

    // ==================== Render Functions ====================

    function renderClients() {
        if (clients.length === 0) {
            tasksTableBody.innerHTML = '';
            noTasks.style.display = 'block';
            document.getElementById('tasksTable').style.display = 'none';
            return;
        }
        
        noTasks.style.display = 'none';
        document.getElementById('tasksTable').style.display = 'table';
        
        tasksTableBody.innerHTML = clients.map(client => {
            const emailSent = client.executedAt ? formatDateTime(client.executedAt) : '<span class="text-muted">Not sent</span>';
            const isPending = client.status === 'pending';
            const isActive = client.activeStatus !== 'inactive';
            const statusBadge = isActive 
                ? '<span class="badge badge-active">Active</span>' 
                : '<span class="badge badge-inactive">Inactive</span>';
            
            return `
                <tr data-id="${client.id}">
                    <td><strong>${escapeHtml(client.organization || '-')}</strong></td>
                    <td>${escapeHtml(client.clientName || '-')}</td>
                    <td><a href="mailto:${escapeHtml(client.clientEmail)}">${escapeHtml(client.clientEmail)}</a></td>
                    <td>
                        <span class="expiry-date ${isExpiringSoon(client.expiryDate) ? 'expiring-soon' : ''}">
                            ${formatDate(client.expiryDate)}
                        </span>
                    </td>
                    <td>${formatDateTime(client.scheduledDate)}</td>
                    <td>${emailSent}</td>
                    <td>${statusBadge}</td>
                    <td class="actions-cell">
                        <button class="btn btn-icon btn-edit" onclick="window.openEditModal('${client.id}')" title="Edit">
                            <i class="fas fa-edit"></i>
                        </button>
                        ${isPending ? `
                            <button class="btn btn-icon btn-send" onclick="window.openSendModal('${client.id}')" title="Send Now">
                                <i class="fas fa-paper-plane"></i>
                            </button>
                        ` : ''}
                        <button class="btn btn-icon btn-delete" onclick="window.openDeleteModal('${client.id}', '${escapeHtml(client.organization || client.clientName)}')" title="Delete">
                            <i class="fas fa-trash"></i>
                        </button>
                    </td>
                </tr>
            `;
        }).join('');
    }

    function updateStats() {
        const pending = clients.filter(c => c.status === 'pending').length;
        const completed = clients.filter(c => c.status === 'completed').length;
        
        document.getElementById('pendingCount').textContent = pending;
        document.getElementById('completedCount').textContent = completed;
        document.getElementById('totalCount').textContent = clients.length;
    }

    // ==================== Event Handlers ====================

    async function runAllPending() {
        const pendingClients = clients.filter(c => c.status === 'pending');
        
        if (pendingClients.length === 0) {
            showNotification('error', 'No pending emails to send');
            return;
        }
        
        if (!confirm(`Send emails to ${pendingClients.length} client(s) now?`)) {
            return;
        }
        
        const btn = document.getElementById('runAllPendingBtn');
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending...';
        
        let success = 0;
        let failed = 0;
        
        for (const client of pendingClients) {
            const result = await executeTask(client.id);
            if (result.success) {
                success++;
            } else {
                failed++;
            }
        }
        
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-paper-plane"></i> Send All Pending';
        
        showNotification('success', `Completed: ${success} sent, ${failed} failed`);
        loadClients();
    }

    // ==================== Edit Modal Functions ====================

    window.openEditModal = function(clientId) {
        const client = clients.find(c => c.id === clientId);
        if (!client) return;
        
        editTarget = client;
        
        document.getElementById('editId').value = client.id;
        document.getElementById('editOrganization').value = client.organization || '';
        document.getElementById('editClientName').value = client.clientName || '';
        document.getElementById('editClientEmail').value = client.clientEmail || '';
        document.getElementById('editWebsites').value = (client.websites || []).join('\n');
        document.getElementById('editCertificateType').value = client.certificateType || 'Standard SSL';
        document.getElementById('editExpiryDate').value = client.expiryDate || '';
        
        // Format scheduled date for datetime-local input
        if (client.scheduledDate) {
            const date = new Date(client.scheduledDate);
            date.setMinutes(date.getMinutes() - date.getTimezoneOffset());
            document.getElementById('editScheduledDate').value = date.toISOString().slice(0, 16);
        }
        
        document.getElementById('editMessage').value = client.message || '';
        document.getElementById('editActiveStatus').value = client.activeStatus || 'active';
        
        document.getElementById('editModal').style.display = 'flex';
    };

    function closeEditModal() {
        document.getElementById('editModal').style.display = 'none';
        editTarget = null;
    }

    async function saveEdit() {
        if (!editTarget) return;
        
        const btn = document.getElementById('saveEditBtn');
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
        
        const websites = document.getElementById('editWebsites').value
            .split('\n')
            .map(url => url.trim())
            .filter(url => url);
        
        const clientData = {
            id: editTarget.id,
            organization: document.getElementById('editOrganization').value,
            clientName: document.getElementById('editClientName').value,
            clientEmail: document.getElementById('editClientEmail').value,
            websites: websites,
            certificateType: document.getElementById('editCertificateType').value,
            expiryDate: document.getElementById('editExpiryDate').value,
            scheduledDate: document.getElementById('editScheduledDate').value,
            message: document.getElementById('editMessage').value,
            activeStatus: document.getElementById('editActiveStatus').value
        };
        
        const success = await updateClient(clientData);
        
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-save"></i> Save Changes';
        
        if (success) {
            closeEditModal();
        }
    }

    // ==================== Send Modal Functions ====================

    window.openSendModal = function(clientId) {
        const client = clients.find(c => c.id === clientId);
        if (!client) return;
        
        sendTarget = client;
        document.getElementById('sendToName').textContent = `${client.organization || client.clientName} (${client.clientEmail})`;
        document.getElementById('sendNowMessage').value = client.message || document.getElementById('sendNowMessage').value;
        document.getElementById('sendNowModal').style.display = 'flex';
    };

    function closeSendModal() {
        document.getElementById('sendNowModal').style.display = 'none';
        sendTarget = null;
    }

    async function confirmSend() {
        if (!sendTarget) return;
        
        const message = document.getElementById('sendNowMessage').value;
        const btn = document.getElementById('confirmSendBtn');
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending...';
        
        await sendEmailNow(sendTarget, message);
        
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-paper-plane"></i> Send Now';
        closeSendModal();
    }

    // ==================== Delete Modal Functions ====================

    window.openDeleteModal = function(id, name) {
        deleteTarget = id;
        document.getElementById('deleteItemName').textContent = name;
        document.getElementById('deleteModal').style.display = 'flex';
    };

    function closeDeleteModal() {
        document.getElementById('deleteModal').style.display = 'none';
        deleteTarget = null;
    }

    function confirmDelete() {
        if (!deleteTarget) return;
        deleteClient(deleteTarget);
        closeDeleteModal();
    }

    // ==================== Utility Functions ====================

    function showNotification(type, message) {
        const notification = document.createElement('div');
        notification.className = `notification ${type}`;
        notification.innerHTML = `
            <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'}"></i>
            <span>${message}</span>
        `;
        
        document.body.appendChild(notification);
        
        setTimeout(() => notification.classList.add('show'), 10);
        
        setTimeout(() => {
            notification.classList.remove('show');
            setTimeout(() => notification.remove(), 300);
        }, 4000);
    }

    function escapeHtml(str) {
        if (!str) return '';
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }

    function formatDate(dateStr) {
        if (!dateStr) return '-';
        const date = new Date(dateStr);
        return date.toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' });
    }

    function formatDateTime(dateStr) {
        if (!dateStr) return '-';
        const date = new Date(dateStr);
        return date.toLocaleString('en-US', { 
            year: 'numeric', 
            month: 'short', 
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });
    }

    function isExpiringSoon(dateStr) {
        if (!dateStr) return false;
        const expiry = new Date(dateStr);
        const now = new Date();
        const daysUntilExpiry = (expiry - now) / (1000 * 60 * 60 * 24);
        return daysUntilExpiry <= 30;
    }
});
