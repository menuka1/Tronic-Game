<?php use App\Core\Auth; use App\Services\GameService; $self = url('/admin/players/' . $p['id']); ?>
<section class="card narrow wide">
  <p><span class="badge <?= $p['state'] === 'issued' ? 'badge-ok' : '' ?>"><?= e($p['state']) ?></span></p>
  <table>
    <?php foreach ([
        'Name' => $p['name'], 'Type' => ucfirst($p['player_type']), GameService::TYPES[$p['player_type']] => $p['organisation'],
        'Mobile' => $p['mobile'], 'Email' => $p['email'], 'Shop' => GameService::SHOPS[$p['shop']][0],
        'Spins' => implode(', ', array_map(fn($s) => $s ? "$s%" : 'try again', $spins)) ?: '—',
        'Discount' => $p['best_percent'] === null ? 'still spinning' : $p['best_percent'] . '%',
        'Code' => $p['code'] ?: '—', 'Valid until' => dt($p['code_expires_at']), 'Played' => dt($p['created_at']),
        'Redeemed' => $p['redeemed_at'] ? dt($p['redeemed_at']) . ' by ' . $p['staff'] . ' ' . $p['order_reference'] : 'not yet',
    ] as $label => $value): ?><tr><th><?= e($label) ?></th><td><?= e($value) ?></td></tr><?php endforeach ?>
  </table>
  <?php if ($p['state'] === 'issued'): ?>
    <form class="inline" method="post" action="<?= $self ?>/redeem" data-confirm="Redeem this code? It cannot be used again."><?= csrf_field() ?>
      <input name="order_reference" placeholder="Invoice / order reference" maxlength="80"><button class="btn">Redeem code</button></form>
  <?php endif ?>
  <?php if (Auth::isSuper()): ?>
    <form method="post" action="<?= $self ?>/delete" data-confirm="Permanently erase this player? Their phone and number can then play again."><?= csrf_field() ?><button class="btn btn-danger btn-sm">Erase player</button></form>
  <?php endif ?>
</section>
