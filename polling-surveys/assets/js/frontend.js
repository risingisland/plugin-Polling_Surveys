document.addEventListener('DOMContentLoaded', function () {
    // Intercept poll submissions via AJAX
    document.querySelectorAll('.gsps-poll-form').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            const formData = new FormData(form);
            const card = form.closest('.gsps-poll-card');
            
            fetch(form.action + '&gsps_ajax=1', {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(res => res.json())
            .then(data => {
                if (data.ok) {
                    // Reload container to display newly unlocked results
                    window.location.reload();
                } else {
                    alert(data.msg || 'Voting error.');
                }
            })
            .catch(() => alert('Network error occurred during vote submission.'));
        });
    });

    // Intercept survey submissions via AJAX
    document.querySelectorAll('.gsps-survey-form').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            const formData = new FormData(form);
            const card = form.closest('.gsps-survey-card');

            fetch(form.action + '&gsps_ajax=1', {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(res => res.json())
            .then(data => {
                if (data.ok) {
                    card.innerHTML = '<div class="gsps-notice gsps-notice-success">' + 
                        (data.msg || 'Thank you! Your survey has been submitted.') + '</div>';
                } else {
                    alert(data.msg || 'Submission error.');
                }
            })
            .catch(() => alert('Network error occurred during questionnaire submission.'));
        });
    });
});