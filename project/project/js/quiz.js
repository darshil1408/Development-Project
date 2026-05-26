/**
 * EduCanvas Interactive Timed Quiz Engine Client Module
 */

let currentSlide = 0;
let timeRemaining = quizDurationSeconds; // Declared in take_quiz.php (default: 300)
let timerInterval = null;

// Initialize when DOM is fully loaded
document.addEventListener('DOMContentLoaded', function() {
    startTimer();
    updateAnswerIndicator();
});

// Countdown Timer
function startTimer() {
    const timerBox = document.getElementById('timer-box');
    
    timerInterval = setInterval(() => {
        timeRemaining--;
        
        if (timeRemaining <= 0) {
            clearInterval(timerInterval);
            timerBox.textContent = "00:00";
            timerBox.style.background = "rgba(239, 68, 68, 0.25)";
            alert("⏰ Time is up! Your answers are being submitted automatically.");
            autoSubmitQuiz();
            return;
        }
        
        // Format Time: MM:SS
        const minutes = Math.floor(timeRemaining / 60);
        const seconds = timeRemaining % 60;
        
        const formattedMinutes = String(minutes).padStart(2, '0');
        const formattedSeconds = String(seconds).padStart(2, '0');
        
        timerBox.textContent = `${formattedMinutes}:${formattedSeconds}`;
        
        // Timer warning color when below 60 seconds
        if (timeRemaining < 60) {
            timerBox.style.animation = "pulseTimer 1s infinite alternate";
        }
    }, 1000);
}

// Select MCQ Option Visuals & check radio input
function selectOption(slideIdx, optionChar) {
    const slide = document.getElementById('slide-' + slideIdx);
    
    // Clear previously selected options in this slide
    slide.querySelectorAll('.option-label').forEach(label => {
        label.classList.remove('selected');
    });
    
    // Find clicked label
    const clickedLabel = event.currentTarget;
    clickedLabel.classList.add('selected');
    
    // Check hidden radio input
    const radio = clickedLabel.querySelector('input[type="radio"]');
    if (radio) {
        radio.checked = true;
    }
    
    // Recalculate answered indicator count
    updateAnswerIndicator();
}

// Recalculate checked counts
function updateAnswerIndicator() {
    const form = document.getElementById('quiz-form');
    const checkedCount = form.querySelectorAll('input[type="radio"]:checked').length;
    document.getElementById('answered-indicator').textContent = checkedCount;
}

// Navigation between question slides
function navSlide(direction) {
    // Hide current slide
    document.getElementById('slide-' + currentSlide).style.display = 'none';
    
    // Increment slide
    currentSlide += direction;
    
    // Show next slide
    const targetSlide = document.getElementById('slide-' + currentSlide);
    targetSlide.style.display = 'block';
    targetSlide.style.animation = "slideIn 0.3s cubic-bezier(0.16, 1, 0.3, 1) forwards";
    
    // Control Buttons States
    const prevBtn = document.getElementById('prev-btn');
    const nextBtn = document.getElementById('next-btn');
    
    // Previous button visibility
    if (currentSlide === 0) {
        prevBtn.style.visibility = 'hidden';
    } else {
        prevBtn.style.visibility = 'visible';
    }
    
    // Next/Submit button label
    if (currentSlide === totalQuestions - 1) {
        nextBtn.innerHTML = "Submit Exam &rarr;";
        nextBtn.setAttribute('onclick', 'submitQuiz()');
        nextBtn.classList.add('btn-primary');
    } else {
        nextBtn.innerHTML = "Next &rarr;";
        nextBtn.setAttribute('onclick', 'navSlide(1)');
    }
}

// Secure manual submit with confirm prompt
function submitQuiz() {
    if (confirm("Are you sure you want to finish and submit your quiz exam? All completed questions will be graded instantly.")) {
        clearInterval(timerInterval);
        document.getElementById('quiz-form').submit();
    }
}

// Automatic submit when timer expires
function autoSubmitQuiz() {
    document.getElementById('quiz-form').submit();
}

// Inject keyframe stylesheet details for countdown pulse & slide animation
const styles = `
@keyframes pulseTimer {
    from { background: rgba(239, 68, 68, 0.1); transform: scale(1); }
    to { background: rgba(239, 68, 68, 0.3); transform: scale(1.05); }
}
@keyframes slideIn {
    from { opacity: 0; transform: translateX(30px); }
    to { opacity: 1; transform: translateX(0); }
}
`;
const styleSheet = document.createElement("style");
styleSheet.innerText = styles;
document.head.appendChild(styleSheet);
