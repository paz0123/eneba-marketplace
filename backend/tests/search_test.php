<?php
require dirname(__DIR__) . '/src/autoload.php';
use App\Search; use App\Text;

$titles = ['Cyberpunk 2077','The Witcher 3: Wild Hunt','Elden Ring','Hollow Knight','God of War Ragnarök','Grand Theft Auto V',
           'Red Dead Redemption 2','Stardew Valley','Baldur\'s Gate 3','Pokémon Scarlet','Steam Wallet Gift Card 50 EUR','Minecraft','Resident Evil 4'];
$cases = [ // query => expected top title (or null = should match nothing)
  'cyberpunk' => 'Cyberpunk 2077', 'cyberpnk' => 'Cyberpunk 2077', 'cybrepunk' => 'Cyberpunk 2077',
  'witcher' => 'The Witcher 3: Wild Hunt', 'witcheer 3' => 'The Witcher 3: Wild Hunt', 'witch' => 'The Witcher 3: Wild Hunt',
  'eld' => 'Elden Ring', 'elden rnig' => 'Elden Ring', 'hollow knigt' => 'Hollow Knight',
  'godofwar' => 'God of War Ragnarök', 'god of war' => 'God of War Ragnarök', 'gta' => null, 'grand theft' => 'Grand Theft Auto V',
  'stardew' => 'Stardew Valley', 'baldurs gate' => 'Baldur\'s Gate 3', 'pokemon' => 'Pokémon Scarlet', 'minecaft' => 'Minecraft',
  'steam gift' => 'Steam Wallet Gift Card 50 EUR', 'resident evil' => 'Resident Evil 4', 'zzzzqq' => null, 'xyz' => null,
];
$fail = 0;
foreach ($cases as $q => $want) {
    $best = null; $bs = 0;
    foreach ($titles as $t) { $s = Search::score($q, Text::normalize($t)); if ($s > $bs) { $bs = $s; $best = $t; } }
    $ok = $best === $want;
    if (!$ok) $fail++;
    printf("%s %-16s -> %-32s (%.2f)\n", $ok ? 'PASS' : 'FAIL', $q, $best ?? '(nothing)', $bs);
}
exit($fail ? 1 : 0);
