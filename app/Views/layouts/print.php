<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title><?= e($recu['titre'] . ' ' . $recu['numero']) ?></title>
  <style>
    :root { --wine: #2A060B; --red: #C8102E; --rose: #FF8A96; --muted: #8C6B70; --line: #F1DFE2; --soft: #FFF6F7; }
    * { box-sizing: border-box; }
    body { margin: 0; background: var(--soft); color: var(--wine); font: 14px/1.5 Inter, system-ui, Arial, sans-serif; }
    p { margin: 0; }
    .small { font-size: 12px; }
    .muted { color: var(--muted); }
    .bar { position: sticky; top: 0; z-index: 2; display: flex; gap: 8px; justify-content: space-between; padding: 12px 16px; background: var(--wine); }
    .bar-btn { display: inline-flex; align-items: center; min-height: 42px; padding: 0 16px; border: 0; border-radius: 12px; background: rgba(255,255,255,.1); color: #fff; font: 700 14px Inter, Arial, sans-serif; text-decoration: none; cursor: pointer; }
    .bar-main { background: var(--red); }
    .doc { position: relative; overflow: hidden; max-width: 760px; margin: 24px auto; padding: 36px; background: #fff; border-radius: 18px; box-shadow: 0 20px 50px rgba(42, 6, 11, .1); }
    .doc::before { content: ""; position: absolute; inset: 0 0 auto; height: 6px; background: var(--red); }
    .doc-head { display: flex; justify-content: space-between; gap: 20px; padding-bottom: 20px; border-bottom: 1px solid var(--line); }
    .logo { font: 900 26px Montserrat, Arial, sans-serif; letter-spacing: -.04em; margin-bottom: 6px; }
    .logo span { color: var(--red); }
    .doc-id { text-align: right; }
    .doc-type { font: 800 12px Montserrat, Arial, sans-serif; letter-spacing: .16em; text-transform: uppercase; color: var(--red); }
    .doc-num { font: 900 22px Montserrat, Arial, sans-serif; letter-spacing: -.02em; }
    .doc-bottom { display: flex; justify-content: space-between; align-items: center; gap: 20px; margin-top: 16px; }
    .doc-bottom .doc-sum { margin: 0; flex: 1; }
    .stamp-zone { flex: 0 0 auto; padding-left: 12px; }
    .stamp { display: inline-block; padding: 6px 18px; border: 4px solid var(--red); border-radius: 12px; color: var(--red); font: 900 30px Montserrat, Arial, sans-serif; letter-spacing: .12em; text-transform: uppercase; transform: rotate(-10deg); opacity: .85; }
    .is-void .stamp { border-color: var(--muted); color: var(--muted); }
    .is-void .doc-lines, .is-void .doc-sum { opacity: .55; }
    .doc-cols { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; padding: 20px 0; }
    h2 { margin: 0 0 4px; font-size: 11px; letter-spacing: .12em; text-transform: uppercase; color: var(--muted); }
    .doc-lines { width: 100%; border-collapse: collapse; }
    .doc-lines th { padding: 10px 8px; background: var(--soft); font-size: 11px; letter-spacing: .08em; text-transform: uppercase; color: var(--muted); text-align: left; }
    .doc-lines th:first-child { border-radius: 10px 0 0 10px; } .doc-lines th:last-child { border-radius: 0 10px 10px 0; }
    .doc-lines td { padding: 12px 8px; border-bottom: 1px solid var(--line); vertical-align: top; }
    .doc-lines small { display: block; color: var(--muted); }
    .r { text-align: right !important; white-space: nowrap; }
    .doc-sum { margin: 16px 0 0 auto; max-width: 340px; }
    .doc-sum > div { display: flex; justify-content: space-between; gap: 12px; padding: 5px 0; }
    .doc-total { margin-top: 6px; padding-top: 12px !important; border-top: 2px solid var(--wine); align-items: baseline; font-weight: 800; }
    .doc-total strong { font: 900 22px Montserrat, Arial, sans-serif; color: var(--red); }
    .doc-pay { margin-top: 8px; padding: 10px 12px; border-radius: 10px; background: var(--soft); font-size: 13px; }
    .doc-sign { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin-top: 40px; }
    .doc-sign div { padding-top: 40px; border-bottom: 1px dashed var(--muted); font-size: 12px; color: var(--muted); }
    .doc-foot { display: flex; justify-content: space-between; align-items: flex-end; gap: 20px; margin-top: 28px; padding-top: 16px; border-top: 1px solid var(--line); font-size: 12px; color: var(--muted); }
    .doc-foot strong { color: var(--wine); }
    .doc-code { white-space: nowrap; font-family: ui-monospace, Consolas, monospace; }
    .doc-code strong { letter-spacing: .12em; }
    @media (max-width: 600px) {
      .doc { margin: 0; padding: 24px 18px; border-radius: 0; box-shadow: none; }
      .doc-head { flex-direction: column; }
      .doc-id { text-align: left; }
      .doc-bottom { flex-direction: column-reverse; align-items: stretch; }
      .stamp-zone { text-align: center; padding: 8px 0 0; }
      .stamp { font-size: 22px; }
      .doc-cols { grid-template-columns: 1fr 1fr; }
      .doc-cols > div:last-child { grid-column: 1 / -1; }
      .doc-lines thead { display: none; }
      .doc-lines tr { display: grid; grid-template-columns: 1fr auto; padding: 10px 0; border-bottom: 1px solid var(--line); }
      .doc-lines td { padding: 2px 0; border: 0; }
      .doc-lines td:first-child { grid-column: 1 / -1; }
      .doc-lines td[data-l="Qté"]::before { content: "Qté "; color: var(--muted); }
      .doc-lines td[data-l="Prix"] { display: none; }
      .doc-lines td[data-l="Qté"] { text-align: left !important; }
      .doc-sum { max-width: none; }
      .doc-foot { flex-direction: column; align-items: flex-start; }
      .bar-btn { padding: 0 12px; font-size: 13px; }
    }
    @media print {
      body { background: #fff; }
      .no-print { display: none !important; }
      .doc { margin: 0; max-width: none; box-shadow: none; padding: 0; }
      .doc::before { display: none; }
      @page { margin: 14mm; }
    }
  </style>
</head>
<body>
  <?= $contenu ?>
</body>
</html>
