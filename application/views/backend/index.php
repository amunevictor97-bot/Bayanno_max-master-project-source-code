<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
$system_name    = $this->db->get_where('settings', array('type' => 'system_name'))->row()->description;
$system_title   = $this->db->get_where('settings', array('type' => 'system_title'))->row()->description;
$text_align     = $this->db->get_where('settings', array('type' => 'text_align'))->row()->description;
$account_type   = $this->session->userdata('login_type');
?>
<!DOCTYPE html>
<html lang="en" dir="<?php if ($text_align == 'right-to-left') echo 'rtl'; ?>">

<head>
    <title><?php echo $page_title; ?> - <?php echo $system_title; ?></title>

    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="description" content="Bayanno Hospital Management System - Creativeitem" />
    <meta name="author" content="Creativeitem" />

    <?php include 'includes_top.php'; ?>

    <!-- ✅ Chat Widget Styles -->
    <style>
        body, html {
            height: 100%;
            margin: 0;
            padding: 0;
            overflow-x: hidden;
        }

        #chat-floater {
            position: fixed;
            bottom: 20px;
            right: 20px;
            width: 300px;
            background: #fff;
            border: 1px solid #ccc;
            border-radius: 10px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
            z-index: 999999;
            font-family: Arial, sans-serif;
            overflow: hidden;
        }

        #chat-header {
            background: linear-gradient(135deg, #007bff, #0056b3);
            color: #fff;
            padding: 12px 15px;
            border-radius: 10px 10px 0 0;
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 14px;
            font-weight: 600;
            user-select: none;
        }

        #chat-toggle {
            font-size: 16px;
            font-weight: bold;
        }

        #chat-content {
            display: none;
            max-height: 400px;
            overflow-y: auto;
            padding: 15px;
            background: #fff;
        }

        .staff-item {
            margin: 8px 0;
            padding: 8px 10px;
            cursor: pointer;
            border-bottom: 1px solid #f1f1f1;
            border-radius: 5px;
            transition: background 0.2s;
        }

        .staff-item:hover {
            background: #f5f5f5;
        }

        .status-indicator {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 8px;
        }
        #unread-count {
            background-color: red !important;
    color: #fff !important;
    border-radius: 50%;
    min-width: 18px;
    height: 18px;
    line-height: 18px;
    display: inline-block;
    text-align: center;
    font-size: 11px;
    font-weight: bold;
    padding: 0 6px;
}

        
        
        /* ✅ Add styles for mini chat window */
        #mini-chat-window {
            position: fixed;
            bottom: 80px;
            right: 340px;
            width: 320px;
            height: 420px;
            background: #fff;
            border: 1px solid #ccc;
            border-radius: 10px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.3);
            z-index: 999999;
            display: none;
            font-family: Arial, sans-serif;
        }
        
        #mini-chat-messages {
            height: 300px;
            overflow-y: auto;
            padding: 10px;
            background: #f9f9f9;
        }
    </style>
</head>

<body class="page-body">
    <div class="page-container <?php if ($text_align == 'right-to-left') echo 'right-sidebar'; ?> <?php if ($page_name == 'frontend') echo 'sidebar-collapsed'; ?>">
        <?php include $account_type . '/navigation.php'; ?>
        <div class="main-content">

            <?php include 'header.php'; ?>

            <h3 style="margin:20px 0px; color:#818da1; font-weight:200;">
                <i class="entypo-right-circled"></i>
                <?php echo $page_title; ?>
            </h3>

            <?php include $account_type . '/' . $page_name . '.php'; ?>

            <?php include 'footer.php'; ?>
        </div>
    </div>

    <?php include 'modal.php'; ?>
    <?php include 'includes_bottom.php'; ?>

    <!-- ✅ MAIN CHAT WIDGET -->
<!-- ✅ DEPARTMENT MESSAGING WIDGET -->
<?php if (isset($page_name) && $page_name == 'dashboard') : ?>


<div id="chat-floater">
    <div id="chat-header">
        <strong>📨 Send Message</strong>
        <span id="chat-toggle">+</span>
    </div>
    <div id="chat-content" style="display: none;">
        <div style="padding: 15px;">
            <div class="form-group">
                <label>To Department:</label>
                <select id="dept-select" class="form-control" style="width:100%;">
                    <option value="">Select Department...</option>
                </select>
            </div>
            <div class="form-group">
                <label>Message:</label>
                <textarea id="dept-message" 
                         class="form-control" 
                         rows="4" 
                         placeholder="Type your message here..."
                         style="width:100%; resize:vertical;"></textarea>
            </div>
            <button id="send-message-btn" 
                    class="btn btn-primary btn-block"
                    style="margin-top:10px;">
                <i class="entypo-paper-plane"></i> Send Message
            </button>
        </div>
    </div>
