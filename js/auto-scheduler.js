/**
 * Auto Scheduler - Background Email Sender
 * This script runs in the background and automatically sends emails when scheduled time arrives.
 * Include this script in any page where you want auto-sending to work.
 */

(function() {
    const CHECK_INTERVAL = 30000; // Check every 30 seconds
    let isChecking = false;
    
    // Create status indicator
    function createStatusIndicator() {
        const indicator = document.createElement('div');
        indicator.id = 'autoSchedulerIndicator';
        indicator.innerHTML = `
            <div class="auto-indicator" title="Auto-scheduler is running">
                <span class="pulse-dot"></span>
                <span class="auto-text">Auto</span>
            </div>
        `;
        indicator.style.cssText = `
            position: fixed;
            bottom: 20px;
            right: 20px;
            z-index: 9999;
        `;
        
        const style = document.createElement('style');
        style.textContent = `
            .auto-indicator {
                background: #1e293b;
                color: white;
                padding: 8px 14px;
                border-radius: 20px;
                display: flex;
                align-items: center;
                gap: 8px;
                font-size: 12px;
                font-weight: 500;
                box-shadow: 0 2px 10px rgba(0,0,0,0.2);
            }
            .pulse-dot {
                width: 8px;
                height: 8px;
                background: #22c55e;
                border-radius: 50%;
                animation: pulse-animation 2s infinite;
            }
            .pulse-dot.sending {
                background: #f59e0b;
            }
            @keyframes pulse-animation {
                0%, 100% { opacity: 1; transform: scale(1); }
                50% { opacity: 0.5; transform: scale(0.8); }
            }
            .auto-notification {
                position: fixed;
                bottom: 70px;
                right: 20px;
                background: #22c55e;
                color: white;
                padding: 12px 20px;
                border-radius: 8px;
                font-size: 13px;
                box-shadow: 0 2px 10px rgba(0,0,0,0.2);
                animation: slideIn 0.3s ease-out;
                z-index: 9999;
            }
            .auto-notification.error {
                background: #ef4444;
            }
            @keyframes slideIn {
                from { transform: translateX(100%); opacity: 0; }
                to { transform: translateX(0); opacity: 1; }
            }
        `;
        document.head.appendChild(style);
        document.body.appendChild(indicator);
        
        return indicator;
    }
    
    // Show notification
    function showAutoNotification(message, isError = false) {
        const existing = document.querySelector('.auto-notification');
        if (existing) existing.remove();
        
        const notif = document.createElement('div');
        notif.className = 'auto-notification' + (isError ? ' error' : '');
        notif.innerHTML = `<i class="fas fa-${isError ? 'exclamation-circle' : 'check-circle'}"></i> ${message}`;
        document.body.appendChild(notif);
        
        setTimeout(() => notif.remove(), 4000);
    }
    
    // Check and send pending tasks
    async function checkAndSendPendingTasks() {
        if (isChecking) return;
        isChecking = true;
        
        const dot = document.querySelector('.pulse-dot');
        if (dot) dot.classList.add('sending');
        
        try {
            const response = await fetch('api/cron/run_scheduled_tasks.php');
            const data = await response.json();
            
            if (data.sent > 0) {
                showAutoNotification(`${data.sent} email(s) sent automatically!`);
                console.log('[Auto-Scheduler] Sent', data.sent, 'email(s)');
                
                // Reload tasks if on tasks page
                if (typeof loadTasks === 'function') {
                    loadTasks();
                }
            }
            
            if (data.failed > 0) {
                showAutoNotification(`${data.failed} email(s) failed to send`, true);
            }
            
        } catch (error) {
            console.error('[Auto-Scheduler] Error:', error);
        }
        
        if (dot) dot.classList.remove('sending');
        isChecking = false;
    }
    
    // Initialize
    function init() {
        // Wait for DOM to be ready
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', startScheduler);
        } else {
            startScheduler();
        }
    }
    
    function startScheduler() {
        createStatusIndicator();
        
        // Run immediately
        setTimeout(checkAndSendPendingTasks, 2000);
        
        // Then run every CHECK_INTERVAL
        setInterval(checkAndSendPendingTasks, CHECK_INTERVAL);
        
        console.log('[Auto-Scheduler] Started - checking every', CHECK_INTERVAL / 1000, 'seconds');
    }
    
    init();
})();
