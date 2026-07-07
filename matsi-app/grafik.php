<?php
$title = "Metode Grafik";

// ---------- Helper: convert a decimal to a simple fraction string ----------
function toFrac($x, $maxDen = 1000, $eps = 1e-6) {
    if (abs($x - round($x)) < $eps) return (string) (int) round($x);
    $neg = $x < 0;
    $x = abs($x);
    $h1 = 1; $h2 = 0; $k1 = 0; $k2 = 1; $b = $x;
    $iter = 0;
    do {
        $a = floor($b);
        $aux = $h1; $h1 = $a * $h1 + $h2; $h2 = $aux;
        $aux = $k1; $k1 = $a * $k1 + $k2; $k2 = $aux;
        if (abs($b - $a) < $eps) break;
        $b = 1 / ($b - $a);
        $iter++;
    } while (abs($x - $h1 / $k1) > $x * $eps && $k1 < $maxDen && $iter < 30);
    return ($neg ? "-" : "") . $h1 . "/" . $k1;
}

function numf($v) {
    if (abs($v) < 1e-9) $v = 0;
    $s = number_format($v, 3, '.', '');
    $s = rtrim(rtrim($s, '0'), '.');
    return ($s === '' || $s === '-') ? '0' : $s;
}

// Solve intersection of a1*x+b1*y=c1 and a2*x+b2*y=c2
function intersect($L1, $L2) {
    [$a1, $b1, $c1] = $L1;
    [$a2, $b2, $c2] = $L2;
    $D = $a1 * $b2 - $a2 * $b1;
    if (abs($D) < 1e-9) return null;
    $x = ($c1 * $b2 - $c2 * $b1) / $D;
    $y = ($a1 * $c2 - $a2 * $c1) / $D;
    return [$x, $y];
}

function satisfiesAll($pt, $constraints, $eps = 1e-6) {
    if ($pt[0] < -$eps || $pt[1] < -$eps) return false;
    foreach ($constraints as $c) {
        $val = $c['coef'][0] * $pt[0] + $c['coef'][1] * $pt[1];
        if ($c['rel'] === '<=' && $val > $c['rhs'] + $eps) return false;
        if ($c['rel'] === '>=' && $val < $c['rhs'] - $eps) return false;
        if ($c['rel'] === '=' && abs($val - $c['rhs']) > $eps) return false;
    }
    return true;
}

function eqStr($a, $b, $c) {
    $termB = ($b >= 0 ? " + " : " - ") . toFrac(abs($b)) . "X2";
    return toFrac($a) . "X1" . $termB . " = " . toFrac($c);
}

