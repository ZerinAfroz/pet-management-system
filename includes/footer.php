<div id="toast-container"></div>
<div id="confirm-modal" class="modal" style="display:none;">
    <div class="modal-content">
        <h3>Confirm Action</h3>
        <p id="confirm-message">Are you sure?</p>
        <div class="modal-actions">
            <button id="confirm-yes" class="btn btn-danger">Yes, Delete</button>
            <button id="confirm-no" class="btn btn-primary">Cancel</button>
        </div>
    </div>
</div>
<script>
function showToast(message, type) {
    type = type || 'success';
    var toast = document.createElement('div');
    toast.className = 'toast toast-' + type;
    toast.textContent = message;
    document.getElementById('toast-container').appendChild(toast);
    setTimeout(function() { toast.classList.add('show'); }, 100);
    setTimeout(function() {
        toast.classList.remove('show');
        setTimeout(function() { toast.remove(); }, 300);
    }, 4000);
}

function confirmAction(message) {
    return new Promise(function(resolve) {
        document.getElementById('confirm-message').textContent = message;
        document.getElementById('confirm-modal').style.display = 'flex';
        document.getElementById('confirm-yes').onclick = function() {
            document.getElementById('confirm-modal').style.display = 'none';
            resolve(true);
        };
        document.getElementById('confirm-no').onclick = function() {
            document.getElementById('confirm-modal').style.display = 'none';
            resolve(false);
        };
    });
}

function toggleNotifications() {
    var panel = document.getElementById('notification-panel');
    if (panel) {
        panel.style.display = panel.style.display === 'none' ? 'block' : 'none';
    }
}

document.addEventListener('click', function(e) {
    var dropdown = document.querySelector('.notification-dropdown');
    if (dropdown && !dropdown.contains(e.target)) {
        var panel = document.getElementById('notification-panel');
        if (panel) panel.style.display = 'none';
    }
});
</script>
</body>
</html>
