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
    
    <!-- Load existing styles from your system -->
    
    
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
        <?php include $staff_role . '/navigation.php'; ?>
        
        <div class="main-content">
        
            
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
                            
                            <div class="tabs">
                                <button class="tab active" onclick="switchTab('inbox')">
                                    <i class="entypo-inbox"></i> Inbox
                                </button>
                                <button class="tab" onclick="switchTab('sent')">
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
            
            
        </div>
    </div>
    
    <!-- Message Modal -->
    <div id="messageModal" class="modal">
        <div class="modal-content">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h4 id="modal-title" style="margin: 0;"></h4>
                <button onclick="closeModal()" style="background: none; border: none; font-size: 24px; cursor: pointer; color: #666;">&times;</button>
            </div>
            <div id="modal-body"></div>
            <div style="margin-top: 20px; text-align: right;">
                <button onclick="closeModal()" class="btn btn-primary">Close</button>
            </div>
        </div>
    </div>
    
       
    <script>
    let currentTab = 'inbox';
    
    // Load stats on page load
    $(document).ready(function() {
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
    });
    
    
    
// Load message statistics with better error handling
function loadStats() {
    console.log('📊 Loading statistics...');
    
    fetch('<?php echo base_url("index.php/communication/get_stats"); ?>')
        .then(response => {
            console.log('Stats response status:', response.status);
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}: ${response.statusText}`);
            }
            return response.text();
        })
        .then(text => {
            console.log('📊 Raw stats response:', text.substring(0, 500));
            
            // Handle empty response
            if (!text || text.trim() === '') {
                console.warn('⚠️ Empty response from stats API');
                setDefaultStats();
                return;
            }
            
            try {
                // Try to parse directly
                let data;
                try {
                    data = JSON.parse(text);
                } catch (parseError) {
                    // If direct parse fails, try to extract JSON
                    console.log('Direct parse failed, trying to extract JSON...');
                    
                    // Look for JSON object
                    const jsonStart = text.indexOf('{');
                    const jsonEnd = text.lastIndexOf('}');
                    
                    if (jsonStart !== -1 && jsonEnd !== -1) {
                        const cleanJson = text.substring(jsonStart, jsonEnd + 1);
                        data = JSON.parse(cleanJson);
                    } else {
                        // Look for JSON array
                        const arrayStart = text.indexOf('[');
                        const arrayEnd = text.lastIndexOf(']');
                        
                        if (arrayStart !== -1 && arrayEnd !== -1) {
                            const cleanJson = text.substring(arrayStart, arrayEnd + 1);
                            data = JSON.parse(cleanJson);
                        } else {
                            throw new Error('No JSON found in response');
                        }
                    }
                }
                
                console.log('📊 Parsed stats data:', data);
                
                // Check if it's an error object
                if (data.status === 'error') {
                    console.error('Stats API error:', data.msg);
                    setDefaultStats();
                    return;
                }
                
                // Check if it's an array (should be object)
                if (Array.isArray(data)) {
                    console.warn('⚠️ Stats API returned array instead of object');
                    if (data.length > 0 && typeof data[0] === 'object') {
                        // Use first object if array contains objects
                        data = data[0];
                    } else {
                        setDefaultStats();
                        return;
                    }
                }
                
                // Update stats display
                document.getElementById('total-received').textContent = 
                    data.total_received !== undefined ? data.total_received : 0;
                document.getElementById('unread-count').textContent = 
                    data.unread !== undefined ? data.unread : 0;
                document.getElementById('total-sent').textContent = 
                    data.total_sent !== undefined ? data.total_sent : 0;
                
                console.log('✅ Stats loaded successfully');
                
            } catch (e) {
                console.error('❌ Stats parse error:', e.message);
                console.error('Response text:', text.substring(0, 300));
                setDefaultStats();
            }
        })
        .catch(error => {
            console.error('❌ Stats fetch error:', error);
            setDefaultStats();
        });
}

// Set default stats
function setDefaultStats() {
    console.log('🔄 Setting default stats');
    document.getElementById('total-received').textContent = '0';
    document.getElementById('unread-count').textContent = '0';
    document.getElementById('total-sent').textContent = '0';
}

// Load inbox messages with better error handling
// Enhanced debug version
function loadInbox() {
    console.log('📥 Loading inbox for current user...');
    
    const inboxList = document.getElementById('inbox-list');
    inboxList.innerHTML = `
        <div class="loading">
            <div class="loading-spinner"></div>
            <p>Loading messages...</p>
        </div>
    `;
    
    fetch('<?php echo base_url("index.php/communication/get_my_messages"); ?>')
        .then(response => {
            console.log('📨 Inbox response status:', response.status, response.statusText);
            console.log('📨 Response headers:', [...response.headers.entries()]);
            return response.text();
        })
        .then(text => {
            console.log('📨 Full raw response:', text);
            
            // Check if it's empty
            if (!text || text.trim() === '') {
                console.error('❌ Empty response from server');
                showInboxError('Server returned empty response');
                return;
            }
            
            try {
                let data;
                
                // Try to parse as JSON directly
                try {
                    data = JSON.parse(text);
                    console.log('✅ Direct JSON parse successful');
                } catch (e1) {
                    console.log('⚠️ Direct parse failed, trying to extract JSON...');
                    
                    // Look for JSON in the response
                    const jsonMatch = text.match(/\[[\s\S]*\]|\{[\s\S]*\}/);
                    if (jsonMatch) {
                        data = JSON.parse(jsonMatch[0]);
                        console.log('✅ Extracted JSON parse successful');
                    } else {
                        throw new Error('No JSON found in response');
                    }
                }
                
                console.log('📨 Parsed data:', data);
                
                // Handle different response formats
                if (data.status === 'error') {
                    console.error('❌ API returned error:', data.msg);
                    showInboxError(data.msg || 'Server error');
                    return;
                }
                
                if (!Array.isArray(data)) {
                    console.error('❌ Expected array but got:', typeof data);
                    showInboxError('Invalid data format received');
                    return;
                }
                
                if (data.length === 0) {
                    console.log('ℹ️ No messages found (empty array)');
                    inboxList.innerHTML = `
                        <div class="empty-state">
                            <i class="entypo-inbox"></i>
                            <h4>No messages yet</h4>
                            <p>Messages sent to your department will appear here.</p>
                            <button onclick="debugWhyEmpty()" class="btn btn-primary" style="margin-top: 10px;">
                                <i class="entypo-help"></i> Debug Why Empty
                            </button>
                        </div>
                    `;
                    return;
                }
                
                console.log(`✅ Found ${data.length} messages`);
                renderInboxMessages(data);
                
            } catch (e) {
                console.error('❌ Parse error:', e);
                console.error('❌ Response text was:', text.substring(0, 500));
                showInboxError('Failed to parse server response: ' + e.message);
            }
        })
        .catch(error => {
            console.error('❌ Network error:', error);
            showInboxError('Network error: ' + error.message);
        });
}

// Debug why empty
function debugWhyEmpty() {
    console.log('🔍 Debugging why inbox is empty...');
    
    // Open debug endpoint in new tab
    window.open('<?php echo base_url("index.php/communication/debug_inbox"); ?>', '_blank');
    
    // Also test the API directly
    fetch('<?php echo base_url("index.php/communication/test_data_flow"); ?>')
        .then(response => response.text())
        .then(text => {
            console.log('🔍 Data flow test output:', text.substring(0, 1000));
        });
}

// Call debug on page load
document.addEventListener('DOMContentLoaded', function() {
    console.log('👤 Current user session (from PHP):');
    console.log('- Staff Role: <?php echo $staff_role; ?>');
    console.log('- Staff Name: <?php echo $staff_name; ?>');
    
    // Auto-debug after 3 seconds if still empty
    setTimeout(() => {
        const inboxList = document.getElementById('inbox-list');
        if (inboxList.innerHTML.includes('No messages yet') || 
            inboxList.innerHTML.includes('Loading messages')) {
            console.log('🕒 3 seconds passed, auto-debugging...');
            debugWhyEmpty();
        }
    }, 3000);
});

// Process inbox messages
function processInboxMessages(messages) {
    const inboxList = document.getElementById('inbox-list');
    
    if (!Array.isArray(messages)) {
        showInboxError('Invalid data format received');
        return;
    }
    
    if (messages.length === 0) {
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
}

// Show inbox error
function showInboxError(message) {
    const inboxList = document.getElementById('inbox-list');
    inboxList.innerHTML = `
        <div class="empty-state">
            <i class="entypo-warning"></i>
            <h4>Error loading messages</h4>
            <p>${message}</p>
            <button onclick="loadInbox()" class="btn btn-primary" style="margin-top: 10px;">
                <i class="entypo-arrows-ccw"></i> Try Again
            </button>
        </div>
    `;
}

// Load sent messages with better filtering
function loadSentMessages() {
    const sentList = document.getElementById('sent-list');
    
    sentList.innerHTML = `
        <div class="loading">
            <div class="loading-spinner"></div>
            <p>Loading your sent messages...</p>
        </div>
    `;
    
    fetch('<?php echo base_url("index.php/communication/get_sent_messages"); ?>')
        .then(response => {
            if (!response.ok) {
                throw new Error('Sent API error: ' + response.status);
            }
            return response.text();
        })
        .then(text => {
            console.log('📤 Raw sent response received');
            
            try {
                if (text.trim().startsWith('[')) {
                    const messages = JSON.parse(text);
                    processSentMessages(messages);
                } else {
                    const jsonStart = text.indexOf('[');
                    const jsonEnd = text.lastIndexOf(']');
                    const objStart = text.indexOf('{');
                    const objEnd = text.lastIndexOf('}');
                    
                    if (jsonStart !== -1 && jsonEnd !== -1) {
                        const cleanJson = text.substring(jsonStart, jsonEnd + 1);
                        const messages = JSON.parse(cleanJson);
                        processSentMessages(messages);
                    } else if (objStart !== -1 && objEnd !== -1) {
                        const cleanJson = text.substring(objStart, objEnd + 1);
                        const result = JSON.parse(cleanJson);
                        
                        if (result.status === 'error') {
                            showSentError(result.msg || 'Unknown error');
                        } else if (Array.isArray(result)) {
                            processSentMessages(result);
                        } else {
                            showSentError('Invalid response format');
                        }
                    } else {
                        throw new Error('No valid JSON found');
                    }
                }
            } catch (e) {
                console.error('❌ Sent parse error:', e.message);
                showSentError('Failed to parse response');
            }
        })
        .catch(error => {
            console.error('❌ Sent fetch error:', error);
            showSentError('Network error: ' + error.message);
        });
}

// Process sent messages
function processSentMessages(messages) {
    const sentList = document.getElementById('sent-list');
    
    if (!Array.isArray(messages)) {
        showSentError('Invalid data format received');
        return;
    }
    
    if (messages.length === 0) {
        sentList.innerHTML = `
            <div class="empty-state">
                <i class="entypo-paper-plane"></i>
                <h4>No sent messages</h4>
                <p>Messages you send will appear here.</p>
            </div>
        `;
        return;
    }
    
    console.log(`✅ Showing ${messages.length} sent messages (filtered to current user)`);
    renderSentMessages(messages);
}

// Show sent error
function showSentError(message) {
    const sentList = document.getElementById('sent-list');
    sentList.innerHTML = `
        <div class="empty-state">
            <i class="entypo-warning"></i>
            <h4>Error loading sent messages</h4>
            <p>${message}</p>
            <button onclick="loadSentMessages()" class="btn btn-primary" style="margin-top: 10px;">
                <i class="entypo-arrows-ccw"></i> Try Again
            </button>
        </div>
    `;
}
    
    // Load inbox messages
    function loadInbox() {
        $('#inbox-list').html(`
            <div class="loading">
                <div class="loading-spinner"></div>
                <p>Loading messages...</p>
            </div>
        `);
        
        $.ajax({
            url: '<?php echo base_url("index.php/communication/get_my_messages"); ?>',
            type: 'GET',
            dataType: 'json',
            success: function(messages) {
                if (messages.status === 'error') {
                    $('#inbox-list').html(`
                        <div class="empty-state">
                            <i class="entypo-warning"></i>
                            <h4>Error loading messages</h4>
                            <p>${messages.msg}</p>
                        </div>
                    `);
                    return;
                }
                
                if (messages.length === 0) {
                    $('#inbox-list').html(`
                        <div class="empty-state">
                            <i class="entypo-inbox"></i>
                            <h4>No messages yet</h4>
                            <p>Messages sent to your department will appear here.</p>
                        </div>
                    `);
                    return;
                }
                
                let html = '';
                messages.forEach(function(msg) {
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
                                <button class="btn btn-success" onclick="markAsRead(${msg.message_id}, this)">
                                    <i class="entypo-check"></i> Mark as Read
                                </button>
                                ` : ''}
                                <button class="btn btn-primary" onclick="viewMessage(${msg.message_id}, '${msg.from_name || ''}', '${msg.from_role || ''}', '${msg.time_ago || ''}', '${(msg.full_message || msg.message || '').replace(/'/g, "\\'")}')">
                                    <i class="entypo-eye"></i> View Details
                                </button>
                            </div>
                        </div>
                    `;
                });
                
                $('#inbox-list').html(html);
            },
            error: function() {
                $('#inbox-list').html(`
                    <div class="empty-state">
                        <i class="entypo-warning"></i>
                        <h4>Error loading messages</h4>
                        <p>Please try again later.</p>
                    </div>
                `);
            }
        });
    }
    
    // Load sent messages
    function loadSentMessages() {
        $('#sent-list').html(`
            <div class="loading">
                <div class="loading-spinner"></div>
                <p>Loading sent messages...</p>
            </div>
        `);
        
        $.ajax({
            url: '<?php echo base_url("index.php/communication/get_sent_messages"); ?>',
            type: 'GET',
            dataType: 'json',
            success: function(messages) {
                if (messages.status === 'error') {
                    $('#sent-list').html(`
                        <div class="empty-state">
                            <i class="entypo-warning"></i>
                            <h4>Error loading messages</h4>
                            <p>${messages.msg}</p>
                        </div>
                    `);
                    return;
                }
                
                if (messages.length === 0) {
                    $('#sent-list').html(`
                        <div class="empty-state">
                            <i class="entypo-paper-plane"></i>
                            <h4>No sent messages</h4>
                            <p>Messages you send will appear here.</p>
                        </div>
                    `);
                    return;
                }
                
                let html = '';
                messages.forEach(function(msg) {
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
                                <button class="btn btn-primary" onclick="viewSentMessage('${msg.to_dept || ''}', '${msg.time_ago || ''}', '${(msg.full_message || msg.message || '').replace(/'/g, "\\'")}')">
                                    <i class="entypo-eye"></i> View Details
                                </button>
                            </div>
                        </div>
                    `;
                });
                
                $('#sent-list').html(html);
            },
            error: function() {
                $('#sent-list').html(`
                    <div class="empty-state">
                        <i class="entypo-warning"></i>
                        <h4>Error loading messages</h4>
                        <p>Please try again later.</p>
                    </div>
                `);
            }
        });
    }
    
    // Switch between tabs
    function switchTab(tab) {
        currentTab = tab;
        
        // Update tab buttons
        $('.tab').removeClass('active');
        $(`.tab:contains(${tab === 'inbox' ? 'Inbox' : 'Sent'})`).addClass('active');
        
        // Show/hide content
        if (tab === 'inbox') {
            $('#inbox-tab').show();
            $('#sent-tab').hide();
            loadInbox();
        } else {
            $('#inbox-tab').hide();
            $('#sent-tab').show();
            loadSentMessages();
        }
    }
    
    // Mark message as read
    function markAsRead(messageId, button) {
        $.ajax({
            url: '<?php echo base_url("index.php/communication/mark_as_read/"); ?>' + messageId,
            type: 'GET',
            dataType: 'json',
            success: function(response) {
                if (response.status === 'success') {
                    // Update UI
                    $(button).closest('.message-item').removeClass('unread');
                    $(button).remove();
                    
                    // Update stats
                    loadStats();
                    
                    // Update notification badge on parent page
                    if (window.opener) {
                        window.opener.updateNotificationBadge && window.opener.updateNotificationBadge();
                    }
                }
            },
            error: function() {
                alert('Error marking message as read');
            }
        });
    }
    
    // View message details
    function viewMessage(messageId, fromName, fromRole, timeAgo, message) {
        $('#modal-title').html(`
            <div style="display: flex; align-items: center; gap: 10px;">
                <div style="width: 40px; height: 40px; background: #3498db; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-weight: bold;">
                    ${fromName ? fromName.charAt(0) : '?'}
                </div>
                <div>
                    <div style="font-weight: bold;">${fromName || 'Unknown'}</div>
                    <div style="font-size: 12px; color: #666;">${fromRole || ''}</div>
                </div>
            </div>
        `);
        
        $('#modal-body').html(`
            <div style="color: #666; font-size: 14px; margin-bottom: 20px;">
                <i class="entypo-clock"></i> ${timeAgo || 'Just now'}
            </div>
            <div style="background: #f8f9fa; padding: 20px; border-radius: 4px; line-height: 1.6;">
                ${message.replace(/\n/g, '<br>')}
            </div>
        `);
        
        $('#messageModal').show();
    }
    
    // View sent message details
    function viewSentMessage(toDept, timeAgo, message) {
        $('#modal-title').html(`
            <div style="display: flex; align-items: center; gap: 10px;">
                <div style="width: 40px; height: 40px; background: #27ae60; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white;">
                    <i class="entypo-paper-plane"></i>
                </div>
                <div>
                    <div style="font-weight: bold;">Sent to ${toDept}</div>
                    <div style="font-size: 12px; color: #666;">Outgoing Message</div>
                </div>
            </div>
        `);
        
        $('#modal-body').html(`
            <div style="color: #666; font-size: 14px; margin-bottom: 20px;">
                <i class="entypo-clock"></i> ${timeAgo || 'Just now'}
            </div>
            <div style="background: #f8f9fa; padding: 20px; border-radius: 4px; line-height: 1.6;">
                ${message.replace(/\n/g, '<br>')}
            </div>
        `);
        
        $('#messageModal').show();
    }
    
    // Close modal
    function closeModal() {
        $('#messageModal').hide();
    }
    
    // Close modal on ESC key
    $(document).keydown(function(e) {
        if (e.keyCode === 27) { // ESC key
            closeModal();
        }
    });
    
    // Close modal when clicking outside
    $('#messageModal').click(function(e) {
        if (e.target === this) {
            closeModal();
        }
    });
    </script>
</body>
</html>