<?php
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $name = $name === '' ? 'PLAYER' : mb_substr($name, 0, 14);
    $_SESSION['pj'] = [
        'name'    => $name,
        'chips'   => 500,
        'bet'     => 0,
        'phase'   => 'bet',   // bet | play | bust | over
        'deck'    => [],
        'player'  => [],
        'dealer'  => [],
        'power'   => null,    // swap | peek | second | null
        'peeked'  => false,
        'msg'     => 'Place your bet to begin.',
        'result'  => '',
        'wins'    => 0,
        'losses'  => 0,
    ];
    header('Location: game.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>POWERJACK</title>
<link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@500;700;900&family=Rajdhani:wght@500;700&display=swap" rel="stylesheet">
<style>
  :root { --cyan:#00f0ff; --pink:#ff2bd6; --gold:#ffd24a; --bg:#07050f; }
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body {
    min-height: 100vh; display: flex; align-items: center; justify-content: center;
    background:
      radial-gradient(circle at 20% 20%, rgba(255,43,214,.18), transparent 45%),
      radial-gradient(circle at 80% 80%, rgba(0,240,255,.18), transparent 45%),
      repeating-linear-gradient(0deg, rgba(255,255,255,.025) 0 1px, transparent 1px 3px),
      var(--bg);
    font-family: 'Rajdhani', sans-serif; color: #e8f6ff; overflow: hidden;
  }
  .panel {
    text-align: center; padding: 48px 56px; max-width: 520px; width: 92%;
    border: 2px solid var(--cyan); border-radius: 18px;
    background: rgba(10,8,25,.8);
    box-shadow: 0 0 30px rgba(0,240,255,.35), inset 0 0 40px rgba(255,43,214,.12);
  }
  .logo {
    font-family: 'Orbitron', sans-serif; font-weight: 900; font-size: 3.4rem; letter-spacing: 6px;
    background: linear-gradient(90deg, var(--cyan), var(--pink));
    -webkit-background-clip: text; background-clip: text; color: transparent;
    filter: drop-shadow(0 0 14px rgba(255,43,214,.6));
  }
  .tag { margin: 8px 0 28px; letter-spacing: 4px; color: var(--gold); font-weight: 700; }
  .cards { font-size: 2.4rem; margin-bottom: 24px; letter-spacing: 10px; }
  .cards span:nth-child(odd) { color: var(--cyan); } .cards span:nth-child(even) { color: var(--pink); }
  input {
    width: 100%; padding: 14px; margin-bottom: 20px; text-align: center;
    background: #0d0a20; border: 1px solid var(--cyan); border-radius: 10px;
    color: #fff; font: 700 1.1rem 'Orbitron', sans-serif; outline: none;
  }
  input:focus { box-shadow: 0 0 14px var(--cyan); }
  button {
    width: 100%; padding: 16px; border: 0; border-radius: 10px; cursor: pointer;
    font: 900 1.2rem 'Orbitron', sans-serif; letter-spacing: 4px; color: #07050f;
    background: linear-gradient(90deg, var(--cyan), var(--pink));
    box-shadow: 0 0 22px rgba(255,43,214,.55); transition: transform .15s;
  }
  button:hover { transform: scale(1.04); }
  .rules { margin-top: 26px; font-size: .95rem; color: #9fb8d0; text-align: left; line-height: 1.6; }
  .rules b { color: var(--gold); }
</style>
</head>
<body>
  <form class="panel" method="post">
    <div class="logo">POWERJACK</div>
    <div class="tag">BLACKJACK &bull; WITH POWER</div>
    <div class="cards"><span>&spades;</span><span>&hearts;</span><span>&clubs;</span><span>&diams;</span></div>
    <input type="text" name="name" maxlength="14" placeholder="ENTER CALLSIGN">
    <button type="submit">START GAME</button>
    <div class="rules">
      <b>SWAP</b> &ndash; replace your last card with a new one.<br>
      <b>PEEK</b> &ndash; reveal the dealer's hidden card.<br>
      <b>SECOND CHANCE</b> &ndash; go over 21? Remove your last card once.<br>
      You hold one power card at a time. Unused cards carry over.
    </div>
  </form>
</body>
</html>
