/**
 * EduCanvas Gradebook Spreadsheet Client Module
 */

function openGradingModal(asid, sname, submissionText, marksObtained, feedbackText, maxMarks) {
    document.getElementById('modal-asid').value = asid;
    document.getElementById('grading-modal-title').textContent = "Grade Work: " + sname;
    
    // Inject submission text responses
    const subTextContainer = document.getElementById('modal-submission-text');
    if (submissionText && submissionText.trim() !== '') {
        subTextContainer.textContent = submissionText;
    } else {
        subTextContainer.innerHTML = '<span style="color: var(--text-muted); font-style: italic;">No text response submitted. Download attachment instead.</span>';
    }
    
    // Max marks limitation
    document.getElementById('modal-max-label').textContent = maxMarks;
    const marksInput = document.getElementById('modal-marks');
    marksInput.max = maxMarks;
    marksInput.placeholder = "0 - " + maxMarks;
    
    // Populate existing grades if any
    marksInput.value = (marksObtained !== null && marksObtained !== '') ? marksObtained : '';
    document.getElementById('modal-feedback').value = (feedbackText !== null && feedbackText !== '') ? feedbackText : '';
    
    // Open Overlay
    document.getElementById('gradingModal').classList.add('active');
}

function closeGradingModal() {
    document.getElementById('gradingModal').classList.remove('active');
}

function submitGradingForm(event) {
    event.preventDefault();
    
    const form = document.getElementById('gradingForm');
    const formData = new FormData(form);
    
    // AJAX Fetch Request
    fetch(window.location.href, {
        method: 'POST',
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.status === 'success') {
            closeGradingModal();
            // Fast reload to recalculate overall averages, highest/lowest scores in top cards
            window.location.reload();
        } else {
            alert("Error updating grade: " + (data.message || 'Unknown error'));
        }
    })
    .catch(error => {
        console.error('Error:', error);
        // Fallback: reload anyway to let PHP show traditional alert
        window.location.reload();
    });
}

// Close modal on escape key
window.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        closeGradingModal();
    }
});

// Close modal on outside overlay click
window.addEventListener('click', function(event) {
    const modal = document.getElementById('gradingModal');
    if (event.target === modal) {
        closeGradingModal();
    }
});
