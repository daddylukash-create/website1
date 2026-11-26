$ErrorActionPreference = 'Stop'
$dir = $PSScriptRoot

$names = @(
  @('01','угол','Угол'), @('02','изогипсы','Изогипсы'), @('03','гребень','Гребень'),
  @('04','пласт','Пласт'), @('05','ступени','Ступени'),
  @('06','карабин','Карабин'), @('07','узел','Узел'), @('08','верёвка','Верёвка'),
  @('09','ледоруб','Ледоруб'), @('10','компас','Компас'),
  @('11','пунктир','Пунктир'), @('12','стрелка','Стрелка'), @('13','отметки','Отметки'),
  @('14','петля','Петля'), @('15','разлом','Разлом'),
  @('16','крюк','Крюк'), @('17','поперечина','Поперечина'), @('18','котелок','Котелок'),
  @('19','ботинок','Ботинок'), @('20','термометр','Термометр')
)

$cards = @()
foreach ($n in $names) {
  $file = Join-Path $dir ($n[0] + '-' + $n[1] + '.svg')
  $raw = [System.IO.File]::ReadAllText($file, [System.Text.Encoding]::UTF8)
  # убираем внешний <svg ...> и </svg>, оставляем содержимое
  $inner = [regex]::Replace($raw, '(?s)^.*?<svg[^>]*>', '')
  $inner = [regex]::Replace($inner, '(?s)</svg>\s*$', '')
  $cards += "<div class='card'><div class='pic'>$inner</div><div class='label'>$($n[0]). $($n[2])</div></div>"
}
$cardsHtml = $cards -join "`r`n"

$head = @'
<!DOCTYPE html>
<html lang="ru"><head><meta charset="UTF-8">
<style>
  * { margin:0; padding:0; box-sizing:border-box; }
  body { font-family: 'Onest','Golos Text','Inter',Arial,sans-serif; background:#F6F3EE; color:#1F4D45;
         width:1240px; padding:34px 40px; }
  h1 { font-size:32px; font-weight:700; letter-spacing:-.5px; }
  .sub { font-size:13px; color:#6b7f7b; margin-top:6px; }
  .head { border-bottom:3px solid #1F4D45; padding-bottom:14px; margin-bottom:22px;
          display:flex; justify-content:space-between; align-items:flex-end; }
  .tag { font-size:11px; text-transform:uppercase; letter-spacing:1.4px; color:#C4411A; font-weight:700; }
  .grid { display:grid; grid-template-columns:repeat(5,1fr); gap:12px; }
  .card { background:#fff; border:1px solid #E2D8C8; border-radius:3px; overflow:hidden; }
  .pic svg { width:100%; height:auto; display:block; }
  .label { font-size:10.5px; font-weight:700; text-transform:uppercase; letter-spacing:.6px;
           padding:7px 8px; border-top:1px solid #E2D8C8; text-align:center; }
  .legend { display:grid; grid-template-columns:1fr 1fr; gap:8px 34px; margin-top:26px; font-size:10.5px; line-height:1.55; }
  .lg h3 { font-size:10px; text-transform:uppercase; letter-spacing:1px; color:#C4411A;
           border-bottom:1.5px solid #C4411A; padding-bottom:4px; margin-bottom:6px; font-weight:700; }
  .lg div { margin-bottom:4px; }
  .lg b { color:#1F4D45; }
  .note { margin-top:18px; font-size:10px; color:#6b7f7b; border-top:1px solid #E2D8C8; padding-top:10px; }
</style></head><body>
<div class="head">
  <div><h1>20 графических элементов</h1>
       <div class="sub">Контрольный лист · знак и айдентика «Крутая тропа» / No Flat Club</div></div>
  <div class="tag">25.11.2026 · DSH</div>
</div>
<div class="grid">
'@

$tail = @'
</div>
<div class="legend">
  <div class="lg"><h3>1–5. Премиум-абстракция</h3>
    <div><b>01 Угол</b> — плоскость сходится в точку</div>
    <div><b>02 Изогипсы</b> — высота как слои, а не вершина</div>
    <div><b>03 Гребень</b> — хребет, а не одна гора</div>
    <div><b>04 Пласт</b> — рельеф поднимается из плоскости</div>
    <div><b>05 Ступени</b> — путь по шагам, без прыжка</div>
  </div>
  <div class="lg"><h3>6–10. Снаряжение</h3>
    <div><b>06 Карабин</b> — точка опоры и честность</div>
    <div><b>07 Узел</b> — связь людей и верёвки</div>
    <div><b>08 Верёвка</b> — гибкость маршрута</div>
    <div><b>09 Ледоруб</b> — инструмент, работа</div>
    <div><b>10 Компас</b> — направление без карты</div>
  </div>
  <div class="lg"><h3>11–15. Карта и маршрут</h3>
    <div><b>11 Пунктир</b> — маршрут, намеченный заранее</div>
    <div><b>12 Стрелка</b> — подъём без морского дела</div>
    <div><b>13 Отметки</b> — чек-поинты по высоте</div>
    <div><b>14 Петля</b> — возвращение, кольцо</div>
    <div><b>15 Разлом</b> — рельеф как характер</div>
  </div>
  <div class="lg"><h3>16–20. Ирония и быт</h3>
    <div><b>16 Крюк</b> — зацепиться и держать форму</div>
    <div><b>17 Поперечина</b> — балка, на которой держится</div>
    <div><b>18 Котелок</b> — забота, а не героизм</div>
    <div><b>19 Ботинок</b> — шаг, с которого всё начинается</div>
    <div><b>20 Термометр</b> — «выше» как температура</div>
  </div>
</div>
<div class="note">Палитра: хвоя #1F4D45 · терракота #C4411A · тёплый фон #F6F3EE · песок #E2D8C8.
Шрифт — заменитель. Знак не утверждён: это материал для выбора, а не финальный логотип.</div>
</body></html>
'@

$html = $head + $cardsHtml + $tail
$out = Join-Path $dir 'контрольный-лист.html'
[System.IO.File]::WriteAllText($out, $html, (New-Object System.Text.UTF8Encoding($false)))
Write-Output "HTML собран: $out"