function buildStepText($nameA, $lineA, $nameB, $lineB) {
    [$a1, $b1, $c1] = $lineA;
    [$a2, $b2, $c2] = $lineB;
    $isX1zeroA = abs($a1 - 1) < 1e-9 && abs($b1) < 1e-9 && abs($c1) < 1e-9;
    $isX2zeroA = abs($a1) < 1e-9 && abs($b1 - 1) < 1e-9 && abs($c1) < 1e-9;
    $isX1zeroB = abs($a2 - 1) < 1e-9 && abs($b2) < 1e-9 && abs($c2) < 1e-9;
    $isX2zeroB = abs($a2) < 1e-9 && abs($b2 - 1) < 1e-9 && abs($c2) < 1e-9;

    $steps = [];
    $steps[] = "<strong>$nameA:</strong> " . eqStr($a1, $b1, $c1);
    $steps[] = "<strong>$nameB:</strong> " . eqStr($a2, $b2, $c2);

    if ($isX1zeroA || $isX1zeroB) {
        [$oa, $ob, $oc] = $isX1zeroA ? [$a2, $b2, $c2] : [$a1, $b1, $c1];
        $oname = $isX1zeroA ? $nameB : $nameA;
        if (abs($ob) > 1e-9) {
            $x2 = $oc / $ob;
            $steps[] = "Karena X1 = 0, substitusi ke $oname: " . toFrac($ob) . "X2 = " . toFrac($oc) . " &rarr; X2 = " . toFrac($x2);
        }
    } elseif ($isX2zeroA || $isX2zeroB) {
        [$oa, $ob, $oc] = $isX2zeroA ? [$a2, $b2, $c2] : [$a1, $b1, $c1];
        $oname = $isX2zeroA ? $nameB : $nameA;
        if (abs($oa) > 1e-9) {
            $x1 = $oc / $oa;
            $steps[] = "Karena X2 = 0, substitusi ke $oname: " . toFrac($oa) . "X1 = " . toFrac($oc) . " &rarr; X1 = " . toFrac($x1);
        }
    } else {
        // General elimination on X2
        $D = $a1 * $b2 - $a2 * $b1;
        if (abs($D) > 1e-9) {
            $rhsX1 = $c1 * $b2 - $c2 * $b1;
            $x1 = $rhsX1 / $D;
            $steps[] = "Eliminasi X2 &mdash; kalikan $nameA dengan " . toFrac($b2) . ", dan $nameB dengan " . toFrac($b1) . ":";
            $steps[] = eqStr($a1 * $b2, $b1 * $b2, $c1 * $b2) . " &nbsp;&nbsp;(pers. 1)";
            $steps[] = eqStr($a2 * $b1, $b1 * $b2, $c2 * $b1) . " &nbsp;&nbsp;(pers. 2)";
            $steps[] = "Kurangkan (pers. 1) &minus; (pers. 2): (" . toFrac($D) . ")X1 = " . toFrac($rhsX1) . " &rarr; X1 = " . toFrac($x1);
            if (abs($b1) > 1e-9) {
                $x2 = ($c1 - $a1 * $x1) / $b1;
                $steps[] = "Substitusi X1 ke $nameA: " . toFrac($b1) . "X2 = " . toFrac($c1) . " &minus; (" . toFrac($a1) . ")(" . toFrac($x1) . ") &rarr; X2 = " . toFrac($x2);
            } else {
                $x2 = ($c2 - $a2 * $x1) / $b2;
                $steps[] = "Substitusi X1 ke $nameB: " . toFrac($b2) . "X2 = " . toFrac($c2) . " &minus; (" . toFrac($a2) . ")(" . toFrac($x1) . ") &rarr; X2 = " . toFrac($x2);
            }
        }
    }
    return $steps;
}

function solveGraphical($objCoef, $tujuan, $constraints) {
    $lines = [];
    $lineNames = [];
    foreach ($constraints as $idx => $c) { $lines[] = [$c['coef'][0], $c['coef'][1], $c['rhs']]; $lineNames[] = "K" . ($idx + 1); }
    $lines[] = [1, 0, 0]; $lineNames[] = "sumbu X2 (X1=0)"; // x1 = 0
    $lines[] = [0, 1, 0]; $lineNames[] = "sumbu X1 (X2=0)"; // x2 = 0

    $points = [];
    $origin = [];
    $cnt = count($lines);
    for ($i = 0; $i < $cnt; $i++) {
        for ($j = $i + 1; $j < $cnt; $j++) {
            $pt = intersect($lines[$i], $lines[$j]);
            if ($pt === null) continue;
            if (!satisfiesAll($pt, $constraints)) continue;
            $key = round($pt[0], 5) . "_" . round($pt[1], 5);
            $points[$key] = [round($pt[0], 6), round($pt[1], 6)];
            if (!isset($origin[$key])) {
                $origin[$key] = [
                    'nameA' => $lineNames[$i], 'lineA' => $lines[$i],
                    'nameB' => $lineNames[$j], 'lineB' => $lines[$j],
                    'label' => $lineNames[$i] . " &amp; " . $lineNames[$j],
                ];
            }
        }
    }
    $points = array_values($points);
    $originList = array_values($origin);

    // order points around centroid (for polygon drawing) & build table
    $table = [];
    foreach ($points as $idx => $p) {
        $z = $objCoef[0] * $p[0] + $objCoef[1] * $p[1];
        $table[] = ['x1' => $p[0], 'x2' => $p[1], 'z' => $z, 'from' => $originList[$idx]['label'], 'origin' => $originList[$idx]];
    }

    $status = "optimal";
    $optimalIdx = null;
    if (count($table) === 0) {
        $status = "infeasible";
    } else {
        $best = null;
        foreach ($table as $idx => $row) {
            if ($best === null) { $best = $row['z']; $optimalIdx = $idx; continue; }
            if ($tujuan === 'max' && $row['z'] > $best + 1e-9) { $best = $row['z']; $optimalIdx = $idx; }
            if ($tujuan === 'min' && $row['z'] < $best - 1e-9) { $best = $row['z']; $optimalIdx = $idx; }
        }
    }

    // polygon ordering (angle around centroid) for shading
    $poly = $points;
    if (count($poly) >= 3) {
        $cx = array_sum(array_column($poly, 0)) / count($poly);
        $cy = array_sum(array_column($poly, 1)) / count($poly);
        usort($poly, function ($a, $b) use ($cx, $cy) {
            $angA = atan2($a[1] - $cy, $a[0] - $cx);
            $angB = atan2($b[1] - $cy, $b[0] - $cx);
            return $angA <=> $angB;
        });
    }

    return [
        'table' => $table, 'optimalIdx' => $optimalIdx, 'status' => $status,
        'points' => $points, 'poly' => $poly, 'lines' => $lines,
    ];
}

