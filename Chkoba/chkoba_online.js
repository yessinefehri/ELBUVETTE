import { pileChkoba, refChkoba } from "./cards.js"
import { shuffle, calculateScore, dealCards, winCondition } from "./game_logic.js";

console.log("=== chkoba_online.js v2 FINAL loaded ===");

const urlParams = new URLSearchParams(window.location.search);
const matchId = urlParams.get('match_id');

if (!matchId) {
    alert("No match ID found!");
    window.location.href = "../index.html";
}

const ref = refChkoba;

let pile = [];
let myFinalScore = 0;
let opponentFinalScore = 0;
let myHand = [];
let opponentHandLength = 0;
let onTable = [];
let myScorePile = [];
let opponentScorePile = [];
let myChkeyeb = 0;
let opponentChkeyeb = 0;
let lastToTake = 1;

let isMyTurn = false;
let isHost = false;
let gameStatus = 'waiting';

// ── SINGLE lock: when true, NO sync and NO state mutation happens ──
let busy = false;

const heading = document.getElementById("score");
heading.textContent = `You: 0 - Opponent: 0`;

const playerHandEl = document.getElementById('your-hand');
const tableEl = document.getElementById('table');
const opponentHandEl = document.getElementById('opponent');
const playBtn = document.getElementById('play');

playerHandEl.addEventListener('click', handleSelectCard);
tableEl.addEventListener('click', handlePlayerMove);
playBtn.addEventListener('click', playSelectedCard);

// ── Single polling timer ──
let pollTimer = setInterval(doSync, 1500);
doSync(); // first call

function doSync() {
    if (busy) return;
    busy = true;

    fetch(`../api/sync_game.php?action=get&match_id=${matchId}`)
    .then(r => r.json())
    .then(data => {
        if (!data.success) { busy = false; return; }

        isHost = data.is_host;
        isMyTurn = data.is_my_turn;
        gameStatus = data.status;

        // ── Host initialises once ──
        if (gameStatus === 'waiting' && isHost && !data.game_state) {
            initializeGame();        // posts state; busy stays true until post completes
            return;
        }

        if (!data.game_state) { busy = false; return; }

        applyServerState(data.game_state, data.current_turn);
        render();

        // Host deals new hand if both hands are empty
        if (isHost && myHand.length === 0 && opponentHandLength === 0) {
            if (pile.length === 0) {
                handleRoundEnd();     // posts state; busy stays true
                return;
            } else {
                dealNewCards();        // posts state; busy stays true
                return;
            }
        }

        busy = false;                 // nothing else to do → unlock
    })
    .catch(() => { busy = false; });
}

// ── Read server state into local vars ──
function applyServerState(state, currentTurn) {
    pile = state.pile || [];
    onTable = state.onTable || [];

    if (isHost) {
        myHand             = state.player1Hand  || [];
        opponentHandLength = (state.player2Hand || []).length;
        myScorePile        = state.player1ScorePile  || [];
        opponentScorePile  = state.player2ScorePile  || [];
        myChkeyeb          = state.player1Chkeyeb    || 0;
        opponentChkeyeb    = state.player2Chkeyeb    || 0;
        myFinalScore       = state.player1FinalScore || 0;
        opponentFinalScore = state.player2FinalScore || 0;
    } else {
        myHand             = state.player2Hand  || [];
        opponentHandLength = (state.player1Hand || []).length;
        myScorePile        = state.player2ScorePile  || [];
        opponentScorePile  = state.player1ScorePile  || [];
        myChkeyeb          = state.player2Chkeyeb    || 0;
        opponentChkeyeb    = state.player1Chkeyeb    || 0;
        myFinalScore       = state.player2FinalScore || 0;
        opponentFinalScore = state.player1FinalScore || 0;
    }

    lastToTake = state.lastToTake || 1;
}

