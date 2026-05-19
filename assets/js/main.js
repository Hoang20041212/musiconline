// Music Website - Main JavaScript

document.addEventListener('DOMContentLoaded', function() {
    
    // Auto-hide alerts after 3 seconds
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(function(alert) {
        setTimeout(function() {
            alert.style.opacity = '0';
            alert.style.transition = 'opacity 0.3s';
            setTimeout(function() {
                alert.remove();
            }, 300);
        }, 3000);
    });

    // Star rating hover effect
    const starBtns = document.querySelectorAll('.stars-interactive .star-btn');
    starBtns.forEach(function(btn, index) {
        btn.addEventListener('mouseenter', function() {
            // Highlight all stars up to this one
            starBtns.forEach(function(b, i) {
                if (i <= index) {
                    b.classList.add('active');
                } else {
                    b.classList.remove('active');
                }
            });
        });
    });

    // Reset stars on mouse leave (keep original rating)
    const starsContainer = document.querySelector('.stars-interactive');
    if (starsContainer) {
        starsContainer.addEventListener('mouseleave', function() {
            starBtns.forEach(function(btn) {
                // Keep active class only for originally rated stars
                if (!btn.dataset.original) {
                    btn.dataset.original = btn.classList.contains('active') ? '1' : '0';
                }
            });
        });
    }

    // Confirm delete actions
    const deleteLinks = document.querySelectorAll('.btn-danger');
    deleteLinks.forEach(function(link) {
        if (!link.getAttribute('onclick')) {
            link.addEventListener('click', function(e) {
                if (!confirm('Bạn có chắc chắn muốn xóa?')) {
                    e.preventDefault();
                }
            });
        }
    });

    // Smooth scroll for anchor links
    document.querySelectorAll('a[href^="#"]').forEach(function(anchor) {
        anchor.addEventListener('click', function(e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                target.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });
    });

    // Auto-resize textarea
    document.querySelectorAll('textarea').forEach(function(textarea) {
        textarea.addEventListener('input', function() {
            this.style.height = 'auto';
            this.style.height = Math.min(this.scrollHeight, 200) + 'px';
        });
    });
});


// ===== Paste Image from Clipboard =====
function initPasteZone(zoneId, previewId, inputId) {
    const zone = document.getElementById(zoneId);
    const preview = document.getElementById(previewId);
    const input = document.getElementById(inputId);
    if (!zone) return;

    // Click to focus
    zone.addEventListener('click', function() { zone.focus(); });

    // Paste event on zone
    zone.addEventListener('paste', handlePaste);

    // Also listen globally (Ctrl+V anywhere on page)
    document.addEventListener('paste', handlePaste);

    // Drag & drop
    zone.addEventListener('dragover', function(e) {
        e.preventDefault();
        zone.classList.add('drag-over');
    });
    zone.addEventListener('dragleave', function() {
        zone.classList.remove('drag-over');
    });
    zone.addEventListener('drop', function(e) {
        e.preventDefault();
        zone.classList.remove('drag-over');
        const file = e.dataTransfer.files[0];
        if (file && file.type.startsWith('image/')) {
            readImageFile(file);
        }
    });

    function handlePaste(e) {
        const items = (e.clipboardData || e.originalEvent.clipboardData).items;
        for (let item of items) {
            if (item.type.startsWith('image/')) {
                e.preventDefault();
                const file = item.getAsFile();
                readImageFile(file);
                break;
            }
        }
    }

    function readImageFile(file) {
        const reader = new FileReader();
        reader.onload = function(ev) {
            const dataUrl = ev.target.result;
            // Show preview
            preview.src = dataUrl;
            preview.style.display = 'block';
            // Store base64 in hidden input
            input.value = dataUrl;
            // Update zone text
            zone.querySelector('span').textContent = 'Đã chọn ảnh từ clipboard ✓';
            zone.style.borderColor = '#28a745';
        };
        reader.readAsDataURL(file);
    }
}

// Init paste zones
initPasteZone('paste-zone', 'paste-preview', 'image_base64');
initPasteZone('paste-zone-admin', 'paste-preview-admin', 'image_base64');
