// auth.js - interactions des pages login et register

// montrer / cacher le mot de passe
function togglePassword(inputId, buttonId) {
    var input  = document.getElementById(inputId);
    var button = document.getElementById(buttonId);
    if (!input || !button) return;

    var hidden = input.type === 'password';
    input.type = hidden ? 'text' : 'password';
    button.querySelector('i').className = hidden ? 'fas fa-eye-slash' : 'fas fa-eye';
}

// barre de force du mot de passe
function checkStrength(val) {
    var bar = document.getElementById('pwdBar');
    if (!bar) return;

    var score = 0;
    if (val.length >= 6)             score++;
    if (val.length >= 10)            score++;
    if (/[A-Z]/.test(val))           score++;
    if (/[0-9]/.test(val))           score++;
    if (/[^a-zA-Z0-9]/.test(val))    score++;

    var colors = ['#e74c3c', '#e67e22', '#f1c40f', '#2ecc71', '#27ae60'];
    var widths  = ['20%', '40%', '60%', '80%', '100%'];

    bar.style.width      = val ? widths[score - 1]  || '10%' : '0';
    bar.style.background = val ? colors[score - 1] || '#ccc' : '';
}

// boutons de sélection du role (juste visuel)
function setActiveRole(selectedRole) {
    document.querySelectorAll('.role-btn').forEach(function(btn) {
        btn.classList.toggle('active', btn.dataset.role === selectedRole);
    });
}

// attacher les événements sur les boutons role
document.querySelectorAll('.role-btn').forEach(function(btn) {
    btn.addEventListener('click', function() {
        setActiveRole(btn.dataset.role);
    });
});
