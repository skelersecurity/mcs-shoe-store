            </div>
        </main>
    </div>

    <!-- Flash Messages -->
    <?php if ($error = flash('error')): ?>
    <div id="flash-error" class="fixed bottom-4 right-4 bg-red-500 text-white px-6 py-3 rounded-lg shadow-lg z-50 flex items-center gap-2">
        <i class="fas fa-exclamation-circle"></i>
        <span><?= $error ?></span>
    </div>
    <?php endif; ?>

    <?php if ($success = flash('success')): ?>
    <div id="flash-success" class="fixed bottom-4 right-4 bg-green-500 text-white px-6 py-3 rounded-lg shadow-lg z-50 flex items-center gap-2">
        <i class="fas fa-check-circle"></i>
        <span><?= $success ?></span>
    </div>
    <?php endif; ?>

    <script>
        // Auto-hide flash messages after 5 seconds
        document.addEventListener('DOMContentLoaded', function() {
            setTimeout(function() {
                var flashError = document.getElementById('flash-error');
                var flashSuccess = document.getElementById('flash-success');

                if (flashError) {
                    flashError.style.transition = 'opacity 0.5s';
                    flashError.style.opacity = '0';
                    setTimeout(function() { flashError.remove(); }, 500);
                }
                if (flashSuccess) {
                    flashSuccess.style.transition = 'opacity 0.5s';
                    flashSuccess.style.opacity = '0';
                    setTimeout(function() { flashSuccess.remove(); }, 500);
                }
            }, 5000);
        });
    </script>
    <!-- SkelerSecurity -->
</body>
</html>
