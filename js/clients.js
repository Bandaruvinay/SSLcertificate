/**
 * SSL Certificate Notification - Add Client Form
 */

document.addEventListener('DOMContentLoaded', function() {
    // DOM Elements
    const clientForm = document.getElementById('clientForm');
    const formAlert = document.getElementById('formAlert');
    const alertMessage = document.getElementById('alertMessage');

    // Initialize
    init();

    function init() {
        setupEventListeners();
        setDefaultDates();
    }

    function setDefaultDates() {
        // Set default expiry date to 30 days from now
        const expiryDate = new Date();
        expiryDate.setDate(expiryDate.getDate() + 30);
        document.getElementById('expiryDate').value = expiryDate.toISOString().split('T')[0];
        
        // Set default scheduled date to 7 days before expiry
        const scheduledDate = new Date();
        scheduledDate.setDate(scheduledDate.getDate() + 23); // 30 - 7 = 23 days from now
        scheduledDate.setHours(9, 0, 0, 0); // 9:00 AM
        scheduledDate.setMinutes(scheduledDate.getMinutes() - scheduledDate.getTimezoneOffset());
        document.getElementById('scheduledDate').value = scheduledDate.toISOString().slice(0, 16);
    }

    function setupEventListeners() {
        // Client form
        clientForm.addEventListener('submit', handleClientSubmit);
        document.getElementById('resetFormBtn').addEventListener('click', resetForm);
        
        // Auto-update scheduled date when expiry date changes
        document.getElementById('expiryDate').addEventListener('change', function() {
            const expiryDate = new Date(this.value);
            if (!isNaN(expiryDate)) {
                const scheduledDate = new Date(expiryDate);
                scheduledDate.setDate(scheduledDate.getDate() - 7); // 7 days before expiry
                scheduledDate.setHours(9, 0, 0, 0);
                scheduledDate.setMinutes(scheduledDate.getMinutes() - scheduledDate.getTimezoneOffset());
                document.getElementById('scheduledDate').value = scheduledDate.toISOString().slice(0, 16);
            }
        });
    }

    // ==================== API Calls ====================

    async function saveClient(clientData) {
        try {
            const response = await fetch('api/tasks.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(clientData)
            });
            
            const data = await response.json();
            
            if (data.success) {
                showAlert('success', 'Client added successfully!');
                resetForm();
            } else {
                showAlert('error', data.message);
            }
        } catch (error) {
            console.error('Error saving client:', error);
            showAlert('error', 'Failed to save client');
        }
    }

    // ==================== Event Handlers ====================

    function handleClientSubmit(e) {
        e.preventDefault();
        
        const clientData = {
            organization: document.getElementById('organization').value,
            clientName: document.getElementById('clientName').value,
            clientEmail: document.getElementById('clientEmail').value,
            websiteURLs: document.getElementById('websiteURLs').value,
            certificateType: document.getElementById('certificateType').value,
            expiryDate: document.getElementById('expiryDate').value,
            scheduledDate: document.getElementById('scheduledDate').value,
            message: document.getElementById('message').value,
            notes: document.getElementById('notes').value,
            activeStatus: document.getElementById('activeStatus').value
        };
        
        // Validate scheduled date is not in the past
        const scheduledDate = new Date(clientData.scheduledDate);
        const now = new Date();
        
        if (scheduledDate < now) {
            showAlert('error', 'Scheduled date cannot be in the past');
            return;
        }
        
        saveClient(clientData);
    }

    function resetForm() {
        clientForm.reset();
        setDefaultDates();
        hideAlert();
    }

    // ==================== Utility Functions ====================

    function showAlert(type, message) {
        formAlert.className = `form-alert ${type}`;
        formAlert.querySelector('i').className = type === 'success' 
            ? 'fas fa-check-circle' 
            : 'fas fa-exclamation-circle';
        alertMessage.textContent = message;
        formAlert.style.display = 'block';
        
        formAlert.scrollIntoView({ behavior: 'smooth', block: 'center' });
        
        if (type === 'success') {
            setTimeout(hideAlert, 5000);
        }
    }

    function hideAlert() {
        formAlert.style.display = 'none';
    }
});
