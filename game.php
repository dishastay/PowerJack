<?php
session_start();
if (!isset($_SESSION['pj'])) { header('Location: index.php'); exit; }
$g = &$_SESSION['pj'];

/* ---------- helpers ---------- */
function newDeck(): array {
    $d = [];
    foreach (['S','H','D','C'] as $s)
        foreach (['A','2','3','4','5','6','7','8','9','10','J','Q','K'] as $r)
            $d[] = [$r, $s];
    shuffle($d);
    return $d;
}
function draw(array &$g): array {
    if (count($g['deck']) < 15) $g['deck'] = newDeck();
    return array_pop($g['deck']);
}
function handValue(array $hand): int {
    $t = 0; $aces = 0;
    foreach ($hand as [$r]) {
        if ($r === 'A') { $t += 11; $aces++; }
        elseif (in_array($r, ['J','Q','K'])) $t += 10;
        else $t += (int)$r;
    }
    while ($t > 21 && $aces-- > 0) $t -= 10;
    return $t;
}
function grantPower(array &$g): void {
    if ($g['power'] === null) {
        $g['power'] = ['swap','peek','second'][random_int(0, 2)];
        $g['msg'] .= ' New power card: ' . powerInfo($g['power'])['name'] . '!';
    }
}
function powerInfo(?string $p): array {
    return [
        'swap'   => ['name'=>'SWAP',          'icon'=>'&#8646;', 'desc'=>'Replace your last card with a new one.'],
        'peek'   => ['name'=>'PEEK',          'icon'=>'&#9673;', 'desc'=>"Reveal the dealer's hidden card."],
        'second' => ['name'=>'SECOND CHANCE', 'icon'=>'&#10227;','desc'=>'If you bust, remove your last card.'],
    ][$p] ?? ['name'=>'EMPTY','icon'=>'&mdash;','desc'=>'Hit to earn a power card.'];
}
function finishRound(array &$g, string $outcome): void {
    $g['phase'] = 'over';
    $g['peeked'] = true;
    switch ($outcome) {
        case 'blackjack': $g['chips'] += (int)floor($g['bet'] * 2.5); $g['wins']++;   $g['result'] = 'win';  $g['msg'] = 'BLACKJACK! Pays 3:2.'; break;
        case 'win':       $g['chips'] += $g['bet'] * 2;               $g['wins']++;   $g['result'] = 'win';  $g['msg'] = 'You win!'; break;
        case 'push':      $g['chips'] += $g['bet'];                                   $g['result'] = 'push'; $g['msg'] = 'Push. Bet returned.'; break;
        case 'bust':      $g['losses']++;                                              $g['result'] = 'lose'; $g['msg'] = 'BUST! You went over 21.'; break;
        default:          $g['losses']++;                                              $g['result'] = 'lose'; $g['msg'] = 'Dealer wins.'; break;
    }
}
function dealerPlays(array &$g, bool $natural = false): void {
    $g['peeked'] = true;
    while (handValue($g['dealer']) < 17) $g['dealer'][] = draw($g);
    $p = handValue($g['player']); $d = handValue($g['dealer']);
    if ($natural)       finishRound($g, 'blackjack');
    elseif ($d > 21)    { finishRound($g, 'win'); $g['msg'] = 'Dealer busts! You win!'; }
    elseif ($p > $d)    finishRound($g, 'win');
    elseif ($p === $d)  finishRound($g, 'push');
    else                finishRound($g, 'lose');
}
function afterPlayerChange(array &$g): void {
    $v = handValue($g['player']);
    if ($v > 21) {
        if ($g['power'] === 'second') {
            $g['phase'] = 'bust';
            $g['msg'] = 'You busted with ' . $v . '! Use SECOND CHANCE to remove your last card.';
        } else finishRound($g, 'bust');
    } elseif ($v === 21) {
        $g['msg'] = 'You hit 21!';
        dealerPlays($g);
    }
}

