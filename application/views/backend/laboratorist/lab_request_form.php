

<h3>Request Laboratory Test</h3>

<form method="post"
action="<?= site_url('consultation/save_lab_request'); ?>">

<div class="form-group">
<label>Patient</label>

<select name="patient_id" class="form-control">

<?php foreach($patients as $patient): ?>

<option value="<?= $patient['patient_id']; ?>">
<?= $patient['name']; ?>
</option>

<?php endforeach; ?>

</select>

</div>

<div class="form-group">

<label>Test Type</label>

<label>Select Tests</label>

<div class="checkbox">

<label>
<input type="checkbox" name="tests[]" value="Malaria">
Malaria Test
</label>

</div>

<div class="checkbox">

<label>
<input type="checkbox" name="tests[]" value="HIV">
HIV Test
</label>

</div>

<div class="checkbox">

<label>
<input type="checkbox" name="tests[]" value="Blood Sugar">
Blood Sugar
</label>

</div>

<div class="checkbox">

<label>
<input type="checkbox" name="tests[]" value="Urine Test">
Urine Test
</label>

</div>

<div class="checkbox">

<label>
<input type="checkbox" name="tests[]" value="Typhoid">
Typhoid Test
</label>

</div>

<div class="checkbox">

<label>
<input type="checkbox" name="tests[]" value="COVID-19">
COVID-19 Test
</label>

</div>

<div class="checkbox">

<label>
<input type="checkbox" name="tests[]" value="X-Ray">
X-Ray
</label>

</div>

<div class="checkbox">

<label>
<input type="checkbox" name="tests[]" value="MRI">
MRI
</label>

</div>

</div>

<div class="form-group">

<label>Priority</label>

<select name="priority" class="form-control">

<option>Normal</option>
<option>Urgent</option>

</select>

</div>

<div class="form-group">

<label>Note for Laboratory</label>

<textarea name="request_note"
class="form-control"
rows="4"
placeholder="Doctor or nurse instructions..."></textarea>

</div>

<button type="submit" class="btn btn-success">
Request Test
</button>

</form>