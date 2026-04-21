<div class="row">

    <div class="col-md-12">
        <a href="<?= base_url('index.php/consultation/new_consultation'); ?>" 
           class="btn btn-primary">
           + Book New Consultation
        </a>
    </div>

    <div class="col-md-12">
        <ul class="nav nav-tabs" style="margin-top:20px;">
            <li class="active"><a data-toggle="tab" href="#scheduled">Scheduled</a></li>
            <li><a data-toggle="tab" href="#progress">In Progress</a></li>
            <li><a data-toggle="tab" href="#completed">Completed</a></li>
        </ul>

        <div class="tab-content" style="margin-top:20px;">

            <!-- Scheduled -->
            <div id="scheduled" class="tab-pane fade in active">
                <?php foreach($scheduled as $c): ?>
                    <div class="panel panel-default">
                        <div class="panel-body">
                            <strong><?= $c['patient_name']; ?></strong>
                            (<?= $c['appointment_date']; ?> <?= $c['appointment_time']; ?>)
                            <br>
                            <?= $c['reason_for_visit']; ?>

                            <div style="margin-top:10px;">
                                <a href="<?= base_url('index.php/consultation/start/'.$c['consultation_id']); ?>" 
                                   class="btn btn-success btn-sm">
                                   Start Consultation
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>

                <?php if(empty($scheduled)): ?>
                    <div class="alert alert-info">No scheduled consultations.</div>
                <?php endif; ?>
            </div>

            <!-- In Progress -->
            <div id="progress" class="tab-pane fade">
                <?php foreach($in_progress as $c): ?>
                    <div class="panel panel-warning">
                        <div class="panel-body">
                            <strong><?= $c['patient_name']; ?></strong>

                            <div style="margin-top:10px;">
                                <a href="<?= base_url('index.php/consultation/view/'.$c['consultation_id']); ?>" 
                                   class="btn btn-primary btn-sm">
                                   Continue SOAP
                                </a>

                                <a href="<?= base_url('index.php/consultation/complete/'.$c['consultation_id']); ?>" 
                                   class="btn btn-success btn-sm">
                                   Complete
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>

                <?php if(empty($in_progress)): ?>
                    <div class="alert alert-info">No consultations in progress.</div>
                <?php endif; ?>
            </div>

            <!-- Completed -->
            <div id="completed" class="tab-pane fade">
                <?php foreach($completed as $c): ?>
                    <div class="panel panel-success">
                        <div class="panel-body">
                            <strong><?= $c['patient_name']; ?></strong>

                            <div style="margin-top:10px;">
                                <a href="<?= base_url('index.php/consultation/view/'.$c['consultation_id']); ?>" 
                                   class="btn btn-default btn-sm">
                                   View Details
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>

                <?php if(empty($completed)): ?>
                    <div class="alert alert-info">No completed consultations.</div>
                <?php endif; ?>
            </div>

        </div>
    </div>

</div>
