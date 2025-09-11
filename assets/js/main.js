// E-Learning Platform Main JavaScript

document.addEventListener('DOMContentLoaded', function() {
    
    // Initialize tooltips
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });

    // Initialize popovers
    var popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'));
    var popoverList = popoverTriggerList.map(function (popoverTriggerEl) {
        return new bootstrap.Popover(popoverTriggerEl);
    });

    // Course search functionality
    const searchInput = document.getElementById('courseSearch');
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            const courseCards = document.querySelectorAll('.course-card');
            
            courseCards.forEach(card => {
                const title = card.querySelector('.card-title').textContent.toLowerCase();
                const description = card.querySelector('.card-text').textContent.toLowerCase();
                
                if (title.includes(searchTerm) || description.includes(searchTerm)) {
                    card.style.display = 'block';
                } else {
                    card.style.display = 'none';
                }
            });
        });
    }

    // Video player functionality
    const videoPlayer = document.getElementById('videoPlayer');
    if (videoPlayer) {
        // Track video progress
        videoPlayer.addEventListener('timeupdate', function() {
            const progress = (videoPlayer.currentTime / videoPlayer.duration) * 100;
            const progressBar = document.getElementById('videoProgress');
            if (progressBar) {
                progressBar.style.width = progress + '%';
            }
        });

        // Save progress when video ends
        videoPlayer.addEventListener('ended', function() {
            saveLessonProgress();
        });
    }

    // Quiz functionality
    const quizOptions = document.querySelectorAll('.quiz-option');
    quizOptions.forEach(option => {
        option.addEventListener('click', function() {
            // Remove selected class from other options in the same question
            const question = this.closest('.quiz-question');
            const options = question.querySelectorAll('.quiz-option');
            options.forEach(opt => opt.classList.remove('selected'));
            
            // Add selected class to clicked option
            this.classList.add('selected');
            
            // Update hidden input with selected answer
            const questionId = this.getAttribute('data-question-id');
            const optionId = this.getAttribute('data-option-id');
            const hiddenInput = document.querySelector(`input[name="answer[${questionId}]"]`);
            if (hiddenInput) {
                hiddenInput.value = optionId;
            }
        });
    });

    // Course enrollment functionality
    const enrollButtons = document.querySelectorAll('.enroll-btn');
    enrollButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            const courseId = this.getAttribute('data-course-id');
            enrollInCourse(courseId);
        });
    });

    // File upload preview
    const fileInputs = document.querySelectorAll('.file-input');
    fileInputs.forEach(input => {
        input.addEventListener('change', function() {
            const file = this.files[0];
            const preview = document.getElementById(this.getAttribute('data-preview'));
            
            if (file && preview) {
                if (file.type.startsWith('image/')) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        preview.src = e.target.result;
                        preview.style.display = 'block';
                    };
                    reader.readAsDataURL(file);
                } else {
                    preview.textContent = file.name;
                    preview.style.display = 'block';
                }
            }
        });
    });

    // Form validation
    const forms = document.querySelectorAll('.needs-validation');
    forms.forEach(form => {
        form.addEventListener('submit', function(event) {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        });
    });

    // Auto-save functionality for forms
    const autoSaveForms = document.querySelectorAll('.auto-save');
    autoSaveForms.forEach(form => {
        const inputs = form.querySelectorAll('input, textarea, select');
        inputs.forEach(input => {
            input.addEventListener('change', function() {
                autoSaveForm(form);
            });
        });
    });

    // Notification system
    function showNotification(message, type = 'info') {
        const toastContainer = document.getElementById('toastContainer');
        if (!toastContainer) {
            createToastContainer();
        }
        
        const toast = document.createElement('div');
        toast.className = `toast align-items-center text-white bg-${type} border-0`;
        toast.setAttribute('role', 'alert');
        toast.setAttribute('aria-live', 'assertive');
        toast.setAttribute('aria-atomic', 'true');
        
        toast.innerHTML = `
            <div class="d-flex">
                <div class="toast-body">
                    ${message}
                </div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
            </div>
        `;
        
        document.getElementById('toastContainer').appendChild(toast);
        
        const bsToast = new bootstrap.Toast(toast);
        bsToast.show();
        
        // Auto remove after 5 seconds
        setTimeout(() => {
            toast.remove();
        }, 5000);
    }

    function createToastContainer() {
        const container = document.createElement('div');
        container.id = 'toastContainer';
        container.className = 'toast-container position-fixed top-0 end-0 p-3';
        container.style.zIndex = '1055';
        document.body.appendChild(container);
    }

    // Expose notification globally for legacy calls
    try { window.showNotification = showNotification; } catch (e) {}

    // Course enrollment function
    function enrollInCourse(courseId) {
        fetch('enroll_course.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                course_id: courseId
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showNotification('Successfully enrolled in course!', 'success');
                // Update UI
                const enrollBtn = document.querySelector(`[data-course-id="${courseId}"]`);
                if (enrollBtn) {
                    enrollBtn.textContent = 'Enrolled';
                    enrollBtn.classList.remove('btn-primary');
                    enrollBtn.classList.add('btn-success');
                    enrollBtn.disabled = true;
                }
            } else {
                showNotification(data.message || 'Enrollment failed', 'danger');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showNotification('An error occurred', 'danger');
        });
    }

    // Save lesson progress
    function saveLessonProgress() {
        const lessonId = document.getElementById('lessonId')?.value;
        const courseId = document.getElementById('courseId')?.value;
        const progress = document.getElementById('videoProgress')?.style.width || '0%';
        
        if (lessonId && courseId) {
            fetch('save_progress.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    lesson_id: lessonId,
                    course_id: courseId,
                    progress: progress
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    console.log('Progress saved');
                }
            })
            .catch(error => {
                console.error('Error saving progress:', error);
            });
        }
    }

    // Lesson completion via AJAX
    document.body.addEventListener('click', function(e) {
        const target = e.target.closest('.lesson-complete-btn');
        if (!target) return;

        const lessonId = parseInt(target.getAttribute('data-lesson-id'));
        const courseId = parseInt(target.getAttribute('data-course-id'));
        if (!lessonId || !courseId) return;

        target.disabled = true;

        fetch('mark_lesson_complete.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ lesson_id: lessonId, course_id: courseId })
        })
        .then(r => r.json())
        .then(data => {
            if (!data.success) throw new Error(data.message || 'Failed');

            // Replace button with Completed badge
            const badge = document.createElement('span');
            badge.className = 'badge bg-success lesson-completed-badge';
            badge.setAttribute('data-lesson-id', String(lessonId));
            badge.textContent = 'Completed';
            target.replaceWith(badge);

            // Update progress UI
            const text = document.getElementById('overallProgressText');
            const bar = document.getElementById('overallProgressBar');
            const barText = document.getElementById('overallProgressBarText');
            if (text) text.textContent = data.progress;
            if (bar) bar.style.width = (data.progress || 0) + '%';
            if (barText) barText.textContent = (data.progress || 0) + '%';

            if (window.ELearning && window.ELearning.showNotification) {
                window.ELearning.showNotification('Lesson marked complete!', 'success');
            }
        })
        .catch(err => {
            console.error(err);
            if (window.ELearning && window.ELearning.showNotification) {
                window.ELearning.showNotification('Could not mark lesson complete', 'danger');
            }
            target.disabled = false;
        });
    });

    // Load lesson into viewer iframe
    document.body.addEventListener('click', function(e) {
        const viewBtn = e.target.closest('.lesson-view-btn');
        if (!viewBtn) return;
        const url = viewBtn.getAttribute('data-video-url') || '';
        const title = viewBtn.getAttribute('data-lesson-title') || 'Lesson';
        const desc = viewBtn.getAttribute('data-lesson-desc') || '';
        const lessonId = parseInt(viewBtn.getAttribute('data-lesson-id') || '0');
        const lessonIndex = parseInt(viewBtn.getAttribute('data-index') || '-1');

        const titleEl = document.getElementById('lessonTitle');
        const descEl = document.getElementById('lessonDesc');
        if (titleEl) titleEl.textContent = title;
        if (descEl) descEl.textContent = desc;

        const container = document.getElementById('viewerContainer');
        if (!container) return;

        // Decide embedding based on URL
        let inner;
        if (url.includes('youtube.com') || url.includes('youtu.be')) {
            const embedUrl = toYouTubeEmbed(url);
            inner = `<div class="ratio ratio-16x9"><iframe src="${embedUrl}" allowfullscreen></iframe></div>`;
        } else if (url.endsWith('.mp4') || url.endsWith('.webm') || url.endsWith('.ogg')) {
            inner = `<video id="videoPlayer" class="w-100" controls><source src="${url}"></video>`;
        } else if (url) {
            inner = `<div class="ratio ratio-16x9"><iframe src="${url}" allowfullscreen></iframe></div>`;
        } else {
            inner = `<div class="ratio ratio-16x9 bg-light d-flex align-items-center justify-content-center rounded"><div class="text-muted"><i class="fas fa-book-open"></i> No video. Read the description above.</div></div>`;
        }
        container.innerHTML = inner;

        // Persist last viewed
        try {
            localStorage.setItem('lastCourseLesson', JSON.stringify({ lessonId, lessonIndex }));
        } catch (e) {}

        // Load notes for this lesson
        loadNotes(lessonId);
    });

    function toYouTubeEmbed(url) {
        try {
            if (url.includes('youtu.be/')) {
                const id = url.split('youtu.be/')[1].split(/[?&]/)[0];
                return `https://www.youtube.com/embed/${id}`;
            }
            const u = new URL(url);
            const id = u.searchParams.get('v');
            if (id) return `https://www.youtube.com/embed/${id}`;
        } catch (e) { /* ignore */ }
        return url;
    }

    // Next/Prev/Resume
    document.getElementById('prevLessonBtn')?.addEventListener('click', () => gotoRelLesson(-1));
    document.getElementById('nextLessonBtn')?.addEventListener('click', () => gotoRelLesson(1));
    document.getElementById('resumeLessonBtn')?.addEventListener('click', () => {
        const last = safeParse(localStorage.getItem('lastCourseLesson'));
        if (last && window.LESSONS && last.lessonIndex >= 0 && last.lessonIndex < window.LESSONS.length) {
            const L = window.LESSONS[last.lessonIndex];
            triggerView(L, last.lessonIndex);
        } else if (window.LESSONS && window.LESSONS.length > 0) {
            triggerView(window.LESSONS[0], 0);
        }
    });

    function gotoRelLesson(delta) {
        if (!window.LESSONS || !window.LESSONS.length) return;
        const last = safeParse(localStorage.getItem('lastCourseLesson')) || { lessonIndex: 0 };
        let nextIdx = Math.min(window.LESSONS.length - 1, Math.max(0, (last.lessonIndex || 0) + delta));
        const L = window.LESSONS[nextIdx];
        triggerView(L, nextIdx);
    }

    function triggerView(lesson, idx) {
        // Find any corresponding View button and click, otherwise manually render
        const btn = document.querySelector(`.lesson-view-btn[data-lesson-id="${lesson.id}"]`);
        if (btn) { btn.click(); return; }
        const titleEl = document.getElementById('lessonTitle');
        const descEl = document.getElementById('lessonDesc');
        if (titleEl) titleEl.textContent = lesson.title || 'Lesson';
        if (descEl) descEl.textContent = lesson.description || '';
        const container = document.getElementById('viewerContainer');
        if (!container) return;
        let inner;
        const url = lesson.video_url || '';
        if (url.includes('youtube.com') || url.includes('youtu.be')) {
            const embedUrl = toYouTubeEmbed(url);
            inner = `<div class="ratio ratio-16x9"><iframe src="${embedUrl}" allowfullscreen></iframe></div>`;
        } else if (url.endsWith('.mp4') || url.endsWith('.webm') || url.endsWith('.ogg')) {
            inner = `<video id="videoPlayer" class="w-100" controls><source src="${url}"></video>`;
        } else if (url) {
            inner = `<div class="ratio ratio-16x9"><iframe src="${url}" allowfullscreen></iframe></div>`;
        } else {
            inner = `<div class="ratio ratio-16x9 bg-light d-flex align-items-center justify-content-center rounded"><div class="text-muted"><i class="fas fa-book-open"></i> No video. Read the description above.</div></div>`;
        }
        container.innerHTML = inner;
        try { localStorage.setItem('lastCourseLesson', JSON.stringify({ lessonId: lesson.id, lessonIndex: idx })); } catch (e) {}
        loadNotes(lesson.id);
    }

    function safeParse(v) { try { return JSON.parse(v); } catch { return null; } }

    // Notes save/load
    document.getElementById('saveNotesBtn')?.addEventListener('click', () => {
        const last = safeParse(localStorage.getItem('lastCourseLesson'));
        const textarea = document.getElementById('lessonNotes');
        if (!last || !last.lessonId || !textarea) return;
        const payload = { lesson_id: last.lessonId, notes: textarea.value };
        fetch('save_note.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) })
        .then(r => r.json()).then(data => {
            if (data.success) { const s = document.getElementById('saveNotesStatus'); if (s) { s.style.display = 'inline'; setTimeout(()=> s.style.display='none', 1500); } }
        }).catch(()=>{});
    });

    function loadNotes(lessonId) {
        const textarea = document.getElementById('lessonNotes');
        if (!textarea || !lessonId) return;
        fetch(`save_note.php?lesson_id=${lessonId}`, { method: 'GET' })
        .then(r => r.ok ? r.json() : { notes: ''})
        .then(data => { if (data && typeof data.notes === 'string') textarea.value = data.notes; })
        .catch(()=>{});
    }

    // Auto-save form function
    function autoSaveForm(form) {
        const formData = new FormData(form);
        
        fetch('auto_save.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                console.log('Form auto-saved');
            }
        })
        .catch(error => {
            console.error('Error auto-saving:', error);
        });
    }

    // Lazy loading for images
    const images = document.querySelectorAll('img[data-src]');
    const imageObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const img = entry.target;
                img.src = img.dataset.src;
                img.classList.remove('lazy');
                imageObserver.unobserve(img);
            }
        });
    });

    images.forEach(img => imageObserver.observe(img));

    // Smooth scrolling for anchor links
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    });

    // Mobile menu toggle
    const mobileMenuToggle = document.querySelector('.mobile-menu-toggle');
    const mobileMenu = document.querySelector('.mobile-menu');
    
    if (mobileMenuToggle && mobileMenu) {
        mobileMenuToggle.addEventListener('click', function() {
            mobileMenu.classList.toggle('active');
        });
    }

    // Initialize any additional plugins or functionality
    initializePlugins();

    // Start Learning button: resume last or first lesson and scroll to viewer
    const startBtn = document.getElementById('startLearningBtn');
    if (startBtn) {
        startBtn.addEventListener('click', function(e) {
            if (e && typeof e.preventDefault === 'function') e.preventDefault();
            setTimeout(() => {
                const last = safeParse(localStorage.getItem('lastCourseLesson'));
                if (last && window.LESSONS && last.lessonIndex >= 0 && last.lessonIndex < window.LESSONS.length) {
                    const L = window.LESSONS[last.lessonIndex];
                    triggerView(L, last.lessonIndex);
                } else if (window.LESSONS && window.LESSONS.length > 0) {
                    triggerView(window.LESSONS[0], 0);
                } else {
                    // Fallback: click the first visible view button
                    const btn = document.querySelector('.lesson-view-btn');
                    if (btn) {
                        btn.click();
                    } else {
                        const container = document.getElementById('viewerContainer');
                        if (container) {
                            container.innerHTML = `<div class="ratio ratio-16x9 bg-light d-flex align-items-center justify-content-center rounded"><div class=\"text-muted\"><i class=\"fas fa-info-circle\"></i> No lessons available yet.</div></div>`;
                        }
                    }
                }
                const target = document.getElementById('learn');
                if (target) target.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }, 0);
        });
    }
});

