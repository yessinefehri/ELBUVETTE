import { BestMove } from "./engine.js";
import { pileChkoba, refChkoba } from "./cards.js"
import { shuffle, calculateScore, dealCards, renderBotHand, renderTable, renderHand, winCondition } from "./game_logic.js";

let pile = pileChkoba;
const ref = refChkoba;

let myFinalScore = 0;
let yourFinalScore = 0;

let yourPile = [];
let myPile = [];
let onTable = [];
let playerScore = [];
let botScore = [];
let myCkeyeb = 0;
let yourChkeyeb = 0;
let lastToTake = 1;
let roundsData = [];

const heading = document.getElementById("score");
heading.textContent = `You: ${yourFinalScore} - Bot: ${myFinalScore}`;
shuffle(pile);

while (onTable.length < 4 && pile.length) {
    onTable.push(pile.pop());
}
 
function updateStreak(won) {
    fetch("../update_streak.php", {
        method: "POST",
        credentials: "include",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ won })
    });
}

function saveGameResult(playerWon, playerTotal, botTotal, rounds) {
    fetch("../save_game.php", {
        method: "POST",
        credentials: "include",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
            game_type: "chkoba",
            player_score: playerTotal,
            bot_score: botTotal,
            won: playerWon,
            rounds: rounds
        })
    });
}

function showEndScreen(message) {
    const overlay = document.createElement("div");
    overlay.id = "end-screen";

    overlay.style.position = "fixed";
    overlay.style.top = "0";
    overlay.style.left = "0";
    overlay.style.width = "100%";
    overlay.style.height = "100%";
    overlay.style.background = "rgba(0, 0, 0, 0.6)";
    overlay.style.display = "flex";
    overlay.style.justifyContent = "center";
    overlay.style.alignItems = "center";
    overlay.style.zIndex = "9999";

    const box = document.createElement("div");
    box.style.width = "320px";
    box.style.padding = "25px";
    box.style.borderRadius = "16px";
    box.style.background = "#1e1e1e";
    box.style.color = "white";
    box.style.textAlign = "center";
    box.style.boxShadow = "0 10px 30px rgba(0,0,0,0.5)";
    box.style.fontFamily = "Arial, sans-serif";

    box.innerHTML = `
        <h2 style="margin-bottom: 10px;">Game Over</h2>
        <p style="margin-bottom: 15px;">${message}</p>
        
        <p id="streak-info" style="margin-bottom: 20px; font-size: 14px; opacity: 0.8;"></p>

        <button id="play-again"
            style="
                padding: 10px 15px;
                margin: 5px;
                border: none;
                border-radius: 10px;
                cursor: pointer;
                background: #4caf50;
                color: white;
                font-weight: bold;
            ">
            Play Again
        </button>

        <button id="go-home"
            style="
                padding: 10px 15px;
                margin: 5px;
                border: none;
                border-radius: 10px;
                cursor: pointer;
                background: #f44336;
                color: white;
                font-weight: bold;
            ">
            Home
        </button>
    `;

    overlay.appendChild(box);
    document.body.appendChild(overlay);

    document.getElementById("play-again").onclick = () => {
        overlay.remove();
        location.reload();
        return;
    };

    document.getElementById("go-home").onclick = () => {
        window.location.href = "../index.html";
    };
} 

