function sendInvite() {
    const username = document.getElementById('invite-username').value.trim();
    if (!username) {
        alert("Please enter a username to invite.");
        return;
    }

    fetch('api/invite.php?action=send', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({ username: username })
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            alert(`Invitation sent to ${username}! Waiting for them to accept...`);
            pollInviteStatus(data.invite_id);
        } else {
            alert("Error: " + data.error);
        }
    })
    .catch(err => {
        console.error(err);
        alert("Failed to send invitation.");
    });
}

function pollInviteStatus(inviteId) {
    const interval = setInterval(() => {
        fetch(`api/invite.php?action=status&invite_id=${inviteId}`)
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                if (data.status === 'accepted') {
                    clearInterval(interval);
                    window.location.href = `Chkoba/chkoba_multi.html?match_id=${data.match_id}`;
                } else if (data.status === 'declined') {
                    clearInterval(interval);
                    alert("Your invitation was declined.");
                }
            }
        });
    }, 2000);
}

function checkIncomingInvites() {
    fetch('api/invite.php?action=check')
    .then(res => res.json())
    .then(data => {
        if (data.success && data.invites && data.invites.length > 0) {
            // Check if we already show the invite UI to avoid multiple popups
            if (document.getElementById('invite-popup')) return;

            const invite = data.invites[0];
            const overlay = document.createElement("div");
            overlay.id = "invite-popup";
            overlay.style = "position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.8); display: flex; justify-content: center; align-items: center; z-index: 10000;";
            
            const box = document.createElement("div");
            box.style = "background: #1e1e1e; padding: 30px; border-radius: 10px; text-align: center; border: 1px solid var(--gold-dark);";
            box.innerHTML = `
                <h3 style="color: var(--gold-light); margin-bottom: 10px;">Game Invitation!</h3>
                <p><strong>${invite.sender_name}</strong> has invited you to play Chkoba.</p>
                <div style="margin-top: 20px;">
                    <button onclick="respondInvite(${invite.id}, 'accepted')" style="background: #4caf50; color: white; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer; margin-right: 10px;">Accept</button>
                    <button onclick="respondInvite(${invite.id}, 'declined')" style="background: #f44336; color: white; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer;">Decline</button>
                </div>
            `;
            
            overlay.appendChild(box);
            document.body.appendChild(overlay);
        }
    });
}

function respondInvite(inviteId, status) {
    document.getElementById('invite-popup').remove();
    fetch('api/invite.php?action=respond', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({ invite_id: inviteId, status: status })
    })
    .then(res => res.json())
    .then(data => {
        if (data.success && status === 'accepted') {
            window.location.href = `Chkoba/chkoba_multi.html?match_id=${data.match_id}`;
        }
    });
}

// Start polling for invites every 3 seconds
setInterval(checkIncomingInvites, 3000);
