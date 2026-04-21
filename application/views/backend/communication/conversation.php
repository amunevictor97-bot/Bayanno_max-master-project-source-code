<div class="container mt-4">
    <h4>Conversation with Staff ID: <?php echo $to_staff; ?></h4>
    <div class="chat-box border p-3" style="height:300px; overflow-y:auto;">
        <?php foreach ($conversation as $msg): ?>
            <div style="margin-bottom:10px;">
                <b><?php echo ($msg['from_staff'] == $this->session->userdata('login_user_id')) ? 'You' : 'Them'; ?>:</b>
                <span><?php echo $msg['message']; ?></span>
                <br>
                <small class="text-muted"><?php echo date('d M Y H:i', strtotime($msg['timestamp'])); ?></small>
            </div>
        <?php endforeach; ?>
    </div>

    <form action="<?php echo base_url('index.php/communication/send'); ?>" method="post" class="mt-3">
        <input type="hidden" name="to_staff" value="<?php echo $to_staff; ?>">
        <textarea name="message" class="form-control" placeholder="Type your message..."></textarea>
        <button class="btn btn-primary mt-2" type="submit">Send</button>
    </form>
</div>
