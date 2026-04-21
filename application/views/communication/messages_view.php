<?php
defined('BASEPATH') OR exit('No direct script access allowed');

// Get session data
$staff_id = $this->session->userdata('staff_id');
$staff_name = $this->session->userdata('name');
$staff_role = $this->session->userdata('login_type');

if (!$staff_id) {
    redirect('login');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Department Messages - <?php echo ucfirst($staff_role); ?> Panel</title>
    
   
    <style>
        .message-container {
            margin-top: 20px;
        }
        
        .stat-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
        }
        
        .stat-card h3 {
            font-size: 14px;
            color: #666;
            margin-bottom: 10px;
            text-transform: uppercase;
        }
        
        .stat-card .count {
            font-size: 32px;
            font-weight: bold;
            color: #3498db;
        }
        
        .stat-card.unread .count {
            color: #e74c3c;
        }
        
        .tabs {
            display: flex;
            background: #f8f9fa;
            border-radius: 8px 8px 0 0;
            overflow: hidden;
        }
        
        .tab {
            padding: 15px 30px;
            background: #e9ecef;
            border: none;
            cursor: pointer;
            transition: all 0.3s;
            flex: 1;
            text-align: center;
            font-weight: 500;
        }
        
        .tab:hover {
            background: #dee2e6;
        }
        
        .tab.active {
            background: white;
            color: #3498db;
            border-bottom: 3px solid #3498db;
        }
        
        .tab-content {
            background: white;
            padding: 30px;
            border-radius: 0 0 8px 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .message-list {
            max-height: 600px;
            overflow-y: auto;
            padding-right: 10px;
        }
        
        .message-item {
            background: #f8f9fa;
            padding: 20px;
            margin-bottom: 15px;
            border-radius: 8px;
            border-left: 4px solid #3498db;
        }
        
        .message-item.unread {
            background: #fff8e1;
            border-left-color: #ff9800;
        }
        
        .message-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }
        
        .sender-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .sender-avatar {
            width: 40px;
            height: 40px;
            background: #3498db;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
        }
        
        .message-time {
            color: #666;
            font-size: 12px;
        }
        
        .message-body {
            color: #333;
            line-height: 1.6;
            margin: 10px 0;
        }
        
        .message-actions {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }
        
        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
        }
        
        .btn-primary {
            background: #3498db;
            color: white;
        }
        
        .btn-success {
            background: #27ae60;
            color: white;
        }
        
        .empty-state {
            text-align: center;
            padding: 40px;
            color: #666;
        }
        
        .loading {
            text-align: center;
            padding: 40px;
            color: #3498db;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        .loading-spinner {
            width: 40px;
            height: 40px;
            border: 4px solid #f3f3f3;
            border-top: 4px solid #3498db;
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin: 0 auto 20px;
        }
        
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 9999;
            align-items: center;
            justify-content: center;
        }
        
        .modal-content {
            background: white;
            width: 90%;
            max-width: 600px;
            border-radius: 8px;
            padding: 30px;
            max-height: 80vh;
            overflow-y: auto;
        }
    </style>