function niceStep($range, $targetTicks = 8) {
    if ($range <= 0) return 1;
    $rough = $range / $targetTicks;
    $mag = pow(10, floor(log10($rough)));
    $norm = $rough / $mag;
    if ($norm < 1.5) $nice = 1;
    elseif ($norm < 3) $nice = 2;
    elseif ($norm < 7) $nice = 5;
    else $nice = 10;
    return $nice * $mag;
}

function buildSVG($constraints, $result, $optPoint) {
    $points = $result['points'];

    // Scale the plot based on the actual feasible points (so small-scale
    // problems zoom in properly instead of being squeezed into a fixed 0-10 range).
    $maxX = 0; $maxY = 0;
    foreach ($points as $p) { $maxX = max($maxX, $p[0]); $maxY = max($maxY, $p[1]); }

    // Fallback: if there are no feasible points at all, use the constraints'
    // axis intercepts so the plot still shows something meaningful.
    if ($maxX < 1e-9 && $maxY < 1e-9) {
        foreach ($constraints as $c) {
            [$a, $b] = $c['coef']; $rhs = $c['rhs'];
            if (abs($a) > 1e-9) $maxX = max($maxX, abs($rhs / $a));
            if (abs($b) > 1e-9) $maxY = max($maxY, abs($rhs / $b));
        }
    }
    if ($maxX < 1e-6) $maxX = 1;
    if ($maxY < 1e-6) $maxY = 1;
    $maxX *= 1.3; $maxY *= 1.3;

    // Round the grid to "nice" numbers (1/2/5 x 10^n) so the axis labels stay
    // readable regardless of how big/small the input coefficients are.
    $stepX = niceStep($maxX); $stepY = niceStep($maxY);
    $ticksX = (int) ceil($maxX / $stepX); $ticksY = (int) ceil($maxY / $stepY);
    $maxX = $ticksX * $stepX; $maxY = $ticksY * $stepY;

    $W = 640; $H = 520; $mL = 60; $mR = 25; $mT = 25; $mB = 50;
    $plotW = $W - $mL - $mR; $plotH = $H - $mT - $mB;
    $sx = function ($x) use ($mL, $plotW, $maxX) { return $mL + ($x / $maxX) * $plotW; };
    $sy = function ($y) use ($mT, $plotH, $maxY, $H, $mB) { return ($H - $mB) - ($y / $maxY) * $plotH; };

    $svg = "<svg viewBox=\"0 0 $W $H\" xmlns=\"http://www.w3.org/2000/svg\" width=\"100%\" height=\"auto\">";

    // grid (number of lines adapts to the data range instead of a fixed count)
    for ($i = 0; $i <= $ticksX; $i++) {
        $gx = $sx($i * $stepX);
        $svg .= "<line x1=\"$gx\" y1=\"" . $mT . "\" x2=\"$gx\" y2=\"" . ($H - $mB) . "\" stroke=\"#eef1f6\" stroke-width=\"1\"/>";
        $svg .= "<text x=\"$gx\" y=\"" . ($H - $mB + 16) . "\" font-size=\"9\" fill=\"#94a3b8\" text-anchor=\"middle\">" . numf($i * $stepX) . "</text>";
    }
    for ($i = 0; $i <= $ticksY; $i++) {
        $gy = $sy($i * $stepY);
        $svg .= "<line x1=\"$mL\" y1=\"$gy\" x2=\"" . ($W - $mR) . "\" y2=\"$gy\" stroke=\"#eef1f6\" stroke-width=\"1\"/>";
        $svg .= "<text x=\"" . ($mL - 8) . "\" y=\"" . ($gy + 3) . "\" font-size=\"9\" fill=\"#94a3b8\" text-anchor=\"end\">" . numf($i * $stepY) . "</text>";
    }
    // axes
    $svg .= "<line x1=\"$mL\" y1=\"" . ($H - $mB) . "\" x2=\"" . ($W - $mR) . "\" y2=\"" . ($H - $mB) . "\" stroke=\"#334155\" stroke-width=\"1.5\"/>";
    $svg .= "<line x1=\"$mL\" y1=\"$mT\" x2=\"$mL\" y2=\"" . ($H - $mB) . "\" stroke=\"#334155\" stroke-width=\"1.5\"/>";
    $svg .= "<text x=\"" . ($W - $mR) . "\" y=\"" . ($H - $mB + 32) . "\" font-size=\"12\" fill=\"#334155\" text-anchor=\"end\">X1</text>";
    $svg .= "<text x=\"" . ($mL - 40) . "\" y=\"" . ($mT + 10) . "\" font-size=\"12\" fill=\"#334155\">X2</text>";

    // feasible region polygon
    if (count($result['poly']) >= 3) {
        $pts = implode(" ", array_map(fn($p) => $sx($p[0]) . "," . $sy($p[1]), $result['poly']));
        $svg .= "<polygon points=\"$pts\" fill=\"#93c5fd\" fill-opacity=\"0.35\" stroke=\"none\"/>";
    }

    // constraint lines
    $palette = ['#ef4444', '#f59e0b', '#10b981', '#8b5cf6', '#ec4899', '#0ea5e9', '#84cc16', '#f97316'];
    foreach ($constraints as $idx => $c) {
        [$a, $b] = $c['coef']; $rhs = $c['rhs'];
        $col = $palette[$idx % count($palette)];
        $p1 = null; $p2 = null;
        if (abs($b) > 1e-9) {
            $p1 = [0, $rhs / $b];
            $p2 = [$maxX, ($rhs - $a * $maxX) / $b];
        } elseif (abs($a) > 1e-9) {
            $p1 = [$rhs / $a, 0];
            $p2 = [$rhs / $a, $maxY];
        }
        if ($p1 && $p2) {
            $svg .= "<line x1=\"" . $sx($p1[0]) . "\" y1=\"" . $sy($p1[1]) . "\" x2=\"" . $sx($p2[0]) . "\" y2=\"" . $sy($p2[1]) . "\" stroke=\"$col\" stroke-width=\"2\"/>";
            $labelX = $sx($p2[0]); $labelY = $sy($p2[1]);
            $svg .= "<text x=\"$labelX\" y=\"$labelY\" font-size=\"10\" fill=\"$col\" font-weight=\"600\">K" . ($idx + 1) . "</text>";
        }
    }

    // corner points
    foreach ($result['points'] as $p) {
        $isOpt = $optPoint && abs($p[0] - $optPoint[0]) < 1e-4 && abs($p[1] - $optPoint[1]) < 1e-4;
        $r = $isOpt ? 6 : 4;
        $fill = $isOpt ? '#16a34a' : '#1d4ed8';
        $svg .= "<circle cx=\"" . $sx($p[0]) . "\" cy=\"" . $sy($p[1]) . "\" r=\"$r\" fill=\"$fill\" stroke=\"#fff\" stroke-width=\"1.5\"/>";
        $svg .= "<text x=\"" . ($sx($p[0]) + 8) . "\" y=\"" . ($sy($p[1]) - 6) . "\" font-size=\"10\" fill=\"#1e293b\">(" . numf($p[0]) . ", " . numf($p[1]) . ")</text>";
    }

    $svg .= "</svg>";
    return $svg;
}

