        </main>
    </div>
    </div>
</div>

<script>
// Sidebar toggle
function toggleSidebar() {
    const s = document.getElementById('sidebar');
    const o = document.getElementById('overlay');
    s.classList.toggle('-translate-x-full');
    o.classList.toggle('hidden');
}
function closeSidebar() {
    document.getElementById('sidebar').classList.add('-translate-x-full');
    document.getElementById('overlay').classList.add('hidden');
}

// User dropdown
function toggleUserMenu() {
    document.getElementById('user-menu').classList.toggle('hidden');
}
document.addEventListener('click', e => {
    const wrap = document.getElementById('user-menu-wrap');
    if (wrap && !wrap.contains(e.target)) {
        document.getElementById('user-menu')?.classList.add('hidden');
    }
});

// Flash auto-close
setTimeout(() => {
    document.getElementById('flash-msg')?.remove();
}, 5000);
</script>
<script src="<?= APP_URL ?>/assets/js/app.js"></script>
</body>
</html>
