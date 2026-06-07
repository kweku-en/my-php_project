<script src="assets/js/kwikmart-offline.js"></script>
<script>
let menuOpen = false;

function toggleMobileMenu() {
    const sidebar = document.getElementById('main-sidebar');
    const overlay = document.getElementById('sidebar-overlay');
    const body = document.body;

    if (!menuOpen) {
        // Open
        sidebar.classList.remove('-translate-x-full');
        overlay.classList.remove('hidden');
        setTimeout(() => overlay.classList.add('opacity-100'), 10);
        body.style.overflow = 'hidden'; // Stop scrolling background
        menuOpen = true;
    } else {
        // Close
        sidebar.classList.add('-translate-x-full');
        overlay.classList.remove('opacity-100');
        setTimeout(() => overlay.classList.add('hidden'), 300);
        body.style.overflow = '';
        menuOpen = false;
    }
}
</script>
</main>
</div>
</body>
</html>