</head>
<body class="page-body">
    <div class="page-container">
    <?php include(APPPATH . 'views/backend/' . $staff_role . '/navigation.php'); ?>
        
        <div class="main-content">
        <?php include(APPPATH . 'views/backend/header.php'); ?>
            
            <h3 style="margin:20px 0px; color:#818da1; font-weight:200;">
                <i class="entypo-mail"></i>
                Department Messages
            </h3>
            
            <div class="row">
                <div class="col-md-12">
                    <div class="panel panel-primary" data-collapsed="0">
                        <div class="panel-heading">
                            <div class="panel-title">
                                Messages Center
                            </div>
                        </div>
                        
                        <div class="panel-body">
                            <div class="stat-cards">
                                <div class="stat-card">
                                    <h3>Total Received</h3>
                                    <div class="count" id="total-received">0</div>
                                </div>
                                <div class="stat-card unread">
                                    <h3>Unread Messages</h3>
                                    <div class="count" id="unread-count">0</div>
                                </div>
                                <div class="stat-card">
                                    <h3>Total Sent</h3>
                                    <div class="count" id="total-sent">0</div>
                                </div>
                            </div>
                            
                            <!-- Tabs WITHOUT onclick attributes -->
                            <div class="tabs">
                                <button class="tab active" id="inbox-tab-btn">
                                    <i class="entypo-inbox"></i> Inbox
                                </button>
                                <button class="tab" id="sent-tab-btn">
                                    <i class="entypo-paper-plane"></i> Sent
                                </button>
                            </div>
                            
                            <div class="tab-content">
                                <!-- Inbox Tab -->
                                <div id="inbox-tab" class="message-container">
                                    <div class="message-list" id="inbox-list">
                                        <div class="loading">
                                            <div class="loading-spinner"></div>
                                            <p>Loading messages...</p>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Sent Tab -->
                                <div id="sent-tab" class="message-container" style="display:none;">
                                    <div class="message-list" id="sent-list">
                                        <div class="loading">
                                            <div class="loading-spinner"></div>
                                            <p>Loading sent messages...</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <?php include(APPPATH . 'views/backend/footer.php'); ?>
            </div>
    </div>
    
    <!-- Message Modal -->
    <div id="messageModal" class="modal">
        <div class="modal-content">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h4 id="modal-title" style="margin: 0;"></h4>
                <button id="close-modal-btn" style="background: none; border: none; font-size: 24px; cursor: pointer; color: #666;">&times;</button>
            </div>
            <div id="modal-body"></div>
            <div style="margin-top: 20px; text-align: right;">
                <button id="modal-close-btn" class="btn btn-primary">Close</button>
            </div>
        </div>
    </div>
    
    <?php include(APPPATH . 'views/backend/includes_bottom.php'); ?>
    
    <!-- PURE JAVASCRIPT - NO JQUERY -->
    <script>
    // ============================================
    // PURE JAVASCRIPT MESSAGES SYSTEM
    // ============================================
    
    // Global variables
    let currentTab = 'inbox';
    
    // Wait for DOM to be fully loaded
    document.addEventListener('DOMContentLoaded', function() {
        console.log('📨 Messages page loaded');
        
        // Setup tab buttons using event listeners
        document.getElementById('inbox-tab-btn').addEventListener('click', function() {
            switchTab('inbox');
        });
        
        document.getElementById('sent-tab-btn').addEventListener('click', function() {
            switchTab('sent');
        });
        
        // Setup modal close buttons
        document.getElementById('close-modal-btn').addEventListener('click', closeModal);
        document.getElementById('modal-close-btn').addEventListener('click', closeModal);
        
        // Load initial data
        loadStats();
        loadInbox();
        
        // Auto-refresh every 30 seconds
        setInterval(function() {
            if (currentTab === 'inbox') {
                loadInbox();
            } else {
                loadSentMessages();
            }
            loadStats();
        }, 30000);
        
        // Setup ESC key to close modal
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeModal();
            }
        });
        
        // Close modal when clicking outside
        document.getElementById('messageModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeModal();
            }
        });
    });
    
    // Load message statistics
    function loadStats() {
        fetch('<?php echo base_url("index.php/communication/get_stats"); ?>')
            .then(response => response.text())
            .then(text => {
                try {
                    // Clean response
                    const jsonStart = text.indexOf('{');
                    const jsonEnd = text.lastIndexOf('}');
                    
                    if (jsonStart !== -1 && jsonEnd !== -1) {
                        const cleanJson = text.substring(jsonStart, jsonEnd + 1);
                        const stats = JSON.parse(cleanJson);
                        
                        document.getElementById('total-received').textContent = stats.total_received || 0;
                        document.getElementById('unread-count').textContent = stats.unread || 0;
                        document.getElementById('total-sent').textContent = stats.total_sent || 0;
                        
                        console.log('📊 Stats loaded:', stats);
                    }
                } catch (e) {
                    console.log('⚠️ Could not load stats:', e);
                }
            })
            .catch(error => {
                console.log('⚠️ Error loading stats:', error);
            });
    }
    
    // Load inbox messages
    function loadInbox() {
        const inboxList = document.getElementById('inbox-list');
        
        inboxList.innerHTML = `
            <div class="loading">
                <div class="loading-spinner"></div>
                <p>Loading messages...</p>
            </div>
        `;
        
        fetch('<?php echo base_url("index.php/communication/get_my_messages"); ?>')
            .then(response => response.text())
            .then(text => {
                console.log('📨 Raw response:', text.substring(0, 200));
                
                try {
                    // Clean response
                    const jsonStart = text.indexOf('[');
                    const jsonEnd = text.lastIndexOf(']');
                    
                    if (jsonStart !== -1 && jsonEnd !== -1) {
                        const cleanJson = text.substring(jsonStart, jsonEnd + 1);
                        const messages = JSON.parse(cleanJson);
                        
                        console.log('✅ Messages parsed:', messages);
                        
                        if (messages.status === 'error') {
                            inboxList.innerHTML = `
                                <div class="empty-state">
                                    <i class="entypo-warning"></i>
                                    <h4>Error loading messages</h4>
                                    <p>${messages.msg}</p>
                                </div>
                            `;
                            return;
                        }
                        
                        if (!Array.isArray(messages) || messages.length === 0) {
                            inboxList.innerHTML = `
                                <div class="empty-state">
                                    <i class="entypo-inbox"></i>
                                    <h4>No messages yet</h4>
                                    <p>Messages sent to your department will appear here.</p>
                                </div>
                            `;
                            return;
                        }
                        
                        renderInboxMessages(messages);
                    } else {
                        throw new Error('No JSON found in response');
                    }
                } catch (e) {
                    console.error('❌ Parse error:', e);
                    inboxList.innerHTML = `
                        <div class="empty-state">
                            <i class="entypo-warning"></i>
                            <h4>Error loading messages</h4>
                            <p>Please try again later.</p>
                        </div>
                    `;
                }
            })
            .catch(error => {
                console.error('❌ Fetch error:', error);
                inboxList.innerHTML = `
                    <div class="empty-state">
                        <i class="entypo-warning"></i>
                        <h4>Network error</h4>
                        <p>Please check your connection.</p>
                    </div>
                `;
            });
    }
    
    // Render inbox messages
    function renderInboxMessages(messages) {
        const inboxList = document.getElementById('inbox-list');
        let html = '';
        
        messages.forEach(msg => {
            const unreadClass = msg.is_read ? '' : 'unread';
            const readBadge = msg.is_read ? '' : '<span class="badge badge-danger" style="margin-left: 10px;">New</span>';
            
            html += `
                <div class="message-item ${unreadClass}" data-id="${msg.message_id}">
                    <div class="message-header">
                        <div class="sender-info">
                            <div class="sender-avatar">
                                ${msg.from_name ? msg.from_name.charAt(0) : '?'}
                            </div>
                            <div>
                                <h5 style="margin: 0;">
                                    ${msg.from_name || 'Unknown'} ${readBadge}
                                </h5>
                                <small style="color: #666;">${msg.from_role || ''}</small>
                            </div>
                        </div>
                        <div class="message-time">
                            <i class="entypo-clock"></i> ${msg.time_ago || 'Just now'}
                        </div>
                    </div>
                    <div class="message-body">
                        ${msg.full_message || msg.message || ''}
                    </div>
                    <div class="message-actions">
                        ${!msg.is_read ? `
                        <button class="btn btn-success" onclick="window.markAsRead(${msg.message_id}, this)">
                            <i class="entypo-check"></i> Mark as Read
                        </button>
                        ` : ''}
                        <button class="btn btn-primary" onclick="window.viewMessage('${escapeHtml(msg.from_name || '')}', '${escapeHtml(msg.from_role || '')}', '${escapeHtml(msg.time_ago || '')}', '${escapeHtml(msg.full_message || msg.message || '').replace(/'/g, "\\'")}')">
                            <i class="entypo-eye"></i> View Details
                        </button>
                    </div>
                </div>
            `;
        });
        
        inboxList.innerHTML = html;
    }
    
    // Load sent messages
    function loadSentMessages() {
        const sentList = document.getElementById('sent-list');
        
        sentList.innerHTML = `
            <div class="loading">
                <div class="loading-spinner"></div>
                <p>Loading sent messages...</p>
            </div>
        `;
        
        fetch('<?php echo base_url("index.php/communication/get_sent_messages"); ?>')
            .then(response => response.text())
            .then(text => {
                try {
                    const jsonStart = text.indexOf('[');
                    const jsonEnd = text.lastIndexOf(']');
                    
                    if (jsonStart !== -1 && jsonEnd !== -1) {
                        const cleanJson = text.substring(jsonStart, jsonEnd + 1);
                        const messages = JSON.parse(cleanJson);
                        
                        if (messages.status === 'error') {
                            sentList.innerHTML = `
                                <div class="empty-state">
                                    <i class="entypo-warning"></i>
                                    <h4>Error loading messages</h4>
                                    <p>${messages.msg}</p>
                                </div>
                            `;
                            return;
                        }
                        
                        if (!Array.isArray(messages) || messages.length === 0) {
                            sentList.innerHTML = `
                                <div class="empty-state">
                                    <i class="entypo-paper-plane"></i>
                                    <h4>No sent messages</h4>
                                    <p>Messages you send will appear here.</p>
                                </div>
                            `;
                            return;
                        }
                        
                        renderSentMessages(messages);
                    }
                } catch (e) {
                    console.error('Parse error:', e);
                    sentList.innerHTML = `
                        <div class="empty-state">
                            <i class="entypo-warning"></i>
                            <h4>Error loading messages</h4>
                            <p>Please try again later.</p>
                        </div>
                    `;
                }
            })
            .catch(error => {
                console.error('Fetch error:', error);
                sentList.innerHTML = `
                    <div class="empty-state">
                        <i class="entypo-warning"></i>
                        <h4>Network error</h4>
                        <p>Please check your connection.</p>
                    </div>
                `;
            });
    }
    
    // Render sent messages
    function renderSentMessages(messages) {
        const sentList = document.getElementById('sent-list');
        let html = '';
        
        messages.forEach(msg => {
            html += `
                <div class="message-item">
                    <div class="message-header">
                        <div class="sender-info">
                            <div class="sender-avatar" style="background: #27ae60;">
                                <i class="entypo-user"></i>
                            </div>
                            <div>
                                <h5 style="margin: 0;">To: ${msg.to_dept || 'Unknown'}</h5>
                                <small style="color: #666;">Sent Message</small>
                            </div>
                        </div>
                        <div class="message-time">
                            <i class="entypo-clock"></i> ${msg.time_ago || 'Just now'}
                        </div>
                    </div>
                    <div class="message-body">
                        ${msg.full_message || msg.message || ''}
                    </div>
                    <div class="message-actions">
                        <button class="btn btn-primary" onclick="window.viewSentMessage('${escapeHtml(msg.to_dept || '')}', '${escapeHtml(msg.time_ago || '')}', '${escapeHtml(msg.full_message || msg.message || '').replace(/'/g, "\\'")}')">
                            <i class="entypo-eye"></i> View Details
                        </button>
                    </div>
                </div>
            `;
        });
        
        sentList.innerHTML = html;
    }
    
    // Switch between tabs
    function switchTab(tab) {
        console.log('Switching to tab:', tab);
        currentTab = tab;
        
        // Update tab buttons
        const tabs = document.querySelectorAll('.tab');
        tabs.forEach(t => t.classList.remove('active'));
        
        if (tab === 'inbox') {
            document.getElementById('inbox-tab-btn').classList.add('active');
            document.getElementById('inbox-tab').style.display = 'block';
            document.getElementById('sent-tab').style.display = 'none';
            loadInbox();
        } else {
            document.getElementById('sent-tab-btn').classList.add('active');
            document.getElementById('inbox-tab').style.display = 'none';
            document.getElementById('sent-tab').style.display = 'block';
            loadSentMessages();
        }
    }
    
    // Mark message as read
    function markAsRead(messageId, button) {
        fetch('<?php echo base_url("index.php/communication/mark_as_read/"); ?>' + messageId)
            .then(response => response.text())
            .then(text => {
                try {
                    const jsonStart = text.indexOf('{');
                    const jsonEnd = text.lastIndexOf('}');
                    
                    if (jsonStart !== -1 && jsonEnd !== -1) {
                        const cleanJson = text.substring(jsonStart, jsonEnd + 1);
                        const response = JSON.parse(cleanJson);
                        
                        if (response.status === 'success') {
                            // Update UI
                            const messageItem = button.closest('.message-item');
                            if (messageItem) {
                                messageItem.classList.remove('unread');
                                button.remove();
                            }
                            
                            // Update stats
                            loadStats();
                        }
                    }
                } catch (e) {
                    console.error('Error:', e);
                    alert('Error marking message as read');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Network error');
            });
    }
    
    // View message details
    function viewMessage(fromName, fromRole, timeAgo, message) {
        document.getElementById('modal-title').innerHTML = `
            <div style="display: flex; align-items: center; gap: 10px;">
                <div style="width: 40px; height: 40px; background: #3498db; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-weight: bold;">
                    ${fromName ? fromName.charAt(0) : '?'}
                </div>
                <div>
                    <div style="font-weight: bold;">${fromName || 'Unknown'}</div>
                    <div style="font-size: 12px; color: #666;">${fromRole || ''}</div>
                </div>
            </div>
        `;
        
        document.getElementById('modal-body').innerHTML = `
            <div style="color: #666; font-size: 14px; margin-bottom: 20px;">
                <i class="entypo-clock"></i> ${timeAgo || 'Just now'}
            </div>
            <div style="background: #f8f9fa; padding: 20px; border-radius: 4px; line-height: 1.6;">
                ${message.replace(/\n/g, '<br>')}
            </div>
        `;
        
        document.getElementById('messageModal').style.display = 'flex';
    }
    
    // View sent message details
    function viewSentMessage(toDept, timeAgo, message) {
        document.getElementById('modal-title').innerHTML = `
            <div style="display: flex; align-items: center; gap: 10px;">
                <div style="width: 40px; height: 40px; background: #27ae60; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white;">
                    <i class="entypo-paper-plane"></i>
                </div>
                <div>
                    <div style="font-weight: bold;">Sent to ${toDept}</div>
                    <div style="font-size: 12px; color: #666;">Outgoing Message</div>
                </div>
            </div>
        `;
        
        document.getElementById('modal-body').innerHTML = `
            <div style="color: #666; font-size: 14px; margin-bottom: 20px;">
                <i class="entypo-clock"></i> ${timeAgo || 'Just now'}
            </div>
            <div style="background: #f8f9fa; padding: 20px; border-radius: 4px; line-height: 1.6;">
                ${message.replace(/\n/g, '<br>')}
            </div>
        `;
        
        document.getElementById('messageModal').style.display = 'flex';
    }
    
    // Close modal
    function closeModal() {
        document.getElementById('messageModal').style.display = 'none';
    }
    
    // Escape HTML helper function
    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
    
    // Make functions available globally for onclick handlers
    window.switchTab = switchTab;
    window.markAsRead = markAsRead;
    window.viewMessage = viewMessage;
    window.viewSentMessage = viewSentMessage;
    window.closeModal = closeModal;
    
    console.log('✅ Messages JavaScript loaded');
    </script>
</body>
</html>