// ── Render (uses innerHTML assignment — impossible to accumulate) ──
function render() {
    heading.textContent = `You: ${myFinalScore} - Opponent: ${opponentFinalScore}`;

    // Player hand
    playerHandEl.innerHTML = myHand.map(c =>
        `<div class="card" id="${c.id}">${c.value}</div>`
    ).join('');

    // Table
    tableEl.innerHTML = onTable.map(c =>
        `<div class="card" id="${c.id}">${c.value}</div>`
    ).join('');

    // Opponent hand (face-down)
    let oppHtml = '';
    for (let i = 0; i < opponentHandLength; i++) oppHtml += '<div class="card hidden-card">🂠</div>';
    opponentHandEl.innerHTML = oppHtml;

    // Button
    playBtn.disabled = !isMyTurn;
    playBtn.querySelector('span').textContent = isMyTurn ? "Play Card" : "Waiting for Opponent...";
}

// ── Initialise (host only) ──
function initializeGame() {
    pile = structuredClone(refChkoba);
    shuffle(pile);

    onTable = [];
    while (onTable.length < 4 && pile.length) onTable.push(pile.pop());

    let p1 = [], p2 = [];
    dealCards(p1, p2, pile);

    postState({
        pile, onTable,
        player1Hand: p1, player2Hand: p2,
        player1ScorePile: [], player2ScorePile: [],
        player1Chkeyeb: 0, player2Chkeyeb: 0,
        player1FinalScore: 0, player2FinalScore: 0,
        lastToTake: 1
    }, 1, 'playing');
}

// ── Deal new hand (host only) ──
function dealNewCards() {
    let p1 = [], p2 = [];
    dealCards(p1, p2, pile);

    postState({
        pile, onTable,
        player1Hand: p1, player2Hand: p2,
        player1ScorePile: isHost ? myScorePile : opponentScorePile,
        player2ScorePile: isHost ? opponentScorePile : myScorePile,
        player1Chkeyeb: isHost ? myChkeyeb : opponentChkeyeb,
        player2Chkeyeb: isHost ? opponentChkeyeb : myChkeyeb,
        player1FinalScore: isHost ? myFinalScore : opponentFinalScore,
        player2FinalScore: isHost ? opponentFinalScore : myFinalScore,
        lastToTake
    }, 1, 'playing');
}

// ── Round end (host only) ──
function handleRoundEnd() {
    let p1S = isHost ? [...myScorePile] : [...opponentScorePile];
    let p2S = isHost ? [...opponentScorePile] : [...myScorePile];

    if (lastToTake === 1) p1S = p1S.concat(onTable);
    else                  p2S = p2S.concat(onTable);

    let p1C = isHost ? myChkeyeb : opponentChkeyeb;
    let p2C = isHost ? opponentChkeyeb : myChkeyeb;
    let p1R = calculateScore(p1S) + p1C;
    let p2R = calculateScore(p2S) + p2C;
    let p1F = (isHost ? myFinalScore : opponentFinalScore) + p1R;
    let p2F = (isHost ? opponentFinalScore : myFinalScore) + p2R;

    alert(`Round Score:\nPlayer 1: ${p1R} - Player 2: ${p2R}`);

    if (winCondition(p1F, p2F) > 0) {
        postState({
            pile: [], onTable: [],
            player1Hand: [], player2Hand: [],
            player1ScorePile: [], player2ScorePile: [],
            player1Chkeyeb: 0, player2Chkeyeb: 0,
            player1FinalScore: p1F, player2FinalScore: p2F,
            lastToTake
        }, 1, 'finished');
        showEndScreen(winCondition(p1F, p2F) === 1 ? "Player 1 Wins!" : "Player 2 Wins!");
        return;
    }

    // new round
    pile = structuredClone(refChkoba);
    shuffle(pile);
    onTable = [];
    while (onTable.length < 4 && pile.length) onTable.push(pile.pop());
    let p1H = [], p2H = [];
    dealCards(p1H, p2H, pile);

    postState({
        pile, onTable,
        player1Hand: p1H, player2Hand: p2H,
        player1ScorePile: [], player2ScorePile: [],
        player1Chkeyeb: 0, player2Chkeyeb: 0,
        player1FinalScore: p1F, player2FinalScore: p2F,
        lastToTake: 1
    }, 1, 'playing');
}