// Initialize additional plugins
function initializePlugins() {
    // Chart.js for dashboard charts
    if (typeof Chart !== 'undefined') {
        const ctx = document.getElementById('enrollmentChart');
        if (ctx) {
            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
                    datasets: [{
                        label: 'Enrollments',
                        data: [12, 19, 3, 5, 2, 3],
                        borderColor: 'rgb(75, 192, 192)',
                        tension: 0.1
                    }]
                },
                options: {
                    responsive: true,
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    }
                }
            });
        }
    }

    // Video.js for video player
    if (typeof videojs !== 'undefined') {
        videojs('videoPlayer', {
            controls: true,
            fluid: true,
            responsive: true
        });
    }
}

// Utility functions
function formatDuration(seconds) {
    const hours = Math.floor(seconds / 3600);
    const minutes = Math.floor((seconds % 3600) / 60);
    const secs = seconds % 60;
    
    if (hours > 0) {
        return `${hours}:${minutes.toString().padStart(2, '0')}:${secs.toString().padStart(2, '0')}`;
    } else {
        return `${minutes}:${secs.toString().padStart(2, '0')}`;
    }
}

function formatFileSize(bytes) {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
}

// Export functions for global use (safe even if showNotification is scoped)
(function() {
    const notify = (typeof window.showNotification === 'function')
        ? window.showNotification
        : function(message) { try { console.log(message); } catch (e) {} };
    window.ELearning = {
        showNotification: notify,
        formatDuration: formatDuration,
        formatFileSize: formatFileSize
    };
})();