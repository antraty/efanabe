<?php
/**
 * Composant Google Agenda partagé (Mpianatra, Mpampianatra, Admin)
 * Variables attendues avant inclusion :
 *   - $pdo (PDO)
 *   - $agenda_events (array de lignes fandaharana)
 *   - $agenda_role ('admin' | 'mpampianatra' | 'mpianatra')
 *   - $agenda_title (string, optionnel)
 *   - $agenda_filters_html (string, optionnel)
 *   - $agenda_add_url (string, optionnel, pour admin)
 */

$agenda_role = $agenda_role ?? 'mpianatra';
$agenda_title = $agenda_title ?? 'Fandaharam-potoana';

// Résoudre les noms des professeurs pour chaque événement si mpampianatra_ids est présent
$prof_map = [];
try {
    $rows_p = $pdo->query("SELECT id, anarana, fanampiny FROM mpampianatra")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows_p as $p) {
        $prof_map[(int)$p['id']] = trim($p['anarana'] . ' ' . $p['fanampiny']);
    }
} catch (Throwable $e) {}

$events_json = [];
foreach ($agenda_events as $ev) {
    $noms = [];
    if (!empty($ev['mpampianatra_ids'])) {
        foreach (explode(',', $ev['mpampianatra_ids']) as $pid) {
            $pid = (int)trim($pid);
            if ($pid && isset($prof_map[$pid])) {
                $noms[] = $prof_map[$pid];
            }
        }
    }
    $profs_str = !empty($noms) ? implode(', ', $noms) : ($ev['mpampianatra'] ?? '');
    $events_json[] = [
        'id'            => (int)$ev['id'],
        'lohateny'      => $ev['lohateny'] ?? '',
        'karazana'      => $ev['karazana'] ?? 'Fampianarana',
        'daty'          => $ev['daty'] ?? '',
        'ora_manomboka' => substr($ev['ora_manomboka'] ?? '08:00:00', 0, 5),
        'ora_mifarana'  => substr($ev['ora_mifarana'] ?? '09:00:00', 0, 5),
        'efitrano'      => $ev['efitrano'] ?? '',
        'kilasy'        => $ev['kilasy'] ?? '',
        'profs'         => $profs_str,
        'fanamarihana'  => $ev['fanamarihana'] ?? '',
        'taom_pianarana'=> $ev['taom_pianarana'] ?? '',
        'admin'         => $ev['anarana_admin'] ?? '',
    ];
}
?>
<style>
.gcal-wrapper {
    background: #fff;
    border: 1px solid #dadce0;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 1px 3px rgba(60,64,67,0.12);
}
.gcal-toolbar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    padding: 12px 16px;
    border-bottom: 1px solid #dadce0;
    background: #fff;
}
.gcal-nav-group {
    display: flex;
    align-items: center;
    gap: 6px;
    flex-wrap: wrap;
}
.gcal-period-label {
    font-size: 1.1rem;
    font-weight: 600;
    color: #3c4043;
    margin-left: 8px;
}
.gcal-legend {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    padding: 8px 16px;
    background: #f8f9fa;
    border-bottom: 1px solid #e0e0e0;
    font-size: 0.82rem;
}
.gcal-legend-item {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    color: #3c4043;
}
.gcal-dot {
    width: 10px;
    height: 10px;
    border-radius: 3px;
    display: inline-block;
}
.gcal-scroll {
    overflow-x: auto;
    overflow-y: auto;
    max-height: 72vh;
    position: relative;
}
.gcal-grid {
    display: grid;
    min-width: 680px;
    position: relative;
}
.gcal-grid.view-day {
    min-width: 100%;
}
.gcal-header-row {
    display: grid;
    position: sticky;
    top: 0;
    z-index: 20;
    background: #fff;
    border-bottom: 1px solid #dadce0;
}
.gcal-time-gutter-head {
    width: 62px;
    min-width: 62px;
    border-right: 1px solid #dadce0;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.72rem;
    color: #70757a;
}
.gcal-day-head {
    text-align: center;
    padding: 8px 4px;
    border-right: 1px solid #dadce0;
    cursor: pointer;
    transition: background 0.15s;
}
.gcal-day-head:hover { background: #f1f3f4; }
.gcal-day-head:last-child { border-right: none; }
.gcal-day-name {
    font-size: 0.72rem;
    text-transform: uppercase;
    font-weight: 600;
    color: #70757a;
    letter-spacing: 0.5px;
}
.gcal-day-num {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 34px;
    height: 34px;
    border-radius: 50%;
    font-size: 1.05rem;
    font-weight: 500;
    color: #3c4043;
    margin-top: 2px;
}
.gcal-day-head.is-today .gcal-day-name { color: #1a73e8; }
.gcal-day-head.is-today .gcal-day-num {
    background: #1a73e8;
    color: #fff;
    font-weight: 600;
}
.gcal-body-row {
    display: grid;
    position: relative;
}
.gcal-time-col {
    width: 62px;
    min-width: 62px;
    border-right: 1px solid #dadce0;
    background: #fff;
}
.gcal-time-slot-label {
    height: 60px;
    position: relative;
    font-size: 0.72rem;
    color: #70757a;
    text-align: right;
    padding-right: 8px;
}
.gcal-time-slot-label span {
    position: relative;
    top: -8px;
}
.gcal-day-col {
    position: relative;
    border-right: 1px solid #dadce0;
    background: #fff;
}
.gcal-day-col:last-child { border-right: none; }
.gcal-day-col.is-today { background: #fafcff; }
.gcal-hour-cell {
    height: 60px;
    border-bottom: 1px solid #f1f3f4;
    box-sizing: border-box;
    position: relative;
}
.gcal-hour-cell::after {
    content: '';
    position: absolute;
    left: 0; right: 0; top: 50%;
    border-bottom: 1px dashed #f5f5f5;
    pointer-events: none;
}
.gcal-hour-cell.can-add:hover {
    background: rgba(26, 115, 232, 0.05);
    cursor: pointer;
}
.gcal-event {
    position: absolute;
    border-radius: 6px;
    padding: 4px 6px;
    font-size: 0.78rem;
    line-height: 1.25;
    overflow: hidden;
    cursor: pointer;
    box-shadow: 0 1px 3px rgba(0,0,0,0.12);
    border-left: 4px solid #1a73e8;
    transition: transform 0.1s, box-shadow 0.1s, z-index 0s;
    z-index: 5;
    box-sizing: border-box;
}
.gcal-event:hover {
    z-index: 15;
    box-shadow: 0 4px 10px rgba(0,0,0,0.2);
    transform: translateY(-1px);
}
.gcal-ev-time { font-size: 0.7rem; font-weight: 600; opacity: 0.9; white-space: nowrap; }
.gcal-ev-title { font-weight: 700; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.gcal-ev-meta { font-size: 0.71rem; opacity: 0.88; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

/* Couleurs par karazana */
.gcal-type-Fampianarana { background: #e8f0fe; border-left-color: #1a73e8; color: #174ea6; }
.gcal-type-Fanadinana   { background: #fce8e6; border-left-color: #d93025; color: #a50e0e; }
.gcal-type-Fihaonana    { background: #e6f4ea; border-left-color: #188038; color: #0d652d; }
.gcal-type-Hetsika      { background: #f3e8fd; border-left-color: #8e24aa; color: #6a1b9a; }

.gcal-now-line {
    position: absolute;
    left: 0; right: 0;
    height: 2px;
    background: #ea4335;
    z-index: 12;
    pointer-events: none;
}
.gcal-now-line::before {
    content: '';
    position: absolute;
    left: -5px; top: -4px;
    width: 10px; height: 10px;
    border-radius: 50%;
    background: #ea4335;
}

@media (max-width: 768px) {
    .gcal-toolbar { padding: 10px; }
    .gcal-period-label { font-size: 0.95rem; margin-left: 0; width: 100%; }
    .gcal-time-gutter-head, .gcal-time-col { width: 48px; min-width: 48px; }
}
</style>

<div class="container-fluid py-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h2 class="mb-0"><i class="fas fa-calendar-alt text-primary me-2"></i><?= htmlspecialchars($agenda_title) ?></h2>
        <?php if ($agenda_role === 'admin' && !empty($agenda_add_url)): ?>
            <a href="<?= htmlspecialchars($agenda_add_url) ?>" class="btn btn-success btn-sm">
                <i class="fas fa-plus me-1"></i><?= htmlspecialchars(tr('Hanampy fandaharana', 'Ajouter un événement')) ?>
            </a>
        <?php endif; ?>
    </div>

    <?php if (!empty($agenda_filters_html)) echo $agenda_filters_html; ?>

    <div class="gcal-wrapper">
        <!-- Barre d'outils Google Agenda -->
        <div class="gcal-toolbar">
            <div class="gcal-nav-group">
                <button type="button" class="btn btn-outline-secondary btn-sm" id="gcalTodayBtn"><?= htmlspecialchars(tr('Anio', "Aujourd'hui")) ?></button>
                <div class="btn-group btn-group-sm">
                    <button type="button" class="btn btn-outline-secondary" id="gcalPrevBtn" title="<?= htmlspecialchars(tr('Teo aloha', 'Précédent')) ?>">
                        <i class="fas fa-chevron-left"></i>
                    </button>
                    <button type="button" class="btn btn-outline-secondary" id="gcalNextBtn" title="<?= htmlspecialchars(tr('Manaraka', 'Suivant')) ?>">
                        <i class="fas fa-chevron-right"></i>
                    </button>
                </div>
                <input type="date" id="gcalDatePicker" class="form-control form-control-sm" style="width:auto;">
                <span class="gcal-period-label" id="gcalPeriodLabel"></span>
            </div>

            <div class="btn-group btn-group-sm" role="group">
                <button type="button" class="btn btn-outline-primary active" data-gcal-view="week">
                    <i class="fas fa-calendar-week me-1"></i><?= htmlspecialchars(tr('Herinandro', 'Semaine')) ?>
                </button>
                <button type="button" class="btn btn-outline-primary" data-gcal-view="day">
                    <i class="fas fa-calendar-day me-1"></i><?= htmlspecialchars(tr('Andro', 'Jour')) ?>
                </button>
                <button type="button" class="btn btn-outline-primary" data-gcal-view="list">
                    <i class="fas fa-list me-1"></i><?= htmlspecialchars(tr('Lisitra', 'Liste')) ?>
                </button>
            </div>
        </div>

        <!-- Légende des types -->
        <div class="gcal-legend">
            <span class="gcal-legend-item"><span class="gcal-dot" style="background:#1a73e8"></span> <?= htmlspecialchars(tr('Fampianarana', 'Cours')) ?></span>
            <span class="gcal-legend-item"><span class="gcal-dot" style="background:#d93025"></span> <?= htmlspecialchars(tr('Fanadinana', 'Examen')) ?></span>
            <span class="gcal-legend-item"><span class="gcal-dot" style="background:#188038"></span> <?= htmlspecialchars(tr('Fihaonana', 'Réunion')) ?></span>
            <span class="gcal-legend-item"><span class="gcal-dot" style="background:#8e24aa"></span> <?= htmlspecialchars(tr('Hetsika manokana', 'Événement')) ?></span>
            <?php if ($agenda_role === 'admin'): ?>
                <span class="ms-auto text-muted d-none d-md-inline"><i class="fas fa-mouse-pointer me-1"></i><?= htmlspecialchars(tr('Tsindrio ny ora foana hanampiana, na tsindrio ny hetsika hijerena ny antsipiriany', 'Cliquez sur une heure libre pour ajouter, ou sur un événement pour les détails')) ?></span>
            <?php endif; ?>
        </div>

        <!-- Grille Horaire -->
        <div class="gcal-scroll" id="gcalGridContainer"></div>

        <!-- Vue Liste (alternative) -->
        <div id="gcalListContainer" class="p-3" style="display:none;"></div>
    </div>
</div>

<!-- Modal Détails Événement -->
<div class="modal fade" id="gcalEventModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header" id="gcalModalHeader">
                <h5 class="modal-title" id="gcalModalTitle"></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?= htmlspecialchars(tr('Hidio', 'Fermer')) ?>"></button>
            </div>
            <div class="modal-body" id="gcalModalBody"></div>
            <div class="modal-footer" id="gcalModalFooter">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal"><?= htmlspecialchars(tr('Hidio', 'Fermer')) ?></button>
            </div>
        </div>
    </div>
</div>

<script>
(function() {
    const EVENTS = <?= json_encode($events_json, JSON_UNESCAPED_UNICODE) ?>;
    const ROLE = <?= json_encode($agenda_role) ?>;
    const ADD_URL = <?= json_encode($agenda_add_url ?? '') ?>;
    const LANG = <?= json_encode(current_lang()) ?>;

    const DAYS_MG = LANG === 'fr'
        ? ['Dimanche', 'Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi']
        : ['Alahady', 'Alatsinainy', 'Talata', 'Alarobia', 'Alakamisy', 'Zoma', 'Sabotsy'];
    const DAYS_SHORT = LANG === 'fr'
        ? ['Dim', 'Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam']
        : ['Alah', 'Alat', 'Tal', 'Alar', 'Alak', 'Zom', 'Sab'];
    const MONTHS_MG = LANG === 'fr'
        ? ['Janvier','Février','Mars','Avril','Mai','Juin','Juillet','Août','Septembre','Octobre','Novembre','Décembre']
        : ['Janoary','Febroary','Martsa','Aprily','Mey','Jona','Jolay','Aogositra','Septambra','Oktobra','Novambra','Desambra'];
    const LBL = LANG === 'fr' ? {
        hour: 'Heure', viewDay: 'Voir ce jour', roomShort: 'Salle', classLbl: 'Classe',
        roomLbl: 'Salle', emptyPeriod: 'Aucun événement durant cette période',
        type: 'Type :', date: 'Date :', time: 'Heure :', classCol: 'Classe :',
        profCol: 'Professeur :', roomCol: 'Salle :', yearCol: 'Année scolaire :',
        noteCol: 'Remarque :', edit: 'Modifier', del: 'Supprimer', delConfirm: 'Supprimer cet événement ?',
        close: 'Fermer'
    } : {
        hour: 'Ora', viewDay: 'Hijery ity andro ity', roomShort: 'Sal', classLbl: 'Kilasy',
        roomLbl: 'Efitrano', emptyPeriod: 'Tsy misy fandaharana mandritra ity fe-potoana ity',
        type: 'Karazana :', date: 'Daty :', time: 'Ora :', classCol: 'Kilasy :',
        profCol: 'Mpampianatra :', roomCol: 'Efitrano :', yearCol: 'Taom-pianarana :',
        noteCol: 'Fanamarihana :', edit: 'Ovaina', del: 'Fafana', delConfirm: 'Hofafana ve?',
        close: 'Hidio'
    };

    const START_HOUR = 7;
    const END_HOUR = 18;
    const HOUR_HEIGHT = 60; // px per hour (1px = 1min)

    let currentView = window.innerWidth < 640 ? 'day' : 'week';
    let focusDate = new Date();
    // Si des événements existent et aucun cette semaine, optionnel : on reste sur aujourd'hui mais on peut naviguer
    const datePicker = document.getElementById('gcalDatePicker');

    function fmtDate(d) {
        const y = d.getFullYear();
        const m = String(d.getMonth() + 1).padStart(2, '0');
        const day = String(d.getDate()).padStart(2, '0');
        return `${y}-${m}-${day}`;
    }

    function parseMinutes(hhmm) {
        const [h, m] = (hhmm || '08:00').split(':').map(Number);
        return h * 60 + (m || 0);
    }

    function getMonday(d) {
        const dt = new Date(d.getFullYear(), d.getMonth(), d.getDate());
        const day = dt.getDay();
        const diff = dt.getDate() - day + (day === 0 ? -6 : 1);
        dt.setDate(diff);
        return dt;
    }

    function typeClass(karazana) {
        if (!karazana) return 'gcal-type-Fampianarana';
        if (karazana.includes('Fanadinana')) return 'gcal-type-Fanadinana';
        if (karazana.includes('Fihaonana')) return 'gcal-type-Fihaonana';
        if (karazana.includes('Hetsika')) return 'gcal-type-Hetsika';
        return 'gcal-type-Fampianarana';
    }

    function esc(s) {
        return String(s || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

    // Calcule les colonnes côte-à-côte pour les événements qui se chevauchent sur un même jour
    function layoutDayEvents(dayEvents) {
        const sorted = [...dayEvents].sort((a, b) => parseMinutes(a.ora_manomboka) - parseMinutes(b.ora_manomboka));
        const groups = [];
        let currentGroup = [];
        let groupEnd = -1;

        for (const ev of sorted) {
            const s = parseMinutes(ev.ora_manomboka);
            const e = Math.max(s + 30, parseMinutes(ev.ora_mifarana));
            if (currentGroup.length === 0 || s < groupEnd) {
                currentGroup.push(ev);
                groupEnd = Math.max(groupEnd, e);
            } else {
                groups.push(currentGroup);
                currentGroup = [ev];
                groupEnd = e;
            }
        }
        if (currentGroup.length) groups.push(currentGroup);

        const positioned = [];
        for (const grp of groups) {
            const cols = [];
            for (const ev of grp) {
                const s = parseMinutes(ev.ora_manomboka);
                let placed = false;
                for (let c = 0; c < cols.length; c++) {
                    const last = cols[c][cols[c].length - 1];
                    const lastEnd = Math.max(parseMinutes(last.ora_manomboka) + 30, parseMinutes(last.ora_mifarana));
                    if (s >= lastEnd) {
                        cols[c].push(ev);
                        ev._col = c;
                        placed = true;
                        break;
                    }
                }
                if (!placed) {
                    ev._col = cols.length;
                    cols.push([ev]);
                }
            }
            const totalCols = cols.length;
            for (const ev of grp) {
                positioned.push({ ev, col: ev._col, totalCols });
            }
        }
        return positioned;
    }

    function renderGrid(days) {
        const gridContainer = document.getElementById('gcalGridContainer');
        const listContainer = document.getElementById('gcalListContainer');
        gridContainer.style.display = 'block';
        listContainer.style.display = 'none';

        // Plage horaire dynamique (au moins 07h-18h)
        let minH = START_HOUR, maxH = END_HOUR;
        for (const ev of EVENTS) {
            const sh = Math.floor(parseMinutes(ev.ora_manomboka) / 60);
            const eh = Math.ceil(parseMinutes(ev.ora_mifarana) / 60);
            if (sh < minH) minH = Math.max(0, sh);
            if (eh > maxH) maxH = Math.min(23, eh);
        }
        const totalHours = maxH - minH + 1;
        const todayStr = fmtDate(new Date());
        const colTemplate = `62px repeat(${days.length}, minmax(${days.length === 1 ? '220px' : '110px'}, 1fr))`;

        let html = `<div class="gcal-grid ${days.length === 1 ? 'view-day' : ''}">`;

        // En-tête des jours
        html += `<div class="gcal-header-row" style="grid-template-columns:${colTemplate};">`;
        html += `<div class="gcal-time-gutter-head">${LBL.hour}</div>`;
        for (const d of days) {
            const dStr = fmtDate(d);
            const isToday = dStr === todayStr ? 'is-today' : '';
            html += `<div class="gcal-day-head ${isToday}" data-jump-day="${dStr}" title="${LBL.viewDay}">
                <div class="gcal-day-name">${DAYS_SHORT[d.getDay()]}</div>
                <div class="gcal-day-num">${d.getDate()}</div>
            </div>`;
        }
        html += `</div>`;

        // Corps horaire
        html += `<div class="gcal-body-row" style="grid-template-columns:${colTemplate};">`;

        // Colonne des heures
        html += `<div class="gcal-time-col">`;
        for (let h = minH; h <= maxH; h++) {
            const label = String(h).padStart(2, '0') + ':00';
            html += `<div class="gcal-time-slot-label"><span>${h > minH ? label : ''}</span></div>`;
        }
        html += `</div>`;

        // Colonnes des jours
        const now = new Date();
        const nowMins = now.getHours() * 60 + now.getMinutes();

        for (const d of days) {
            const dStr = fmtDate(d);
            const isToday = dStr === todayStr;
            html += `<div class="gcal-day-col ${isToday ? 'is-today' : ''}" style="height:${totalHours * HOUR_HEIGHT}px;">`;

            // Lignes d'heures
            for (let h = minH; h <= maxH; h++) {
                const hh = String(h).padStart(2, '0') + ':00';
                const canAddCls = (ROLE === 'admin' && ADD_URL) ? 'can-add' : '';
                html += `<div class="gcal-hour-cell ${canAddCls}" data-date="${dStr}" data-hour="${hh}"></div>`;
            }

            // Ligne rouge de l'heure actuelle
            if (isToday && nowMins >= minH * 60 && nowMins <= (maxH + 1) * 60) {
                const topNow = ((nowMins - minH * 60) / 60) * HOUR_HEIGHT;
                html += `<div class="gcal-now-line" style="top:${topNow}px;"></div>`;
            }

            // Événements du jour
            const dayEvs = EVENTS.filter(e => e.daty === dStr);
            const laid = layoutDayEvents(dayEvs);

            for (const item of laid) {
                const ev = item.ev;
                const startM = parseMinutes(ev.ora_manomboka);
                const endM = Math.max(startM + 30, parseMinutes(ev.ora_mifarana));
                const topPx = Math.max(0, ((startM - minH * 60) / 60) * HOUR_HEIGHT);
                const heightPx = Math.max(26, ((endM - startM) / 60) * HOUR_HEIGHT - 2);
                const widthPct = 100 / item.totalCols;
                const leftPct = item.col * widthPct;

                let meta = '';
                if (ROLE === 'admin') {
                    const parts = [];
                    if (ev.kilasy) parts.push(ev.kilasy);
                    if (ev.profs) parts.push(ev.profs);
                    if (ev.efitrano) parts.push(LBL.roomShort + ': ' + ev.efitrano);
                    meta = parts.join(' • ');
                } else if (ROLE === 'mpampianatra') {
                    const parts = [];
                    if (ev.kilasy) parts.push(LBL.classLbl + ': ' + ev.kilasy);
                    if (ev.efitrano) parts.push(LBL.roomLbl + ': ' + ev.efitrano);
                    meta = parts.join(' • ');
                } else {
                    const parts = [];
                    if (ev.profs) parts.push(ev.profs);
                    if (ev.efitrano) parts.push(LBL.roomShort + ': ' + ev.efitrano);
                    meta = parts.join(' • ');
                }

                html += `<div class="gcal-event ${typeClass(ev.karazana)}"
                    data-event-id="${ev.id}"
                    style="top:${topPx}px; height:${heightPx}px; left:calc(${leftPct}% + 2px); width:calc(${widthPct}% - 4px);">
                    <div class="gcal-ev-time">${esc(ev.ora_manomboka)} - ${esc(ev.ora_mifarana)}</div>
                    <div class="gcal-ev-title">${esc(ev.lohateny)}</div>
                    ${meta && heightPx >= 42 ? `<div class="gcal-ev-meta">${esc(meta)}</div>` : ''}
                </div>`;
            }

            html += `</div>`;
        }

        html += `</div></div>`;
        gridContainer.innerHTML = html;

        // Attacher événements clic
        gridContainer.querySelectorAll('.gcal-event').forEach(el => {
            el.addEventListener('click', (e) => {
                e.stopPropagation();
                const id = Number(el.dataset.eventId);
                const ev = EVENTS.find(x => x.id === id);
                if (ev) openModal(ev);
            });
        });

        gridContainer.querySelectorAll('[data-jump-day]').forEach(el => {
            el.addEventListener('click', () => {
                const [y, m, d] = el.dataset.jumpDay.split('-').map(Number);
                focusDate = new Date(y, m - 1, d);
                setView('day');
            });
        });

        if (ROLE === 'admin' && ADD_URL) {
            gridContainer.querySelectorAll('.gcal-hour-cell.can-add').forEach(el => {
                el.addEventListener('click', () => {
                    const daty = el.dataset.date;
                    const ora = el.dataset.hour;
                    window.location.href = `${ADD_URL}?daty=${encodeURIComponent(daty)}&ora=${encodeURIComponent(ora)}`;
                });
            });
        }
    }

    function renderList(days) {
        const gridContainer = document.getElementById('gcalGridContainer');
        const listContainer = document.getElementById('gcalListContainer');
        gridContainer.style.display = 'none';
        listContainer.style.display = 'block';

        const startStr = fmtDate(days[0]);
        const endStr = fmtDate(days[days.length - 1]);
        const filtered = EVENTS
            .filter(e => e.daty >= startStr && e.daty <= endStr)
            .sort((a, b) => (a.daty + a.ora_manomboka).localeCompare(b.daty + b.ora_manomboka));

        if (filtered.length === 0) {
            listContainer.innerHTML = `<div class="text-center text-muted py-5">
                <i class="fas fa-calendar-times fa-2x mb-2 d-block"></i>
                ${LBL.emptyPeriod} (${startStr} → ${endStr}).
            </div>`;
            return;
        }

        let html = '<div class="list-group">';
        let lastDate = '';
        for (const ev of filtered) {
            if (ev.daty !== lastDate) {
                lastDate = ev.daty;
                const [y, m, d] = ev.daty.split('-').map(Number);
                const dt = new Date(y, m - 1, d);
                html += `<div class="list-group-item bg-light fw-bold text-primary">
                    <i class="fas fa-calendar-day me-2"></i>${DAYS_MG[dt.getDay()]} ${d} ${MONTHS_MG[m - 1]} ${y}
                </div>`;
            }
            html += `<button type="button" class="list-group-item list-group-item-action d-flex flex-wrap justify-content-between align-items-center gap-2" data-list-event-id="${ev.id}">
                <div>
                    <span class="badge bg-secondary me-2">${esc(ev.ora_manomboka)} - ${esc(ev.ora_mifarana)}</span>
                    <strong>${esc(ev.lohateny)}</strong>
                    <span class="badge bg-light text-dark border ms-1">${esc(ev.karazana)}</span>
                    <div class="small text-muted mt-1">
                        ${ev.kilasy ? `<span class="me-3"><i class="fas fa-users me-1"></i>${esc(ev.kilasy)}</span>` : ''}
                        ${ev.profs ? `<span class="me-3"><i class="fas fa-chalkboard-teacher me-1"></i>${esc(ev.profs)}</span>` : ''}
                        ${ev.efitrano ? `<span><i class="fas fa-door-open me-1"></i>${esc(ev.efitrano)}</span>` : ''}
                    </div>
                </div>
                <i class="fas fa-chevron-right text-muted"></i>
            </button>`;
        }
        html += '</div>';
        listContainer.innerHTML = html;

        listContainer.querySelectorAll('[data-list-event-id]').forEach(btn => {
            btn.addEventListener('click', () => {
                const id = Number(btn.dataset.listEventId);
                const ev = EVENTS.find(x => x.id === id);
                if (ev) openModal(ev);
            });
        });
    }

    function openModal(ev) {
        document.getElementById('gcalModalTitle').innerHTML =
            `<i class="fas fa-calendar-check me-2"></i>${esc(ev.lohateny)}`;

        document.getElementById('gcalModalBody').innerHTML = `
            <table class="table table-sm table-borderless mb-0">
                <tr><th style="width:130px">${LBL.type}</th><td><span class="badge bg-primary">${esc(ev.karazana)}</span></td></tr>
                <tr><th>${LBL.date}</th><td>${esc(ev.daty)}</td></tr>
                <tr><th>${LBL.time}</th><td><strong>${esc(ev.ora_manomboka)} - ${esc(ev.ora_mifarana)}</strong></td></tr>
                ${ev.kilasy ? `<tr><th>${LBL.classCol}</th><td><span class="badge bg-secondary">${esc(ev.kilasy)}</span></td></tr>` : ''}
                ${ev.profs ? `<tr><th>${LBL.profCol}</th><td>${esc(ev.profs)}</td></tr>` : ''}
                ${ev.efitrano ? `<tr><th>${LBL.roomCol}</th><td>${esc(ev.efitrano)}</td></tr>` : ''}
                ${ev.taom_pianarana ? `<tr><th>${LBL.yearCol}</th><td>${esc(ev.taom_pianarana)}</td></tr>` : ''}
                ${ev.fanamarihana ? `<tr><th>${LBL.noteCol}</th><td>${esc(ev.fanamarihana)}</td></tr>` : ''}
            </table>
        `;

        const footer = document.getElementById('gcalModalFooter');
        if (ROLE === 'admin') {
            footer.innerHTML = `
                <a href="ovaina_fandaharana.php?id=${ev.id}" class="btn btn-primary btn-sm"><i class="fas fa-edit me-1"></i>${LBL.edit}</a>
                <a href="fafana_fandaharana.php?id=${ev.id}" class="btn btn-danger btn-sm" onclick="return confirm('${LBL.delConfirm}');"><i class="fas fa-trash me-1"></i>${LBL.del}</a>
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">${LBL.close}</button>
            `;
        } else {
            footer.innerHTML = `<button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">${LBL.close}</button>`;
        }

        const modalEl = document.getElementById('gcalEventModal');
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }

    function updatePeriodLabel(days) {
        const label = document.getElementById('gcalPeriodLabel');
        if (days.length === 1) {
            const d = days[0];
            label.textContent = `${DAYS_MG[d.getDay()]} ${d.getDate()} ${MONTHS_MG[d.getMonth()]} ${d.getFullYear()}`;
        } else {
            const first = days[0];
            const last = days[days.length - 1];
            if (first.getMonth() === last.getMonth()) {
                label.textContent = `${first.getDate()} – ${last.getDate()} ${MONTHS_MG[first.getMonth()]} ${first.getFullYear()}`;
            } else {
                label.textContent = `${first.getDate()} ${MONTHS_MG[first.getMonth()]} – ${last.getDate()} ${MONTHS_MG[last.getMonth()]} ${last.getFullYear()}`;
            }
        }
    }

    function render() {
        datePicker.value = fmtDate(focusDate);
        let days = [];
        if (currentView === 'day') {
            days = [new Date(focusDate.getFullYear(), focusDate.getMonth(), focusDate.getDate())];
        } else {
            const mon = getMonday(focusDate);
            for (let i = 0; i < 6; i++) { // Alatsinainy -> Sabotsy
                const d = new Date(mon);
                d.setDate(mon.getDate() + i);
                days.push(d);
            }
        }
        updatePeriodLabel(days);
        if (currentView === 'list') {
            renderList(days);
        } else {
            renderGrid(days);
        }
    }

    function setView(v) {
        currentView = v;
        document.querySelectorAll('[data-gcal-view]').forEach(btn => {
            btn.classList.toggle('active', btn.dataset.gcalView === v);
        });
        render();
    }

    document.querySelectorAll('[data-gcal-view]').forEach(btn => {
        btn.addEventListener('click', () => setView(btn.dataset.gcalView));
    });

    document.getElementById('gcalTodayBtn').addEventListener('click', () => {
        focusDate = new Date();
        render();
    });

    document.getElementById('gcalPrevBtn').addEventListener('click', () => {
        focusDate.setDate(focusDate.getDate() - (currentView === 'day' ? 1 : 7));
        render();
    });

    document.getElementById('gcalNextBtn').addEventListener('click', () => {
        focusDate.setDate(focusDate.getDate() + (currentView === 'day' ? 1 : 7));
        render();
    });

    datePicker.addEventListener('change', () => {
        if (datePicker.value) {
            const [y, m, d] = datePicker.value.split('-').map(Number);
            focusDate = new Date(y, m - 1, d);
            render();
        }
    });

    // Init
    setView(currentView);
})();
</script>