function botTurn(x) {
    if (myPile.length > 0) {   

        let state = {
            "botPile": [...myPile],
            "onTable": [...onTable],
            "advScore": [...playerScore],
            "botScore": [...botScore],
            "myChkeyeb": myCkeyeb,
            "yourChkeyeb": yourChkeyeb,
            "turn": 1,
            "playerPile" : [...yourPile]
        };
        let botBestMove = BestMove(state);

        const botCardIndex = myPile.findIndex(card => card.id === botBestMove.card.id);
        const botCard = myPile[botCardIndex];
        const botCardId = myPile[botCardIndex].id;

        const botHand = document.getElementById('opponent');
        const botChosenCard = botHand.querySelector(`[id="${botCardId}"]`); 

        botChosenCard.classList.remove('hidden-card');
        botChosenCard.textContent = botCard.value;
        botChosenCard.classList.add("selected");

        const table = document.getElementById('table');

        if (botBestMove.taking.length != 0){
            botBestMove.taking.forEach(card => {
                let ChosenCardToTake = table.querySelector(`[id="${card.id}"]`); 
                ChosenCardToTake.classList.add("selected");
            });
        }

        setTimeout(() => {
            if (botBestMove.taking.length === 0){
                botHand.removeChild(botChosenCard);
                
                const tableCardDiv = document.createElement('div');
                tableCardDiv.classList.add('card');
                tableCardDiv.textContent = botCard.value;
                tableCardDiv.id = botCardId;  
                table.appendChild(tableCardDiv);
            } else {
                botBestMove.taking.forEach(card => {
                    let ChosenCardToTake = table.querySelector(`[id="${card.id}"]`); 
                    table.removeChild(ChosenCardToTake);
                });
                botHand.removeChild(botChosenCard);
            }
        }, 1000); 
        
        if (botBestMove.taking.length === 0){
            onTable.push(botCard);
        } else {
            onTable = onTable.filter(card => 
                !botBestMove.taking.some(takenCard => takenCard.id === card.id)
            );
            botScore.push(...botBestMove.taking);
            botScore.push(myPile[botCardIndex]);

            lastToTake = -1;

            if (onTable.length === 0) {
                if ((pile.length != 0) || (pile.length === 0 && myPile.length > 1 )){
                    setTimeout(() => {
                      alert("CHKOBA! chakeb 3lik lbot ye bot!");
                      myCkeyeb += 1;
                    }, 200);
                }
            }
        }
        myPile.splice(botCardIndex, 1);
    }
    else {
        console.log("bech t7ebni nal3eb ye bro")
    }
}

dealCards(yourPile, myPile, pile);
renderBotHand(myPile);
renderHand(yourPile);
renderTable(onTable);

const playerHand = document.getElementById('your-hand');
playerHand.addEventListener('click', handleSelectCard);

function handleSelectCard(event){
    const clickedCard = event.target;
    if (clickedCard.classList.contains('card')) {
        const previouslySelected = document.querySelector('.card.selected');
        if(clickedCard.classList.contains('selected')){
            clickedCard.classList.remove("selected");
        }
        else if (previouslySelected) {
            previouslySelected.classList.remove('selected');
        }
        else{
            clickedCard.classList.add("selected");
        }

    }
    const cardValue = clickedCard.textContent; 
    const cardId = clickedCard.getAttribute('data-id'); 
    const cardName = clickedCard.getAttribute('data-name');
};

const TableCards = document.getElementById('table');
TableCards.addEventListener('click', handlePlayerMove);
const playButton = document.getElementsByClassName('play');

function handlePlayerMove(event){
    const selectedCard = document.querySelector('#your-hand .selected');
    const clickedCard2 = event.target;
    if (selectedCard) {
        if (selectedCard.classList.contains('card')) {
            if (clickedCard2 && clickedCard2.classList.contains('card')) {
                clickedCard2.classList.toggle('selected');
            }   
        }
    };
};

