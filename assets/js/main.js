/* ============================================================
   SuluSU Voice — Global JS
   ============================================================ */

document.addEventListener('DOMContentLoaded', function () {
    // Smooth scroll for in-page anchors
    document.querySelectorAll('a[href^="#"]').forEach(function (link) {
        link.addEventListener('click', function (e) {
            const targetId = this.getAttribute('href');
            if (targetId.length > 1) {
                const target = document.querySelector(targetId);
                if (target) {
                    e.preventDefault();
                    target.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            }
        });
    });

    // Auto dismiss Bootstrap alerts after 5s
    document.querySelectorAll('.alert-dismissible').forEach(function (el) {
        setTimeout(function () {
            if (typeof bootstrap !== 'undefined' && bootstrap.Alert) {
                const alert = bootstrap.Alert.getOrCreateInstance(el);
                alert.close();
            }
        }, 5000);
    });
});