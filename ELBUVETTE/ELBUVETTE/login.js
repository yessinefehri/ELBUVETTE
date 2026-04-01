// ── Suit particles ──
// Creates random floating ♠ ♥ ♦ ♣ symbols from the bottom of the screen.
// Done in JS so each one gets a unique random position, size, and speed.
const suits = ['♠', '♥', '♦', '♣'];
const layer = document.getElementById('suits-layer');

function spawnSuit() {
    const el     = document.createElement('span');
    el.className = 'suit-particle';

    const suit     = suits[Math.floor(Math.random() * suits.length)];
    el.textContent = suit;

    el.style.left     = (Math.random() * 100) + '%';
    el.style.bottom   = '-40px';
    el.style.color    = (suit === '♥' || suit === '♦') ? '#c0362a' : '#e8c06a';
    el.style.fontSize = (0.65 + Math.random() * 0.9) + 'rem';

    const dur = 7 + Math.random() * 6;
    el.style.animationDuration = dur + 's';
    el.style.animationDelay    = (Math.random() * 2) + 's';

    layer.appendChild(el);
    setTimeout(() => el.remove(), (dur + 2) * 1000);
}

for (let i = 0; i < 10; i++) setTimeout(spawnSuit, i * 500);
setInterval(spawnSuit, 1200);


// ── Password visibility toggle ──
// Switches the input between type="password" (dots) and type="text" (visible).
// Only on the login page — signup keeps passwords hidden at all times.
const pwInput   = document.getElementById('password');
const toggleBtn = document.getElementById('toggle-pw');

toggleBtn.addEventListener('click', () => {
    const isHidden          = pwInput.type === 'password';
    pwInput.type            = isHidden ? 'text' : 'password';
    toggleBtn.textContent   = isHidden ? '🙈' : '👁';
    toggleBtn.style.opacity = isHidden ? '0.8' : '0.4';
});


// ── Shake on empty submit + loading state ──
// If a field is empty, blocks the submit and shakes the box instead of
// showing a plain browser alert. On a valid submit, disables the button
// so the user can't accidentally click it twice.
const form      = document.getElementById('login-form');
const box       = document.getElementById('login-box');
const submitBtn = document.getElementById('submit-btn');
const btnText   = document.getElementById('btn-text');

function triggerShake() {
    box.classList.remove('shake');
    void box.offsetWidth; // forces the browser to reset the animation so it can replay
    box.classList.add('shake');
    box.addEventListener('animationend', () => box.classList.remove('shake'), { once: true });
}

form.addEventListener('submit', async e => {
    e.preventDefault();
    const email = document.getElementById('email').value.trim();
    const pw    = pwInput.value;

    if (!email || !pw) {
        triggerShake();
        return;
    }

    submitBtn.disabled  = true;
    btnText.textContent = 'Entering...';

    // Remove old error if exists
    const oldErr = document.getElementById('login-error');
    if (oldErr) oldErr.remove();

    try {
        const response = await fetch('login.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ email: email, password: pw })
        });

        const result = await response.json();

        if (result.status === 'success') {
            btnText.textContent = result.message;
            if (result.username) {
                try {
                    localStorage.setItem('buvette_username', result.username);
                } catch (e) {
                    console.error("Could not save to localStorage:", e);
                }
            }
            setTimeout(() => {
                window.location.href = result.redirect || 'home.html';
            }, 1000);
        } else {
            triggerShake();
            const errDiv = document.createElement('div');
            errDiv.id = 'login-error';
            errDiv.style.color = '#c0362a';
            errDiv.style.marginBottom = '1rem';
            errDiv.style.textAlign = 'center';
            errDiv.style.fontFamily = "'Cinzel Decorative', serif";
            errDiv.textContent = '✦ ' + result.message;
            form.insertBefore(errDiv, form.firstChild);
            
            submitBtn.disabled = false;
            btnText.textContent = 'Take Your Seat';
        }
    } catch (err) {
        triggerShake();
        const errDiv = document.createElement('div');
        errDiv.id = 'login-error';
        errDiv.style.color = '#c0362a';
        errDiv.style.marginBottom = '1rem';
        errDiv.style.textAlign = 'center';
        errDiv.style.fontFamily = "'Cinzel Decorative', serif";
        errDiv.textContent = '✦ Communication error. Try again.';
        form.insertBefore(errDiv, form.firstChild);

        submitBtn.disabled = false;
        btnText.textContent = 'Take Your Seat';
    }
});