document.addEventListener('DOMContentLoaded', () => {
    const playButton = document.getElementById('play');
    playButton.addEventListener('click', () => {
        const tableDivs = document.querySelectorAll('#table .selected');
        const valuesArray = Array.from(tableDivs).map(div => div.id);
        const selectedHandCard = document.querySelector('#your-hand .selected');
        if(!selectedHandCard){
            alert("select A card!");
            return;
        }
        else if(valuesArray.length === 0){
            const card = yourPile.find(card => card.id === selectedHandCard.id);  

            yourPile = yourPile.filter(card => card.id !== selectedHandCard.id);  
            onTable.push(card);  
            playerHand.removeChild(selectedHandCard); 

            const tableCardDiv = document.createElement('div');
            tableCardDiv.classList.add('card');
            tableCardDiv.textContent = card.value;  
            tableCardDiv.id = card.id;
            document.getElementById('table').appendChild(tableCardDiv);

            selectedHandCard.style.pointerEvents = 'none';  
        } else {
            let sum = 0;
            valuesArray.forEach(selectedCardValue => {
                for(let i = 0; i < ref.length; i++){
                    if (ref[i].id === selectedCardValue){
                        sum += ref[i].points;
                    }
                }
            });
            let theCard;
            for(let i = 0; i < ref.length; i++){
                if (ref[i].id === selectedHandCard.id){
                    theCard = ref[i];
                }
            }
            let test = 0;
            if (sum == theCard.points ){
                if(theCard.points >= 8){
                    let x = theCard.points;
                    onTable.forEach(card => {
                        if (card.points === x && valuesArray.length != 1){
                            alert(`fama ${card.value} lezem thezha`);
                            test = 1;
                        }
                    });
                };
                if (test === 1){
                    test = 0;
                    return;
                }
                playerScore.push(theCard);
                lastToTake = 1;
                let cardValuesArray = [];
                valuesArray.forEach(card => {
                    for(let i = 0; i < 40; i++){
                        if (ref[i].id === card){
                            cardValuesArray.push(ref[i]);
                        }
                    }
                });
                playerScore = playerScore.concat(cardValuesArray);
                const allSelectedDivs = document.querySelectorAll('.selected');
                allSelectedDivs.forEach(div => div.remove());
                yourPile = yourPile.filter(card => card.id !== theCard.id);
                onTable = onTable.filter(tableCard => !valuesArray.includes(tableCard.id));
                if(onTable.length === 0){
                    alert("CHKOBAA! Biennnn");
                    yourChkeyeb += 1;
                }

            }
            else {
                alert("wrong move, try again");
                const selectedCards = document.querySelectorAll('.selected');
                selectedCards.forEach(card => card.classList.remove('selected'));
                return;
            }
        }
        botTurn(yourPile.length);
        setTimeout(()=>{
            if (myPile.length === 0 && yourPile.length === 0){
                if (pile.length === 0){
                    alert("wfet jarya!");
                    if (lastToTake === 1){
                        playerScore = playerScore.concat(onTable);
                    }
                    else {
                        botScore = botScore.concat(onTable);
                    }
                    let yourRoundScore = calculateScore(playerScore) + yourChkeyeb;
                    let myRoundScore = calculateScore(botScore) + myCkeyeb;
                    myFinalScore += myRoundScore;
                    yourFinalScore += yourRoundScore;

                    roundsData.push({
                        player_score: yourRoundScore,
                        bot_score: myRoundScore,
                        player_chkobas: yourChkeyeb,
                        bot_chkobas: myCkeyeb
                    });

                    alert(`round Score: \n You: ${yourRoundScore} - Bot ${myRoundScore}`);
                    heading.textContent = `You: ${yourFinalScore} - Bot: ${myFinalScore}`;
                    let winning = winCondition(yourFinalScore, myFinalScore);
                    if (winning > 0) {

                        const playerWon = (winning === 1);
                                            
                        const winnerText = playerWon
                            ? "🎉 You win the game!"
                            : "🤖 Bot wins the game!";

                        
                        updateStreak(playerWon);
                        saveGameResult(playerWon, yourFinalScore, myFinalScore, roundsData);
                        showEndScreen(winnerText);
                        return;
}
                    const allSelectedDivs = document.querySelectorAll('.card');
                    allSelectedDivs.forEach(div => div.remove());
                    pile = structuredClone(ref);
                    yourPile = [];
                    myPile = [];
                    onTable = [];
                    playerScore = [];
                    botScore = [];
                    myCkeyeb = 0;
                    yourChkeyeb = 0;
                    lastToTake = 1;

                    shuffle(pile);

                    while (onTable.length < 4 && pile.length) {
                        onTable.push(pile.pop());
                    };
                    dealCards(yourPile, myPile, pile);
                    renderBotHand(myPile);
                    renderHand(yourPile);
                    renderTable(onTable);

                } else {
                    shuffle(pile);
                    dealCards(yourPile, myPile, pile);
                    renderBotHand(myPile);
                    renderHand(yourPile);
                }
            }
        },1000);
    });
});
