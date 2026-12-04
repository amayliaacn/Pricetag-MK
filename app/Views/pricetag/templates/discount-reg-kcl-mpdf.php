<?php
$e = static fn ($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
?>
<style>body { margin: 0; padding: 0; } .abs { position: absolute; margin: 0; padding: 0; }</style>
<div class="abs" style="left:<?= $box['x'] ?>cm;top:<?= $box['y'] ?>cm;width:<?= $box['w'] ?>cm;height:<?= $box['h'] ?>cm">
    <svg xmlns="http://www.w3.org/2000/svg" width="210mm" height="297mm" viewBox="0 0 210 297">
        <?php foreach ($S['el'] as $t): ?>
        <g transform="translate(<?= $t['x'] ?>,<?= $t['y'] ?>) scale(<?= $t['sx'] ?>,<?= $t['sy'] ?>)">
            <text x="0" y="0" font-family="<?= $t['family'] ?>" font-size="<?= $t['fs'] ?>" fill="<?= $t['color'] ?>"<?php if ($t['outline']): [$oc, $ow] = explode(' ', $t['outline']); ?> stroke="<?= $oc ?>" stroke-width="<?= (float) $ow ?>"<?php endif; ?>><?= $e($t['text']) ?></text>
        </g>
        <?php endforeach; ?>
        <line x1="<?= $S['strike']['x1'] ?>" y1="<?= $S['strike']['y1'] ?>" x2="<?= $S['strike']['x2'] ?>" y2="<?= $S['strike']['y2'] ?>" stroke="#FF0000" stroke-width="<?= $S['strike']['sw'] ?>"/>
        <path d="<?= $S['arrow']['path'] ?>" transform="translate(0,<?= $S['arrow']['dy'] ?>)" fill="none" stroke="#000000" stroke-width="0.14" stroke-linejoin="round"/>
    </svg>
</div>
