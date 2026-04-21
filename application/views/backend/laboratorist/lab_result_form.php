<h3>Enter Test Result</h3>

<div class="panel panel-info">
<div class="panel-body">

<p><strong>Patient:</strong> <?= $test['patient_name']; ?></p>

<p><strong>Test:</strong> <?= $test['test_name']; ?></p>

<p><strong>Priority:</strong> <?= $test['priority']; ?></p>

<p><strong>Doctor Note:</strong> <?= $test['request_note']; ?></p>

</div>
</div>

<form method="post"
action="<?= site_url('consultation/save_result'); ?>">

<input type="hidden"
name="test_id"
value="<?= $test['test_id']; ?>">

<div class="form-group">

<label>Test Result</label>

<textarea name="result"
class="form-control"
rows="5"
placeholder="Enter laboratory findings..."></textarea>

</div>

<button type="submit" class="btn btn-success">
Save Result
</button>

</form>

