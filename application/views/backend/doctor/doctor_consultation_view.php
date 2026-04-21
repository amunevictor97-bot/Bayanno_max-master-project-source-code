<div class="panel panel-primary">
    <div class="panel-heading">
        <h3 class="panel-title">
            Consultation - <?= $consultation['patient_name']; ?>
        </h3>
    </div>

    <div class="panel-body">

        <p><strong>Status:</strong> <?= $consultation['status']; ?></p>
        <p><strong>Date:</strong> <?= $consultation['appointment_date']; ?></p>
        <p><strong>Reason:</strong> <?= $consultation['reason_for_visit']; ?></p>

        <hr>

        <?php if($consultation['status'] == 'In Progress'): ?>

<form method="post" action="<?= base_url('index.php/consultation/save_soap'); ?>">

    <input type="hidden" name="consultation_id"
           value="<?= $consultation['consultation_id']; ?>">

    <div class="form-group">
        <label>Subjective</label>
        <textarea name="subjective_notes" class="form-control" rows="3">
<?= $soap_note['subjective_notes'] ?? ''; ?>
        </textarea>
    </div>

    <div class="form-group">
        <label>Objective</label>
        <textarea name="objective_notes" class="form-control" rows="3">
<?= $soap_note['objective_notes'] ?? ''; ?>
        </textarea>
    </div>

    <div class="form-group">
        <label>Assessment</label>
        <textarea name="assessment" class="form-control" rows="3">
<?= $soap_note['assessment'] ?? ''; ?>
        </textarea>
    </div>

    <div class="form-group">
        <label>Plan</label>
        <textarea name="plan" class="form-control" rows="3">
<?= $soap_note['plan'] ?? ''; ?>
        </textarea>
    </div>

    <div class="form-group">
        <label>Prescription Notes</label>
        <textarea name="prescription_notes" class="form-control" rows="2">
<?= $soap_note['prescription_notes'] ?? ''; ?>
        </textarea>
    </div>

    <div class="form-group">
        <label>Follow Up Date</label>
        <input type="date" name="follow_up_date" class="form-control"
               value="<?= $soap_note['follow_up_date'] ?? ''; ?>">
    </div>
    <hr>

    <hr>

<h4>Request Laboratory Test</h4>

<div class="form-group">

<label>Select Tests</label>

<label>
<input type="checkbox" name="tests[]" value="Malaria">
Malaria Test
</label><br>

<label>
<input type="checkbox" name="tests[]" value="HIV">
HIV Test
</label><br>

<label>
<input type="checkbox" name="tests[]" value="Blood Sugar">
Blood Sugar
</label><br>

<label>
<input type="checkbox" name="tests[]" value="Urine Test">
Urine Test
</label><br>

<label>
<input type="checkbox" name="tests[]" value="Typhoid">
Typhoid Test
</label><br>

<label>
<input type="checkbox" name="tests[]" value="COVID-19">
COVID-19 Test
</label><br>

<label>
<input type="checkbox" name="tests[]" value="X-Ray">
X-Ray
</label><br>

<label>
<input type="checkbox" name="tests[]" value="MRI">
MRI
</label>

</div>

<div class="form-group">
<label>Laboratory Notes</label>

<textarea name="lab_note"
class="form-control"
placeholder="Doctor instructions for the lab..."></textarea>
</div>

    <button type="submit" class="btn btn-success">
        Save SOAP
    </button>

    <a href="<?= base_url('index.php/consultation/complete/'.$consultation['consultation_id']); ?>"
       class="btn btn-primary">
       Complete Consultation
    </a>

</form>

<?php else: ?>

<!-- COMPLETED VIEW MODE -->
<div class="panel panel-default">
    <div class="panel-body">

        <h4>SOAP Summary</h4>

        <p><strong>Subjective:</strong><br>
        <?= nl2br($soap_note['subjective_notes'] ?? 'N/A'); ?></p>

        <p><strong>Objective:</strong><br>
        <?= nl2br($soap_note['objective_notes'] ?? 'N/A'); ?></p>

        <p><strong>Assessment:</strong><br>
        <?= nl2br($soap_note['assessment'] ?? 'N/A'); ?></p>

        <p><strong>Plan:</strong><br>
        <?= nl2br($soap_note['plan'] ?? 'N/A'); ?></p>

        <p><strong>Prescription Notes:</strong><br>
        <?= nl2br($soap_note['prescription_notes'] ?? 'N/A'); ?></p>

        <?php if(!empty($soap_note['ai_summary'])): ?>
            <hr>
            <h4>AI Summary</h4>
            <p><?= nl2br($soap_note['ai_summary']); ?></p>
        <?php endif; ?>

    </div>
