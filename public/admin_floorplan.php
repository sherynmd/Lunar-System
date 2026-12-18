<?php
require_once 'admin_auth_staff.php';

$adminName = $_SESSION['fullname'] ?? 'Administrator';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Floor Plan | Lunar Admin</title>

    <link rel="stylesheet" href="../css/admin/admin_floorplan.css?v=7">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700&family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <script src="../assets/js/konva.min.js"></script>
    <link rel="stylesheet" href="../css/responsive.css">
</head>

<body>

<div class="admin-layout">

    <!-- SIDEBAR -->
    <aside class="sidebar" id="sidebar">

        <div class="sidebar-brand">
            <h2><img src="../assets/img/logonobg_trim.png" alt="Lunar" style="height:80px;width:auto;display:block;margin:0 auto"></h2>
            <span>ADMIN PANEL</span>
        </div>

        <?php include dirname(__DIR__) . '/includes/admin_nav.php'; ?>

        <div class="sidebar-bottom">
            <a href="admin_logout.php">
                <i class="fa-solid fa-right-from-bracket"></i>
                <span>Logout</span>
            </a>
        </div>

    </aside>

    <!-- MAIN CONTENT -->
    <main class="main-content">

        <!-- TOP HEADER -->
        <header class="topbar">

            <button class="menu-toggle" id="menuToggle" type="button" aria-label="Toggle navigation">
                <i class="fa-solid fa-bars"></i>
            </button>

            <div class="topbar-heading">
                <h2>Floor Plan Management</h2>
                <p>Arrange and manage your restaurant layout.</p>
            </div>

            <div class="admin-profile">
                <i class="fa-solid fa-user-shield"></i>
                <span><?= htmlspecialchars($adminName, ENT_QUOTES, 'UTF-8') ?></span>
            </div>

        </header>

        <!-- PAGE CONTENT -->
        <section class="page-content">

            <div class="page-heading">
                <div>
                    <p class="eyebrow">RESTAURANT MANAGEMENT</p>
                    <h1>Floor Plan <span>Editor</span></h1>
                    <p>Arrange your restaurant tables and customize your floor layout.</p>
                </div>

                <div class="save-area">
                    <span id="saveStatus" role="status" aria-live="polite">
                        Initializing editor...
                    </span>

                    <button type="button" id="saveButton" class="save-button">
                        <i class="fa-solid fa-floppy-disk"></i>
                        SAVE LAYOUT
                    </button>
                </div>
            </div>

            <!-- WHICH FLOOR PLAN -->
            <section class="layout-bar">
                <div class="lb-field">
                    <label for="layoutSelect">Floor plan</label>
                    <select id="layoutSelect"></select>
                </div>
                <div class="lb-field">
                    <label for="layoutName">Name</label>
                    <input type="text" id="layoutName" maxlength="80" placeholder="For example: Valentine's Night">
                </div>
                <div class="lb-field lb-date">
                    <label for="layoutStart">Used from</label>
                    <input type="date" id="layoutStart">
                </div>
                <div class="lb-field lb-date">
                    <label for="layoutEnd">Until (last night)</label>
                    <input type="date" id="layoutEnd">
                </div>
                <div class="lb-buttons">
                    <button type="button" id="newLayout" class="secondary-button"><i class="fa-solid fa-plus"></i> New layout for dates</button>
                    <button type="button" id="deleteLayout" class="delete-button"><i class="fa-solid fa-trash"></i> Delete layout</button>
                </div>
                <p id="layoutHint" class="lb-hint"></p>
            </section>

            <style>
                .layout-bar { display: flex; flex-wrap: wrap; gap: 14px; align-items: flex-end; margin: 0 0 22px; padding: 18px; background: #fff; border: 1px solid #e5dcec; border-radius: 12px; }
                .lb-field { display: flex; flex-direction: column; gap: 6px; flex: 1 1 180px; min-width: 150px; }
                .lb-field label { font-size: 11px; font-weight: 700; letter-spacing: .5px; color: #5d4a6b; text-transform: uppercase; }
                .lb-field input, .lb-field select { padding: 10px 12px; border: 1px solid #d8cfe0; border-radius: 8px; font: inherit; font-size: 13px; background: #fff; }
                .lb-field input:disabled { background: #f3eff6; color: #8a7d96; }
                .lb-buttons { display: flex; gap: 10px; flex-wrap: wrap; }
                .lb-buttons button { width: auto; margin: 0; padding: 10px 14px; }
                .lb-hint { flex: 1 0 100%; margin: 0; font-size: 12px; color: #6b5a78; }
            </style>

            <!-- EDITOR LAYOUT -->
            <section class="editor-layout">

                <!-- TOOL PANEL -->
                <aside class="tool-panel">

                    <h2><i class="fa-solid fa-plus"></i> ADD ELEMENTS</h2>

                    <button type="button" class="tool-button" id="addRound">
                        <span class="tool-icon round-icon"></span>
                        Round Table
                    </button>

                    <button type="button" class="tool-button" id="addSquare">
                        <span class="tool-icon square-icon"></span>
                        Square Table
                    </button>

                    <button type="button" class="tool-button" id="addRectangle">
                        <span class="tool-icon rectangle-icon"></span>
                        Rectangle Table
                    </button>

                    <button type="button" class="tool-button" id="addBar">
                        <span class="tool-icon bar-icon"></span>
                        Bar Area
                    </button>

                    <button type="button" class="tool-button" id="addStage">
                        <span class="tool-icon stage-icon"></span>
                        Stage
                    </button>

                    <button type="button" class="tool-button" id="addEntrance">
                        <span class="tool-icon entrance-icon"></span>
                        Entrance
                    </button>

                    <hr>

                    <h2><i class="fa-solid fa-sliders"></i> SELECTED ELEMENT</h2>

                    <div class="field-group">
                        <label for="elementName">Name / Table Number</label>
                        <input
                            type="text"
                            id="elementName"
                            placeholder="Select an element"
                            disabled
                        >
                    </div>

                    <div class="field-group">
                        <label for="elementCapacity">Seating Capacity</label>
                        <input
                            type="number"
                            id="elementCapacity"
                            min="1"
                            max="50"
                            placeholder="Enter capacity"
                            disabled
                        >
                    </div>

                    <button type="button" id="applyChanges" class="apply-button" disabled>
                        <i class="fa-solid fa-check"></i>
                        APPLY CHANGES
                    </button>

                    <button type="button" id="rotateLeft" class="secondary-button" disabled>
                        <i class="fa-solid fa-rotate-left"></i>
                        Rotate Left
                    </button>

                    <button type="button" id="rotateRight" class="secondary-button" disabled>
                        <i class="fa-solid fa-rotate-right"></i>
                        Rotate Right
                    </button>

                    <button type="button" id="deleteElement" class="delete-button" disabled>
                        <i class="fa-solid fa-trash"></i>
                        DELETE ELEMENT
                    </button>

                    <p class="tool-note">
                        Select an element to edit its details. Drag it to move it.
                        Use the corner handles to resize.
                    </p>

                </aside>

                <!-- CANVAS PANEL -->
                <section class="canvas-section">

                    <div class="canvas-heading">
                        <div>
                            <h2>Restaurant Layout</h2>
                            <p>Click, drag, and arrange your restaurant elements.</p>
                        </div>

                        <button type="button" id="clearSelection" class="clear-button">
                            <i class="fa-solid fa-xmark"></i>
                            Deselect
                        </button>
                    </div>

                    <div class="canvas-wrapper">
                        <div id="floorCanvas"></div>
                    </div>

                    <div class="canvas-footer">
                        <span><i class="dot available"></i> Available table</span>
                        <span><i class="dot selected"></i> Selected element</span>
                        <span><i class="dot decoration"></i> Decorations</span>
                    </div>

                </section>

            </section>

        </section>

    </main>

</div>

<script>
'use strict';

// SIDEBAR
const sidebar = document.getElementById('sidebar');

document.getElementById('menuToggle').addEventListener('click', function () {
    sidebar.classList.toggle('show');
});

// FLOOR PLAN SETTINGS
const API_URL = 'floorplan_api.php';
const WIDTH = 900;
const HEIGHT = 620;

const statusText = document.getElementById('saveStatus');

if (typeof Konva === 'undefined') {
    statusText.textContent = 'Konva.js not loaded. Check your JS file path.';
    statusText.classList.add('status-error');
    throw new Error('Konva.js is unavailable.');
}

// CREATE STAGE
const stage = new Konva.Stage({
    container: 'floorCanvas',
    width: WIDTH,
    height: HEIGHT
});

const backgroundLayer = new Konva.Layer();
const elementLayer = new Konva.Layer();
const transformerLayer = new Konva.Layer();

stage.add(backgroundLayer);
stage.add(elementLayer);
stage.add(transformerLayer);

// BACKGROUND
const floor = new Konva.Rect({
    x: 0,
    y: 0,
    width: WIDTH,
    height: HEIGHT,
    fill: '#f7f7f7',
    listening: false
});

backgroundLayer.add(floor);

// GRID
const grid = new Konva.Shape({
    listening: false,
    sceneFunc: function(ctx) {
        ctx.beginPath();
        ctx.strokeStyle = '#e8e8e8';
        ctx.lineWidth = 1;

        for (let x = 0; x <= WIDTH; x += 30) {
            ctx.moveTo(x, 0);
            ctx.lineTo(x, HEIGHT);
        }

        for (let y = 0; y <= HEIGHT; y += 30) {
            ctx.moveTo(0, y);
            ctx.lineTo(WIDTH, y);
        }

        ctx.stroke();
    }
});

backgroundLayer.add(grid);
backgroundLayer.draw();

// TRANSFORMER
const transformer = new Konva.Transformer({
    rotateEnabled: true,
    keepRatio: false,
    borderStroke: '#16e6ff',
    anchorStroke: '#16e6ff',
    anchorFill: '#1E0427',
    anchorSize: 9
});

transformerLayer.add(transformer);

let selectedElement = null;
let elementCounter = 1;

// SELECT ELEMENT
function selectElement(element) {
    selectedElement = element;
    transformer.nodes([element]);

    const nameInput = document.getElementById('elementName');
    const capacityInput = document.getElementById('elementCapacity');

    nameInput.disabled = false;
    nameInput.value = element.getAttr('name') || '';

    const isTable = element.getAttr('elementType') === 'table';

    capacityInput.disabled = !isTable;
    capacityInput.value = isTable ? element.getAttr('capacity') : '';

    document.getElementById('applyChanges').disabled = false;
    document.getElementById('rotateLeft').disabled = false;
    document.getElementById('rotateRight').disabled = false;
    document.getElementById('deleteElement').disabled = false;

    transformerLayer.batchDraw();
}

// DESELECT ELEMENT
function deselectElement() {
    selectedElement = null;
    transformer.nodes([]);

    document.getElementById('elementName').value = '';
    document.getElementById('elementCapacity').value = '';

    document.getElementById('elementName').disabled = true;
    document.getElementById('elementCapacity').disabled = true;

    document.getElementById('applyChanges').disabled = true;
    document.getElementById('rotateLeft').disabled = true;
    document.getElementById('rotateRight').disabled = true;
    document.getElementById('deleteElement').disabled = true;

    transformerLayer.batchDraw();
}

// CREATE ELEMENT
function createElement(type, shape, name, capacity, x, y, id) {

    const group = new Konva.Group({
        x: Number.isFinite(Number(x)) ? Number(x) : 150 + Math.random() * 400,
        y: Number.isFinite(Number(y)) ? Number(y) : 120 + Math.random() * 300,
        draggable: true,
        name: 'floor-element'
    });

    group.setAttrs({
        id: id || 'element-' + elementCounter,
        elementType: type,
        shape: shape,
        name: name,
        capacity: capacity
    });

    elementCounter++;

    let object;

    if (type === 'table') {

        if (shape === 'round') {
            object = new Konva.Circle({
                x: 0,
                y: 0,
                radius: 42,
                fill: '#d9d9d9',
                stroke: '#777777',
                strokeWidth: 2
            });

        } else {
            object = new Konva.Rect({
                x: -42,
                y: -35,
                width: 84,
                height: 70,
                cornerRadius: 6,
                fill: '#d9d9d9',
                stroke: '#777777',
                strokeWidth: 2
            });
        }

    } else {

        const settings = {
            bar: {
                width: 150,
                height: 55,
                color: '#b7d7e8'
            },
            stage: {
                width: 190,
                height: 75,
                color: '#c8a5e8'
            },
            entrance: {
                width: 120,
                height: 45,
                color: '#f4d77c'
            }
        };

        const item = settings[type];

        if (!item) {
            console.error('Unknown floor plan element:', type);
            return;
        }

        object = new Konva.Rect({
            x: -item.width / 2,
            y: -item.height / 2,
            width: item.width,
            height: item.height,
            cornerRadius: 7,
            fill: item.color,
            stroke: '#555555',
            strokeWidth: 2
        });
    }

    const label = new Konva.Text({
        x: -45,
        y: -8,
        width: 90,
        text: name,
        fontSize: 13,
        fontFamily: 'Arial',
        fontStyle: 'bold',
        align: 'center',
        verticalAlign: 'middle',
        fill: '#292929',
        listening: false
    });

    group.add(object);
    group.add(label);

    group.on('click tap', function(e) {
        e.cancelBubble = true;
        selectElement(group);
    });

    group.on('dragstart', function() {
        selectElement(group);
    });

    group.on('dragend transformend', function() {
        statusText.textContent = 'Unsaved changes';
        statusText.classList.remove('status-error');
    });

    elementLayer.add(group);
    selectElement(group);

    elementLayer.draw();
    transformerLayer.draw();

    statusText.textContent = 'Element added. Save your layout.';
    statusText.classList.remove('status-error');
}

// ADD ELEMENT BUTTONS
document.getElementById('addRound').onclick = function() {
    createElement('table', 'round', 'T' + elementCounter, 4);
};

document.getElementById('addSquare').onclick = function() {
    createElement('table', 'square', 'T' + elementCounter, 4);
};

document.getElementById('addRectangle').onclick = function() {
    createElement('table', 'rectangle', 'T' + elementCounter, 6);
};

document.getElementById('addBar').onclick = function() {
    createElement('bar', 'rectangle', 'Bar Area', 0);
};

document.getElementById('addStage').onclick = function() {
    createElement('stage', 'rectangle', 'Stage', 0);
};

document.getElementById('addEntrance').onclick = function() {
    createElement('entrance', 'rectangle', 'Entrance', 0);
};

// APPLY CHANGES
document.getElementById('applyChanges').onclick = function() {
    if (!selectedElement) return;

    const name = document.getElementById('elementName').value.trim();

    if (!name) {
        alert('Please enter an element name.');
        return;
    }

    selectedElement.setAttr('name', name);

    if (selectedElement.getAttr('elementType') === 'table') {
        const capacity = Number(
            document.getElementById('elementCapacity').value
        );

        if (!Number.isInteger(capacity) || capacity < 1 || capacity > 50) {
            alert('Enter a capacity between 1 and 50.');
            return;
        }

        selectedElement.setAttr('capacity', capacity);
    }

    const label = selectedElement.findOne('Text');

    if (label) {
        label.text(name);
    }

    elementLayer.batchDraw();
    statusText.textContent = 'Changes applied. Save your layout.';
};

// ROTATION
document.getElementById('rotateLeft').onclick = function() {
    if (!selectedElement) return;

    selectedElement.rotate(-15);
    transformerLayer.batchDraw();
    statusText.textContent = 'Unsaved changes';
};

document.getElementById('rotateRight').onclick = function() {
    if (!selectedElement) return;

    selectedElement.rotate(15);
    transformerLayer.batchDraw();
    statusText.textContent = 'Unsaved changes';
};

// DELETE ELEMENT
document.getElementById('deleteElement').onclick = function() {
    if (!selectedElement) return;

    selectedElement.destroy();
    deselectElement();

    elementLayer.draw();
    statusText.textContent = 'Element deleted. Save your layout.';
};

// DESELECT BUTTON
document.getElementById('clearSelection').onclick = deselectElement;

// CLICK EMPTY FLOOR
stage.on('click tap', function(e) {
    if (e.target === stage || e.target === floor || e.target === grid) {
        deselectElement();
    }
});

// PREPARE DATA FOR SAVING
function getLayoutData() {
    return elementLayer.getChildren().map(function(group) {
        return {
            id: group.getAttr('id'),
            type: group.getAttr('elementType'),
            shape: group.getAttr('shape'),
            name: group.getAttr('name'),
            capacity: group.getAttr('capacity'),
            x: group.x(),
            y: group.y(),
            scaleX: group.scaleX(),
            scaleY: group.scaleY(),
            rotation: group.rotation()
        };
    });
}

// SAVE LAYOUT
document.getElementById('saveButton').onclick = async function() {

    const button = this;
    button.disabled = true;
    statusText.textContent = 'Saving layout...';
    statusText.classList.remove('status-error');

    try {
        const response = await fetch(API_URL, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': <?= json_encode(csrfToken()) ?>
            },
            body: JSON.stringify({
                id: currentId,
                name: layoutName.value,
                start_date: layoutStart.value,
                end_date: layoutEnd.value,
                elements: getLayoutData()
            })
        });

        const result = await response.json();

        if (!response.ok || result.success === false) {
            throw new Error(result.message || 'Save failed.');
        }

        dirty = false;
        statusText.textContent = 'Layout saved successfully!';
        await loadLayoutList(result.id);

    } catch (error) {
        console.error(error);
        statusText.textContent = 'Save failed: ' + error.message;
        statusText.classList.add('status-error');

    } finally {
        button.disabled = false;
    }
};

// ---- SEVERAL FLOOR PLANS (regular layout + layouts for date ranges) ----
const layoutSelect = document.getElementById('layoutSelect');
const layoutName = document.getElementById('layoutName');
const layoutStart = document.getElementById('layoutStart');
const layoutEnd = document.getElementById('layoutEnd');
const layoutHint = document.getElementById('layoutHint');
const deleteLayoutButton = document.getElementById('deleteLayout');
const CSRF = <?= json_encode(csrfToken()) ?>;

let currentId = 0;       // 0 = a new layout that is not saved yet
let currentIsDefault = false;
let dirty = false;

function markDirty() { dirty = true; }
stage.on('dragend transformend', markDirty);
['addRound', 'addSquare', 'addRectangle', 'addBar', 'addStage', 'addEntrance', 'applyChanges', 'rotateLeft', 'rotateRight', 'deleteElement']
    .forEach(function(id) { document.getElementById(id).addEventListener('click', markDirty); });

function niceDate(day) {
    return new Date(day + 'T00:00:00').toLocaleDateString('en-PH', { month: 'short', day: 'numeric', year: 'numeric' });
}

function describe(layout) {
    return layout.is_default
        ? layout.name + ' (all other dates)'
        : layout.name + ' (' + niceDate(layout.start_date) + (layout.start_date === layout.end_date ? '' : ' to ' + niceDate(layout.end_date)) + ')';
}

function showLayoutFields(layout) {
    currentId = layout ? layout.id : 0;
    currentIsDefault = !!(layout && layout.is_default);
    layoutName.value = layout ? layout.name : '';
    layoutStart.value = layout && layout.start_date ? layout.start_date : '';
    layoutEnd.value = layout && layout.end_date ? layout.end_date : '';
    layoutStart.disabled = layoutEnd.disabled = currentIsDefault;
    deleteLayoutButton.hidden = currentIsDefault || currentId === 0;
    layoutHint.textContent = currentIsDefault
        ? 'This is the regular floor plan. It is used on every date that has no layout of its own.'
        : currentId === 0
            ? 'New layout: it starts as a copy of what is on the screen. Choose the dates, change the tables, then press SAVE LAYOUT.'
            : 'This floor plan is used for reservations from the first date up to the last date (both included). Other dates use the regular layout.';
}

async function loadLayoutList(selectId) {
    const response = await fetch(API_URL);
    const data = await response.json();

    if (!response.ok || !data.layouts) {
        throw new Error(data.message || 'Unable to load floor plans.');
    }

    layoutSelect.innerHTML = '';
    data.layouts.forEach(function(layout) {
        const option = document.createElement('option');
        option.value = layout.id;
        option.textContent = describe(layout);
        layoutSelect.appendChild(option);
    });

    const chosen = data.layouts.find(function(layout) { return layout.id === selectId; });

    if (chosen) {
        layoutSelect.value = chosen.id;
        showLayoutFields(chosen);
    }

    return data.layouts;
}

async function openLayout(id) {
    const response = await fetch(API_URL + '?id=' + encodeURIComponent(id));
    const layout = await response.json();

    if (!response.ok || !Array.isArray(layout.elements)) {
        throw new Error(layout.message || 'Unable to load that floor plan.');
    }

    deselectElement();
    elementLayer.destroyChildren();

    layout.elements.forEach(function(item) {
        createElement(item.type, item.shape || 'rectangle', item.name || 'Element', item.capacity ?? 0, item.x, item.y, item.id);

        const group = elementLayer.getChildren().slice(-1)[0];

        if (group) {
            group.scaleX(item.scaleX ?? 1);
            group.scaleY(item.scaleY ?? 1);
            group.rotation(item.rotation ?? 0);
        }
    });

    elementLayer.draw();
    showLayoutFields(layout);
    dirty = false;
    statusText.textContent = 'Loaded: ' + layout.name;
    statusText.classList.remove('status-error');
}

layoutSelect.addEventListener('change', async function() {
    const wanted = Number(layoutSelect.value);

    if (dirty && !confirm('You have unsaved changes on this floor plan. Leave without saving?')) {
        layoutSelect.value = currentId;
        return;
    }

    try {
        await openLayout(wanted);
    } catch (error) {
        statusText.textContent = error.message;
        statusText.classList.add('status-error');
    }
});

document.getElementById('newLayout').addEventListener('click', function() {
    // The layout on the screen is kept as the starting point
    const option = document.createElement('option');
    option.value = '0';
    option.textContent = '(new layout - not saved yet)';
    layoutSelect.appendChild(option);
    layoutSelect.value = '0';
    showLayoutFields(null);
    layoutName.value = 'Event layout';
    dirty = true;
    layoutName.focus();
});

deleteLayoutButton.addEventListener('click', async function() {
    if (!confirm('Delete the layout "' + layoutName.value + '"? Those dates will use the regular floor plan again.')) {
        return;
    }

    try {
        const response = await fetch(API_URL, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF },
            body: JSON.stringify({ action: 'delete', id: currentId })
        });
        const result = await response.json();

        if (!response.ok || result.success === false) {
            throw new Error(result.message || 'Delete failed.');
        }

        const layouts = await loadLayoutList(0);
        const regular = layouts.find(function(layout) { return layout.is_default; }) || layouts[0];
        layoutSelect.value = regular.id;
        await openLayout(regular.id);
        statusText.textContent = 'Layout deleted.';
    } catch (error) {
        statusText.textContent = error.message;
        statusText.classList.add('status-error');
    }
});

(async function start() {
    try {
        const layouts = await loadLayoutList(0);
        const regular = layouts.find(function(layout) { return layout.is_default; }) || layouts[0];
        layoutSelect.value = regular.id;
        await openLayout(regular.id);
    } catch (error) {
        console.error(error);
        statusText.textContent = error.message;
        statusText.classList.add('status-error');
    }
})();
</script>

<script src="../assets/js/mobile.js"></script>
<script src="../assets/js/logout-confirm.js"></script>
</body>
</html>
