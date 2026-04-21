<div class="panel panel-primary">
    <div class="panel-heading">
        <h3 class="panel-title">Book Consultation</h3>
    </div>

    <div class="panel-body">

        <?php if ($this->session->flashdata('success_message')): ?>
            <div class="alert alert-success">
                <?= $this->session->flashdata('success_message'); ?>
            </div>
        <?php endif; ?>

        <?php if ($this->session->flashdata('error_message')): ?>
            <div class="alert alert-danger">
                <?= $this->session->flashdata('error_message'); ?>
            </div>
        <?php endif; ?>

        <form method="post" action="<?= base_url('index.php/consultation/book'); ?>">

            <div class="form-group">
                <label>Patient</label>
                <select name="patient_id" class="form-control" required>
                    <option value="">Select Patient</option>
                    <?php foreach($patients as $p): ?>
                        <option value="<?= $p['patient_id']; ?>">
                            <?= htmlspecialchars($p['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Doctor</label>
                <select name="doctor_staff_id" class="form-control" required>
                    <option value="">Select Doctor</option>
                    <?php foreach($doctors as $d): ?>
                        <option value="<?= $d['staff_id']; ?>">
                            <?= htmlspecialchars($d['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Date</label>
                <input type="date" name="appointment_date" class="form-control" required>
            </div>

            <div class="form-group">
                <label>Time</label>
                <input type="time" name="appointment_time" class="form-control" required>
            </div>

            <div class="form-group">
                <label>Reason</label>
                <textarea name="reason_for_visit" class="form-control"></textarea>
            </div>

            <div class="form-group">
                <label>Priority</label>
                <select name="priority" class="form-control">
                    <option value="Normal">Normal</option>
                    <option value="Urgent">Urgent</option>
                    <option value="Emergency">Emergency</option>
                </select>
            </div>

            <button type="submit" class="btn btn-success">
                Save Consultation
            </button>

        </form>
    </div>
</div>