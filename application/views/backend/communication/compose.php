<div class="panel panel-primary" data-collapsed="0">
  <div class="panel-heading">
      <div class="panel-title">Compose New Message</div>
  </div>
  <div class="panel-body">

      <form action="<?php echo base_url('index.php/communication/send_message'); ?>" method="post">
          <div class="form-group">
              <label for="to_staff">Recipient:</label>
              <select name="to_staff" class="form-control" required>
                  <option value="">-- Select Recipient --</option>
                  <?php foreach ($staff_list as $staff): ?>
                      <option value="<?php echo $staff['staff_id']; ?>">
                          <?php echo $staff['name'] . ' (' . $staff['role'] . ')'; ?>
                      </option>
                  <?php endforeach; ?>
              </select>
          </div>

          <div class="form-group mt-3">
              <label for="message">Message:</label>
              <textarea name="message" class="form-control" rows="5" placeholder="Type your message..." required></textarea>
          </div>

          <button type="submit" class="btn btn-success mt-3">Send Message</button>
          <a href="<?php echo base_url('index.php/communication'); ?>" class="btn btn-secondary mt-3">Cancel</a>
      </form>

  </div>
</div>