// ---------- Handle input ----------
$step = 1;
$m = isset($_GET['m']) ? max(1, min(6, intval($_GET['m']))) : 2;
$tujuanSel = isset($_GET['tujuan']) ? $_GET['tujuan'] : 'max';
$result = null;

if (isset($_GET['step2'])) $step = 2;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['hitung'])) {
    $m = max(1, min(6, intval($_POST['m'])));
    $tujuanSel = $_POST['tujuan'] === 'min' ? 'min' : 'max';
    $objCoef = [floatval($_POST['c'][0]), floatval($_POST['c'][1])];
    $constraints = [];
    for ($i = 0; $i < $m; $i++) {
        $coef = [floatval($_POST['a'][$i][0]), floatval($_POST['a'][$i][1])];
        $rel = in_array($_POST['rel'][$i], ['<=', '>=', '=']) ? $_POST['rel'][$i] : '<=';
        $rhs = floatval($_POST['b'][$i]);
        $constraints[] = ['coef' => $coef, 'rel' => $rel, 'rhs' => $rhs];
    }
    $result = solveGraphical($objCoef, $tujuanSel, $constraints);
    $step = 3;
}

include 'includes/header.php';
?>

<div class="card">
  <h2>📈 Metode Grafik</h2>
  <p class="muted">Khusus untuk program linear dengan <strong>2 variabel keputusan</strong> (X1, X2). Menampilkan seluruh titik pojok daerah feasible, nilai fungsi tujuan pada tiap titik, dan solusi optimal.</p>
