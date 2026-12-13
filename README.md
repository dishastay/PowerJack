# PowerJack
This is a card game where the player tries to score as close to 21 as possible without exceeding it. At start of each game, PHP randomly assigns one special Power Card that can be used only once, adding a small variation to the original game.
<br>
PowerJack is a Blackjack game in PHP where the game state lives in the server session. A shuffled 52-card deck is created, and each side gets two cards. The player can Hit, Stand, or use a randomly assigned power card: Peek, Swap or Second Chance. On Stand the dealer draws to 17 and the scores are compared. The page is rendered with PHP template syntax, output is escaped with htmlspecialchars, and the layout is responsive CSS using Flexbox and a media query.
<br>
Gameplay:
Chips is your bankroll. You start with $500, and when it hits $0 the game is over.
Bet is the amount you put on the current round. It comes out of your chips when you place it.
W/L is your wins and losses count (e.g. 3/2 means 3 wins, 2 losses). Pushes (ties) aren't counted.
How a round works:
Pick a bet ($10, $25, $50 or $100). You and the dealer each get 2 cards, and one dealer card is hidden.
Your points are shown next to your hand. Number cards are worth their number, J/Q/K are 10, and an Ace is 11 or 1, whichever keeps you from busting.
Hit draws a card. Stand ends your turn.
Go over 21 and you bust and lose your bet.
After you stand, the dealer reveals the hidden card and keeps drawing until reaching 17 or more.
Payouts:
Win: you get your bet back plus the same amount again (bet $50, receive $100).
Blackjack (21 on your first two cards): pays 3:2 (bet $50, receive $125).
Push (same total as the dealer): your bet is returned.
Lose: you lose your bet.
Power cards:
You hold one at a time, and you get a random one whenever your slot is empty (at the start of a round and after each Hit). If you don't use it, you keep it for the next round.
Swap: replaces your last card with a new one.
Peek: reveals the dealer's hidden card.
Second Chance: if you bust while holding it, you can remove your last card, once. You can also accept the bust instead.