</div>

<!-- ✅ MESSAGES MODAL (for viewing messages) -->
<!-- ✅ MESSAGES MODAL -->
<div class="modal fade" id="messagesModal" tabindex="-1" role="dialog">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">

      <div class="modal-header">
        <h4 class="modal-title">Department Messages</h4>
        <button type="button" class="close" data-dismiss="modal">&times;</button>
      </div>

      <div class="modal-body">
        
        <div id="messages-inbox" class="message-tab mt-3">
  <div class="text-center">Loading messages...</div>
</div>

        <!-- 📤 Sent Container -->
        <div id="messages-sent" class="message-tab mt-3" style="display: none;"></div>
      </div>

    </div>
  </div>
</div>


<!-- ✅ THREAD CHAT MODAL -->
<div class="modal fade" id="threadModal" tabindex="-1" role="dialog">
  <div class="modal-dialog modal-md" role="document">
    <div class="modal-content">

      <div class="modal-header">
        <h4 class="modal-title">Message Thread</h4>
        <button type="button" class="close" data-dismiss="modal">&times;</button>
      </div>

      <div class="modal-body">
        <div id="thread-messages" class="mb-3">Loading thread...</div>
        <textarea id="thread-reply" class="form-control" rows="2" placeholder="Type your reply..."></textarea>
        <button id="send-thread-reply" class="btn btn-primary btn-block mt-2" data-message-id="">Send Reply</button>
      </div>

    </div>
  </div>
</div>

