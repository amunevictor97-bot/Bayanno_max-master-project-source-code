<!-- application/views/chat_widget.php -->
<?php
$current_staff_id = $this->session->userdata('staff_id');
if (!$current_staff_id) {
    return; // Don't show chat if not logged in
}
?>
<!-- Simple Chat Widget -->
<div id="chat-floater" style="position:fixed;bottom:20px;right:20px;width:300px;background:white;border:1px solid #ccc;border-radius:10px;box-shadow:0 2px 10px rgba(0,0,0,0.2);z-index:9999;">
    <div id="chat-header" style="background:#007bff;color:white;padding:10px;border-radius:10px 10px 0 0;cursor:pointer;display:flex;justify-content:space-between;">
        <strong>💬 Staff Chat</strong>
        <span id="chat-toggle">+</span>
    </div>
    <div id="chat-content" style="display:none;max-height:400px;overflow-y:auto;padding:10px;">
        <div id="staff-list">Loading staff...</div>
    </div>
</div>

<script>
// Simple chat widget
document.addEventListener('DOMContentLoaded', function() {
    // Check if elements exist
    const floater = document.getElementById('chat-floater');
    const header = document.getElementById('chat-header');
    const content = document.getElementById('chat-content');
    const toggle = document.getElementById('chat-toggle');
    
    if (!floater || !header || !content || !toggle) {
        console.error('Chat elements not found!');
        return;
    }
    
    let isOpen = false;
    
    function toggleChat() {
        isOpen = !isOpen;
        content.style.display = isOpen ? 'block' : 'none';
        toggle.textContent = isOpen ? '−' : '+';
        
        if (isOpen) {
            loadStaff();
        }
    }
    
    function loadStaff() {
        fetch('<?php echo base_url("index.php/chat/staff_status"); ?>?t=' + Date.now())
            .then(r => {
                if (!r.ok) throw new Error('HTTP ' + r.status);
                return r.json();
            })
            .then(staff => {
                const list = document.getElementById('staff-list');
                if (!list) return;
                
                let html = '';
                if (staff.length === 0) {
                    html = '<div style="padding:20px;text-align:center;color:#666;">No staff found</div>';
                } else {
                    staff.forEach(s => {
                        const color = s.is_online == 1 ? '#28a745' : '#dc3545';
                        html += `
                            <div style="padding:8px;border-bottom:1px solid #eee;cursor:pointer;" 
                                 onclick="alert('Chat with ${s.name}')">
                                <span style="width:10px;height:10px;border-radius:50%;background:${color};display:inline-block;margin-right:8px;"></span>
                                <strong>${s.name}</strong>
                                <span style="float:right;color:#666;font-size:12px;">${s.role}</span>
                            </div>
                        `;
                    });
                }
                list.innerHTML = html;
            })
            .catch(err => {
                const list = document.getElementById('staff-list');
                if (list) {
                    list.innerHTML = `<div style="color:red;text-align:center;">Error: ${err.message}</div>`;
                }
                console.error('Chat error:', err);
            });
    }
    
    // Attach event
    header.addEventListener('click', toggleChat);
    
    // Heartbeat every 30 seconds
    setInterval(() => {
        fetch('<?php echo base_url("index.php/chat/heartbeat"); ?>').catch(() => {});
    }, 30000);
});
</script>