</div>

<?php if ($step === 1): ?>
<div class="card">
  <h3>Langkah 1: Tentukan jumlah kendala</h3>
  <form method="get" action="grafik.php">
    <input type="hidden" name="step2" value="1">
    <div class="row">
      <div>
        <label>Jumlah Kendala</label>
        <input type="number" name="m" min="1" max="6" value="<?= $m ?>" required>
      </div>
      <div>
        <label>Tujuan</label>
        <select name="tujuan">
          <option value="max" <?= $tujuanSel==='max'?'selected':'' ?>>Maksimumkan</option>
          <option value="min" <?= $tujuanSel==='min'?'selected':'' ?>>Minimumkan</option>
        </select>
      </div>
    </div>
    <br>
    <button type="submit">Lanjut &rarr;</button>
  </form>
</div>

<?php elseif ($step === 2): ?>
<div class="card">
  <h3>Langkah 2: Masukkan koefisien</h3>
  <form method="post" action="grafik.php">
    <input type="hidden" name="m" value="<?= $m ?>">
    <input type="hidden" name="tujuan" value="<?= $tujuanSel ?>">

    <h3><?= $tujuanSel === 'max' ? 'Maksimumkan' : 'Minimumkan' ?> Z = </h3>
    <div class="row" style="max-width:400px;">
      <div><label>Koef. X1</label><input type="number" step="any" name="c[0]" value="1" required></div>
      <div><label>Koef. X2</label><input type="number" step="any" name="c[1]" value="1" required></div>
    </div>

    <h3 style="margin-top:24px;">Kendala</h3>
    <?php for ($i = 0; $i < $m; $i++): ?>
      <div class="row" style="align-items:end; margin-bottom:6px;">
        <div style="max-width:100px;"><label>X1 (K<?= $i+1 ?>)</label><input type="number" step="any" name="a[<?= $i ?>][0]" value="1" required></div>
        <div style="max-width:100px;"><label>X2 (K<?= $i+1 ?>)</label><input type="number" step="any" name="a[<?= $i ?>][1]" value="1" required></div>
        <div style="max-width:100px;">
          <label>Relasi</label>
          <select name="rel[<?= $i ?>]">
            <option value="<=">&le;</option>
            <option value=">=">&ge;</option>
            <option value="=">=</option>
          </select>
        </div>
        <div style="max-width:120px;"><label>RHS (b<?= $i+1 ?>)</label><input type="number" step="any" name="b[<?= $i ?>]" value="1" required></div>
      </div>
    <?php endfor; ?>

    <p class="muted">Catatan: X1, X2 &ge; 0.</p>
    <button type="submit" name="hitung" value="1">Hitung &amp; Gambar Grafik &rarr;</button>
    <a class="btn btn-outline" href="grafik.php">Ulangi</a>
  </form>
</div>

