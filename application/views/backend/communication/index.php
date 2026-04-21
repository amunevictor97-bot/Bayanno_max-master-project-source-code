<div class="container mt-4">
    <h3>Inbox (<?php echo $unread_count; ?> Unread)</h3>
    <table class="table table-bordered">
    <div class="text-end mb-3">
  <a href="<?php echo base_url('index.php/communication/compose'); ?>" class="btn btn-primary">
    <i class="entypo-mail"></i> Compose Message
  </a>
</div>

        <thead>
            <tr>
                <th>From</th>
                <th>Message</th>
                <th>Time</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($inbox as $msg): ?>
            <tr>
            <td>
  <?php echo $msg['sender_name']; ?> 
  <small class="text-muted">(<?php echo $msg['sender_role']; ?>)</small>
</td>
                <td>
                    <a href="<?php echo base_url('index.php/communication/conversation/'.$msg['from_staff']); ?>">
                        <?php echo substr($msg['message'], 0, 40); ?>...
                    </a>
                </td>
                <td><?php echo date('d M Y H:i', strtotime($msg['timestamp'])); ?></td>
                <td><?php echo $msg['read_status']; ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
