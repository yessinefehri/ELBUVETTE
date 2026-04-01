// ── Suit particles ──
// Same as login.js — random floating suit symbols rising from the bottom.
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


// ── Real-time password match indicator ──
// Listens to every keystroke in the confirm field and compares it live
// to the password field. Writes "match" or "no match" into the hint span.
// Both fields stay hidden (type="password") the whole time — no eye toggle.
const pwInput      = document.getElementById('password');
const confirmInput = document.getElementById('confirm-password');
const matchHint    = document.getElementById('match-hint');

confirmInput.addEventListener('input', () => {
    const pw  = pwInput.value;
    const cfm = confirmInput.value;

    if (!cfm) {
        matchHint.className   = 'match-hint';
        matchHint.textContent = '';
        return;
    }

    if (pw === cfm) {
        matchHint.className   = 'match-hint visible match';
        matchHint.textContent = '✦ Passwords match';
    } else {
        matchHint.className   = 'match-hint visible no-match';
        matchHint.textContent = '✦ Passwords do not match';
    }
});


// ── Shake on bad submit + loading state ──
// Blocks submit if any field is empty or passwords don't match.
// Shakes the box for visual feedback. Disables button on valid submit.
const form      = document.getElementById('signup-form');
const box       = document.getElementById('login-box');
const submitBtn = document.getElementById('submit-btn');
const btnText   = document.getElementById('btn-text');

function triggerShake() {
    box.classList.remove('shake');
    void box.offsetWidth;
    box.classList.add('shake');
    box.addEventListener('animationend', () => box.classList.remove('shake'), { once: true });
}

form.addEventListener('submit', async e => {
    e.preventDefault();

    const username = document.getElementById('username').value.trim();
    const email    = document.getElementById('email').value.trim();
    const pw       = pwInput.value;
    const cfm      = confirmInput.value;

    if (!username || !email || !pw || !cfm) {
        triggerShake();
        return;
    }

    if (pw !== cfm) {
        triggerShake();
        matchHint.className   = 'match-hint visible no-match';
        matchHint.textContent = '✦ Passwords do not match';
        return;
    }

    submitBtn.disabled  = true;
    btnText.textContent = 'Joining...';
    
    // Clear any previous hint
    matchHint.className = 'match-hint';
    matchHint.textContent = '';

    try {
        const response = await fetch('signup.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                username: username,
                email: email,
                password: pw,
                confirm_password: cfm
            })
        });

        const result = await response.json();

        if (result.status === 'success') {
            matchHint.className = 'match-hint visible match';
            matchHint.textContent = '✦ ' + result.message;
            setTimeout(() => {
                window.location.href = 'login.html';
            }, 2000);
        } else {
            triggerShake();
            matchHint.className = 'match-hint visible no-match';
            matchHint.textContent = '✦ ' + result.message;
            submitBtn.disabled = false;
            btnText.textContent = 'Deal Me In';
        }
    } catch (err) {
        triggerShake();
        matchHint.className = 'match-hint visible no-match';
        matchHint.textContent = '✦ Communication error. Try again.';
        submitBtn.disabled = false;
        btnText.textContent = 'Deal Me In';
    }
});