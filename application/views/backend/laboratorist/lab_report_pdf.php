<h2>Laboratory Report</h2>

<p><strong>Patient:</strong> <?= $tests[0]['patient_name']; ?></p>

<table border="1" width="100%" cellpadding="8">

<tr>
<th>Test</th>
<th>Status</th>
<th>Result</th>
</tr>

<?php foreach($tests as $test): ?>

<tr>

<td><?= $test['test_name']; ?></td>

<td><?= $test['status']; ?></td>

<td><?= $test['result']; ?></td>

</tr>

<?php endforeach; ?>

</table>
<br><br>

<p>
<strong>Lab Scientist:</strong>
<?= $tests[0]['lab_scientist']; ?>
</p>

<p>
<strong>Date Completed:</strong>
<?= date('d M Y', strtotime($tests[0]['completed_at'])); ?>
</p>

<br>

<button onclick="window.print()">Print</button>