/* ---------- actions ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $a = $_POST['action'] ?? '';
    $phase = $g['phase'];

    if ($a === 'bet' && $phase === 'bet') {
        $amt = (int)($_POST['amount'] ?? 0);
        if ($amt > 0 && $amt <= $g['chips']) {
            $g['chips'] -= $amt; $g['bet'] = $amt;
            $g['player'] = [draw($g), draw($g)];
            $g['dealer'] = [draw($g), draw($g)];
            $g['peeked'] = false; $g['result'] = '';
            $g['phase'] = 'play';
            $g['msg'] = 'Cards dealt. Hit or Stand?';
            grantPower($g);
            if (handValue($g['player']) === 21) dealerPlays($g, true);
        }
    } elseif ($a === 'hit' && $phase === 'play') {
        $g['player'][] = draw($g);
        $g['msg'] = 'You drew a card.';
        afterPlayerChange($g);
        if ($g['phase'] === 'play') grantPower($g);
    } elseif ($a === 'stand' && $phase === 'play') {
        $g['msg'] = 'You stand.';
        dealerPlays($g);
    } elseif ($a === 'swap' && $phase === 'play' && $g['power'] === 'swap') {
        array_pop($g['player']);
        $g['player'][] = draw($g);
        $g['power'] = null;
        $g['msg'] = 'SWAP used! Last card replaced.';
        afterPlayerChange($g);
    } elseif ($a === 'peek' && $phase === 'play' && $g['power'] === 'peek') {
        $g['peeked'] = true; $g['power'] = null;
        $g['msg'] = "PEEK used! Dealer's hidden card revealed.";
    } elseif ($a === 'second' && $phase === 'bust' && $g['power'] === 'second') {
        array_pop($g['player']);
        $g['power'] = null; $g['phase'] = 'play';
        $g['msg'] = 'SECOND CHANCE used! Last card removed.';
        if (handValue($g['player']) === 21) dealerPlays($g);
    } elseif ($a === 'accept' && $phase === 'bust') {
        finishRound($g, 'bust');
    } elseif ($a === 'next' && $phase === 'over') {
        $g['phase'] = 'bet'; $g['player'] = []; $g['dealer'] = [];
        $g['bet'] = 0; $g['peeked'] = false; $g['result'] = '';
        $g['msg'] = 'Place your bet.';
    } elseif ($a === 'restart') {
        $g['chips'] = 500; $g['wins'] = 0; $g['losses'] = 0; $g['power'] = null;
        $g['phase'] = 'bet'; $g['player'] = []; $g['dealer'] = []; $g['bet'] = 0;
        $g['peeked'] = false; $g['result'] = ''; $g['msg'] = 'Fresh bankroll. Place your bet.';
    } elseif ($a === 'quit') {
        session_destroy(); header('Location: index.php'); exit;
    }
    header('Location: game.php'); exit;   // avoid form resubmission
}

/* ---------- rendering helpers ---------- */
$suits = ['S'=>'&spades;','H'=>'&hearts;','D'=>'&diams;','C'=>'&clubs;'];
function cardHtml(array $c, bool $hidden = false): string {
    global $suits;
    if ($hidden) return '<div class="card back"><span>?</span></div>';
    $red = in_array($c[1], ['H','D']) ? 'red' : 'blk';
    return '<div class="card '.$red.'"><b>'.$c[0].'</b><i>'.$suits[$c[1]].'</i><b class="br">'.$c[0].'</b></div>';
}
$phase   = $g['phase'];
$pVal    = handValue($g['player']);
$dealerHiddenNow = in_array($phase, ['play','bust']) && !$g['peeked'];
$dVal    = $g['dealer'] ? ($dealerHiddenNow ? handValue([$g['dealer'][0]]) : handValue($g['dealer'])) : 0;
$pw      = powerInfo($g['power']);
$gameOver = ($g['chips'] <= 0 && $phase === 'bet');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>POWERJACK</title>
<link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@500;700;900&family=Rajdhani:wght@500;700&display=swap" rel="stylesheet">
<style>
  :root { --cyan:#00f0ff; --pink:#ff2bd6; --gold:#ffd24a; --green:#3dff8f; --red:#ff4466; --bg:#07050f; }
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body {
    min-height: 100vh; color: #e8f6ff; font-family: 'Rajdhani', sans-serif;
    background:
      radial-gradient(circle at 15% 10%, rgba(255,43,214,.15), transparent 45%),
      radial-gradient(circle at 85% 90%, rgba(0,240,255,.15), transparent 45%),
      repeating-linear-gradient(0deg, rgba(255,255,255,.025) 0 1px, transparent 1px 3px), var(--bg);
    padding: 14px;
  }
  .wrap { max-width: 960px; margin: 0 auto; }
  header { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; margin-bottom: 14px; }
  .logo { font: 900 1.8rem 'Orbitron', sans-serif; letter-spacing: 4px;
    background: linear-gradient(90deg, var(--cyan), var(--pink)); -webkit-background-clip: text; background-clip: text; color: transparent; }
  .stats { display: flex; gap: 10px; flex-wrap: wrap; }
  .stat { padding: 6px 14px; border: 1px solid var(--cyan); border-radius: 8px; background: rgba(10,8,25,.8); font: 700 .85rem 'Orbitron', sans-serif; }
  .stat em { font-style: normal; color: var(--gold); }
  .table {
    border: 2px solid var(--pink); border-radius: 22px; padding: 22px;
    background: radial-gradient(ellipse at center, #0e3a35 0%, #082320 70%);
    box-shadow: 0 0 30px rgba(255,43,214,.35), inset 0 0 60px rgba(0,0,0,.6);
  }
  .zone { margin-bottom: 14px; }
  .zone h3 { font: 700 .95rem 'Orbitron', sans-serif; letter-spacing: 3px; display: flex; align-items: center; gap: 12px; margin-bottom: 10px; }
  .pts { background: #000a; border: 1px solid var(--gold); color: var(--gold); border-radius: 20px; padding: 2px 14px; font-size: .9rem; }
  .pts.bust { border-color: var(--red); color: var(--red); }
  .hand { display: flex; gap: 10px; min-height: 124px; flex-wrap: wrap; }
  .card {
    width: 82px; height: 118px; border-radius: 10px; background: #f6fbff; position: relative;
    display: flex; align-items: center; justify-content: center;
    box-shadow: 0 6px 14px rgba(0,0,0,.6); animation: deal .35s ease-out;
    font-family: 'Orbitron', sans-serif;
  }
  .card b { position: absolute; top: 6px; left: 8px; font-size: 1.1rem; }
  .card b.br { top: auto; left: auto; bottom: 6px; right: 8px; transform: rotate(180deg); }
  .card i { font-style: normal; font-size: 2.4rem; }
  .card.red { color: #e0193f; } .card.blk { color: #12122a; }
  .card.back {
    background: repeating-linear-gradient(45deg, #1a0f3a 0 8px, #2a1260 8px 16px);
    border: 2px solid var(--cyan); box-shadow: 0 0 14px var(--cyan);
  }
  .card.back span { color: var(--cyan); font-size: 2rem; font-weight: 900; }
  @keyframes deal { from { transform: translateY(-30px) rotate(-8deg); opacity: 0; } to { transform: none; opacity: 1; } }
  .msg { text-align: center; margin: 10px 0; font: 700 1.05rem 'Orbitron', sans-serif; min-height: 28px; }
  .msg.win { color: var(--green); text-shadow: 0 0 12px var(--green); }
  .msg.lose { color: var(--red); text-shadow: 0 0 12px var(--red); }
  .msg.push { color: var(--gold); }
  .controls { display: flex; flex-wrap: wrap; gap: 10px; justify-content: center; margin-top: 8px; }
  button {
    padding: 12px 24px; border: 0; border-radius: 10px; cursor: pointer;
    font: 900 .95rem 'Orbitron', sans-serif; letter-spacing: 2px; color: #07050f;
    background: linear-gradient(90deg, var(--cyan), #5ab8ff); transition: transform .12s, box-shadow .12s;
  }
  button:hover:not(:disabled) { transform: translateY(-2px) scale(1.04); box-shadow: 0 0 18px var(--cyan); }
  button.pink { background: linear-gradient(90deg, var(--pink), #ff7a59); }
  button.gold { background: linear-gradient(90deg, var(--gold), #ff9f43); }
  button.ghost { background: transparent; color: #9fb8d0; border: 1px solid #456; }
  button:disabled { opacity: .3; cursor: not-allowed; }
  .power {
    margin-top: 18px; padding: 14px 18px; border-radius: 14px; border: 2px dashed var(--gold);
    background: rgba(0,0,0,.4); display: flex; align-items: center; gap: 16px; flex-wrap: wrap; justify-content: space-between;
  }
  .power.has { border-style: solid; box-shadow: 0 0 22px rgba(255,210,74,.5); }
  .pcard { display: flex; align-items: center; gap: 14px; }
  .picon { width: 54px; height: 54px; border-radius: 50%; display: grid; place-items: center;
    font-size: 1.9rem; background: radial-gradient(circle, var(--gold), #a8650a); color: #07050f; box-shadow: 0 0 16px var(--gold); }
  .power:not(.has) .picon { background: #222; color: #555; box-shadow: none; }
  .pname { font: 900 1rem 'Orbitron', sans-serif; color: var(--gold); letter-spacing: 2px; }
  .pdesc { font-size: .95rem; color: #bcd; }
  .bets button { margin: 0 4px; }
  .gameover { text-align: center; padding: 20px; color: var(--red); font: 900 1.6rem 'Orbitron', sans-serif; }
  footer { text-align: center; margin-top: 14px; }
  @media (max-width: 520px) { .card { width: 62px; height: 92px; } .card i { font-size: 1.8rem; } .logo { font-size: 1.3rem; } }
</style>
</head>
<body>
<div class="wrap">
  <header>
    <div class="logo">POWERJACK</div>
    <div class="stats">
      <div class="stat"><?= htmlspecialchars($g['name']) ?></div>
      <div class="stat">CHIPS <em>$<?= $g['chips'] ?></em></div>
      <div class="stat">BET <em>$<?= $g['bet'] ?></em></div>
      <div class="stat">W/L <em><?= $g['wins'] ?>/<?= $g['losses'] ?></em></div>
    </div>
  </header>

  <div class="table">
    <div class="zone">
      <h3>DEALER
        <?php if ($g['dealer']): ?>
          <span class="pts"><?= $dealerHiddenNow ? $dVal . ' + ?' : $dVal ?></span>
        <?php endif; ?>
      </h3>
      <div class="hand">
        <?php foreach ($g['dealer'] as $i => $c) echo cardHtml($c, $dealerHiddenNow && $i === 1); ?>
      </div>
    </div>

    <div class="msg <?= htmlspecialchars($g['result']) ?>"><?= htmlspecialchars($g['msg']) ?></div>

    <div class="zone">
      <h3>YOU
        <?php if ($g['player']): ?>
          <span class="pts <?= $pVal > 21 ? 'bust' : '' ?>"><?= $pVal ?> PTS</span>
        <?php endif; ?>
      </h3>
      <div class="hand">
        <?php foreach ($g['player'] as $c) echo cardHtml($c); ?>
      </div>
    </div>

    <?php if ($gameOver): ?>
      <div class="gameover">OUT OF CHIPS &mdash; GAME OVER</div>
      <form method="post" class="controls"><button class="pink" name="action" value="restart">RESTART</button></form>

    <?php elseif ($phase === 'bet'): ?>
      <form method="post" class="controls bets">
        <input type="hidden" name="action" value="bet">
        <?php foreach ([10, 25, 50, 100] as $amt): ?>
          <button class="gold" name="amount" value="<?= $amt ?>" <?= $amt > $g['chips'] ? 'disabled' : '' ?>>BET $<?= $amt ?></button>
        <?php endforeach; ?>
      </form>

    <?php elseif ($phase === 'play'): ?>
      <form method="post" class="controls">
        <button name="action" value="hit">HIT</button>
        <button class="pink" name="action" value="stand">STAND</button>
      </form>

    <?php elseif ($phase === 'bust'): ?>
      <form method="post" class="controls">
        <button class="gold" name="action" value="second">USE SECOND CHANCE</button>
        <button class="ghost" name="action" value="accept">ACCEPT BUST</button>
      </form>

    <?php else: ?>
      <form method="post" class="controls">
        <button class="gold" name="action" value="next">NEXT ROUND</button>
      </form>
    <?php endif; ?>

    <!-- Power card slot -->
    <div class="power <?= $g['power'] ? 'has' : '' ?>">
      <div class="pcard">
        <div class="picon"><?= $pw['icon'] ?></div>
        <div>
          <div class="pname">POWER CARD: <?= $pw['name'] ?></div>
          <div class="pdesc"><?= $pw['desc'] ?></div>
        </div>
      </div>
      <form method="post" class="controls">
        <?php if ($g['power'] === 'swap'): ?>
          <button class="gold" name="action" value="swap" <?= $phase === 'play' ? '' : 'disabled' ?>>USE SWAP</button>
        <?php elseif ($g['power'] === 'peek'): ?>
          <button class="gold" name="action" value="peek" <?= ($phase === 'play' && !$g['peeked']) ? '' : 'disabled' ?>>USE PEEK</button>
        <?php elseif ($g['power'] === 'second'): ?>
          <button class="gold" name="action" value="second" <?= $phase === 'bust' ? '' : 'disabled' ?>>USE ON BUST</button>
        <?php endif; ?>
      </form>
    </div>
  </div>

  <footer>
    <form method="post" class="controls">
      <button class="ghost" name="action" value="restart">RESET BANKROLL</button>
      <button class="ghost" name="action" value="quit">QUIT TO MENU</button>
    </form>
  </footer>
</div>
</body>
</html>
