<h3>Patients With Laboratory Requests</h3>

<table class="table table-bordered">

<tr>
<th>Patient Name</th>
<th>Action</th>
</tr>

<?php if(!empty($patients)): ?>

<?php foreach($patients as $patient): ?>

<tr>

<td><?= $patient['name']; ?></td>

<td>

<a href="<?= site_url('consultation/patient_tests/'.$patient['patient_id']); ?>"
class="btn btn-primary">

View Tests

</a>

</td>

</tr>

<?php endforeach; ?>

<?php else: ?>

<tr>
<td colspan="2">No pending laboratory tests.</td>
</tr>

<?php endif; ?>

</table>