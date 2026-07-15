        </div>
    </div>
</div>
<div class="sidebar-overlay" id="sidebarOverlay"></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.getElementById('sidebarToggle')?.addEventListener('click', function() {
    var sidebar = document.getElementById('sidebar');
    var overlay = document.getElementById('sidebarOverlay');
    sidebar.classList.toggle('show');
});

document.getElementById('sidebarOverlay')?.addEventListener('click', function() {
    document.getElementById('sidebar').classList.remove('show');
    this.classList.remove('show');
});

function formatCurrencyInput(input) {
    let val = input.value.replace(/[^0-9.]/g, '');
    input.value = val;
}

document.querySelectorAll('.currency-input').forEach(function(el) {
    el.addEventListener('input', function() {
        formatCurrencyInput(this);
    });
});

function printPage() {
    window.print();
}
</script>
</body>
</html>