<?php elseif ($step === 3 && $result): ?>

  <div class="card">
    <h3>📖 Cara Kerja Metode Grafik</h3>
    <ol class="muted desc-text" style="padding-left:20px; margin:0;">
      <li>Ubah setiap kendala (&le;/&ge;/=) menjadi persamaan garis batas, lalu tambahkan dua garis sumbu X1=0 dan X2=0.</li>
      <li>Cari semua titik potong antar garis (garis kendala &amp; garis sumbu) secara berpasangan.</li>
      <li>Uji tiap titik potong: apakah memenuhi <strong>semua</strong> kendala sekaligus X1&ge;0, X2&ge;0? Jika ya &rarr; jadi <strong>titik pojok feasible</strong> daerah penyelesaian.</li>
      <li>Hitung nilai fungsi tujuan Z di setiap titik pojok feasible tersebut.</li>
      <li>Pilih nilai Z terbesar (jika maksimum) atau terkecil (jika minimum) &rarr; itulah <strong>solusi optimal</strong>.</li>
    </ol>
  </div>

  <div class="card">
    <h3>Grafik Daerah Feasible</h3>
    <?php
      $optPoint = $result['optimalIdx'] !== null ? [$result['table'][$result['optimalIdx']]['x1'], $result['table'][$result['optimalIdx']]['x2']] : null;
      echo buildSVG($constraints, $result, $optPoint);
    ?>
    <p class="muted">Garis berwarna K1, K2, ... adalah batas tiap kendala. Area biru adalah daerah feasible (irisan semua kendala). Titik biru adalah titik pojok, titik hijau adalah solusi optimal.</p>
  </div>

  <div class="card">
    <h3>Tabel Titik Pojok (Iterasi)</h3>
    <?php if ($result['status'] === 'infeasible'): ?>
      <p><span class="tag tag-bad">Tidak Ditemukan Titik Feasible</span> Kemungkinan tidak ada solusi yang memenuhi semua kendala, atau daerah feasible tidak terbatas.</p>
    <?php else: ?>
      <p class="muted">Setiap titik pojok adalah hasil perpotongan dua garis batas yang lokasinya kebetulan memenuhi seluruh kendala lain (feasible).</p>
      <table class="tbl" style="max-width:700px;">
        <tr><th>Titik</th><th>Diperoleh dari (perpotongan garis)</th><th>X1</th><th>X2</th><th>Z = <?= numf($_POST['c'][0]) ?>X1 + <?= numf($_POST['c'][1]) ?>X2</th><th>Ket</th></tr>
        <?php foreach ($result['table'] as $idx => $row): ?>
          <tr class="<?= $idx === $result['optimalIdx'] ? 'pivot' : '' ?>">
            <td>P<?= $idx + 1 ?></td>
            <td style="text-align:left;"><?= $row['from'] ?></td>
            <td><?= numf($row['x1']) ?></td>
            <td><?= numf($row['x2']) ?></td>
            <td><?= numf($row['z']) ?></td>
            <td><?= $idx === $result['optimalIdx'] ? '<span class="tag tag-good">Optimal</span>' : '' ?></td>
          </tr>
        <?php endforeach; ?>
      </table>
    <?php endif; ?>
  </div>

  <?php if ($result['status'] !== 'infeasible'): ?>
  <div class="card">
    <h3>🧾 Langkah Pengerjaan Tiap Titik Pojok</h3>
    <?php foreach ($result['table'] as $idx => $row): ?>
      <div style="margin-bottom:18px; padding-bottom:14px; <?= $idx < count($result['table'])-1 ? 'border-bottom:1px solid var(--border);' : '' ?>">
        <h4 style="margin:0 0 6px 0;">
          P<?= $idx+1 ?> &mdash; <?= $row['from'] ?>
          <?= $idx === $result['optimalIdx'] ? '<span class="tag tag-good">Optimal</span>' : '' ?>
        </h4>
        <?php foreach (buildStepText($row['origin']['nameA'], $row['origin']['lineA'], $row['origin']['nameB'], $row['origin']['lineB']) as $s): ?>
          <div class="muted" style="margin:3px 0;"><?= $s ?></div>
        <?php endforeach; ?>
        <div style="margin-top:6px;">Hasil: <strong>X1 = <?= toFrac($row['x1']) ?>, X2 = <?= toFrac($row['x2']) ?></strong>, Z = <?= toFrac($row['z']) ?></div>
      </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <div class="card">
    <h3>Solusi</h3>
    <?php if ($result['status'] === 'infeasible'): ?>
      <p><span class="tag tag-bad">Tidak Feasible</span></p>
    <?php else: ?>
      <?php $opt = $result['table'][$result['optimalIdx']]; ?>
      <p><span class="tag tag-good">Optimal</span></p>
      <p class="muted">Dari semua titik pojok feasible pada tabel di atas, titik <strong>P<?= $result['optimalIdx']+1 ?></strong> memberikan nilai Z <?= $tujuanSel === 'max' ? 'terbesar' : 'terkecil' ?>, sehingga menjadi solusi optimal.</p>
      <table class="tbl" style="max-width:400px;">
        <tr><th>Variabel</th><th>Nilai</th></tr>
        <tr><td>X1</td><td><?= numf($opt['x1']) ?></td></tr>
        <tr><td>X2</td><td><?= numf($opt['x2']) ?></td></tr>
        <tr><td><strong>Z</strong></td><td><strong><?= numf($opt['z']) ?></strong></td></tr>
      </table>
    <?php endif; ?>
    <a class="btn btn-outline" href="grafik.php">&larr; Hitung soal lain</a>
  </div>

<?php endif; ?>

<?php include 'includes/footer.php'; ?>