// ── Play a card ──
function updateStateAfterMove(cardPlayed, takenCards) {
    // Disable further input immediately
    busy = true;
    isMyTurn = false;
    render();   // instant visual feedback (disables button)

    // Compute new local state
    const newHand = myHand.filter(c => c.id !== cardPlayed.id);
    let newTable, newScorePile, newLastToTake, newChkeyeb;

    if (takenCards.length === 0) {
        newTable = [...onTable, cardPlayed];
        newScorePile = [...myScorePile];
        newLastToTake = lastToTake;
        newChkeyeb = myChkeyeb;
    } else {
        newTable = onTable.filter(c => !takenCards.some(t => t.id === c.id));
        newScorePile = [...myScorePile, cardPlayed, ...takenCards];
        newLastToTake = isHost ? 1 : 2;
        newChkeyeb = myChkeyeb;
        if (newTable.length === 0 && (pile.length > 0 || newHand.length > 0)) {
            alert("CHKOBA!");
            newChkeyeb++;
        }
    }

    // Fetch current server state, merge ONLY our side, post
    fetch(`../api/sync_game.php?action=get&match_id=${matchId}`)
    .then(r => r.json())
    .then(data => {
        let s = data.game_state;

        // Always overwrite shared fields
        s.onTable = newTable;
        s.pile = pile;
        if (takenCards.length > 0) s.lastToTake = newLastToTake;

        // Overwrite only OUR fields
        if (isHost) {
            s.player1Hand = newHand;
            s.player1ScorePile = newScorePile;
            s.player1Chkeyeb = newChkeyeb;
        } else {
            s.player2Hand = newHand;
            s.player2ScorePile = newScorePile;
            s.player2Chkeyeb = newChkeyeb;
        }

        postState(s, isHost ? 2 : 1, 'playing');
    })
    .catch(() => { busy = false; });
}

// ── POST helper — busy stays true until complete ──
function postState(state, nextTurn, status) {
    // deep-copy arrays going into JSON so no aliasing issues
    const payload = JSON.parse(JSON.stringify({
        action: 'update',
        match_id: matchId,
        game_state: state,
        next_turn: nextTurn,
        status: status
    }));

    fetch('../api/sync_game.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    })
    .then(() => { busy = false; })    // unlock ONLY after POST succeeds
    .catch(() => { busy = false; });
}

// ── UI handlers ──
function handleSelectCard(e) {
    if (!isMyTurn) return;
    const card = e.target;
    if (!card.classList.contains('card')) return;
    const prev = playerHandEl.querySelector('.card.selected');
    if (card.classList.contains('selected'))   card.classList.remove('selected');
    else { if (prev) prev.classList.remove('selected'); card.classList.add('selected'); }
}

function handlePlayerMove(e) {
    if (!isMyTurn) return;
    if (!playerHandEl.querySelector('.selected')) return;
    if (e.target.classList.contains('card')) e.target.classList.toggle('selected');
}

function playSelectedCard() {
    if (!isMyTurn || busy) return;

    const selHand = playerHandEl.querySelector('.card.selected');
    if (!selHand) { alert("Select a card!"); return; }

    const tableSel = tableEl.querySelectorAll('.card.selected');
    const cardPlayed = myHand.find(c => c.id === selHand.id);
    if (!cardPlayed) return;

    if (tableSel.length === 0) {
        updateStateAfterMove(cardPlayed, []);
    } else {
        let sum = 0;
        let taken = [];
        tableSel.forEach(div => {
            const c = onTable.find(t => t.id === div.id);
            if (c) { sum += c.points; taken.push(c); }
        });
        if (sum === cardPlayed.points) {
            updateStateAfterMove(cardPlayed, taken);
        } else {
            alert("Wrong move, sum doesn't match!");
            tableSel.forEach(d => d.classList.remove('selected'));
        }
    }
}

function showEndScreen(msg) {
    clearInterval(pollTimer);
    alert(msg);
    window.location.href = "../index.html";
}
