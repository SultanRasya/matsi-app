<?php
$title = "Metode Simpleks";

// ---------- Helper: convert a decimal to a simple fraction string ----------
function toFraction($x, $maxDen = 1000, $eps = 1e-6) {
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

// ---------- Helper: format a number that may contain "M" (Big-M) ----------
function fmtM($val, $M, $asFraction = true) {
    if (abs($val) < 1e-7) return "0";
    if (abs($val) >= $M * 0.5) {
        $a = round($val / $M);
        $rem = round($val - $a * $M, 6);
        if (abs($rem) < 1e-6) {
            if ($a == 1) return "M";
            if ($a == -1) return "-M";
            return "{$a}M";
        }
        $sign = $rem > 0 ? "+" : "-";
        $coefM = ($a == 1) ? "M" : (($a == -1) ? "-M" : "{$a}M");
        $remStr = $asFraction
            ? toFraction(abs($rem))
            : rtrim(rtrim(number_format(abs($rem), 3, '.', ''), '0'), '.');
        return $remStr . " {$sign} " . ($a < 0 ? substr($coefM, 1) : $coefM);
    }
    if ($asFraction) return toFraction($val);
    // plain number, trimmed
    $s = number_format($val, 3, '.', '');
    $s = rtrim(rtrim($s, '0'), '.');
    return ($s === '' || $s === '-') ? '0' : $s;
}

// ---------- Core Big-M Simplex Solver ----------
function solveSimplex($n, $m, $tujuan, $objCoef, $constraints) {
    // normalize rhs >= 0
    foreach ($constraints as &$c) {
        if ($c['rhs'] < 0) {
            for ($j = 0; $j < $n; $j++) $c['coef'][$j] *= -1;
            $c['rhs'] *= -1;
            if ($c['rel'] === '<=') $c['rel'] = '>=';
            elseif ($c['rel'] === '>=') $c['rel'] = '<=';
        }
    }
    unset($c);

    $numSlack = 0; $numSurplus = 0; $numArt = 0;
    foreach ($constraints as $c) {
        if ($c['rel'] === '<=') $numSlack++;
        elseif ($c['rel'] === '>=') { $numSurplus++; $numArt++; }
        else $numArt++; // '='
    }
    $totalCols = $n + $numSlack + $numSurplus + $numArt;

    // Determine a sensible Big-M value
    $maxAbs = 1;
    foreach ($objCoef as $v) $maxAbs = max($maxAbs, abs($v));
    foreach ($constraints as $c) {
        foreach ($c['coef'] as $v) $maxAbs = max($maxAbs, abs($v));
        $maxAbs = max($maxAbs, abs($c['rhs']));
    }
    $M = max(1000, $maxAbs * 500);

    // objective in "maximize" form internally
    $objMax = $objCoef;
    if ($tujuan === 'min') {
        foreach ($objMax as &$v) $v = -$v;
        unset($v);
    }

    // Column names & cost vector
    $colNames = [];
    for ($j = 0; $j < $n; $j++) $colNames[] = "X" . ($j + 1);
    for ($k = 1; $k <= $numSlack; $k++) $colNames[] = "S" . $k;
    for ($k = 1; $k <= $numSurplus; $k++) $colNames[] = "E" . $k;
    for ($k = 1; $k <= $numArt; $k++) $colNames[] = "A" . $k;

    $Cj = array_fill(0, $totalCols, 0.0);
    for ($j = 0; $j < $n; $j++) $Cj[$j] = $objMax[$j];
    for ($j = $n + $numSlack + $numSurplus; $j < $totalCols; $j++) $Cj[$j] = -$M;

    // Build rows + basis
    $rows = [];
    $basis = [];
    $slackIdx = 0; $surplusIdx = 0; $artIdx = 0;
    foreach ($constraints as $c) {
        $row = array_fill(0, $totalCols + 1, 0.0); // last = RHS
        for ($j = 0; $j < $n; $j++) $row[$j] = $c['coef'][$j];
        $row[$totalCols] = $c['rhs'];

        if ($c['rel'] === '<=') {
            $col = $n + $slackIdx; $row[$col] = 1.0; $basis[] = $col; $slackIdx++;
        } elseif ($c['rel'] === '>=') {
            $scol = $n + $numSlack + $surplusIdx; $row[$scol] = -1.0; $surplusIdx++;
            $acol = $n + $numSlack + $numSurplus + $artIdx; $row[$acol] = 1.0; $basis[] = $acol; $artIdx++;
        } else { // '='
            $acol = $n + $numSlack + $numSurplus + $artIdx; $row[$acol] = 1.0; $basis[] = $acol; $artIdx++;
        }
        $rows[] = $row;
    }

    $iterations = [];
    $status = "optimal";
    $maxIter = 50;
    $iter = 0;

    while (true) {
        // Cb
        $Cb = [];
        foreach ($basis as $b) $Cb[] = $Cj[$b];

        // Zj & Cj-Zj
        $Zj = array_fill(0, $totalCols + 1, 0.0);
        for ($j = 0; $j <= $totalCols; $j++) {
            $s = 0.0;
            for ($i = 0; $i < $m; $i++) $s += $Cb[$i] * $rows[$i][$j];
            $Zj[$j] = $s;
        }
        $CjZj = [];
        for ($j = 0; $j < $totalCols; $j++) $CjZj[$j] = $Cj[$j] - $Zj[$j];

        // choose entering column = max positive Cj-Zj
        $enterCol = null; $best = 1e-7;
        for ($j = 0; $j < $totalCols; $j++) {
            if ($CjZj[$j] > $best) { $best = $CjZj[$j]; $enterCol = $j; }
        }

        $snapshot = [
            'rows' => $rows, 'basis' => $basis, 'Cb' => $Cb, 'Zj' => $Zj, 'CjZj' => $CjZj,
            'enterCol' => $enterCol, 'leaveRow' => null, 'ratios' => null,
        ];

        if ($enterCol === null) {
            $snapshot['final'] = true;
            $iterations[] = $snapshot;
            break;
        }

        // ratio test
        $ratios = array_fill(0, $m, null);
        $leaveRow = null; $bestRatio = null;
        for ($i = 0; $i < $m; $i++) {
            if ($rows[$i][$enterCol] > 1e-9) {
                $r = $rows[$i][$totalCols] / $rows[$i][$enterCol];
                $ratios[$i] = $r;
                if ($bestRatio === null || $r < $bestRatio - 1e-9) { $bestRatio = $r; $leaveRow = $i; }
            }
        }
        $snapshot['ratios'] = $ratios;
        $snapshot['leaveRow'] = $leaveRow;

        if ($leaveRow === null) {
            $status = "unbounded";
            $snapshot['final'] = true;
            $iterations[] = $snapshot;
            break;
        }

        $iterations[] = $snapshot;

        // pivot
        $pivotVal = $rows[$leaveRow][$enterCol];
        for ($j = 0; $j <= $totalCols; $j++) $rows[$leaveRow][$j] /= $pivotVal;
        for ($i = 0; $i < $m; $i++) {
            if ($i === $leaveRow) continue;
            $factor = $rows[$i][$enterCol];
            if (abs($factor) < 1e-12) continue;
            for ($j = 0; $j <= $totalCols; $j++) $rows[$i][$j] -= $factor * $rows[$leaveRow][$j];
        }
        $basis[$leaveRow] = $enterCol;

        $iter++;
        if ($iter > $maxIter) { $status = "max_iter"; break; }
    }

    // extract solution from last iteration snapshot
    $last = end($iterations);
    $xVal = array_fill(0, $n, 0.0);
    for ($i = 0; $i < $m; $i++) {
        if ($last['basis'][$i] < $n) $xVal[$last['basis'][$i]] = $last['rows'][$i][$totalCols];
    }

    // infeasibility check: any artificial variable basic with value > eps
    if ($status === "optimal") {
        for ($i = 0; $i < $m; $i++) {
            if ($last['basis'][$i] >= $n + $numSlack + $numSurplus && $last['rows'][$i][$totalCols] > 1e-6) {
                $status = "infeasible"; break;
            }
        }
    }

    $Z = 0.0;
    for ($j = 0; $j < $n; $j++) $Z += $objCoef[$j] * $xVal[$j];

    return [
        'iterations' => $iterations, 'colNames' => $colNames, 'n' => $n, 'm' => $m,
        'totalCols' => $totalCols, 'M' => $M, 'status' => $status, 'xVal' => $xVal, 'Z' => $Z,
        'numSlack' => $numSlack, 'numSurplus' => $numSurplus, 'numArt' => $numArt, 'Cj' => $Cj,
    ];
}

// ---------- Handle input ----------
$step = 1;
$n = isset($_GET['n']) ? max(1, min(8, intval($_GET['n']))) : 2;
$m = isset($_GET['m']) ? max(1, min(8, intval($_GET['m']))) : 2;
$tujuanSel = isset($_GET['tujuan']) ? $_GET['tujuan'] : 'max';
$result = null;
$errors = [];

if (isset($_GET['step2'])) {
    $step = 2;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['hitung'])) {
    $n = max(1, min(8, intval($_POST['n'])));
    $m = max(1, min(8, intval($_POST['m'])));
    $tujuanSel = $_POST['tujuan'] === 'min' ? 'min' : 'max';

    $objCoef = [];
    for ($j = 0; $j < $n; $j++) $objCoef[] = floatval($_POST['c'][$j]);

    $constraints = [];
    for ($i = 0; $i < $m; $i++) {
        $coef = [];
        for ($j = 0; $j < $n; $j++) $coef[] = floatval($_POST['a'][$i][$j]);
        $rel = $_POST['rel'][$i];
        if (!in_array($rel, ['<=', '>=', '='])) $rel = '<=';
        $rhs = floatval($_POST['b'][$i]);
        $constraints[] = ['coef' => $coef, 'rel' => $rel, 'rhs' => $rhs];
    }

    $result = solveSimplex($n, $m, $tujuanSel, $objCoef, $constraints);
    $step = 3;
}