<script>
(function () {
    'use strict';

    const CURRENT_DEPT = "<?php echo ucfirst($this->session->userdata('login_type')); ?>";
    const CURRENT_USER_ID = Number("<?php echo $this->session->userdata('staff_id'); ?>") || 0;

    const URLS = {
        getDepartments: '<?php echo base_url("index.php/communication/get_departments"); ?>',
        sendDeptMessage: '<?php echo base_url("index.php/communication/send_dept_message"); ?>',
        getAllMessages: '<?= base_url("index.php/communication/get_all_messages"); ?>',
        getThread: '<?= base_url("index.php/communication/get_thread"); ?>',
        sendThreadReply: '<?php echo base_url("index.php/communication/send_thread_reply"); ?>',
        markAsRead: '<?= base_url("index.php/communication/mark_as_read/"); ?>',
        getUnreadCount: '<?= base_url("index.php/communication/get_unread_count"); ?>',
        getRecent: '<?= base_url("index.php/communication/get_recent"); ?>'
    };

    const state = {
        chatExpanded: false,
        sendingDeptMessage: false,
        sendingThreadReply: false,
        unreadInterval: null,
        recentInterval: null,
        departmentsLoaded: false,
        currentThreadId: null
    };

    function qs(selector, root = document) {
        return root.querySelector(selector);
    }

    function qsa(selector, root = document) {
        return Array.from(root.querySelectorAll(selector));
    }

    async function fetchJSON(url, options = {}) {
        const response = await fetch(url, options);
        if (!response.ok) {
            throw new Error(`HTTP ${response.status}`);
        }
        return response.json();
    }

    function escapeHtml(value) {
        const div = document.createElement('div');
        div.textContent = value == null ? '' : String(value);
        return div.innerHTML;
    }

    function nl2br(value) {
        return escapeHtml(value).replace(/\n/g, '<br>');
    }

    function showAlert(message) {
        alert(message);
    }

    function init() {
        bindStaticEvents();
        initChatWidget();
        startPolling();
        updateUnreadCount();
        loadNotificationMessages();
    }

    function bindStaticEvents() {
        const chatHeader = qs('#chat-header');
        const chatToggle = qs('#chat-toggle');
        const sendBtn = qs('#send-message-btn');
        const messageInput = qs('#dept-message');

        if (chatHeader) {
            chatHeader.addEventListener('click', toggleChat);
        }

        if (chatToggle) {
            chatToggle.addEventListener('click', function (e) {
                e.stopPropagation();
                toggleChat(e);
            });
        }

        if (sendBtn) {
            sendBtn.addEventListener('click', handleSendMessage);
        }

        if (messageInput) {
            messageInput.addEventListener('keydown', function (e) {
                if (e.key === 'Enter' && !e.shiftKey) {
                    e.preventDefault();
                    handleSendMessage();
                }
            });
        }

        $(document)
            .off('show.bs.modal.chatMessages', '#messagesModal')
            .on('show.bs.modal.chatMessages', '#messagesModal', function () {
                loadMessagesModal();
            });

        $(document)
            .off('click.chatTabs', '#messageTabs .nav-link')
            .on('click.chatTabs', '#messageTabs .nav-link', function (e) {
                e.preventDefault();
                switchMessageTab($(this).data('tab'));
            });

        $(document)
            .off('click.chatThreadItem', '.message-thread-item')
            .on('click.chatThreadItem', '.message-thread-item', function () {
                const messageId = $(this).data('id');
                if (messageId) {
                    openThreadModal(messageId);
                }
            });

        $(document)
            .off('click.chatReply', '#send-thread-reply')
            .on('click.chatReply', '#send-thread-reply', function () {
                sendThreadReply();
            });

        $('#threadModal')
            .off('hidden.bs.modal.chatThread')
            .on('hidden.bs.modal.chatThread', function () {
                state.currentThreadId = null;
                const replyBox = qs('#thread-reply');
                const threadContainer = qs('#thread-messages');
                const replyBtn = qs('#send-thread-reply');

                if (replyBox) replyBox.value = '';
                if (threadContainer) threadContainer.innerHTML = '';
                if (replyBtn) replyBtn.setAttribute('data-message-id', '');
            });
    }

    function initChatWidget() {
        const chatContent = qs('#chat-content');
        const chatToggle = qs('#chat-toggle');

        if (chatContent) {
            chatContent.style.display = 'none';
        }

        if (chatToggle) {
            chatToggle.textContent = '+';
        }
    }

    function toggleChat(e) {
        if (e) e.stopPropagation();

        const chatContent = qs('#chat-content');
        const chatToggle = qs('#chat-toggle');

        if (!chatContent || !chatToggle) return;

        state.chatExpanded = !state.chatExpanded;
        chatContent.style.display = state.chatExpanded ? 'block' : 'none';
        chatToggle.textContent = state.chatExpanded ? '−' : '+';

        if (state.chatExpanded && !state.departmentsLoaded) {
            loadDepartments();
        }
    }

    async function loadDepartments() {
        const select = qs('#dept-select');
        if (!select) return;

        try {
            const departments = await fetchJSON(URLS.getDepartments);
            select.innerHTML = '<option value="">Select Department...</option>';

            if (Array.isArray(departments)) {
                departments.forEach(function (dept) {
                    const option = document.createElement('option');
                    option.value = dept.dept_id;
                    option.textContent = dept.name;
                    select.appendChild(option);
                });
            }

            state.departmentsLoaded = true;
        } catch (error) {
            console.error('Failed to load departments:', error);
            showAlert('❌ Could not load departments.');
        }
    }

    async function handleSendMessage() {
        if (state.sendingDeptMessage) return;

        const deptSelect = qs('#dept-select');
        const messageInput = qs('#dept-message');
        const sendBtn = qs('#send-message-btn');

        if (!deptSelect || !messageInput || !sendBtn) return;

        const deptId = deptSelect.value.trim();
        const message = messageInput.value.trim();

        if (!deptId || !message) {
            showAlert('Please fill out both fields');
            return;
        }

        state.sendingDeptMessage = true;
        sendBtn.disabled = true;
        sendBtn.innerHTML = 'Sending...';

        try {
            const formData = new FormData();
            formData.append('to_dept', deptId);
            formData.append('message', message);

            const result = await fetchJSON(URLS.sendDeptMessage, {
                method: 'POST',
                body: formData
            });

            if (result && result.status === 'success') {
                messageInput.value = '';
                deptSelect.value = '';
                showAlert('✅ Message sent!');
                loadMessagesModal();
                loadNotificationMessages();
                updateUnreadCount();
            } else {
                showAlert('❌ Failed to send');
            }
        } catch (error) {
            console.error('Send department message failed:', error);
            showAlert('❌ Network or server error while sending message.');
        } finally {
            state.sendingDeptMessage = false;
            sendBtn.disabled = false;
            sendBtn.innerHTML = '<i class="entypo-paper-plane"></i> Send Message';
        }
    }

    async function loadMessagesModal() {
    const inbox = qs('#messages-inbox');
    if (!inbox) return;

    inbox.innerHTML = '<div class="text-center">Loading messages...</div>';

    try {
        const threads = await fetchJSON(URLS.getAllMessages);

        if (!Array.isArray(threads) || threads.length === 0) {
            inbox.innerHTML = '<div class="alert alert-info">No messages found.</div>';
            return;
        }

        let html = '<ul class="list-group">';

        threads.forEach(function (thread) {
            const unread = Number(thread.unread_count) > 0;
            const unreadClass = unread ? 'font-weight-bold' : '';
            const greenDot = unread ? '<span style="color:green;font-size:12px;">●</span> ' : '';

            const senderName = escapeHtml(thread.latest_from_name || thread.from_name || 'Unknown');
            const senderRole = escapeHtml(thread.latest_from_role || thread.from_role || '');
            const timeAgo = escapeHtml(thread.latest_time_ago || thread.time_ago || '');
            const body = nl2br(thread.latest_message || thread.root_message || '');
            const messageId = Number(thread.thread_id || thread.message_id) || 0;
            const totalMessages = Number(thread.total_messages) || 0;

            html += `
                <li class="list-group-item message-thread-item ${unreadClass}"
                    data-id="${messageId}"
                    style="cursor:pointer;">
                    ${greenDot}
                    <strong>${senderName} (${senderRole})</strong>
                    <span class="float-right text-muted small">${timeAgo}</span>
                    <p class="mb-1">${body}</p>
                    <small class="text-muted">${totalMessages} message(s)</small>
                </li>
            `;
        });

        html += '</ul>';
        inbox.innerHTML = html;

    } catch (error) {
        console.error('Failed to load messages modal:', error);
        inbox.innerHTML = '<div class="alert alert-danger">Could not load messages.</div>';
    }
}

    

    async function openThreadModal(messageId) {
        if (!messageId) return;

        state.currentThreadId = Number(messageId);

        const threadModal = $('#threadModal');
        const threadMessages = qs('#thread-messages');
        const replyBtn = qs('#send-thread-reply');

        if (threadMessages) {
            threadMessages.innerHTML = '<div class="text-center">Loading thread...</div>';
        }

        if (replyBtn) {
            replyBtn.setAttribute('data-message-id', String(messageId));
        }

        threadModal.modal('show');

        try {
            await fetch(URLS.markAsRead + messageId, { method: 'GET' }).catch(() => null);

            const messages = await fetchJSON(URLS.getThread + '?message_id=' + encodeURIComponent(messageId));

            if (!Array.isArray(messages) || messages.length === 0) {
                if (threadMessages) {
                    threadMessages.innerHTML = '<div class="alert alert-info">No thread messages found.</div>';
                }
                updateUnreadCount();
                loadNotificationMessages();
                return;
            }

            let html = '';

            messages.forEach(function (msg) {
                const fromStaffId = Number(msg.from_staff_id) || 0;
                const isMine = fromStaffId === CURRENT_USER_ID;
                const senderName = isMine ? 'You' : escapeHtml(msg.sender_name || msg.from_name || 'Unknown');
                const senderRole = escapeHtml(msg.sender_role || msg.from_role || '');
                const timeAgo = escapeHtml(msg.time_ago || '');
                const body = nl2br(msg.message || '');

                html += `
                    <div class="chat-bubble ${isMine ? 'text-right' : 'text-left'} mb-2">
                        <div class="alert ${isMine ? 'alert-info' : 'alert-secondary'}" style="display:inline-block; max-width:80%; text-align:left;">
                            <strong>${senderName} (${senderRole})</strong><br>
                            ${body}<br>
                            <small class="text-muted">${timeAgo}</small>
                        </div>
                    </div>
                `;
            });

            if (threadMessages) {
                threadMessages.innerHTML = html;
                threadMessages.scrollTop = threadMessages.scrollHeight;
            }

            updateUnreadCount();
            loadNotificationMessages();
        } catch (error) {
            console.error('Failed to load thread:', error);
            if (threadMessages) {
                threadMessages.innerHTML = '<div class="alert alert-danger">Could not load thread.</div>';
            }
        }
    }

    async function sendThreadReply() {
        if (state.sendingThreadReply) return;

        const replyBtn = qs('#send-thread-reply');
        const replyBox = qs('#thread-reply');

        if (!replyBtn || !replyBox) return;

        const messageId = Number(replyBtn.getAttribute('data-message-id')) || 0;
        const message = replyBox.value.trim();

        if (!messageId) {
            showAlert('No active thread selected.');
            return;
        }

        if (!message) {
            showAlert('Please type a reply');
            return;
        }

        state.sendingThreadReply = true;
        replyBtn.disabled = true;
        replyBtn.textContent = 'Sending...';

        try {
            const result = await fetchJSON(URLS.sendThreadReply, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({
                    parent_id: messageId,
                    message: message
                })
            });

            if (result && result.status === 'success') {
                replyBox.value = '';
                await openThreadModal(messageId);
                loadMessagesModal();
            } else {
                showAlert('❌ Failed to send reply.');
            }
        } catch (error) {
            console.error('Reply send failed:', error);
            showAlert('❌ Network or server error while sending reply.');
        } finally {
            state.sendingThreadReply = false;
            replyBtn.disabled = false;
            replyBtn.textContent = 'Send Reply';
        }
    }

    async function updateUnreadCount() {
    const badge = qs('#unread-count');
    try {
        const data = await fetchJSON(URLS.getUnreadCount);
        const count = Number(data.unread) || 0;

        if (badge) {
            badge.textContent = String(count);
            badge.style.display = count > 0 ? 'inline-block' : 'none';

            if (count > 0) {
                badge.style.backgroundColor = '#dc3545'; // red
                badge.style.color = '#fff';
            }
        }
    } catch (error) {
        console.error('Unread count failed:', error);
    }
}

    async function loadNotificationMessages() {
        const messageList = qs('#message-list');
        if (!messageList) return;

        try {
            const messages = await fetchJSON(URLS.getRecent);

            if (!Array.isArray(messages)) {
                messageList.innerHTML = '<li class="text-danger p-2">Error loading messages</li>';
                return;
            }

            const latest = messages.slice(0, 5);
            const unreadOnly = latest.filter(function (msg) {
                return Number(msg.is_read) === 0 || msg.is_read === false || msg.is_read === '0';
            });

            if (unreadOnly.length === 0) {
                messageList.innerHTML = '<li class="text-muted p-2">No new messages</li>';
                return;
            }

            let html = '';
            unreadOnly.forEach(function (msg) {
                const messageId = Number(msg.message_id) || 0;
                const fromName = escapeHtml(msg.from_name || 'Unknown');
                const fromRole = escapeHtml(msg.from_role || '');
                const preview = escapeHtml((msg.message || '').substring(0, 40));
                const timeAgo = escapeHtml(msg.time_ago || '');

                html += `
                    <li class="notification-thread-item"
                        data-id="${messageId}"
                        style="padding:10px; border-bottom:1px solid #eee; cursor:pointer;">
                        <strong>${fromName} (${fromRole})</strong>
                        <div style="font-size:12px; color:#666;">${preview}...</div>
                        <div style="font-size:11px; color:#999;">${timeAgo}</div>
                    </li>
                `;
            });

            messageList.innerHTML = html;
        } catch (error) {
            console.error('Notification messages failed:', error);
            if (messageList) {
                messageList.innerHTML = '<li class="text-danger p-2">Error loading messages</li>';
            }
        }
    }

    async function openNotificationThread(messageId) {
        if (!messageId) return;

        try {
            await fetch(URLS.markAsRead + messageId, { method: 'GET' }).catch(() => null);
        } finally {
            loadNotificationMessages();
            updateUnreadCount();
            openThreadModal(messageId);
        }
    }

    function startPolling() {
        if (state.unreadInterval) {
            clearInterval(state.unreadInterval);
        }

        if (state.recentInterval) {
            clearInterval(state.recentInterval);
        }

        state.unreadInterval = setInterval(updateUnreadCount, 15000);
        state.recentInterval = setInterval(loadNotificationMessages, 15000);
    }

    $(document)
        .off('click.chatNotification', '.notification-thread-item')
        .on('click.chatNotification', '.notification-thread-item', function () {
            const messageId = $(this).data('id');
            if (messageId) {
                openNotificationThread(messageId);
            }
        });

    document.addEventListener('DOMContentLoaded', init);
})();
</script>
<?php endif; ?>



</body>
</html>