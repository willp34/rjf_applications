/*
 * Modal functionality
 */
let jobId =null;
document.addEventListener('DOMContentLoaded', rjfModalFunctionality);

function rjfModalFunctionality(){

    const modal = document.getElementById('rjf-modal');
    const modalBody = document.getElementById('rjf-job-content');
    const modalForm = document.getElementById('rjf-form');
    const openBtn =document.querySelectorAll('.rjf-open-modal');
    const closeBtn = document.querySelector('.rjf-close');
   if (!modal || !modalBody) return;
    //openBtn.forEach(function(button){
    jQuery(document).on('click', '.rjf-open-modal', function () {

       jobId = this.dataset.jobId || null;
       jQuery(modalBody).html("Loading !!!!");
        // Open modal
       jQuery(modal).addClass('active');
        jQuery.ajax({
            url: rjf_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'rjf_get_single_job',
                job_id: jobId
            },
            success: function(response){

                jQuery(modalBody).html(response);
                /*
                if ( typeof wpforms !== 'undefined' ) {
                    console.log("WPforms reinitialised");
                    wpforms.ready();
                } */
                ApplicatonForm_submit(jobId);
            },
            error: function(err) {
                console.error(err);
                modalBody.innerHTML = 'Error loading job.';
            }
        });
    });

    if(closeBtn){
        closeBtn.addEventListener('click', function(){
                  jQuery(modal).removeClass('active');
        });
    }

  window.addEventListener('click', function(e){
        if(e.target === modal){
            console.log("Modal closed on clicked")
            jQuery(modal).removeClass('active');
        }
    });

}

/*
 * wpFormhandler
 */
function ApplicatonForm_submit(jobId){


    const modalForm = document.getElementById('rjf-form');
    const form = modalForm.querySelector('form');

    console.log("Ajax form", form);
    if (!form) return;

    let existing = form.querySelector(
        'input[name="wpforms[fields][11]"]'
    );

    if (existing) {
       // existing.remove();
        console.log("populate Soure", jobId);
        existing.value = jobId;
    }
/*
    const hiddenInput = document.createElement('input');
    hiddenInput.type = 'hidden';
    hiddenInput.name = 'wpforms[fields][5]';
    hiddenInput.value = jobId;
    form.appendChild(hiddenInput); // IMPORTANT: append to form, not container
    */
}