include 'includes/header.php';
?>

<div class="card">
  <h2>🧮 Metode Simpleks (Big-M)</h2>
  <p class="muted">Mendukung kendala &le;, &ge;, dan = , serta tujuan maksimum atau minimum, dengan jumlah variabel dan kendala bebas ditentukan sendiri.</p>
</div>

<?php if ($step === 1): ?>
<div class="card">
  <h3>Langkah 1: Tentukan ukuran masalah</h3>
  <form method="get" action="simpleks.php">
    <input type="hidden" name="step2" value="1">
    <div class="row">
      <div>
        <label>Jumlah Variabel Keputusan (X1, X2, ...)</label>
        <input type="number" name="n" min="1" max="8" value="<?= $n ?>" required>
      </div>
      <div>
        <label>Jumlah Kendala</label>
        <input type="number" name="m" min="1" max="8" value="<?= $m ?>" required>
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
  <form method="post" action="simpleks.php">
    <input type="hidden" name="n" value="<?= $n ?>">
    <input type="hidden" name="m" value="<?= $m ?>">
    <input type="hidden" name="tujuan" value="<?= $tujuanSel ?>">

    <div class="row" style="max-width:300px; margin-bottom:10px;">
      <div>
        <label>Format Tampilan Angka</label>
        <select name="format">
          <option value="pecahan">Pecahan (1/3)</option>
          <option value="desimal">Desimal (0.333)</option>
        </select>
      </div>
    </div>

    <h3><?= $tujuanSel === 'max' ? 'Maksimumkan' : 'Minimumkan' ?> Z = </h3>
    <div class="grid-vars">
      <?php for ($j = 0; $j < $n; $j++): ?>
        <div>
          <label>Koef. X<?= $j+1 ?></label>
          <input type="number" step="any" name="c[<?= $j ?>]" value="1" required>
        </div>
      <?php endfor; ?>
    </div>

    <h3 style="margin-top:24px;">Kendala</h3>
    <?php for ($i = 0; $i < $m; $i++): ?>
      <div class="row" style="align-items:end; margin-bottom:6px;">
        <?php for ($j = 0; $j < $n; $j++): ?>
          <div style="max-width:100px;">
            <label>X<?= $j+1 ?> (kendala <?= $i+1 ?>)</label>
            <input type="number" step="any" name="a[<?= $i ?>][<?= $j ?>]" value="1" required>
          </div>
        <?php endfor; ?>
        <div style="max-width:100px;">
          <label>Relasi</label>
          <select name="rel[<?= $i ?>]">
            <option value="<=">&le;</option>
            <option value=">=">&ge;</option>
            <option value="=">=</option>
          </select>
        </div>
        <div style="max-width:120px;">
          <label>RHS (b<?= $i+1 ?>)</label>
          <input type="number" step="any" name="b[<?= $i ?>]" value="1" required>
        </div>
      </div>
    <?php endfor; ?>

    <p class="muted">Catatan: semua variabel keputusan diasumsikan &ge; 0.</p>
    <button type="submit" name="hitung" value="1">Hitung Tabel Simpleks &rarr;</button>
    <a class="btn btn-outline" href="simpleks.php">Ulangi</a>
  </form>