</div>
<button type="button"
        class="btn btn-info"
        onclick="generateAISummary(<?= $consultation['consultation_id']; ?>)">
    Generate AI Clinical Summary
</button>

<a href="<?= base_url('index.php/consultation/follow_up/'.$consultation['consultation_id']); ?>"
   class="btn btn-warning">
   Book Follow-Up
</a>

<?php endif; ?>

<!-- AI SUMMARY MODAL -->
<div class="modal fade" id="aiSummaryModal" tabindex="-1" role="dialog">

  <div class="modal-dialog modal-lg" role="document">

    <div class="modal-content">

      <!-- HEADER WITH X CLOSE -->
      <div class="modal-header">

        <button type="button" class="close" data-dismiss="modal">
            &times;
        </button>

        <h4 class="modal-title">
            AI Clinical Summary
        </h4>

      </div>

      <!-- BODY -->
      <div class="modal-body">

        <div id="aiLoading" style="text-align:center;">
            <i class="fa fa-spinner fa-spin fa-3x"></i>
            <p>AI is generating the clinical summary...</p>
        </div>

        <div id="aiResult" style="display:none;">
            <div id="aiSummaryContent" class="alert alert-info"></div>
        </div>

      </div>

    </div>

  </div>

</div>
<hr>

<h4>Laboratory Results</h4>

<table class="table table-bordered">

<tr>
<th>Test</th>
<th>Status</th>
<th>Result</th>
</tr>

<?php

$tests = $this->db
    ->where('consultation_id',$consultation['consultation_id'])
    ->get('consultation_tests')
    ->result_array();

foreach($tests as $test):

?>

<tr>

<td><?= $test['test_name']; ?></td>

<td>
<?php if($test['status']=='Pending'): ?>
<span class="label label-warning">Pending</span>
<?php else: ?>
<span class="label label-success">Completed</span>
<?php endif; ?>
</td>

<td>
<?= $test['result'] ? $test['result'] : 'Waiting for result'; ?>
</td>

</tr>

<?php endforeach; ?>

</table>

        </form>
        <script>
function generateAISummary(id)
{
    $('#aiSummaryModal').modal({
        backdrop:false,
        keyboard:true
    });

    document.getElementById('aiLoading').style.display = 'block';
    document.getElementById('aiResult').style.display = 'none';

    fetch('<?= base_url("index.php/consultation/ai_summary/"); ?>' + id)

    .then(response => response.text())

    .then(data => {

        let json = JSON.parse(data);

        document.getElementById('aiLoading').style.display = 'none';
        document.getElementById('aiResult').style.display = 'block';

        if(json.status === 'success')
        {
            let formatted = formatAISummary(json.summary);

    document.getElementById("aiSummaryContent").innerHTML = "";

    typeWriterEffect(formatted,"aiSummaryContent",10);
        }

    })

    .catch(error => {

        document.getElementById('aiLoading').style.display = 'none';

        document.getElementById('aiSummaryContent').innerHTML =
        "AI generation failed.";

    });
}
function typeWriterEffect(html, elementId, speed = 10)
{
    const element = document.getElementById(elementId);

    element.innerHTML = html;

    let nodes = element.childNodes;

    nodes.forEach(node => {

        if(node.nodeType === Node.TEXT_NODE)
        {
            let text = node.textContent;
            node.textContent = "";

            let i = 0;

            function type()
            {
                if(i < text.length)
                {
                    node.textContent += text.charAt(i);
                    i++;
                    setTimeout(type, speed);
                }
            }

            type();
        }
    });
}
function formatAISummary(text)
{
    return text
        .replace(/\*\*(.*?)\*\*/g, "<strong>$1</strong>") // bold
        .replace(/- /g, "<br>• ") // bullet points
        .replace(/\n/g, "<br><br>"); // spacing
}
</script>

        
