<a href="<?= site_url('consultation/print_lab_report/'.$tests[0]['patient_id']); ?>"
class="btn btn-primary">

Print / Export PDF

</a>
<h3>Patient Laboratory Tests</h3>

<table class="table table-bordered">

<tr>
<th>Test</th>
<th>Status</th>
<th>Result</th>
<th>Action</th>
</tr>

<?php foreach($tests as $test): ?>

<tr>

<td><?= $test['test_name']; ?></td>

<td>

<?php if($test['status'] == 'Pending'): ?>

<span class="label label-warning">Pending</span>

<?php else: ?>

<span class="label label-success">Completed</span>

<?php endif; ?>

</td>

<td>

<?php if(!empty($test['result'])): ?>

<?= $test['result']; ?>

<?php else: ?>

<span style="color:gray;">Awaiting result</span>

<?php endif; ?>

</td>

<td>

<?php if($test['status'] == 'Pending'): ?>

<a href="<?= site_url('consultation/enter_result/'.$test['test_id']); ?>"
class="btn btn-success btn-sm">

Enter Result

</a>

<?php else: ?>

Completed

<?php endif; ?>

</td>

</tr>

<?php endforeach; ?>

</table>