</div>

<?php elseif ($step === 3 && $result): ?>
  <?php
    $colNames = $result['colNames'];
    $M = $result['M'];
    $totalCols = $result['totalCols'];
    $asFraction = (!isset($_POST['format']) || $_POST['format'] !== 'desimal');
  ?>
  <div class="card">
    <h3>Hasil</h3>
    <?php if ($result['status'] === 'infeasible'): ?>
      <p><span class="tag tag-bad">Tidak Feasible</span> Masalah tidak memiliki solusi yang memenuhi semua kendala (variabel buatan/artificial tersisa positif).</p>
    <?php elseif ($result['status'] === 'unbounded'): ?>
      <p><span class="tag tag-bad">Unbounded</span> Nilai fungsi tujuan dapat membesar/mengecil tanpa batas &mdash; tidak ada solusi optimal terbatas.</p>
    <?php elseif ($result['status'] === 'max_iter'): ?>
      <p><span class="tag tag-bad">Belum Konvergen</span> Iterasi melebihi batas maksimum (kemungkinan siklus/degenerasi).</p>
    <?php else: ?>
      <p><span class="tag tag-good">Optimal</span></p>
      <table class="tbl" style="max-width:500px;">
        <tr><th>Variabel</th><th>Nilai</th></tr>
        <?php for ($j = 0; $j < $result['n']; $j++): ?>
          <tr><td>X<?= $j+1 ?></td><td><?= $asFraction ? toFraction($result['xVal'][$j]) : (rtrim(rtrim(number_format($result['xVal'][$j],4,'.',''),'0'),'.') ?: '0') ?></td></tr>
        <?php endfor; ?>
        <tr><td><strong>Z</strong></td><td><strong><?= $asFraction ? toFraction($result['Z']) : (rtrim(rtrim(number_format($result['Z'],4,'.',''),'0'),'.') ?: '0') ?></strong></td></tr>
      </table>
    <?php endif; ?>
    <a class="btn btn-outline" href="simpleks.php">&larr; Hitung soal lain</a>
  </div>

  <?php foreach ($result['iterations'] as $idx => $snap): ?>
    <div class="card">
      <h3>
        <?= isset($snap['final']) ? "Tabel Akhir" : "Iterasi " . ($idx + 1) ?>
        <?php if (!isset($snap['final'])): ?>
          <span class="muted" style="font-weight:normal;">
            &mdash; Masuk: <?= $colNames[$snap['enterCol']] ?><?= $snap['leaveRow']!==null ? ", Keluar: ".$colNames[$snap['basis'][$snap['leaveRow']]] : '' ?>
          </span>
        <?php endif; ?>
      </h3>
      <div style="overflow-x:auto;">
      <table class="tbl">
        <tr>
          <th>Basis</th>
          <?php foreach ($colNames as $cn): ?>
            <th><?= $cn ?></th>
          <?php endforeach; ?>
          <th>Solusi</th>
          <?php if ($snap['ratios'] !== null): ?><th>Rasio</th><?php endif; ?>
        </tr>
        <?php foreach ($snap['rows'] as $i => $row): ?>
          <tr class="basis-row">
            <td><?= $colNames[$snap['basis'][$i]] ?></td>
            <?php for ($j = 0; $j < $totalCols; $j++): ?>
              <td class="<?= (!isset($snap['final']) && $i === $snap['leaveRow'] && $j === $snap['enterCol']) ? 'pivot' : '' ?>">
                <?= fmtM($row[$j], $M, $asFraction) ?>
              </td>
            <?php endfor; ?>
            <td><?= fmtM($row[$totalCols], $M, $asFraction) ?></td>
            <?php if ($snap['ratios'] !== null): ?>
              <td><?= $snap['ratios'][$i] === null ? '-' : fmtM($snap['ratios'][$i], $M, $asFraction) ?></td>
            <?php endif; ?>
          </tr>
        <?php endforeach; ?>
        <tr>
          <th>Z</th>
          <?php for ($j = 0; $j < $totalCols; $j++): ?>
            <td class="<?= (!isset($snap['final']) && $j === $snap['enterCol']) ? 'pivot' : '' ?>"><?= fmtM(-$snap['CjZj'][$j], $M, $asFraction) ?></td>
          <?php endfor; ?>
          <td><?= fmtM($snap['Zj'][$totalCols], $M, $asFraction) ?></td>
          <?php if ($snap['ratios'] !== null): ?><td></td><?php endif; ?>
        </tr>
      </table>
      </div>
    </div>
  <?php endforeach; ?>

<?php endif; ?>

<?php include 'includes/footer.php'; ?>
